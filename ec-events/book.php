<?php
require_once __DIR__ . '/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('events.php');
}
check_csrf();

$pdo      = db();
$event_id = filter_input(INPUT_POST, 'event_id', FILTER_VALIDATE_INT);
$confirm  = ($_POST['confirm_anyway'] ?? '') === '1';
$raw_ids  = (array) ($_POST['shift_ids'] ?? []);

// 1. The event must exist, and at least one shift must be ticked.
$stmt = $pdo->prepare('SELECT event_id, title FROM events WHERE event_id = ?');
$stmt->execute([$event_id ?: 0]);
$event = $stmt->fetch();
if (!$event) {
    flash('That event is not available.');
    redirect('events.php');
}
$back = 'event.php?id=' . (int) $event['event_id'];

if (!$raw_ids) {
    flash('Please choose at least one shift.');
    redirect($back);
}

// 2. Every id must be a whole number and an unstarted shift of this event; otherwise write nothing.
$shift_ids = [];
foreach ($raw_ids as $raw) {
    $id = is_scalar($raw) ? filter_var($raw, FILTER_VALIDATE_INT) : false;
    if ($id === false) {
        flash('That event is not available.');
        redirect('events.php');
    }
    $shift_ids[] = $id;
}
$shift_ids = array_values(array_unique($shift_ids));
$marks     = implode(',', array_fill(0, count($shift_ids), '?'));

$stmt = $pdo->prepare("SELECT shift_id, start_at, end_at FROM shifts
                       WHERE event_id = ? AND start_at > NOW() AND shift_id IN ($marks)
                       ORDER BY start_at");
$stmt->execute(array_merge([$event['event_id']], $shift_ids));
$chosen = $stmt->fetchAll();
if (count($chosen) < count($shift_ids)) {
    flash('That event is not available.');
    redirect('events.php');
}

// 3. Time clash with the member's other confirmed shifts: warn, but let them go ahead.
if (!$confirm) {
    $clashes = [];
    $stmt = $pdo->prepare("SELECT e.title, s.start_at, s.end_at
                           FROM bookings b
                           JOIN shifts s ON s.shift_id = b.shift_id
                           JOIN events e ON e.event_id = s.event_id
                           WHERE b.user_id = ? AND b.status = 'confirmed' AND b.shift_id NOT IN ($marks)
                             AND s.start_at < ? AND s.end_at > ?");
    foreach ($chosen as $c) {
        $stmt->execute(array_merge([$uid], $shift_ids, [$c['end_at'], $c['start_at']]));
        foreach ($stmt->fetchAll() as $o) {
            $clashes[] = [$c, $o];
        }
    }

    if ($clashes) {
        keep_choice((int) $event['event_id'], $shift_ids);
        page_header('Time clash');
        ?>
<p>Some of the shifts you chose overlap with shifts you are already registered for:</p>
<ul>
  <?php foreach ($clashes as [$c, $o]): ?>
    <li><?= e($event['title']) ?> <?= e(format_shift($c['start_at'], $c['end_at'])) ?>
        overlaps <?= e($o['title']) ?>: <?= e(format_when($o['start_at'], $o['end_at'])) ?></li>
  <?php endforeach; ?>
</ul>
<p>Do you still want to register?</p>
<form method="post" action="book.php">
  <?= csrf_field() ?>
  <input type="hidden" name="event_id" value="<?= (int) $event['event_id'] ?>">
  <?php foreach ($shift_ids as $sid): ?>
  <input type="hidden" name="shift_ids[]" value="<?= (int) $sid ?>">
  <?php endforeach; ?>
  <input type="hidden" name="confirm_anyway" value="1">
  <button type="submit">Confirm anyway</button>
</form>
<p><a href="event.php?id=<?= (int) $event['event_id'] ?>">Change my shifts</a></p>
<?php
        page_footer();
        exit;
    }
}

// 4. Transaction: lock the chosen shift rows (in id order, so two members cannot deadlock),
//    then check everything and write all of it or none of it.
try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("SELECT shift_id, start_at, end_at, capacity FROM shifts
                           WHERE shift_id IN ($marks) ORDER BY shift_id FOR UPDATE");
    $stmt->execute($shift_ids);
    $locked = $stmt->fetchAll();

    if (RACE_TEST_DELAY > 0) {
        sleep(RACE_TEST_DELAY);   // only for test T09
    }

    $held = [];
    $full = [];
    $bad  = [];   // shift ids that are held or full, to leave out of the ticked boxes
    $mine = $pdo->prepare("SELECT status FROM bookings WHERE user_id = ? AND shift_id = ?");
    $cnt  = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE shift_id = ? AND status = 'confirmed'");
    foreach ($locked as $s) {
        if (has_started($s['start_at'])) {
            $pdo->rollBack();
            flash('That event is not available.');
            redirect('events.php');
        }
        $label = format_shift($s['start_at'], $s['end_at']);
        $mine->execute([$uid, $s['shift_id']]);
        if ($mine->fetchColumn() === 'confirmed') {
            $held[] = $label;
            $bad[]  = (int) $s['shift_id'];
            continue;
        }
        $cnt->execute([$s['shift_id']]);
        if ((int) $cnt->fetchColumn() >= (int) $s['capacity']) {
            $full[] = $label;
            $bad[]  = (int) $s['shift_id'];
        }
    }

    if ($held || $full) {
        $pdo->rollBack();
        keep_choice((int) $event['event_id'], array_diff($shift_ids, $bad));
        if ($held) {
            flash('You are already booked on ' . implode(', ', $held) . '. Nothing was booked.');
        } else {
            flash('Sorry, ' . implode(', ', $full) . ' just became full. Nothing was booked. Please check your choice and try again.');
        }
        redirect($back);
    }

    // One row per (member, shift). Registering again after withdrawing reuses that row.
    $ins = $pdo->prepare("INSERT INTO bookings (user_id, shift_id, status, booked_at)
                          VALUES (?, ?, 'confirmed', NOW())
                          ON DUPLICATE KEY UPDATE status = 'confirmed', booked_at = NOW(),
                                                  cancelled_at = NULL, cancel_reason = NULL, is_late = 0");
    $labels = [];
    foreach ($locked as $s) {
        $ins->execute([$uid, $s['shift_id']]);
        $labels[] = format_shift($s['start_at'], $s['end_at']);
    }

    $pdo->commit();
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $ex;
}

flash('Registration complete.');
redirect($back);

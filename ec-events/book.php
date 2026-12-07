<?php
require_once __DIR__ . '/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('events.php');
}
check_csrf();

$pdo      = db();
$event_id = filter_input(INPUT_POST, 'event_id', FILTER_VALIDATE_INT);
$confirm  = ($_POST['confirm_anyway'] ?? '') === '1';

// 1. The event must exist and must not have started yet.
$stmt = $pdo->prepare('SELECT event_id, title, start_at, end_at FROM events WHERE event_id = ? AND start_at > NOW()');
$stmt->execute([$event_id ?: 0]);
$event = $stmt->fetch();
if (!$event) {
    flash('That event is not available.');
    redirect('events.php');
}

// 2. Time clash with another confirmed booking: warn, but let the member go ahead.
if (!$confirm) {
    $stmt = $pdo->prepare("SELECT e.title, e.start_at, e.end_at
                           FROM bookings b JOIN events e ON e.event_id = b.event_id
                           WHERE b.user_id = ? AND b.status = 'confirmed' AND e.event_id <> ?
                             AND e.start_at < ? AND e.end_at > ?");
    $stmt->execute([$uid, $event['event_id'], $event['end_at'], $event['start_at']]);
    $clashes = $stmt->fetchAll();

    if ($clashes) {
        page_header('Time clash');
        ?>
<p><strong><?= e($event['title']) ?></strong> (<?= e(format_when($event['start_at'], $event['end_at'])) ?>)
   overlaps with an event you are already booked on:</p>
<ul>
  <?php foreach ($clashes as $c): ?>
    <li><?= e($c['title']) ?>: <?= e(format_when($c['start_at'], $c['end_at'])) ?></li>
  <?php endforeach; ?>
</ul>
<p>Do you still want to sign up?</p>
<form method="post" action="book.php">
  <?= csrf_field() ?>
  <input type="hidden" name="event_id" value="<?= (int) $event['event_id'] ?>">
  <input type="hidden" name="confirm_anyway" value="1">
  <button type="submit">Confirm anyway</button>
</form>
<p><a href="events.php">Go back</a></p>
<?php
        page_footer();
        exit;
    }
}

// 3. Transaction: lock this event's row so two people cannot take the last place at once.
try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare('SELECT capacity, start_at FROM events WHERE event_id = ? FOR UPDATE');
    $stmt->execute([$event['event_id']]);
    $locked = $stmt->fetch();

    if (RACE_TEST_DELAY > 0) {
        sleep(RACE_TEST_DELAY);   // only for test T09
    }

    if (has_started($locked['start_at'])) {
        $pdo->rollBack();
        flash('That event has already started.');
        redirect('events.php');
    }

    $stmt = $pdo->prepare("SELECT status FROM bookings WHERE user_id = ? AND event_id = ?");
    $stmt->execute([$uid, $event['event_id']]);
    if ($stmt->fetchColumn() === 'confirmed') {
        $pdo->rollBack();
        flash('You are already booked on this event.');
        redirect('my_bookings.php');
    }

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE event_id = ? AND status = 'confirmed'");
    $stmt->execute([$event['event_id']]);
    $taken = (int) $stmt->fetchColumn();

    if ($taken >= (int) $locked['capacity']) {
        $pdo->rollBack();
        flash('Sorry, this event has just become full.');
        redirect('events.php');
    }

    // One row per (member, event). Signing up again after cancelling reuses that row.
    $stmt = $pdo->prepare("INSERT INTO bookings (user_id, event_id, status, booked_at)
                           VALUES (?, ?, 'confirmed', NOW())
                           ON DUPLICATE KEY UPDATE status = 'confirmed', booked_at = NOW(),
                                                   cancelled_at = NULL, cancel_reason = NULL, is_late = 0");
    $stmt->execute([$uid, $event['event_id']]);

    $pdo->commit();
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $ex;
}

flash('Booking confirmed: ' . $event['title']);
redirect('my_bookings.php');

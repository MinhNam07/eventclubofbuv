<?php
require_once __DIR__ . '/auth.php';

$is_post  = $_SERVER['REQUEST_METHOD'] === 'POST';
$pdo      = db();
$event_id = filter_input($is_post ? INPUT_POST : INPUT_GET, 'event_id', FILTER_VALIDATE_INT);

// Only this member's own confirmed, not-yet-started shifts of this event can be withdrawn.
$stmt = $pdo->prepare("SELECT s.shift_id, s.start_at, s.end_at, e.title,
                              (SELECT MIN(x.start_at) FROM shifts x WHERE x.event_id = s.event_id AND x.start_at > NOW()) AS event_start,
                              (SELECT MAX(x.end_at) FROM shifts x WHERE x.event_id = s.event_id AND x.start_at > NOW()) AS event_end
                       FROM bookings b
                       JOIN shifts s ON s.shift_id = b.shift_id
                       JOIN events e ON e.event_id = s.event_id
                       WHERE b.user_id = ? AND s.event_id = ? AND b.status = 'confirmed' AND s.start_at > NOW()
                       ORDER BY s.start_at");
$stmt->execute([$uid, $event_id ?: 0]);
$held = [];
foreach ($stmt->fetchAll() as $row) {
    $held[(int) $row['shift_id']] = $row;
}

if (!$held) {
    flash('No booking found to cancel.');
    redirect('my_bookings.php');
}
$first = reset($held);

$error   = '';
$reason_invalid = false;   // only the reason errors mark the textarea invalid
$reason  = '';
$ticked  = array_keys($held);   // GET: everything ticked, or only the shift_id from My bookings

if ($is_post) {
    check_csrf();
    $reason = is_string($_POST['reason'] ?? null) ? trim($_POST['reason']) : '';
    $ticked = [];
    foreach ((array) ($_POST['shift_ids'] ?? []) as $raw) {
        $id = filter_var($raw, FILTER_VALIDATE_INT);
        if ($id !== false && isset($held[$id])) {
            $ticked[$id] = $id;
        }
    }
    $ticked = array_values($ticked);

    if (!$ticked) {
        $error = 'Please choose at least one shift to withdraw from.';
    } elseif ($reason === '') {
        $error = 'Please give a reason for withdrawing.';
        $reason_invalid = true;
    } elseif (mb_strlen($reason) > 255) {
        $error = 'The reason must be 255 characters or fewer.';
        $reason_invalid = true;
    } else {
        $late  = 0;
        $done  = 0;
        try {
            $pdo->beginTransaction();
            $upd = $pdo->prepare("UPDATE bookings
                                  SET status = 'cancelled', cancelled_at = NOW(), cancel_reason = ?, is_late = ?
                                  WHERE user_id = ? AND shift_id = ? AND status = 'confirmed'");
            foreach ($ticked as $id) {
                $is_late = (new DateTime() >= late_deadline($held[$id]['start_at'])) ? 1 : 0;
                $upd->execute([$reason, $is_late, $uid, $id]);
                if ($upd->rowCount() > 0) {
                    $done++;
                    $late += $is_late;
                }
            }
            $pdo->commit();
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $ex;
        }

        $n   = $done;
        $msg = 'Withdrawn from ' . $n . ($n === 1 ? ' shift' : ' shifts');
        $msg .= $late > 0 ? ' (' . $late . ' recorded as late).' : '.';
        flash($msg);
        redirect('events.php');
    }
} else {
    $only = filter_input(INPUT_GET, 'shift_id', FILTER_VALIDATE_INT);
    if ($only !== false && $only !== null && isset($held[$only])) {
        $ticked = [$only];
    }
}

page_header('Withdraw');
if ($error !== '') {
    show_error($error, $reason_invalid ? 'reason-error' : 'form-error');
}
?>
<p>
  <strong><?= e($first['title']) ?></strong><br>
  <?= e(format_when($first['event_start'], $first['event_end'])) ?>
</p>
<form method="post" action="cancel.php">
  <?= csrf_field() ?>
  <input type="hidden" name="event_id" value="<?= (int) $event_id ?>">
  <fieldset>
    <legend>Shifts to withdraw from</legend>
    <?php foreach ($held as $id => $s): ?>
      <?php $deadline = late_deadline($s['start_at']); ?>
    <p>
      <input type="checkbox" id="w-<?= $id ?>" name="shift_ids[]" value="<?= $id ?>"<?= in_array($id, $ticked, true) ? ' checked' : '' ?>>
      <label for="w-<?= $id ?>"><?= e(format_shift($s['start_at'], $s['end_at'])) ?></label><br>
      <small>
      <?php if (new DateTime() >= $deadline): ?>
        The deadline (<?= e($deadline->format('H:i \o\n j M Y')) ?>) has passed. This will be recorded as a late cancellation.
      <?php else: ?>
        Withdraw before <?= e($deadline->format('H:i \o\n j M Y')) ?> to avoid a late cancellation.
      <?php endif; ?>
      </small>
    </p>
    <?php endforeach; ?>
  </fieldset>
  <p>
    <label for="reason">Reason for withdrawing (required)</label><br>
    <textarea id="reason" name="reason" rows="4" cols="50" maxlength="255" required<?= $reason_invalid ? ' aria-describedby="reason-error" aria-invalid="true"' : '' ?>><?= e($reason) ?></textarea>
  </p>
  <p><button type="submit">Confirm withdrawal</button></p>
</form>
<p><a href="events.php">Keep my shifts</a></p>
<?php page_footer();

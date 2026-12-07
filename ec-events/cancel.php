<?php
require_once __DIR__ . '/auth.php';

$pdo      = db();
$event_id = filter_input($_SERVER['REQUEST_METHOD'] === 'POST' ? INPUT_POST : INPUT_GET, 'event_id', FILTER_VALIDATE_INT);

// Only this member's own confirmed booking can be cancelled.
$stmt = $pdo->prepare("SELECT e.event_id, e.title, e.start_at, e.end_at
                       FROM bookings b JOIN events e ON e.event_id = b.event_id
                       WHERE b.user_id = ? AND b.event_id = ? AND b.status = 'confirmed'");
$stmt->execute([$uid, $event_id ?: 0]);
$booking = $stmt->fetch();

if (!$booking) {
    flash('No booking found to cancel.');
    redirect('my_bookings.php');
}
if (has_started($booking['start_at'])) {
    flash('This event has already started, so the booking can no longer be cancelled.');
    redirect('my_bookings.php');
}

$deadline = late_deadline($booking['start_at']);
$error    = '';
$reason   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $reason = trim((string) ($_POST['reason'] ?? ''));

    if ($reason === '') {
        $error = 'Please give a reason for cancelling.';
    } elseif (mb_strlen($reason) > 255) {
        $error = 'The reason must be 255 characters or fewer.';
    } else {
        $is_late = (new DateTime() >= $deadline) ? 1 : 0;

        $stmt = $pdo->prepare("UPDATE bookings
                               SET status = 'cancelled', cancelled_at = NOW(), cancel_reason = ?, is_late = ?
                               WHERE user_id = ? AND event_id = ? AND status = 'confirmed'");
        $stmt->execute([$reason, $is_late, $uid, $booking['event_id']]);

        flash($is_late ? 'Booking cancelled (recorded as a late cancellation).' : 'Booking cancelled.');
        redirect('my_bookings.php');
    }
}

page_header('Cancel booking');
if ($error !== '') {
    show_error($error, 'reason-error');
}
?>
<p>
  <strong><?= e($booking['title']) ?></strong><br>
  <?= e(format_when($booking['start_at'], $booking['end_at'])) ?>
</p>
<?php if (new DateTime() >= $deadline): ?>
  <p id="deadline-note"><strong>The deadline (<?= e($deadline->format('H:i \o\n j M Y')) ?>) has passed.
     This will be recorded as a late cancellation.</strong></p>
<?php else: ?>
  <p id="deadline-note">Cancelling before <?= e($deadline->format('H:i \o\n j M Y')) ?> is not counted as late.</p>
<?php endif; ?>
<form method="post" action="cancel.php">
  <?= csrf_field() ?>
  <input type="hidden" name="event_id" value="<?= (int) $booking['event_id'] ?>">
  <p>
    <label for="reason">Reason for cancelling (required)</label><br>
    <textarea id="reason" name="reason" rows="4" cols="50" maxlength="255" required aria-describedby="<?= $error !== '' ? 'reason-error ' : '' ?>deadline-note"<?= $error !== '' ? ' aria-invalid="true"' : '' ?>><?= e($reason) ?></textarea>
  </p>
  <p><button type="submit">Confirm cancellation</button></p>
</form>
<p><a href="my_bookings.php">Keep my booking</a></p>
<?php page_footer();

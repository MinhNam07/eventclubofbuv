<?php
require_once __DIR__ . '/auth.php';

$stmt = db()->prepare("SELECT e.event_id, e.title, e.location, s.shift_id, s.start_at, s.end_at
                       FROM bookings b
                       JOIN shifts s ON s.shift_id = b.shift_id
                       JOIN events e ON e.event_id = s.event_id
                       WHERE b.user_id = ? AND b.status = 'confirmed'
                       ORDER BY s.start_at");
$stmt->execute([$uid]);
$bookings = $stmt->fetchAll();

page_header('My bookings');
show_flash();

if (!$bookings) {
    echo '<p>You have no bookings yet.</p>';
} else {
    ?>
<table border="1" cellpadding="6">
  <tr><th>Event</th><th>Shift</th><th>Where</th><th>Cancellation</th></tr>
  <?php foreach ($bookings as $b): ?>
  <tr>
    <td><?= e($b['title']) ?></td>
    <td><?= e(format_when($b['start_at'], $b['end_at'])) ?></td>
    <td><?= e($b['location']) ?></td>
    <td>
      <?php if (has_started($b['start_at'])): ?>
        Shift has started; it can no longer be cancelled.
      <?php else: ?>
        <a href="cancel.php?event_id=<?= (int) $b['event_id'] ?>&amp;shift_id=<?= (int) $b['shift_id'] ?>" aria-label="Withdraw from <?= e($b['title']) ?>, <?= e(format_shift($b['start_at'], $b['end_at'])) ?>">Withdraw</a><br>
        <small>Withdraw before <?= e(late_deadline($b['start_at'])->format('H:i \o\n j M Y')) ?>
          to avoid a late cancellation.</small>
      <?php endif; ?>
    </td>
  </tr>
  <?php endforeach; ?>
</table>
<?php
}
page_footer();

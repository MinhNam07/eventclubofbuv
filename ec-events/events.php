<?php
require_once __DIR__ . '/auth.php';

// Upcoming events with at least one place left, plus whether this member is already booked.
$sql = "SELECT e.event_id, e.title, e.description, e.location, e.start_at, e.end_at,
               e.capacity - (SELECT COUNT(*) FROM bookings b
                             WHERE b.event_id = e.event_id AND b.status = 'confirmed') AS places_left,
               EXISTS (SELECT 1 FROM bookings b
                       WHERE b.event_id = e.event_id AND b.user_id = ? AND b.status = 'confirmed') AS is_booked
        FROM events e
        WHERE e.start_at > NOW()
        HAVING places_left > 0
        ORDER BY e.posted_at DESC";
$stmt = db()->prepare($sql);
$stmt->execute([$uid]);
$events = $stmt->fetchAll();

page_header('Available events');
show_flash();

if (!$events) {
    echo '<p>No events with places left.</p>';
}

foreach ($events as $ev) {
    $left = (int) $ev['places_left'];
    ?>
<section>
  <h2><?= e($ev['title']) ?></h2>
  <p>
    <strong>When:</strong> <?= e(format_when($ev['start_at'], $ev['end_at'])) ?><br>
    <strong>Where:</strong> <?= e($ev['location']) ?><br>
    <strong><?= $left ?> <?= $left === 1 ? 'place' : 'places' ?> left</strong>
  </p>
  <p><?= e($ev['description']) ?></p>
  <?php if ($ev['is_booked']): ?>
    <p><em>You are booked</em></p>
  <?php else: ?>
    <form method="post" action="book.php">
      <?= csrf_field() ?>
      <input type="hidden" name="event_id" value="<?= (int) $ev['event_id'] ?>">
      <button type="submit" aria-label="Sign up for <?= e($ev['title']) ?>">Sign up</button>
    </form>
  <?php endif; ?>
</section>
<hr>
<?php
}
page_footer();

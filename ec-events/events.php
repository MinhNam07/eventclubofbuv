<?php
require_once __DIR__ . '/auth.php';

// Events with an unstarted shift that has a free place, or where this member holds an unstarted shift.
$sql = "SELECT e.event_id, e.title, e.description, e.location,
               MIN(s.start_at) AS first_start, MAX(s.end_at) AS last_end,
               SUM(s.capacity - (SELECT COUNT(*) FROM bookings b
                                 WHERE b.shift_id = s.shift_id AND b.status = 'confirmed')) AS places_left,
               (SELECT COUNT(*) FROM shifts s2 WHERE s2.event_id = e.event_id) AS shift_count,
               SUM(EXISTS (SELECT 1 FROM bookings b
                           WHERE b.shift_id = s.shift_id AND b.user_id = ? AND b.status = 'confirmed')) AS my_shifts,
               e.posted_at
        FROM events e
        JOIN shifts s ON s.event_id = e.event_id AND s.start_at > NOW()
        GROUP BY e.event_id, e.title, e.description, e.location, e.posted_at
        HAVING SUM(EXISTS (SELECT 1 FROM bookings b
                           WHERE b.shift_id = s.shift_id AND b.user_id = ? AND b.status = 'confirmed')) > 0
            OR SUM(s.capacity - (SELECT COUNT(*) FROM bookings b
                                 WHERE b.shift_id = s.shift_id AND b.status = 'confirmed') > 0) > 0
        ORDER BY e.posted_at DESC";
$stmt = db()->prepare($sql);
$stmt->execute([$uid, $uid]);
$events = $stmt->fetchAll();

page_header('Available events');
show_flash();

if (!$events) {
    echo '<p>No events with places left.</p>';
}

foreach ($events as $ev) {
    $left  = (int) $ev['places_left'];
    $mine  = (int) $ev['my_shifts'];
    $id    = (int) $ev['event_id'];
    $multi = (int) $ev['shift_count'] > 1;
    ?>
<section>
  <h2><?= e($ev['title']) ?></h2>
  <p>
    <strong>When:</strong> <?= e(format_when($ev['first_start'], $ev['last_end'])) ?><br>
    <strong>Where:</strong> <?= e($ev['location']) ?><br>
    <strong><?= e(places_label($left, $multi)) ?></strong>
  </p>
  <p><?= e($ev['description']) ?></p>
  <?php if ($mine > 0): ?>
    <p><strong>Registered · <?= $mine ?> <?= $mine === 1 ? 'shift' : 'shifts' ?></strong></p>
    <p>
      <a href="event.php?id=<?= $id ?>" aria-label="View details: <?= e($ev['title']) ?>">View details</a> |
      <a href="cancel.php?event_id=<?= $id ?>" aria-label="Withdraw from <?= e($ev['title']) ?>">Withdraw</a>
    </p>
  <?php else: ?>
    <p><a href="event.php?id=<?= $id ?>">View details</a></p>
  <?php endif; ?>
</section>
<hr>
<?php
}
page_footer();

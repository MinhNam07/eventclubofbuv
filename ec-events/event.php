<?php
require_once __DIR__ . '/auth.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$ev = null;
$shifts = [];
if ($id !== false && $id !== null) {
    $stmt = db()->prepare('SELECT event_id, title, description, location FROM events WHERE event_id = ?');
    $stmt->execute([$id]);
    $ev = $stmt->fetch();
}
if ($ev) {
    $stmt = db()->prepare(
        "SELECT s.shift_id, s.start_at, s.end_at,
                s.capacity - (SELECT COUNT(*) FROM bookings b
                              WHERE b.shift_id = s.shift_id AND b.status = 'confirmed') AS places_left,
                EXISTS (SELECT 1 FROM bookings b
                        WHERE b.shift_id = s.shift_id AND b.user_id = ? AND b.status = 'confirmed') AS mine
         FROM shifts s
         WHERE s.event_id = ? AND s.start_at > NOW()
         ORDER BY s.start_at");
    $stmt->execute([$uid, $id]);
    $shifts = $stmt->fetchAll();
}
if (!$ev || !$shifts) {
    flash('That event is not available.');
    redirect('events.php');
}

$ticked = take_choice($id);
$held = [];
$open = [];
foreach ($shifts as $s) {
    if ($s['mine']) {
        $held[] = format_shift($s['start_at'], $s['end_at']);
    } elseif ((int) $s['places_left'] > 0) {
        $open[] = (int) $s['shift_id'];
    }
}
$single_open = count($open) === 1 && !$held;

page_header($ev['title']);
show_flash();
?>
<p>
  <strong>When:</strong> <?= e(format_when($shifts[0]['start_at'], max(array_column($shifts, 'end_at')))) ?><br>
  <strong>Where:</strong> <?= e($ev['location']) ?>
</p>
<?php if ($held): ?>
<p>You're registered for: <?= e(implode(', ', $held)) ?></p>
<?php endif; ?>
<form method="post" action="book.php">
  <fieldset>
    <legend>Choose your shifts</legend>
<?php foreach ($shifts as $s):
    $sid   = (int) $s['shift_id'];
    $range = format_shift($s['start_at'], $s['end_at']);
    $left  = (int) $s['places_left'];
    ?>
    <div>
<?php if ($s['mine']): ?>
      <?= e($range) ?> — Registered
<?php elseif ($left <= 0): ?>
      <input type="checkbox" id="shift-<?= $sid ?>" name="shift_ids[]" value="<?= $sid ?>" disabled>
      <label for="shift-<?= $sid ?>"><?= e($range) ?> — Full</label>
<?php else:
    $checked = in_array($sid, $ticked, true) || $single_open; ?>
      <input type="checkbox" id="shift-<?= $sid ?>" name="shift_ids[]" value="<?= $sid ?>"<?= $checked ? ' checked' : '' ?>>
      <label for="shift-<?= $sid ?>"><?= e($range) ?> — <?= e(places_label($left, false)) ?></label>
<?php endif; ?>
    </div>
<?php endforeach; ?>
  </fieldset>
  <input type="hidden" name="event_id" value="<?= (int) $id ?>">
  <?= csrf_field() ?>
<?php if ($open): ?>
  <button type="submit">Register for selected shifts</button>
<?php endif; ?>
</form>
<p><?= e($ev['description']) ?></p>
<p><a href="events.php">Back to events</a><?php if ($held): ?> | <a href="cancel.php?event_id=<?= (int) $id ?>">Withdraw</a><?php endif; ?></p>
<?php
page_footer();

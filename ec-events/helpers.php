<?php
require_once __DIR__ . '/db.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Escape text before printing it into HTML (prevents XSS).
function e($s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

function redirect(string $page): void
{
    header('Location: ' . $page);
    exit;
}

// CSRF: one random token per session, sent back in a hidden field on every POST form.
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function check_csrf(): void
{
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(400);
        page_header('Form expired');
        echo '<p role="alert">This form has expired. Please reload the page and try again.</p>';
        echo '<p><a href="' . (empty($_SESSION['user_id']) ? 'login.php' : 'events.php') . '">Back to the site</a></p>';
        page_footer();
        exit;
    }
}

// Flash message: stored now, shown once on the next page.
function flash(string $msg): void
{
    $_SESSION['flash'] = $msg;
}

function show_flash(): void
{
    if (!empty($_SESSION['flash'])) {
        echo '<p role="status"><strong>' . e($_SESSION['flash']) . '</strong></p>';
        unset($_SESSION['flash']);
    }
}

// Example: "Sat 6 Mar 2027, 08:00–17:00"
function format_when(string $start, string $end): string
{
    $s = new DateTime($start);
    $f = new DateTime($end);
    if ($s->format('Y-m-d') === $f->format('Y-m-d')) {
        return $s->format('D j M Y, H:i') . '–' . $f->format('H:i');
    }
    return $s->format('D j M Y, H:i') . ' – ' . $f->format('D j M Y, H:i');
}

// Example: "14:00–17:00" (same day) or the full multi-day form from format_when().
function format_shift(string $start, string $end): string
{
    $s = new DateTime($start);
    $f = new DateTime($end);
    if ($s->format('Y-m-d') === $f->format('Y-m-d')) {
        return $s->format('H:i') . '–' . $f->format('H:i');
    }
    return format_when($start, $end);
}

// "8 places left across 2 shifts" for events with several upcoming shifts, "3 places left" otherwise.
function places_label(int $n, int $shifts = 1): string
{
    $label = $n . ($n === 1 ? ' place' : ' places') . ' left';
    return $shifts > 1 ? $label . ' across ' . $shifts . ' shifts' : $label;
}

// Remember which shifts were ticked so the details page can tick them again once.
function keep_choice(int $event_id, array $shift_ids): void
{
    $_SESSION['choice'] = ['event_id' => $event_id, 'shift_ids' => array_values(array_map('intval', $shift_ids))];
}

function take_choice(int $event_id): array
{
    $c = $_SESSION['choice'] ?? null;
    unset($_SESSION['choice']);
    if (!is_array($c) || (int) ($c['event_id'] ?? 0) !== $event_id) {
        return [];
    }
    return array_map('intval', (array) ($c['shift_ids'] ?? []));
}

// Late-cancellation deadline: 21:00 on the day before the shift starts.
function late_deadline(string $start): DateTime
{
    $d = new DateTime($start);
    $d->modify('-1 day')->setTime(LATE_CANCEL_HOUR, 0, 0);
    return $d;
}

function has_started(string $start): bool
{
    return new DateTime() >= new DateTime($start);
}

// Error message shown at the top of a form page.
function show_error(string $msg, string $id = 'form-error'): void
{
    echo '<p id="' . e($id) . '" role="alert"><strong>' . e($msg) . '</strong></p>';
}

function page_header(string $title): void
{
    echo "<!DOCTYPE html>\n<html lang=\"en\">\n<head>\n<meta charset=\"utf-8\">\n";
    echo "<meta name=\"viewport\" content=\"width=device-width, initial-scale=1\">\n";
    echo '<title>' . e($title) . " | EC Events</title>\n</head>\n<body>\n";
    if (!empty($_SESSION['user_id'])) {
        $here  = basename($_SERVER['SCRIPT_NAME'] ?? '');
        $links = ['events.php' => 'Available events', 'my_bookings.php' => 'My bookings',
                  'logout.php' => 'Log out (' . $_SESSION['full_name'] . ')'];
        $items = [];
        foreach ($links as $href => $text) {
            $current = $href === $here ? ' aria-current="page"' : '';
            $items[] = '<a href="' . $href . '"' . $current . '>' . e($text) . '</a>';
        }
        // The pipes are visual separators only, so screen readers skip them.
        echo '<nav aria-label="Main">' . implode(' <span aria-hidden="true">|</span> ', $items) . "</nav>\n<hr>\n";
    }
    echo "<main>\n<h1>" . e($title) . "</h1>\n";
}

function page_footer(): void
{
    echo "\n</main>\n</body>\n</html>\n";
}

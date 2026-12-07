<?php
// Database settings. Defaults suit XAMPP (root, empty password, port 3306).
// MAMP on Mac usually needs DB_PASS = 'root' and DB_PORT = 8889.
define('DB_HOST', '127.0.0.1');
define('DB_PORT', 3306);
define('DB_NAME', 'ec_events');
define('DB_USER', 'root');
define('DB_PASS', '');

// A cancellation made at or after 21:00 on the day before the shift is "late".
define('LATE_CANCEL_HOUR', 21);

// Seconds to pause after locking the shift rows in book.php.
// Keep at 0. Set to 5 only while running test T09 (two people booking the last place).
define('RACE_TEST_DELAY', 0);

date_default_timezone_set('Asia/Ho_Chi_Minh');

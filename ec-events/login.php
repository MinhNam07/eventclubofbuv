<?php
require_once __DIR__ . '/helpers.php';

if (!empty($_SESSION['user_id'])) {
    redirect('events.php');
}

$error = '';
$student_id = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $student_id = trim((string) ($_POST['student_id'] ?? ''));
    $password   = (string) ($_POST['password'] ?? '');

    $stmt = db()->prepare('SELECT user_id, password_hash, full_name FROM users WHERE student_id = ?');
    $stmt->execute([$student_id]);
    $user = $stmt->fetch();

    // A listed member without a password (not activated yet) cannot log in.
    if ($user && $user['password_hash'] !== null && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);   // new session id after login (prevents session fixation)
        $_SESSION['user_id']   = (int) $user['user_id'];
        $_SESSION['full_name'] = $user['full_name'];
        redirect('events.php');
    }
    // Same message whether the ID or the password was wrong.
    $error = 'Incorrect Student ID or password.';
}

page_header('EC member login');
show_flash();
if ($error !== '') {
    show_error($error);
}
?>
<form method="post" action="login.php">
  <?= csrf_field() ?>
  <p>
    <label for="student_id">Student ID</label><br>
    <input type="text" id="student_id" name="student_id" value="<?= e($student_id) ?>" autocomplete="username" required autofocus<?= $error !== '' ? ' aria-describedby="form-error" aria-invalid="true"' : '' ?>>
  </p>
  <p>
    <label for="password">Password</label><br>
    <input type="password" id="password" name="password" autocomplete="current-password" required<?= $error !== '' ? ' aria-describedby="form-error" aria-invalid="true"' : '' ?>>
  </p>
  <p><button type="submit">Log in</button></p>
</form>
<p>First time? <a href="activate.php">Set your password</a></p>
<?php if (is_file(__DIR__ . '/demo_note.php')): // only on the hosted demo copy ?>
<h2>Demo accounts</h2>
<p>Log in with Student ID <strong>DEMO001</strong> and password <strong>Demo@2026</strong>.
DEMO002 to DEMO006 use the same password. DEMO007 and DEMO008 have not set a password yet:
use "Set your password" with one of them to try first-time activation.</p>
<?php endif; ?>
<?php page_footer();

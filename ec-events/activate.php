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
    $confirm    = (string) ($_POST['password_confirm'] ?? '');

    if ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } elseif (str_contains($password, "\0")) {
        $error = 'Password contains an invalid character.';
    } elseif (mb_strlen($password, 'UTF-8') < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif (trim($password) === '') {
        $error = 'Password cannot be only spaces.';
    } elseif (strlen($password) > 72) {
        $error = 'Password must be 72 characters or fewer (an accented letter counts as two).';
    } else {
        $stmt = db()->prepare('UPDATE users SET password_hash = ? WHERE student_id = ? AND password_hash IS NULL');
        $stmt->execute([password_hash($password, PASSWORD_DEFAULT), $student_id]);

        if ($stmt->rowCount() === 0) {
            $error = 'This Student ID cannot be activated. Check the ID, or log in if you have already set a password.';
        } else {
            $stmt = db()->prepare('SELECT user_id, full_name, department FROM users WHERE student_id = ?');
            $stmt->execute([$student_id]);
            $user = $stmt->fetch();

            session_regenerate_id(true);
            $_SESSION['user_id']   = (int) $user['user_id'];
            $_SESSION['full_name'] = $user['full_name'];
            flash('Welcome, ' . $user['full_name'] . ' (' . $user['department'] . '). Your password has been set.');
            redirect('events.php');
        }
    }
}

page_header('Set your password');
show_flash();
if ($error !== '') {
    show_error($error);
}
$invalid = $error !== '' ? ' aria-describedby="form-error" aria-invalid="true"' : '';
?>
<p>First time here? If your Student ID is on the EC member list, choose a password to activate your account.</p>
<form method="post" action="activate.php">
  <?= csrf_field() ?>
  <p>
    <label for="student_id">Student ID</label><br>
    <input type="text" id="student_id" name="student_id" value="<?= e($student_id) ?>" autocomplete="username" required autofocus<?= $invalid ?>>
  </p>
  <p>
    <label for="password">New password (at least 8 characters)</label><br>
    <input type="password" id="password" name="password" autocomplete="new-password" minlength="8" required<?= $invalid ?>>
  </p>
  <p>
    <label for="password_confirm">Confirm new password</label><br>
    <input type="password" id="password_confirm" name="password_confirm" autocomplete="new-password" minlength="8" required<?= $invalid ?>>
  </p>
  <p><button type="submit">Set password</button></p>
</form>
<p>Already have a password? <a href="login.php">Log in</a></p>
<?php page_footer();

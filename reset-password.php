<?php
require_once __DIR__ . '/includes/bootstrap.php';

$token = get('token', post('token'));
$user = null;
if (preg_match('/^[a-f0-9]{64}$/', $token)) {
    $st = db()->prepare('SELECT id FROM users WHERE reset_hash = ? AND reset_expires > NOW()');
    $st->execute(array(hash('sha256', $token)));
    $user = $st->fetch();
}
$errors = array();
if ($user && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $pass = isset($_POST['password']) ? (string)$_POST['password'] : '';
    $pass2 = isset($_POST['password2']) ? (string)$_POST['password2'] : '';
    if (strlen($pass) < 8) $errors[] = 'Password must be at least 8 characters.';
    if ($pass !== $pass2) $errors[] = 'Passwords do not match.';
    if (!$errors) {
        db()->prepare('UPDATE users SET password_hash = ?, reset_hash = NULL, reset_expires = NULL, failed_logins = 0, locked_until = NULL WHERE id = ?')
            ->execute(array(password_hash($pass, PASSWORD_DEFAULT), $user['id']));
        db()->prepare('DELETE FROM remember_tokens WHERE user_id = ?')->execute(array($user['id']));
        flash('success', 'Password updated. Please log in with your new password.');
        redirect('login.php');
    }
}

$pageTitle = 'Reset Password — ' . SITE_NAME;
$mediaTitle = 'Almost there';
$mediaText = 'Choose a new password you haven\'t used before.';
include __DIR__ . '/includes/auth-top.php';
?>
<form method="post" class="auth-form">
  <?= csrf_field() ?>
  <input type="hidden" name="token" value="<?= e($token) ?>">
  <div><h1>Set a new password</h1></div>
  <?php if (!$user): ?>
    <div class="alert alert-error">This reset link is invalid or has expired.</div>
    <a class="btn btn-primary btn-block" href="<?= e(url('forgot-password.php')) ?>">Request a new link</a>
  <?php else: ?>
    <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
    <div class="field"><label for="password">New password</label><input id="password" name="password" type="password" minlength="8" required autocomplete="new-password"></div>
    <div class="field"><label for="password2">Confirm new password</label><input id="password2" name="password2" type="password" minlength="8" required autocomplete="new-password"></div>
    <button class="btn btn-primary btn-block btn-lg" type="submit">Update password</button>
  <?php endif; ?>
</form>
<?php include __DIR__ . '/includes/auth-bottom.php'; ?>

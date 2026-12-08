<?php
require_once __DIR__ . '/includes/bootstrap.php';

$sent = false;
$devLink = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = strtolower(post('email'));
    $st = db()->prepare('SELECT id, name FROM users WHERE email = ? AND is_active = 1');
    $st->execute(array($email));
    if ($u = $st->fetch()) {
        $token = random_token(32);
        db()->prepare('UPDATE users SET reset_hash = ?, reset_expires = ? WHERE id = ?')
            ->execute(array(hash('sha256', $token), date('Y-m-d H:i:s', time() + 3600), $u['id']));
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $link = $scheme . '://' . $_SERVER['HTTP_HOST'] . url('reset-password.php?token=' . $token);
        $body = "Hi {$u['name']},\n\nReset your " . SITE_NAME . " password here (valid for 1 hour):\n$link\n\nIf you didn't ask for this, ignore this email.";
        @mail($email, SITE_NAME . ' password reset', $body, 'From: ' . setting('support_email'));
        // WAMP usually can't send email. On localhost (DEBUG) the link is shown on screen instead.
        if (DEBUG) {
            $devLink = $link;
        }
    }
    $sent = true; // same message whether or not the email exists
}

$pageTitle = 'Forgot Password — ' . SITE_NAME;
$mediaTitle = 'It happens to everyone';
$mediaText = "We'll help you get back in.";
include __DIR__ . '/includes/auth-top.php';
?>
<form method="post" class="auth-form">
  <?= csrf_field() ?>
  <div><h1>Forgot password?</h1><p class="muted">Enter your email and we'll send a reset link.</p></div>
  <?php if ($sent): ?>
    <div class="alert alert-success">If an account exists for that email, a reset link has been sent. It is valid for 1 hour.</div>
    <?php if ($devLink): ?>
      <div class="alert alert-info"><strong>Localhost mode:</strong> email isn't configured on WAMP, so here is the link:<br><a href="<?= e($devLink) ?>">Reset my password</a></div>
    <?php endif; ?>
  <?php endif; ?>
  <div class="field"><label for="email">Email address</label><input id="email" name="email" type="email" required autocomplete="email"></div>
  <button class="btn btn-primary btn-block btn-lg" type="submit">Send reset link</button>
  <p class="center muted"><a href="<?= e(url('login.php')) ?>">← Back to log in</a></p>
</form>
<?php include __DIR__ . '/includes/auth-bottom.php'; ?>

<?php
require_once __DIR__ . '/includes/bootstrap.php';

if (current_user()) {
    redirect('account.php');
}
$errors = array();
$name = $email = $phone = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = post('name');
    $email = strtolower(post('email'));
    $phone = post('phone');
    $pass = isset($_POST['password']) ? (string)$_POST['password'] : '';
    $pass2 = isset($_POST['password2']) ? (string)$_POST['password2'] : '';

    if ($name === '' || strlen($name) > 100) $errors[] = 'Enter your name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
    if ($phone !== '' && !preg_match('/^[0-9+\- ]{10,15}$/', $phone)) $errors[] = 'Enter a valid mobile number.';
    if (strlen($pass) < 8) $errors[] = 'Password must be at least 8 characters.';
    if ($pass !== $pass2) $errors[] = 'Passwords do not match.';
    if (!$errors) {
        $st = db()->prepare('SELECT id FROM users WHERE email = ?');
        $st->execute(array($email));
        if ($st->fetch()) $errors[] = 'An account with this email already exists. Try logging in.';
    }
    if (!$errors) {
        db()->prepare("INSERT INTO users (name, email, phone, password_hash, role) VALUES (?, ?, ?, ?, 'customer')")
            ->execute(array($name, $email, $phone ?: null, password_hash($pass, PASSWORD_DEFAULT)));
        $st = db()->prepare('SELECT * FROM users WHERE id = ?');
        $st->execute(array(db()->lastInsertId()));
        login_user($st->fetch());
        flash('success', 'Welcome to ' . SITE_NAME . ', ' . $name . '!');
        redirect(cart_count() > 0 ? 'checkout.php' : 'account.php');
    }
}

$pageTitle = 'Create Account — ' . SITE_NAME;
$mediaTitle = 'Join the pack';
$mediaText = 'Save addresses, track orders and check out faster.';
include __DIR__ . '/includes/auth-top.php';
?>
<form method="post" class="auth-form">
  <?= csrf_field() ?>
  <div><h1>Create Account</h1><p class="muted">It takes less than a minute.</p></div>
  <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
  <div class="field"><label for="name">Full name</label><input id="name" name="name" required autocomplete="name" value="<?= e($name) ?>"></div>
  <div class="grid-2">
    <div class="field"><label for="email">Email address</label><input id="email" name="email" type="email" required autocomplete="email" value="<?= e($email) ?>"></div>
    <div class="field"><label for="phone">Mobile (optional)</label><input id="phone" name="phone" inputmode="tel" autocomplete="tel" value="<?= e($phone) ?>"></div>
  </div>
  <div class="grid-2">
    <div class="field"><label for="password">Password</label><input id="password" name="password" type="password" minlength="8" required autocomplete="new-password"></div>
    <div class="field"><label for="password2">Confirm password</label><input id="password2" name="password2" type="password" minlength="8" required autocomplete="new-password"></div>
  </div>
  <button class="btn btn-primary btn-block btn-lg" type="submit">Create Account</button>
  <p class="center muted">Already have an account? <a href="<?= e(url('login.php')) ?>"><strong>Log in</strong></a></p>
</form>
<?php include __DIR__ . '/includes/auth-bottom.php'; ?>

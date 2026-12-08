<?php
require_once __DIR__ . '/includes/bootstrap.php';

if ($u = current_user()) {
    redirect($u['role'] === 'admin' ? 'admin/' : 'account.php');
}

$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = strtolower(post('email'));
    $password = isset($_POST['password']) ? (string)$_POST['password'] : '';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $error = 'Enter your email and password.';
    } else {
        list($u, $error) = attempt_login($email, $password);
        if ($u) {
            login_user($u, !empty($_POST['remember']));
            $next = isset($_SESSION['after_login']) ? $_SESSION['after_login'] : '';
            unset($_SESSION['after_login']);
            if ($u['role'] === 'admin') {
                redirect($next && strpos($next, BASE_URL . '/admin') === 0 ? $next : 'admin/');
            }
            // only allow local paths inside the site (no open redirects)
            if ($next && strpos($next, BASE_URL . '/') === 0 && strpos($next, '//') === false && strpos($next, '/admin') === false) {
                redirect($next);
            }
            redirect('account.php');
        }
    }
}
$pageTitle = 'Log In — ' . SITE_NAME;
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?></title>
<link rel="icon" href="<?= e(url('assets/img/favicon.svg')) ?>" type="image/svg+xml">
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@500;600;700;800&family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body class="auth-page">
<header class="auth-header">
  <a class="logo" href="<?= e(url()) ?>"><?php include __DIR__ . '/includes/logo.php'; ?><span><?= e(setting('store_name', SITE_NAME)) ?></span></a>
  <a class="back-link" href="<?= e(url()) ?>">← Back to store</a>
</header>
<main class="auth-main">
  <div class="auth-card">
    <div class="auth-media">
      <img src="<?= e(url('assets/img/login-dog.jpg')) ?>" alt="Fluffy dog looking up happily">
      <div class="auth-media-note">
        <strong>Good to see you again</strong>
        <span>Reorder favourites, track deliveries and save your pup's wishlist.</span>
      </div>
    </div>
    <form method="post" class="auth-form" novalidate>
      <?= csrf_field() ?>
      <div>
        <h1>Welcome Back</h1>
        <p class="muted">Log in to your <?= e(setting('store_name', SITE_NAME)) ?> account.</p>
      </div>
      <?php foreach (flashes() as $fl): ?><div class="alert alert-<?= e($fl['type']) ?>"><?= e($fl['message']) ?></div><?php endforeach; ?>
      <?php if ($error): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
      <div class="field">
        <label for="email">Email address</label>
        <input id="email" name="email" type="email" autocomplete="email" required value="<?= e($email) ?>" autofocus>
      </div>
      <div class="field">
        <label for="password">Password</label>
        <div class="pw-wrap">
          <input id="password" name="password" type="password" autocomplete="current-password" required>
          <button type="button" class="pw-toggle" aria-label="Show password" data-toggle-password="password">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
          </button>
        </div>
      </div>
      <div class="auth-row">
        <label class="check"><input type="checkbox" name="remember" value="1" <?= !empty($_POST['remember']) ? 'checked' : '' ?>> Remember me</label>
        <a href="<?= e(url('forgot-password.php')) ?>">Forgot password?</a>
      </div>
      <button class="btn btn-primary btn-block btn-lg" type="submit">Log In</button>
      <div class="secure-note">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 018 0v4"/></svg>
        Secure sign-in · passwords are hashed
      </div>
      <hr>
      <p class="center muted">New to <?= e(setting('store_name', SITE_NAME)) ?>? <a href="<?= e(url('register.php')) ?>"><strong>Create an account</strong></a></p>
    </form>
  </div>
</main>
<script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>

<?php
/**
 * Paw Perfect one-time installer.
 * Open http://localhost/pawperfect/install.php, fill the form, done.
 * DELETE or rename this file after installing.
 */
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/schema.php';

$errors = array();
$done = false;
$already = false;
$checks = array(
    'PHP 5.6 or newer' => version_compare(PHP_VERSION, '5.6.0', '>='),
    'PDO MySQL extension (pdo_mysql)' => extension_loaded('pdo_mysql'),
    'uploads/ folder is writable' => is_writable(UPLOAD_DIR),
);

// Is it already installed?
try {
    $server = db(false);
    $has = $server->query("SHOW DATABASES LIKE " . $server->quote(DB_NAME))->fetch();
    if ($has) {
        $server->exec('USE `' . DB_NAME . '`');
        $t = $server->query("SHOW TABLES LIKE 'users'")->fetch();
        if ($t && $server->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn() > 0) {
            $already = true;
        }
    }
} catch (Exception $ex) {
    $errors[] = 'Cannot connect to MySQL/MariaDB on ' . DB_HOST . ' (ports ' . DB_PORTS . '). Is WampServer running (green icon)? Details: ' . $ex->getMessage();
}

if (!$already && !$errors && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = post('name');
    $email = strtolower(post('email'));
    $pass = isset($_POST['password']) ? (string)$_POST['password'] : '';
    $pass2 = isset($_POST['password2']) ? (string)$_POST['password2'] : '';
    $demo = !empty($_POST['demo']);

    if ($name === '') $errors[] = 'Enter the admin name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid admin email.';
    if (strlen($pass) < 8) $errors[] = 'Admin password must be at least 8 characters.';
    if ($pass !== $pass2) $errors[] = 'Passwords do not match.';
    foreach ($checks as $label => $ok) {
        if (!$ok) $errors[] = 'Requirement not met: ' . $label;
    }

    if (!$errors) {
        try {
            $server->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
            $server->exec('USE `' . DB_NAME . '`');
            foreach (pp_schema_sql() as $sql) {
                $server->exec($sql);
            }
            $server->beginTransaction();
            if (!$server->query('SELECT COUNT(*) FROM categories')->fetchColumn()) {
                pp_seed($server, $demo);
            }
            $server->prepare("INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, 'admin')")
                ->execute(array($name, $email, password_hash($pass, PASSWORD_DEFAULT)));
            $server->commit();
            $done = true;
        } catch (Exception $ex) {
            if ($server->inTransaction()) $server->rollBack();
            $errors[] = 'Install failed: ' . $ex->getMessage();
        }
    }
}
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Install — Paw Perfect</title>
<link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body class="auth-page">
<main class="install-wrap">
  <div class="card install-card">
    <a class="logo" href="<?= e(url()) ?>"><?php include __DIR__ . '/includes/logo.php'; ?><span>Paw Perfect</span></a>
    <h1>Store installer</h1>

    <?php if ($already): ?>
      <div class="alert alert-info">Paw Perfect is already installed. For safety, <strong>delete install.php</strong> from your pawperfect folder.</div>
      <p><a class="btn btn-primary" href="<?= e(url('login.php')) ?>">Go to login</a> <a class="btn btn-outline" href="<?= e(url()) ?>">View store</a></p>
    <?php elseif ($done): ?>
      <div class="alert alert-success">Installed! Database <strong><?= e(DB_NAME) ?></strong> is ready and your admin account was created.</div>
      <ol class="steps">
        <li>Delete <code>install.php</code> from the pawperfect folder.</li>
        <li>Log in with your admin email to open the admin panel.</li>
        <?php if (!empty($_POST['demo'])): ?><li>Demo customers use password <code>Demo@1234</code> (delete them any time in Admin → Customers).</li><?php endif; ?>
      </ol>
      <p><a class="btn btn-primary" href="<?= e(url('login.php')) ?>">Log in to Admin</a> <a class="btn btn-outline" href="<?= e(url()) ?>">View store</a></p>
    <?php else: ?>
      <p class="muted">Creates the <strong><?= e(DB_NAME) ?></strong> database, tables, the 8 shop categories with starter products, and your admin login.</p>
      <ul class="checks">
        <?php foreach ($checks as $label => $ok): ?>
          <li class="<?= $ok ? 'ok' : 'bad' ?>"><?= $ok ? '✓' : '✗' ?> <?= e($label) ?></li>
        <?php endforeach; ?>
        <li class="ok">PHP version: <?= e(PHP_VERSION) ?></li>
      </ul>
      <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
      <form method="post" class="form">
        <?= csrf_field() ?>
        <label for="name">Admin name</label>
        <input id="name" name="name" required value="<?= e(post('name')) ?>">
        <label for="email">Admin email</label>
        <input id="email" name="email" type="email" required value="<?= e(post('email')) ?>">
        <label for="password">Admin password (min 8 characters)</label>
        <input id="password" name="password" type="password" required minlength="8">
        <label for="password2">Confirm password</label>
        <input id="password2" name="password2" type="password" required minlength="8">
        <label class="check"><input type="checkbox" name="demo" value="1" checked> Add demo customers &amp; orders (so the dashboard has data)</label>
        <button class="btn btn-primary btn-block" type="submit">Install Paw Perfect</button>
      </form>
    <?php endif; ?>
  </div>
</main>
</body>
</html>

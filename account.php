<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
$user = current_user();

$pwErrors = array();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'password') {
    csrf_check();
    $st = db()->prepare('SELECT password_hash FROM users WHERE id = ?');
    $st->execute(array($user['id']));
    $hash = $st->fetchColumn();
    $cur = isset($_POST['current']) ? (string)$_POST['current'] : '';
    $new = isset($_POST['new']) ? (string)$_POST['new'] : '';
    if (!password_verify($cur, $hash)) $pwErrors[] = 'Current password is incorrect.';
    if (strlen($new) < 8) $pwErrors[] = 'New password must be at least 8 characters.';
    if (!$pwErrors) {
        db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute(array(password_hash($new, PASSWORD_DEFAULT), $user['id']));
        flash('success', 'Password changed.');
        redirect('account.php');
    }
}

$st = db()->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC, id DESC');
$st->execute(array($user['id']));
$orders = $st->fetchAll();

$open = null;
$openItems = array();
if (get('order') !== '') {
    $st = db()->prepare('SELECT * FROM orders WHERE order_no = ? AND user_id = ?');
    $st->execute(array(get('order'), $user['id']));
    $open = $st->fetch();
    if ($open) {
        $st = db()->prepare('SELECT * FROM order_items WHERE order_id = ?');
        $st->execute(array($open['id']));
        $openItems = $st->fetchAll();
    }
}

$pageTitle = 'My Account — ' . SITE_NAME;
include __DIR__ . '/includes/header.php';
?>
<section class="container section narrow">
  <div class="section-head">
    <div><h1 class="page-title">Hi, <?= e($user['name']) ?></h1><p class="muted"><?= e($user['email']) ?></p></div>
    <form method="post" action="<?= e(url('logout.php')) ?>"><?= csrf_field() ?><button class="btn btn-outline" type="submit">Log out</button></form>
  </div>

  <?php if ($open): ?>
    <div class="card order-detail">
      <div class="section-head"><h3>Order <?= e($open['order_no']) ?></h3><span class="pill pill-<?= e(strtolower($open['status'])) ?>"><?= e($open['status']) ?></span></div>
      <p class="muted">Placed <?= e(date('d M Y, g:i a', strtotime($open['created_at']))) ?> · <?= e($open['payment_method']) ?></p>
      <table class="table">
        <thead><tr><th>Item</th><th>Qty</th><th>Price</th></tr></thead>
        <tbody>
        <?php foreach ($openItems as $it): ?>
          <tr><td><?= e($it['product_name']) ?></td><td><?= (int)$it['qty'] ?></td><td><?= e(money($it['price'] * $it['qty'])) ?></td></tr>
        <?php endforeach; ?>
          <tr><td colspan="2">Delivery</td><td><?= $open['delivery'] > 0 ? e(money($open['delivery'])) : 'Free' ?></td></tr>
          <tr><td colspan="2"><strong>Total</strong></td><td><strong><?= e(money($open['total'])) ?></strong></td></tr>
        </tbody>
      </table>
      <p><strong>Delivering to:</strong> <?= e($open['customer_name']) ?>, <?= e($open['address']) ?>, <?= e($open['city']) ?> – <?= e($open['pincode']) ?> · <?= e($open['phone']) ?></p>
    </div>
  <?php endif; ?>

  <div class="card">
    <h3>My orders</h3>
    <?php if (!$orders): ?>
      <p class="muted">No orders yet. <a href="<?= e(url('shop.php')) ?>">Start shopping →</a></p>
    <?php else: ?>
      <table class="table">
        <thead><tr><th>Order</th><th>Date</th><th>Total</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($orders as $o): ?>
          <tr>
            <td><strong><?= e($o['order_no']) ?></strong></td>
            <td><?= e(date('d M Y', strtotime($o['created_at']))) ?></td>
            <td><?= e(money($o['total'])) ?></td>
            <td><span class="pill pill-<?= e(strtolower($o['status'])) ?>"><?= e($o['status']) ?></span></td>
            <td><a href="<?= e(url('account.php?order=' . urlencode($o['order_no']))) ?>">View</a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>

  <div class="card">
    <h3>Change password</h3>
    <?php foreach ($pwErrors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
    <form method="post" class="form grid-3">
      <?= csrf_field() ?><input type="hidden" name="action" value="password">
      <div><label for="current">Current password</label><input id="current" name="current" type="password" required autocomplete="current-password"></div>
      <div><label for="new">New password</label><input id="new" name="new" type="password" minlength="8" required autocomplete="new-password"></div>
      <div class="align-end"><button class="btn btn-primary" type="submit">Update password</button></div>
    </form>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>

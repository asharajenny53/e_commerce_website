<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$user = current_user();
list($items, $subtotal) = cart_details();
if (!$items) {
    flash('info', 'Your cart is empty.');
    redirect('cart.php');
}
$delivery = delivery_fee($subtotal);
$errors = array();
$f = array(
    'name' => $user['name'], 'phone' => (string)$user['phone'],
    'address' => '', 'city' => '', 'pincode' => '',
);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($f as $k => $v) {
        $f[$k] = post($k);
    }
    if ($f['name'] === '') $errors[] = 'Enter your full name.';
    if (!preg_match('/^[0-9+\- ]{10,15}$/', $f['phone'])) $errors[] = 'Enter a valid 10-digit mobile number.';
    if (strlen($f['address']) < 8) $errors[] = 'Enter your full delivery address.';
    if ($f['city'] === '') $errors[] = 'Enter your city.';
    if (!preg_match('/^[0-9]{6}$/', $f['pincode'])) $errors[] = 'Enter a valid 6-digit PIN code.';

    if (!$errors) {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            $dec = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?');
            foreach ($items as $it) {
                $dec->execute(array($it['qty'], $it['id'], $it['qty']));
                if ($dec->rowCount() !== 1) {
                    throw new RuntimeException('Sorry, "' . $it['name'] . '" just went out of stock. Please update your cart.');
                }
            }
            $orderNo = 'PP-' . date('ymd') . strtoupper(substr(random_token(3), 0, 5));
            $pdo->prepare('INSERT INTO orders (order_no, user_id, customer_name, phone, address, city, pincode, delivery, total, payment_method, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute(array($orderNo, $user['id'], $f['name'], $f['phone'], $f['address'], $f['city'], $f['pincode'],
                    $delivery, $subtotal + $delivery, 'Cash on Delivery', 'Pending'));
            $orderId = (int)$pdo->lastInsertId();
            $ins = $pdo->prepare('INSERT INTO order_items (order_id, product_id, product_name, price, qty) VALUES (?, ?, ?, ?, ?)');
            foreach ($items as $it) {
                $ins->execute(array($orderId, $it['id'], $it['name'], $it['price'], $it['qty']));
            }
            if ($f['phone'] !== (string)$user['phone']) {
                $pdo->prepare('UPDATE users SET phone = ? WHERE id = ?')->execute(array($f['phone'], $user['id']));
            }
            $pdo->commit();
            $_SESSION['cart'] = array();
            flash('success', 'Thank you! Your order ' . $orderNo . ' has been placed.');
            redirect('account.php?order=' . urlencode($orderNo));
        } catch (Exception $ex) {
            $pdo->rollBack();
            $errors[] = ($ex instanceof RuntimeException) ? $ex->getMessage() : 'Could not place your order. Please try again.';
        }
    }
}

$pageTitle = 'Checkout — ' . SITE_NAME;
include __DIR__ . '/includes/header.php';
?>
<section class="container section narrow">
  <h1 class="page-title">Checkout</h1>
  <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
  <div class="cart-layout">
    <form method="post" class="card form">
      <?= csrf_field() ?>
      <h3>Delivery details</h3>
      <div class="grid-2">
        <div><label for="name">Full name</label><input id="name" name="name" required value="<?= e($f['name']) ?>"></div>
        <div><label for="phone">Mobile number</label><input id="phone" name="phone" required inputmode="tel" value="<?= e($f['phone']) ?>"></div>
      </div>
      <label for="address">Address (house no., street, area)</label>
      <input id="address" name="address" required value="<?= e($f['address']) ?>">
      <div class="grid-2">
        <div><label for="city">City</label><input id="city" name="city" required value="<?= e($f['city']) ?>"></div>
        <div><label for="pincode">PIN code</label><input id="pincode" name="pincode" required inputmode="numeric" maxlength="6" value="<?= e($f['pincode']) ?>"></div>
      </div>
      <h3>Payment</h3>
      <label class="radio-card"><input type="radio" name="payment" value="cod" checked> <span><strong>Cash on Delivery</strong><small>Pay in cash or UPI when your order arrives.</small></span></label>
      <button class="btn btn-primary btn-block btn-lg" type="submit">Place Order · <?= e(money($subtotal + $delivery)) ?></button>
    </form>
    <aside class="card summary">
      <h3>Your order</h3>
      <?php foreach ($items as $it): ?>
        <div class="sum-item"><img src="<?= e(product_img($it['image'])) ?>" alt=""><span><?= e($it['name']) ?> × <?= (int)$it['qty'] ?></span><strong><?= e(money($it['line'])) ?></strong></div>
      <?php endforeach; ?>
      <div class="sum-row"><span>Subtotal</span><strong><?= e(money($subtotal)) ?></strong></div>
      <div class="sum-row"><span>Delivery</span><span><?= $delivery > 0 ? e(money($delivery)) : 'Free' ?></span></div>
      <div class="sum-row total"><span>Total</span><strong><?= e(money($subtotal + $delivery)) ?></strong></div>
    </aside>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>

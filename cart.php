<?php
require_once __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = post('action');
    $id = (int)post('id');
    $cart = cart();

    if ($action === 'add' && $id > 0) {
        $st = db()->prepare("SELECT id, name, stock FROM products WHERE id = ? AND status = 'active'");
        $st->execute(array($id));
        $prod = $st->fetch();
        if ($prod && (int)$prod['stock'] > 0) {
            $qty = max(1, (int)post('qty', 1));
            $newQty = min((int)$prod['stock'], (isset($cart[$id]) ? $cart[$id] : 0) + $qty);
            $cart[$id] = $newQty;
            flash('success', $prod['name'] . ' added to your cart.');
        } else {
            flash('error', 'Sorry, that product is out of stock.');
        }
    } elseif ($action === 'update' && isset($_POST['qty']) && is_array($_POST['qty'])) {
        foreach ($_POST['qty'] as $pid => $q) {
            $pid = (int)$pid;
            $q = (int)$q;
            if ($q <= 0) {
                unset($cart[$pid]);
            } elseif (isset($cart[$pid])) {
                $cart[$pid] = min($q, 99);
            }
        }
        flash('success', 'Cart updated.');
    } elseif ($action === 'remove') {
        unset($cart[$id]);
        flash('success', 'Item removed.');
    }
    $_SESSION['cart'] = $cart;

    // go back to the page the customer was on (same site only)
    $back = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '';
    $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '';
    if ($action === 'add' && $back && parse_url($back, PHP_URL_HOST) === parse_url('http://' . $host, PHP_URL_HOST)) {
        header('Location: ' . $back);
        exit;
    }
    redirect('cart.php');
}

list($items, $total) = cart_details();
$delivery = delivery_fee($total);
$freeAbove = (float)setting('free_delivery_above', 0);
$pageTitle = 'Your Cart — ' . SITE_NAME;
include __DIR__ . '/includes/header.php';
?>
<section class="container section narrow">
  <h1 class="page-title">Your Cart</h1>
  <?php if (!$items): ?>
    <div class="empty">
      <h3>Your cart is empty</h3>
      <p class="muted">Let's find something your dog will love.</p>
      <a class="btn btn-primary" href="<?= e(url('shop.php')) ?>">Start shopping</a>
    </div>
  <?php else: ?>
    <div class="cart-layout">
      <form method="post" class="card cart-list">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update">
        <?php foreach ($items as $it): ?>
          <div class="cart-row">
            <img src="<?= e(product_img($it['image'])) ?>" alt="">
            <div class="cart-name"><strong><?= e($it['name']) ?></strong><span class="muted"><?= e(money($it['price'])) ?> each</span></div>
            <label class="sr-only" for="q<?= (int)$it['id'] ?>">Quantity</label>
            <input id="q<?= (int)$it['id'] ?>" class="qty" type="number" name="qty[<?= (int)$it['id'] ?>]" value="<?= (int)$it['qty'] ?>" min="0" max="<?= (int)$it['stock'] ?>">
            <strong class="cart-line"><?= e(money($it['line'])) ?></strong>
            <button class="link-btn" type="submit" name="qty[<?= (int)$it['id'] ?>]" value="0" aria-label="Remove <?= e($it['name']) ?>">Remove</button>
          </div>
        <?php endforeach; ?>
        <div class="cart-actions"><button class="btn btn-outline" type="submit">Update cart</button></div>
      </form>
      <aside class="card summary">
        <h3>Order summary</h3>
        <div class="sum-row"><span>Subtotal</span><strong><?= e(money($total)) ?></strong></div>
        <div class="sum-row"><span>Delivery</span><span><?= $delivery > 0 ? e(money($delivery)) : 'Free' ?></span></div>
        <?php if ($delivery > 0 && $freeAbove > 0): ?><p class="hint">Add <?= e(money($freeAbove - $total)) ?> more for free delivery.</p><?php endif; ?>
        <div class="sum-row total"><span>Total</span><strong><?= e(money($total + $delivery)) ?></strong></div>
        <a class="btn btn-primary btn-block" href="<?= e(url('checkout.php')) ?>">Proceed to Checkout</a>
        <a class="btn btn-ghost btn-block" href="<?= e(url('shop.php')) ?>">Continue shopping</a>
      </aside>
    </div>
  <?php endif; ?>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>

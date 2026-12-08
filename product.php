<?php
require_once __DIR__ . '/includes/bootstrap.php';

$st = db()->prepare("SELECT p.*, c.name AS category_name, c.slug AS category_slug FROM products p
    LEFT JOIN categories c ON c.id = p.category_id WHERE p.slug = ? AND p.status = 'active' LIMIT 1");
$st->execute(array(get('slug')));
$p = $st->fetch();
if (!$p) {
    http_response_code(404);
    $pageTitle = 'Product not found';
    include __DIR__ . '/includes/header.php';
    echo '<section class="container section"><div class="empty"><h3>Product not found</h3><a class="btn btn-primary" href="' . e(url('shop.php')) . '">Back to shop</a></div></section>';
    include __DIR__ . '/includes/footer.php';
    exit;
}

$st = db()->prepare("SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id = p.category_id
    WHERE p.status = 'active' AND p.category_id = ? AND p.id <> ? ORDER BY p.is_featured DESC LIMIT 4");
$st->execute(array($p['category_id'], $p['id']));
$related = $st->fetchAll();

$pageTitle = $p['name'] . ' — ' . SITE_NAME;
$activeNav = 'shop';
include __DIR__ . '/includes/header.php';
?>
<section class="container section">
  <nav class="crumbs"><a href="<?= e(url()) ?>">Home</a> / <a href="<?= e(url('shop.php?cat=' . urlencode($p['category_slug']))) ?>"><?= e($p['category_name']) ?></a> / <span><?= e($p['name']) ?></span></nav>
  <div class="pdp">
    <div class="pdp-img"><img src="<?= e(product_img($p['image'])) ?>" alt="<?= e($p['name']) ?>"></div>
    <div class="pdp-info">
      <span class="product-cat"><?= e($p['category_name']) ?></span>
      <h1><?= e($p['name']) ?></h1>
      <div class="price big"><?= e(money($p['price'])) ?></div>
      <p><?= nl2br(e($p['description'])) ?></p>
      <?php if ((int)$p['stock'] > 0): ?>
        <p class="stock ok">In stock<?= (int)$p['stock'] <= 10 ? ' — only ' . (int)$p['stock'] . ' left' : '' ?></p>
        <form method="post" action="<?= e(url('cart.php')) ?>" class="pdp-buy">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="add">
          <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
          <label for="qty" class="sr-only">Quantity</label>
          <input id="qty" type="number" name="qty" value="1" min="1" max="<?= (int)$p['stock'] ?>" class="qty">
          <button class="btn btn-gold btn-lg" type="submit">Add to Cart</button>
        </form>
      <?php else: ?>
        <p class="stock bad">Out of stock</p>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php if ($related): ?>
<section class="container section">
  <div class="section-head"><h2>You may also like</h2></div>
  <div class="product-grid">
    <?php foreach ($related as $p) include __DIR__ . '/includes/product-card.php'; ?>
  </div>
</section>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>

<?php
require_once __DIR__ . '/includes/bootstrap.php';

$categories = db()->query('SELECT * FROM categories ORDER BY sort_order, name')->fetchAll();
$featured = db()->query("SELECT p.*, c.name AS category_name FROM products p
    LEFT JOIN categories c ON c.id = p.category_id
    WHERE p.status = 'active' ORDER BY p.is_featured DESC, p.created_at DESC, p.id LIMIT 8")->fetchAll();

$pageTitle = setting('store_name', SITE_NAME) . ' — Everything Your Dog Loves';
$activeNav = 'home';
include __DIR__ . '/includes/header.php';
?>
<section class="container">
  <div class="hero">
    <div class="hero-text">
      <span class="eyebrow">NEW SEASON ESSENTIALS</span>
      <h1><?= e(setting('hero_title', 'Everything Your Dog Loves')) ?></h1>
      <p><?= e(setting('hero_text')) ?></p>
      <div class="hero-actions">
        <a class="btn btn-primary btn-lg" href="<?= e(url('shop.php')) ?>">Shop Now
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>
        <a class="btn btn-outline btn-lg" href="#categories">Browse Categories</a>
      </div>
    </div>
    <div class="hero-media">
      <div class="hero-blob"></div>
      <img src="<?= e(url('assets/img/hero.jpg')) ?>" alt="Happy beagle enjoying a chew">
      <div class="hero-chip">
        <span class="chip-icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.8 4.6a5.5 5.5 0 00-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 00-7.8 7.8L12 21l8.8-8.6a5.5 5.5 0 000-7.8z"/></svg></span>
        <span><strong>Vet-approved picks</strong><small>Curated for every life stage</small></span>
      </div>
    </div>
  </div>
</section>

<section class="container section" id="categories">
  <div class="section-head">
    <h2>Shop by Category</h2>
    <a href="<?= e(url('shop.php')) ?>">View all products →</a>
  </div>
  <div class="cat-grid">
    <a class="cat-card" href="<?= e(url('shop.php')) ?>">
      <img src="<?= e(url('uploads/cat-all.jpg')) ?>" alt="Shop All">
      <span>Shop All</span>
    </a>
    <?php foreach ($categories as $c): ?>
      <a class="cat-card" href="<?= e(url('shop.php?cat=' . urlencode($c['slug']))) ?>">
        <img src="<?= e(product_img($c['image'])) ?>" alt="<?= e($c['name']) ?>" loading="lazy">
        <span><?= e($c['name']) ?></span>
      </a>
    <?php endforeach; ?>
  </div>
</section>

<section class="container section">
  <div class="section-head">
    <div>
      <h2>Best Sellers</h2>
      <p class="muted">Favourites our pack keeps coming back for</p>
    </div>
    <a href="<?= e(url('shop.php')) ?>">Shop all →</a>
  </div>
  <div class="product-grid">
    <?php foreach ($featured as $p) include __DIR__ . '/includes/product-card.php'; ?>
  </div>
</section>

<section class="container section">
  <div class="perks">
    <div><strong>Carefully chosen</strong><span>Every product is checked by our team before it's listed.</span></div>
    <div><strong>Cash on Delivery</strong><span>Pay when your order arrives at your door.</span></div>
    <div><strong>Real help</strong><span>Questions? Call or email us — real people reply.</span></div>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>

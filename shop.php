<?php
require_once __DIR__ . '/includes/bootstrap.php';

$categories = db()->query('SELECT * FROM categories ORDER BY sort_order, name')->fetchAll();
$catSlug = get('cat');
$q = get('q');
$sort = get('sort', 'featured');
$page = max(1, (int)get('page', 1));
$perPage = 12;

$where = array("p.status = 'active'");
$params = array();
$current = null;
if ($catSlug !== '') {
    foreach ($categories as $c) {
        if ($c['slug'] === $catSlug) $current = $c;
    }
    $where[] = 'c.slug = ?';
    $params[] = $catSlug;
}
if ($q !== '') {
    $where[] = '(p.name LIKE ? OR p.description LIKE ? OR c.name LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like);
}
$orders = array(
    'featured' => 'p.is_featured DESC, p.id DESC',
    'new' => 'p.created_at DESC, p.id DESC',
    'price_asc' => 'p.price ASC',
    'price_desc' => 'p.price DESC',
);
$orderBy = isset($orders[$sort]) ? $orders[$sort] : $orders['featured'];
$whereSql = implode(' AND ', $where);

$st = db()->prepare("SELECT COUNT(*) FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE $whereSql");
$st->execute($params);
$total = (int)$st->fetchColumn();
$pages = max(1, (int)ceil($total / $perPage));
$page = min($page, $pages);
$offset = ($page - 1) * $perPage;

$st = db()->prepare("SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id = p.category_id
    WHERE $whereSql ORDER BY $orderBy LIMIT $perPage OFFSET $offset");
$st->execute($params);
$products = $st->fetchAll();

$heading = $current ? $current['name'] : ($q !== '' ? 'Results for “' . $q . '”' : ($sort === 'new' ? 'New Arrivals' : 'Shop All'));
$pageTitle = $heading . ' — ' . SITE_NAME;
$activeNav = $sort === 'new' && !$current ? 'new' : 'shop';

function shop_link($changes)
{
    $params = array_merge($_GET, $changes);
    foreach ($params as $k => $v) {
        if ($v === '' || $v === null) unset($params[$k]);
    }
    return url('shop.php' . ($params ? '?' . http_build_query($params) : ''));
}

include __DIR__ . '/includes/header.php';
?>
<section class="container section">
  <div class="section-head">
    <div>
      <h1 class="page-title"><?= e($heading) ?></h1>
      <p class="muted"><?= $total ?> product<?= $total === 1 ? '' : 's' ?></p>
    </div>
    <form method="get" class="sort-form">
      <?php if ($catSlug !== ''): ?><input type="hidden" name="cat" value="<?= e($catSlug) ?>"><?php endif; ?>
      <?php if ($q !== ''): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>
      <label for="sort">Sort by</label>
      <select id="sort" name="sort" onchange="this.form.submit()">
        <option value="featured" <?= $sort === 'featured' ? 'selected' : '' ?>>Featured</option>
        <option value="new" <?= $sort === 'new' ? 'selected' : '' ?>>Newest</option>
        <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: low to high</option>
        <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: high to low</option>
      </select>
    </form>
  </div>

  <div class="chips">
    <a class="chip <?= $catSlug === '' ? 'active' : '' ?>" href="<?= e(shop_link(array('cat' => '', 'page' => ''))) ?>">Shop All</a>
    <?php foreach ($categories as $c): ?>
      <a class="chip <?= $catSlug === $c['slug'] ? 'active' : '' ?>" href="<?= e(shop_link(array('cat' => $c['slug'], 'page' => ''))) ?>"><?= e($c['name']) ?></a>
    <?php endforeach; ?>
  </div>

  <?php if (!$products): ?>
    <div class="empty">
      <h3>No products found</h3>
      <p class="muted">Try another category or search term.</p>
      <a class="btn btn-primary" href="<?= e(url('shop.php')) ?>">See all products</a>
    </div>
  <?php else: ?>
    <div class="product-grid">
      <?php foreach ($products as $p) include __DIR__ . '/includes/product-card.php'; ?>
    </div>
    <?php if ($pages > 1): ?>
      <nav class="pagination" aria-label="Pages">
        <?php for ($i = 1; $i <= $pages; $i++): ?>
          <a class="<?= $i === $page ? 'active' : '' ?>" href="<?= e(shop_link(array('page' => $i))) ?>"><?= $i ?></a>
        <?php endfor; ?>
      </nav>
    <?php endif; ?>
  <?php endif; ?>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>

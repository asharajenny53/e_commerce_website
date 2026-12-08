<?php
require_once __DIR__ . '/includes/bootstrap.php';
$pageTitle = 'About — ' . SITE_NAME;
$activeNav = 'about';
include __DIR__ . '/includes/header.php';
?>
<section class="container section narrow">
  <div class="card prose">
    <h1 class="page-title">About <?= e(setting('store_name', SITE_NAME)) ?></h1>
    <p>We're a small team of dog lovers who got tired of guessing which products were actually good. Every food, toy, bed and accessory in our store is picked because we'd happily use it for our own dogs.</p>
    <p>From healthy treats and tough chew toys to cosy beds, grooming essentials and travel gear — everything your dog loves, in one place.</p>
    <a class="btn btn-primary" href="<?= e(url('shop.php')) ?>">Shop Now</a>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>

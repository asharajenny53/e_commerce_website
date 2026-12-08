<?php
require_once __DIR__ . '/includes/bootstrap.php';
$pageTitle = 'Contact — ' . SITE_NAME;
$activeNav = 'contact';
include __DIR__ . '/includes/header.php';
?>
<section class="container section narrow">
  <div class="card prose">
    <h1 class="page-title">Contact us</h1>
    <p>Questions about an order or a product? We're happy to help.</p>
    <p><strong>Email:</strong> <a href="mailto:<?= e(setting('support_email')) ?>"><?= e(setting('support_email')) ?></a><br>
       <strong>Phone / WhatsApp:</strong> <?= e(setting('support_phone')) ?></p>
    <p class="muted">Mon–Sat, 10 am – 7 pm</p>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>

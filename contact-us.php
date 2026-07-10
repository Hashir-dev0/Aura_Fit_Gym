<?php
declare(strict_types=1);
$pageTitle = 'Contact Us — AuraFit';
require_once __DIR__ . '/includes/header.php';
$flash = getFlash();
?>
<?php if ($flash): ?>
<div class="flash flash--<?= escape($flash['type']) ?>" id="flash"><?= escape($flash['message']) ?></div>
<?php endif; ?>
<div class="page-hero page-hero--short">
  <div class="container">
    <span class="section__eyebrow">Reach Out</span>
    <h1 class="page-hero__title">CONTACT <span class="text-accent">US</span></h1>
    <p class="page-hero__desc">Membership questions, AI plan support, or trainer bookings — we're here to help.</p>
  </div>
</div>
<?php require __DIR__ . '/includes/sections/contact.php'; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>

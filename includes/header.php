<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/icons.php';
if (!isset($user)) {
    $user = currentUser();
}
$base = '';
$currentPage = basename($_SERVER['PHP_SELF'] ?? 'index.php');
$showSignupModal = !$user && empty($authPage) && empty($dashboardPage);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= escape($pageTitle ?? 'AuraFit — Unleash Your Potential') ?></title>
  <link rel="icon" type="image/png" href="<?= $base ?>assets/images/favicon.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= $base ?>assets/css/styles.css">
  <?php if (!empty($authPage)): ?>
  <link rel="stylesheet" href="<?= $base ?>assets/css/auth.css">
  <?php endif; ?>
  <?php if (isLoggedIn()): ?>
  <meta name="csrf-token" content="<?= escape(csrfToken()) ?>">
  <?php endif; ?>
</head>
<body<?= !empty($authPage) ? ' class="auth-body"' : '' ?><?= $showSignupModal ? ' data-signup-modal="1"' : '' ?>>
  <?php if ($showSignupModal): ?>
  <?php require __DIR__ . '/signup-modal.php'; ?>
  <?php endif; ?>
  <header class="header" id="header">
    <div class="container header__inner">
      <a href="<?= $base ?>index.php" class="logo">
        <span class="logo__icon"><?= icon('logo', 28) ?></span>
        <span class="logo__text"><span class="logo__aura">AURA</span><span class="logo__fit">FIT</span></span>
      </a>
      <nav class="nav" id="nav">
        <ul class="nav__list">
          <li><a href="<?= $base ?>index.php" class="nav__link<?= $currentPage === 'index.php' ? ' active' : '' ?>"><?= icon('home', 16, 'nav__icon') ?> Home</a></li>
          <li><a href="<?= $base ?>programs.php" class="nav__link<?= $currentPage === 'programs.php' ? ' active' : '' ?>"><?= icon('programs', 16, 'nav__icon') ?> Programs</a></li>
          <li><a href="<?= $base ?>experience.php" class="nav__link<?= $currentPage === 'experience.php' ? ' active' : '' ?>"><?= icon('experience', 16, 'nav__icon') ?> Experience</a></li>
          <li><a href="<?= $base ?>about.php" class="nav__link<?= $currentPage === 'about.php' ? ' active' : '' ?>"><?= icon('about', 16, 'nav__icon') ?> About</a></li>
          <li><a href="<?= $base ?>contact-us.php" class="nav__link<?= $currentPage === 'contact-us.php' ? ' active' : '' ?>"><?= icon('contact', 16, 'nav__icon') ?> Contact Us</a></li>
        </ul>
      </nav>
      <div class="header__actions">
        <?php if ($user): ?>
          <span class="header__user">Hi, <?= escape(explode(' ', $user['full_name'])[0]) ?></span>
          <a href="<?= $base ?>dashboard.php" class="btn btn--ghost btn--sm"><?= icon('overview', 14) ?> Dashboard</a>
          <a href="<?= $base ?>logout.php" class="btn btn--primary btn--sm">Logout</a>
        <?php else: ?>
          <a href="<?= $base ?>login.php" class="btn btn--ghost btn--sm header__login">Login</a>
          <a href="<?= $base ?>register.php" class="btn btn--primary btn--sm">Join Now</a>
        <?php endif; ?>
        <button class="hamburger" id="hamburger" aria-label="Toggle menu" type="button">
          <span></span><span></span><span></span>
        </button>
      </div>
    </div>
  </header>

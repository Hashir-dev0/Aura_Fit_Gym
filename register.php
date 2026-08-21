<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/icons.php';
requireGuest();
require_once __DIR__ . '/includes/media.php';

$pageTitle = 'Register — AuraFit';
$authPage = true;
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= escape($pageTitle) ?></title>
    <link rel="icon" type="image/png" href="assets/images/favicon.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/styles.css">
  <link rel="stylesheet" href="assets/css/auth.css">
</head>
<body class="auth-body">
  <div class="auth-bg">
    <img src="<?= escape(gymImage('auth-register', 1920)) ?>" alt="">
    <div class="auth-bg__overlay"></div>
  </div>

  <a href="index.php" class="auth-logo">
    <span class="logo__icon"><?= icon('logo', 26) ?></span>
    <span class="logo__text"><span class="logo__aura">AURA</span><span class="logo__fit">FIT</span></span>
  </a>

  <div class="auth-card auth-card--wide">
    <div class="auth-card__glow"></div>
    <h1 class="auth-card__title">JOIN <span class="text-accent">AURAFIT</span></h1>
    <p class="auth-card__subtitle">Start your transformation — elite training awaits</p>

    <?php if ($flash): ?>
    <div class="alert alert--<?= escape($flash['type']) ?>"><?= escape($flash['message']) ?></div>
    <?php endif; ?>

    <form class="auth-form" action="auth/register.php" method="POST" novalidate>
      <div class="form-grid">
        <div class="form-group">
          <label for="full_name">Full Name</label>
          <input type="text" id="full_name" name="full_name" placeholder="John Doe" required autocomplete="name">
        </div>
        <div class="form-group">
          <label for="phone">Phone</label>
          <input type="tel" id="phone" name="phone" placeholder="+1 555 000 0000" autocomplete="tel">
        </div>
      </div>
      <div class="form-group">
        <label for="email">Email Address</label>
        <input type="email" id="email" name="email" placeholder="you@example.com" required autocomplete="email">
      </div>
      <div class="form-grid">
        <div class="form-group">
          <label for="password">Password</label>
          <input type="password" id="password" name="password" placeholder="Min. 8 characters" required minlength="8" autocomplete="new-password">
        </div>
        <div class="form-group">
          <label for="confirm_password">Confirm Password</label>
          <input type="password" id="confirm_password" name="confirm_password" placeholder="Repeat password" required minlength="8" autocomplete="new-password">
        </div>
      </div>
      <label class="checkbox checkbox--block">
        <input type="checkbox" name="terms" required>
        <span>I agree to the Terms of Service and Privacy Policy</span>
      </label>
      <button type="submit" class="btn btn--primary btn--block btn--lg">Create Account</button>
      <?= csrfField() ?>
    </form>

    <p class="auth-footer-text">
      Already a member? <a href="login.php" class="auth-link">Sign in</a>
    </p>
  </div>

  <script src="assets/js/script.js"></script>
</body>
</html>

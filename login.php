<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/icons.php';
requireGuest();

$pageTitle = 'Login — AuraFit';
$authPage = true;
require_once __DIR__ . '/includes/media.php';
$flash = getFlash();
$error = $_GET['error'] ?? '';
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
    <img src="<?= escape(gymImage('auth-login', 1920)) ?>" alt="">
    <div class="auth-bg__overlay"></div>
  </div>

  <a href="index.php" class="auth-logo">
    <span class="logo__icon"><?= icon('logo', 26) ?></span>
    <span class="logo__text"><span class="logo__aura">AURA</span><span class="logo__fit">FIT</span></span>
  </a>

  <div class="auth-card">
    <div class="auth-card__glow"></div>
    <h1 class="auth-card__title">WELCOME <span class="text-accent">BACK</span></h1>
    <p class="auth-card__subtitle">Sign in to access your AuraFit member dashboard</p>

    <?php if ($flash): ?>
    <div class="alert alert--<?= escape($flash['type']) ?>"><?= escape($flash['message']) ?></div>
    <?php endif; ?>
    <?php if ($error === 'invalid'): ?>
    <div class="alert alert--error">Invalid email or password. Please try again.</div>
    <?php endif; ?>

    <form class="auth-form" action="auth/login.php" method="POST" novalidate>
      <div class="form-group">
        <label for="email">Email Address</label>
        <input type="email" id="email" name="email" placeholder="you@example.com" required autocomplete="email">
      </div>
      <div class="form-group">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" placeholder="••••••••" required autocomplete="current-password">
      </div>
      <div class="form-row form-row--between">
        <label class="checkbox">
          <input type="checkbox" name="remember">
          <span>Remember me</span>
        </label>
        <a href="#" class="auth-link">Forgot password?</a>
      </div>
      <button type="submit" class="btn btn--primary btn--block btn--lg">Sign In</button>
      <?= csrfField() ?>
    </form>

    <p class="auth-footer-text">
      Don't have an account? <a href="register.php" class="auth-link">Create one</a>
    </p>
  </div>

  <script src="assets/js/script.js"></script>
</body>
</html>

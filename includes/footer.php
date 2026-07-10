  <footer class="footer">
    <div class="container footer__grid">
      <div class="footer__brand">
        <a href="index.php" class="logo">
          <span class="logo__icon"><?= icon('logo', 24) ?></span>
          <span class="logo__text"><span class="logo__aura">AURA</span><span class="logo__fit">FIT</span></span>
        </a>
        <p>Elite fitness for those who demand excellence. Unleash your potential today.</p>
      </div>
      <div class="footer__links">
        <h4>Quick Links</h4>
        <ul>
          <li><a href="index.php"><?= icon('home', 14, 'footer__link-icon') ?> Home</a></li>
          <li><a href="programs.php"><?= icon('programs', 14, 'footer__link-icon') ?> Programs</a></li>
          <li><a href="experience.php"><?= icon('experience', 14, 'footer__link-icon') ?> Experience</a></li>
          <li><a href="about.php"><?= icon('about', 14, 'footer__link-icon') ?> About</a></li>
          <li><a href="contact-us.php"><?= icon('contact', 14, 'footer__link-icon') ?> Contact</a></li>
        </ul>
      </div>
      <div class="footer__links">
        <h4>Account</h4>
        <ul>
          <li><a href="login.php">Login</a></li>
          <li><a href="register.php">Register</a></li>
          <li><a href="dashboard.php">Dashboard</a></li>
        </ul>
      </div>
      <div class="footer__contact">
        <h4>Contact</h4>
        <p><?= icon('mail', 14, 'footer__link-icon') ?> hello@aurafit.com</p>
        <p><?= icon('phone', 14, 'footer__link-icon') ?> +1 (555) 123-4567</p>
        <p><?= icon('map-pin', 14, 'footer__link-icon') ?> 123 Fitness Ave, New York</p>
      </div>
    </div>
    <div class="footer__bottom">
      <div class="container">
        <p>&copy; <?= date('Y') ?> AuraFit. All rights reserved.</p>
      </div>
    </div>
  </footer>
  <script src="<?= $base ?? '' ?>assets/js/script.js" defer></script>
  <?php if (!empty($dashboardPage)): ?>
  <script src="assets/js/dashboard.js"></script>
  <script src="assets/js/arena.js"></script>
  <script src="assets/js/recovery.js"></script>
  <?php endif; ?>
</body>
</html>

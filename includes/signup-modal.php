<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/quotes.php';
$signupQuote = randomGymQuote();
?>
<div class="signup-modal" id="signupModal" role="dialog" aria-modal="true" aria-labelledby="signupModalTitle" aria-hidden="true">
  <div class="signup-modal__backdrop" data-signup-dismiss></div>
  <div class="signup-modal__panel">
    <button type="button" class="signup-modal__close" data-signup-dismiss aria-label="Close">&times;</button>
    <span class="signup-modal__eyebrow">Join the Aura</span>
    <blockquote class="signup-modal__quote">
      <p>&ldquo;<?= escape($signupQuote['text']) ?>&rdquo;</p>
      <footer>— <?= escape($signupQuote['author']) ?></footer>
    </blockquote>
    <h2 class="signup-modal__title" id="signupModalTitle">Start Your AuraFit Journey</h2>
    <p class="signup-modal__desc">Create a free account to unlock AI workout plans, meal guidance, progress tracking, and the member leaderboard.</p>
    <div class="signup-modal__actions">
      <a href="register.php" class="btn btn--primary signup-modal__cta">Sign Up Free</a>
      <button type="button" class="btn btn--outline" data-signup-dismiss>Maybe Later</button>
    </div>
    <p class="signup-modal__login">Already a member? <a href="login.php">Sign in</a></p>
  </div>
</div>

<?php
declare(strict_types=1);
require_once __DIR__ . '/../media.php';
?>
<section class="section programs" id="programs">
  <div class="container">
    <div class="section__header reveal">
      <span class="section__eyebrow">What We Offer</span>
      <h2 class="section__title">OUR PROGRAMS</h2>
      <p class="section__desc">Choose from our expertly designed programs tailored to every fitness level and goal.</p>
    </div>
    <div class="programs__grid">
      <?php
      $programs = [
        ['Personal Training', 'One-on-one sessions with certified coaches for maximum results.', 'program-personal'],
        ['Strength Training', 'Build muscle and power with progressive overload programs.', 'program-strength'],
        ['HIIT Classes', 'High-intensity intervals to burn fat and boost endurance fast.', 'program-hiit'],
        ['Fitness Training', 'Full-body conditioning for overall health and athletic performance.', 'program-fitness'],
      ];
      foreach ($programs as [$title, $desc, $imgKey]):
      ?>
      <article class="program-card">
        <div class="program-card__bg">
          <img src="<?= escape(gymImage($imgKey, 600)) ?>" alt="<?= escape($title) ?>" loading="lazy">
        </div>
        <div class="program-card__content">
          <h3><?= escape($title) ?></h3>
          <p><?= escape($desc) ?></p>
          <a href="contact-us.php" class="program-card__btn" aria-label="Learn more about <?= escape($title) ?>">
            <?= icon('arrow-right', 20) ?>
          </a>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

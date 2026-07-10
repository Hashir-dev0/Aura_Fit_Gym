<?php
declare(strict_types=1);
require_once __DIR__ . '/../media.php';
?>
<section class="section shape" id="about">
  <div class="shape__grid">
    <div class="shape__image reveal">
      <img src="<?= escape(gymImage('about-athlete', 800)) ?>" alt="Athlete training at AuraFit" loading="lazy">
    </div>
    <div class="shape__content reveal">
      <span class="section__eyebrow">Our Story</span>
      <h2 class="section__title section__title--left">GIVE SHAPE TO <span class="text-accent">YOUR BODY</span></h2>
      <p>At AuraFit, we believe fitness is a lifestyle. Our state-of-the-art facility, cutting-edge equipment, and passionate trainers create the perfect environment for you to sculpt the physique you've always dreamed of.</p>
      <ul class="about-features">
        <li><?= icon('check', 16) ?> 15,000 sq ft training floor</li>
        <li><?= icon('check', 16) ?> AI-powered member dashboards</li>
        <li><?= icon('check', 16) ?> Recovery lounge &amp; nutrition bar</li>
        <li><?= icon('check', 16) ?> Open 7 days — early AM to late PM</li>
      </ul>
      <a href="programs.php" class="btn btn--primary">View Programs</a>
    </div>
  </div>
</section>

<section class="section trainers" id="trainers">
  <div class="trainers__grid">
    <div class="trainers__image reveal">
      <img src="<?= escape(gymImage('trainers-hero', 900)) ?>" alt="Gym training session" loading="lazy">
      <div class="trainers__badge">15+ Certified Coaches</div>
    </div>
    <div class="trainers__content reveal">
      <span class="section__eyebrow">Expert Guidance</span>
      <h2 class="section__title section__title--left">GET STRONGER WITH OUR <span class="text-accent">EXPERIENCED TRAINERS</span></h2>
      <p>Our certified professionals bring years of expertise to every session. Whether you're a beginner or an elite athlete, we customize your journey for sustainable, powerful results.</p>
      <div class="trainers__certs">
        <span>NASM</span>
        <span>ACE</span>
        <span>ISSA</span>
        <span>CPR/AED</span>
      </div>
      <div class="progress-bars">
        <div class="progress-item">
          <div class="progress-item__header"><span>Fitness Training</span><span>85%</span></div>
          <div class="progress-item__bar"><div class="progress-item__fill" data-width="85"></div></div>
        </div>
        <div class="progress-item">
          <div class="progress-item__header"><span>Cardio Training</span><span>72%</span></div>
          <div class="progress-item__bar"><div class="progress-item__fill" data-width="72"></div></div>
        </div>
        <div class="progress-item">
          <div class="progress-item__header"><span>Body Building</span><span>93%</span></div>
          <div class="progress-item__bar"><div class="progress-item__fill" data-width="93"></div></div>
        </div>
      </div>
      <a href="contact-us.php" class="btn btn--primary trainers__cta">Book a Consultation</a>
    </div>
  </div>

  <div class="container trainers__team reveal">
    <?php
    $team = [
      ['Marcus Reed', 'Strength & Hypertrophy', '12 yrs', 'trainer-1'],
      ['Elena Vasquez', 'HIIT & Fat Loss', '9 yrs', 'trainer-2'],
      ['James Okonkwo', 'Athletic Performance', '11 yrs', 'trainer-3'],
    ];
    foreach ($team as [$name, $role, $yrs, $imgKey]):
    ?>
    <article class="trainer-card">
      <div class="trainer-card__photo">
        <img src="<?= escape(gymImage($imgKey, 400)) ?>" alt="<?= escape($name) ?>" loading="lazy">
      </div>
      <div class="trainer-card__body">
        <h3><?= escape($name) ?></h3>
        <p class="trainer-card__role"><?= escape($role) ?></p>
        <span class="trainer-card__years"><?= escape($yrs) ?> experience</span>
      </div>
    </article>
    <?php endforeach; ?>
  </div>
</section>

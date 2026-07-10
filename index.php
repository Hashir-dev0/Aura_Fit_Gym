<?php
declare(strict_types=1);
$pageTitle = 'AuraFit — Unleash Your Potential';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/media.php';
$flash = getFlash();
?>
<?php if ($flash): ?>
<div class="flash flash--<?= escape($flash['type']) ?>" id="flash"><?= escape($flash['message']) ?></div>
<?php endif; ?>

<section class="hero" id="home">
  <div class="hero__bg" style="background-image:url('<?= escape(gymImage('hero', 1920)) ?>')" role="img" aria-label="Athletes training in the gym"></div>
  <div class="hero__overlay"></div>
  <div class="container hero__content">
    <h1 class="hero__title">UNLEASH YOUR <span class="text-accent">POTENTIAL</span></h1>
    <p class="hero__subtitle">Join AuraFit — where elite training meets a community that pushes you beyond limits. Transform your body, elevate your mind, and become the strongest version of yourself.</p>
    <div class="hero__buttons">
      <a href="register.php" class="btn btn--primary">Get Started</a>
      <a href="experience.php" class="btn btn--outline">Explore More</a>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/sections/quotes.php'; ?>

<section class="section programs" id="programs">
  <div class="container">
    <div class="section__header">
      <h2 class="section__title">OUR PROGRAMS</h2>
      <p class="section__desc">Choose from our expertly designed programs tailored to every fitness level and goal.</p>
    </div>
    <div class="programs__grid">
      <?php
      $programs = [
        ['Personal Training', 'One-on-one sessions with certified coaches for maximum results.', 'photo-1571019613454-1cb2f99b2d8b'],
        ['Strength Training', 'Build muscle and power with progressive overload programs.', 'photo-1534438327276-14e5300c3a48'],
        ['HIIT Classes', 'High-intensity intervals to burn fat and boost endurance fast.', 'photo-1518611012118-696072aa579a'],
        ['Fitness Training', 'Full-body conditioning for overall health and athletic performance.', 'photo-1517836357463-d25dfeac3438'],
      ];
      foreach ($programs as [$title, $desc, $img]):
      ?>
      <article class="program-card">
        <div class="program-card__bg">
          <img src="https://images.unsplash.com/<?= escape($img) ?>?w=600&q=80" alt="<?= escape($title) ?>">
        </div>
        <div class="program-card__content">
          <h3><?= escape($title) ?></h3>
          <p><?= escape($desc) ?></p>
          <a href="#contact" class="program-card__btn" aria-label="Learn more">
            <?= icon('arrow-right', 20) ?>
          </a>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section shape" id="about">
  <div class="shape__grid">
    <div class="shape__image">
      <img src="https://images.unsplash.com/photo-1518310383802-640c2de311b2?w=800&q=80" alt="Female athlete">
    </div>
    <div class="shape__content">
      <h2 class="section__title section__title--left">GIVE SHAPE TO <span class="text-accent">YOUR BODY</span></h2>
      <p>At AuraFit, we believe fitness is a lifestyle. Our state-of-the-art facility, cutting-edge equipment, and passionate trainers create the perfect environment for you to sculpt the physique you've always dreamed of.</p>
      <a href="#programs" class="btn btn--primary">Explore More</a>
    </div>
  </div>
</section>

<section class="section experience" id="experience">
  <div class="container">
    <div class="section__header reveal">
      <span class="section__eyebrow">The AuraFit Difference</span>
      <h2 class="section__title">YOUR AI-POWERED <span class="text-accent">FITNESS JOURNEY</span></h2>
      <p class="section__desc">No generic plans. AuraFit builds a personalized workout and meal program from your body, goals, and lifestyle — then keeps you motivated with AuraPoints and leaderboards.</p>
    </div>

    <div class="experience__stats reveal">
      <div class="exp-stat" data-count="100"><strong>100%</strong><span>Personalized plans</span></div>
      <div class="exp-stat"><strong>7-Day</strong><span>Workout cycles</span></div>
      <div class="exp-stat"><strong>AI</strong><span>BMI & goal engine</span></div>
      <div class="exp-stat" data-count="50"><strong>50+</strong><span>Streak bonus points</span></div>
    </div>

    <div class="experience__highlights reveal">
      <?php
      $highlights = [
        ['Smart BMI Engine', 'Instant body analysis and goal-based program matching.', 'M12 2a10 10 0 100 20 10 10 0 000-20zm0 4v6l4 2'],
        ['Daily Meal Plans', 'Macros and meals tuned to your weight, activity, and preferences.', 'M4 6h16v2H4zm0 5h10v2H4zm0 5h16v2H4'],
        ['AuraPoints & Ranks', 'Stay accountable with streaks, badges, and gym-wide leaderboards.', 'M6 18l6-6 6 6M6 6l6 6 6-6'],
      ];
      foreach ($highlights as [$title, $desc, $path]):
      ?>
      <article class="exp-highlight">
        <div class="exp-highlight__icon" aria-hidden="true">
          <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="<?= escape($path) ?>"/></svg>
        </div>
        <div>
          <h3><?= escape($title) ?></h3>
          <p><?= escape($desc) ?></p>
        </div>
      </article>
      <?php endforeach; ?>
    </div>

    <div class="experience__cta reveal">
      <div class="experience__cta-inner">
        <p class="experience__cta-title">Ready for a plan built only for you?</p>
        <p class="experience__cta-sub">Join thousands of members who train smarter with AI-guided workouts and nutrition.</p>
        <div class="experience__cta-buttons">
          <a href="register.php" class="btn btn--primary">Start Free Onboarding</a>
          <a href="login.php" class="btn btn--outline">Member Login</a>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="section trainers" id="trainers">
  <div class="trainers__grid">
    <div class="trainers__image reveal">
      <img src="https://images.unsplash.com/photo-1625152034794-fbe874cb0a37?q=80&w=687&auto=format&fit=crop&ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D" alt="Gym training session">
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
      <a href="#contact" class="btn btn--primary trainers__cta">Book a Consultation</a>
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

<section class="section contact-section" id="contact">
  <div class="container">
    <div class="section__header reveal">
      <span class="section__eyebrow">We're Here For You</span>
      <h2 class="section__title">GET IN <span class="text-accent">TOUCH</span></h2>
      <p class="section__desc">Questions about AI plans, memberships, or partnerships? Reach out — our team typically responds within 24 hours.</p>
    </div>

    <div class="contact-trust reveal">
      <div class="contact-trust__item">
        <?= icon('clock', 22) ?>
        <span><strong>24h</strong> avg. response</span>
      </div>
      <div class="contact-trust__item">
        <?= icon('shield', 22) ?>
        <span><strong>Secure</strong> messaging</span>
      </div>
      <div class="contact-trust__item">
        <?= icon('phone', 22) ?>
        <span><strong>Free</strong> facility tours</span>
      </div>
    </div>

    <div class="contact-grid">
      <aside class="contact-info reveal">
        <div class="contact-map">
          <iframe
            title="AuraFit gym location map"
            src="https://www.openstreetmap.org/export/embed.html?bbox=-74.008%2C40.748%2C-73.998%2C40.758&amp;layer=mapnik&amp;marker=40.753%2C-74.003"
            loading="lazy"
            referrerpolicy="no-referrer-when-downgrade"
          ></iframe>
          <a href="https://www.google.com/maps/search/?api=1&amp;query=123+Fitness+Avenue+New+York+NY+10001" class="contact-map__link" target="_blank" rel="noopener noreferrer">
            Get Directions
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6M15 3h6v6M10 14L21 3"/></svg>
          </a>
        </div>

        <div class="contact-info__card contact-info__card--glow">
          <h3>
            <?= icon('map-pin', 20, 'contact-info__heading-icon') ?>
            Visit AuraFit
          </h3>
          <p class="contact-info__item">
            <span class="contact-info__label">Address</span>
            123 Fitness Avenue, Downtown<br>New York, NY 10001
    </p>
        </div>

        <div class="contact-info__card">
          <h3>
            <?= icon('phone', 20, 'contact-info__heading-icon') ?>
            Contact Direct
          </h3>
          <a href="tel:+15551234567" class="contact-info__link">+1 (555) 123-4567</a>
          <a href="mailto:hello@aurafit.com" class="contact-info__link">hello@aurafit.com</a>
          <a href="mailto:support@aurafit.com" class="contact-info__link">support@aurafit.com</a>
        </div>

        <div class="contact-social">
          <span>Follow us</span>
          <div class="contact-social__links">
            <a href="#" aria-label="Instagram" class="contact-social__btn">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="2" y="2" width="20" height="20" rx="5"/><path d="M16 11.37A4 4 0 1112.63 8 4 4 0 0116 11.37zM17.5 6.5h.01"/></svg>
            </a>
            <a href="#" aria-label="Facebook" class="contact-social__btn">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M18 2h-3a5 5 0 00-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 011-1h3z"/></svg>
            </a>
            <a href="#" aria-label="YouTube" class="contact-social__btn">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M22.54 6.42a2.78 2.78 0 00-1.94-2C18.88 4 12 4 12 4s-6.88 0-8.6.46a2.78 2.78 0 00-1.94 2A29 29 0 001 12a29 29 0 00.46 5.58 2.78 2.78 0 001.94 2C5.12 20 12 20 12 20s6.88 0 8.6-.46a2.78 2.78 0 001.94-2A29 29 0 0023 12a29 29 0 00-.46-5.58z"/><polygon points="9.75 15.02 15.5 12 9.75 8.98 9.75 15.02"/></svg>
            </a>
            <a href="#" aria-label="X (Twitter)" class="contact-social__btn">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 4l16 16M20 4L4 20"/></svg>
            </a>
          </div>
        </div>
      </aside>

      <div class="contact-form-panel reveal">
        <div class="contact-form-panel__header">
          <h3>Send Us a Message</h3>
          <p>Fill out the form and we'll get back to you shortly.</p>
        </div>
        <form class="contact-form contact-form--enhanced" action="contact.php" method="POST">
          <div class="contact-form__row">
            <div class="contact-field">
              <label for="contactName">Full Name</label>
              <input type="text" id="contactName" name="name" placeholder="John Doe" required>
            </div>
            <div class="contact-field">
              <label for="contactEmail">Email Address</label>
              <input type="email" id="contactEmail" name="email" placeholder="you@email.com" required>
            </div>
          </div>
          <div class="contact-form__row">
            <div class="contact-field">
              <label for="contactPhone">Phone <span class="optional">(optional)</span></label>
              <input type="tel" id="contactPhone" name="phone" placeholder="+1 (555) 000-0000">
            </div>
            <div class="contact-field">
              <label for="contactSubject">Subject</label>
              <select id="contactSubject" name="subject" required>
                <option value="General Inquiry">General Inquiry</option>
                <option value="Membership">Membership</option>
                <option value="AI Plan Support">AI Plan Support</option>
                <option value="Personal Training">Personal Training</option>
                <option value="Partnership">Partnership</option>
              </select>
            </div>
          </div>
          <div class="contact-field">
            <div class="contact-field__label-row">
              <label for="contactMessage">Your Message</label>
              <span class="contact-field__count" id="messageCount">0 / 500</span>
            </div>
            <textarea id="contactMessage" name="message" rows="5" maxlength="500" placeholder="Tell us how we can help you achieve your fitness goals…" required></textarea>
          </div>
          <button type="submit" class="btn btn--primary btn--block contact-form__submit">
            Send Message
            <?= icon('arrow-right', 18) ?>
          </button>
          <p class="contact-form__note">By submitting, you agree to be contacted by AuraFit regarding your inquiry.</p>
        </form>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

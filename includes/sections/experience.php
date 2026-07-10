<section class="section experience" id="experience">
  <div class="container">
    <div class="section__header reveal">
      <span class="section__eyebrow">The AuraFit Difference</span>
      <h2 class="section__title">YOUR AI-POWERED <span class="text-accent">FITNESS JOURNEY</span></h2>
      <p class="section__desc">No generic plans. AuraFit builds a personalized workout and meal program from your body, goals, and lifestyle — then keeps you motivated with AuraPoints and leaderboards.</p>
    </div>

    <div class="experience__stats reveal">
      <div class="exp-stat"><strong>100%</strong><span>Personalized plans</span></div>
      <div class="exp-stat"><strong>7-Day</strong><span>Workout cycles</span></div>
      <div class="exp-stat"><strong>AI</strong><span>BMI & goal engine</span></div>
      <div class="exp-stat"><strong>50+</strong><span>Streak bonus points</span></div>
    </div>

    <div class="experience__highlights reveal">
      <?php
      $highlights = [
        ['Smart BMI Engine', 'Instant body analysis and goal-based program matching.', 'overview'],
        ['Daily Meal Plans', 'Macros and meals tuned to your weight, activity, and preferences.', 'meals'],
        ['AuraPoints & Ranks', 'Stay accountable with streaks, badges, and gym-wide leaderboards.', 'leaderboard'],
      ];
      foreach ($highlights as [$title, $desc, $iconName]):
      ?>
      <article class="exp-highlight">
        <div class="exp-highlight__icon" aria-hidden="true"><?= icon($iconName, 26) ?></div>
        <div>
          <h3><?= escape($title) ?></h3>
          <p><?= escape($desc) ?></p>
        </div>
      </article>
      <?php endforeach; ?>
    </div>

    <div class="experience__steps reveal">
      <?php
      $steps = [
        ['01', 'Sign Up & Profile', 'Create your account and tell us your gender, metrics, and fitness goals.', 'about'],
        ['02', 'AI Assessment', 'We calculate your BMI and recommend the ideal program — or you choose your path.', 'experience'],
        ['03', 'Custom Plans', 'Receive tailored workouts (sets, reps, rest) and daily meals aligned to your body.', 'workout'],
        ['04', 'Track & Compete', 'Log progress, earn AuraPoints, climb the leaderboard, and share your wins.', 'trophy'],
      ];
      foreach ($steps as [$num, $title, $desc, $iconName]):
      ?>
      <article class="exp-step">
        <div class="exp-step__icon" aria-hidden="true"><?= icon($iconName, 24) ?></div>
        <span class="exp-step__num"><?= escape($num) ?></span>
        <h3><?= escape($title) ?></h3>
        <p><?= escape($desc) ?></p>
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

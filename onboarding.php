<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/icons.php';
requireOnboardingIncomplete();

$user = currentUser();
$pageTitle = 'Personalize Your Plan — AuraFit';
$authPage = true;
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
  <link rel="stylesheet" href="assets/css/onboarding.css">
</head>
<body class="auth-body onboarding-body">
  <div class="auth-bg onboarding-bg">
    <div class="auth-bg__image"></div>
    <div class="auth-bg__overlay"></div>
  </div>

  <a href="index.php" class="auth-logo">
    <span class="logo__aura">AURA</span><span class="logo__fit">FIT</span>
  </a>

  <div class="onboarding-wrap">
    <div class="onboarding-card">
      <div class="onboarding-card__glow"></div>

      <div class="onboarding-header">
        <p class="onboarding-welcome">Welcome, <strong><?= escape(explode(' ', $user['full_name'])[0]) ?></strong></p>
        <h1 class="onboarding-title">BUILD YOUR <span class="text-accent">PLAN</span></h1>
        <p class="onboarding-subtitle">AuraFit AI will craft a personalized workout & meal plan</p>
      </div>

      <div class="onboarding-progress">
        <div class="onboarding-progress__bar"><span id="progressFill"></span></div>
        <span class="onboarding-progress__label" id="stepLabel">Step 1 of 5</span>
      </div>

      <form id="onboardingForm" novalidate>
        <div class="onboarding-step active" data-step="1">
          <h2 class="step-title">Select Your Gender</h2>
          <p class="step-desc">This helps us tailor body-type goals and training volume.</p>
          <div class="option-grid option-grid--2">
            <label class="option-card">
              <input type="radio" name="gender" value="male" required>
              <span class="option-card__icon">♂</span>
              <span class="option-card__label">Male</span>
            </label>
            <label class="option-card">
              <input type="radio" name="gender" value="female" required>
              <span class="option-card__icon">♀</span>
              <span class="option-card__label">Female</span>
            </label>
          </div>
        </div>

        <div class="onboarding-step" data-step="2">
          <h2 class="step-title">Your Height</h2>
          <p class="step-desc">Toggle between feet/inches or centimeters.</p>
          <div class="unit-toggle">
            <button type="button" class="unit-toggle__btn active" data-unit="ft">ft / in</button>
            <button type="button" class="unit-toggle__btn" data-unit="cm">cm</button>
          </div>
          <div class="metric-inputs" id="heightFtGroup">
            <div class="metric-field">
              <label>Feet</label>
              <input type="number" id="heightFt" min="3" max="8" placeholder="5" value="5">
            </div>
            <div class="metric-field">
              <label>Inches</label>
              <input type="number" id="heightIn" min="0" max="11" placeholder="9" value="9">
            </div>
          </div>
          <div class="metric-inputs hidden" id="heightCmGroup">
            <div class="metric-field metric-field--full">
              <label>Centimeters</label>
              <input type="number" id="heightCm" min="100" max="250" placeholder="175" value="175">
            </div>
          </div>
        </div>

        <div class="onboarding-step" data-step="3">
          <h2 class="step-title">Your Weight</h2>
          <p class="step-desc">Used to calculate your BMI and calibrate nutrition.</p>
          <div class="unit-toggle">
            <button type="button" class="unit-toggle__btn active" data-weight-unit="kg">kg</button>
            <button type="button" class="unit-toggle__btn" data-weight-unit="lbs">lbs</button>
          </div>
          <div class="metric-inputs">
            <div class="metric-field metric-field--full">
              <label id="weightLabel">Weight (kg)</label>
              <input type="number" id="weightInput" min="30" max="300" step="0.1" placeholder="70" value="70">
            </div>
          </div>
        </div>

        <div class="onboarding-step" data-step="4">
          <h2 class="step-title">Body Type & Environment</h2>
          <p class="step-desc">Choose your aesthetic target and where you'll train.</p>
          <h3 class="step-subtitle">Body Type Goal</h3>
          <div class="option-grid option-grid--2" id="bodyTypeOptions"></div>
          <h3 class="step-subtitle">Workout Environment</h3>
          <div class="option-grid option-grid--2">
            <label class="option-card">
              <input type="radio" name="workout_environment" value="home" required>
              <span class="option-card__icon">🏠</span>
              <span class="option-card__label">Home Workout</span>
            </label>
            <label class="option-card">
              <input type="radio" name="workout_environment" value="gym" required>
              <span class="option-card__icon">🏋️</span>
              <span class="option-card__label">Gym Workout</span>
            </label>
          </div>
          <input type="hidden" id="bodyTypeGoal" value="">
          <input type="hidden" id="fitnessGoal" value="">
        </div>

        <div class="onboarding-step" data-step="5">
          <h2 class="step-title">Experience Level</h2>
          <p class="step-desc">We'll adjust sets, reps, and exercise complexity.</p>
          <div class="option-grid option-grid--3">
            <label class="option-card">
              <input type="radio" name="experience_level" value="beginner" required>
              <span class="option-card__icon"><?= icon('progress', 22) ?></span>
              <span class="option-card__label">Beginner</span>
              <span class="option-card__hint">&lt; 6 months</span>
            </label>
            <label class="option-card">
              <input type="radio" name="experience_level" value="intermediate" required>
              <span class="option-card__icon"><?= icon('workout', 22) ?></span>
              <span class="option-card__label">Intermediate</span>
              <span class="option-card__hint">6–24 months</span>
            </label>
            <label class="option-card">
              <input type="radio" name="experience_level" value="pro" required>
              <span class="option-card__icon"><?= icon('flame', 22) ?></span>
              <span class="option-card__label">Pro</span>
              <span class="option-card__hint">2+ years</span>
            </label>
          </div>
        </div>

        <div class="onboarding-nav">
          <button type="button" class="btn btn--ghost" id="prevBtn" disabled>Back</button>
          <button type="button" class="btn btn--primary" id="nextBtn">Continue</button>
        </div>
      </form>
    </div>
  </div>

  <div class="ai-modal" id="bmiModal" aria-hidden="true">
    <div class="ai-modal__backdrop"></div>
    <div class="ai-modal__panel">
      <div class="ai-modal__badge">AuraFit AI</div>
      <div class="ai-modal__bmi">
        <span class="ai-modal__bmi-value" id="modalBmi">—</span>
        <span class="ai-modal__bmi-label">Your BMI</span>
      </div>
      <p class="ai-modal__message" id="modalMessage"></p>
      <div class="ai-modal__goals">
        <button type="button" class="ai-goal-btn ai-goal-btn--recommended" id="acceptAiGoal">
          <span class="ai-goal-btn__tag">Recommended</span>
          <span id="aiSuggestedLabel">Accept AI Suggestion</span>
        </button>
        <p class="ai-modal__or">or choose manually</p>
        <div class="ai-goal-list" id="manualGoals">
          <button type="button" class="ai-goal-btn" data-goal="gain_weight_muscle">Gain Weight with Muscle Training</button>
          <button type="button" class="ai-goal-btn" data-goal="weight_gain">Weight Gain Program</button>
          <button type="button" class="ai-goal-btn" data-goal="lose_weight">Lose Weight</button>
          <button type="button" class="ai-goal-btn" data-goal="body_toning">Body Toning</button>
        </div>
      </div>
    </div>
  </div>

  <div class="generating-overlay" id="generatingOverlay" aria-hidden="true">
    <div class="generating-overlay__inner">
      <div class="generating-spinner"></div>
      <h3 id="generatingTitle">AuraFit AI is building your plan…</h3>
      <p id="generatingStatus">Analyzing your profile & goals</p>
      <ul class="generating-steps" id="generatingSteps">
        <li class="is-active" data-step="profile">Reading your metrics</li>
        <li data-step="workout">Designing workout schedule</li>
        <li data-step="meals">Building meal plan</li>
        <li data-step="finalize">Finalizing your program</li>
      </ul>
      <div class="generating-progress"><span id="generatingProgressBar"></span></div>
    </div>
  </div>

  <script src="assets/js/onboarding.js"></script>
</body>
</html>

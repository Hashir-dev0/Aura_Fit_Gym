<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/leaderboard.php';
require_once __DIR__ . '/includes/arena.php';
requireOnboardingComplete();

$member = currentUserWithProfile();
$userId = (int) $member['id'];
$pageTitle = 'Your Plan — AuraFit';
$dashboardPage = true;
$flash = getFlash();

$workoutPlan = decodePlanJson($member['workout_plan'] ?? null);
$mealPlan = decodePlanJson($member['meal_plan'] ?? null);
$heightCm = profileFloat($member['height_cm'] ?? null);
$weightKg = profileFloat($member['weight_kg'] ?? null);
$heightDisplay = formatHeightDisplay($heightCm);
$weightDisplay = formatWeightDisplay($weightKg);
$todayWorkout = getTodayWorkout($workoutPlan);
$days = $workoutPlan['weekly_schedule'] ?? [];

$todayName = date('l');
$todayDate = date('F j, Y');
$progress = getDailyProgress($userId);
$weekStats = getWeeklyProgressStats($userId);
ensureLeaderboardRow($userId);
$auraBoard = getLeaderboardEntry($userId) ?: ['total_points' => 0, 'streak_days' => 0];
$auraPoints = (int) $auraBoard['total_points'];
$auraStreak = (int) $auraBoard['streak_days'];
$myRank = getUserLeaderboardRank($userId);
ensureDailyChallenges();

$planLabels = ['none' => 'Free', 'basic' => 'Basic', 'regular' => 'Regular', 'premium' => 'Premium'];
$gender = profileDisplayValue($member['gender'] ?? null);
$genderLabel = $gender !== '—' ? ucfirst($gender) : '—';
$bodyTypes = bodyTypeGoalsForGender($member['gender'] ?? 'male');
$bodyTypeLabel = $bodyTypes[$member['body_type_goal'] ?? ''] ?? profileDisplayValue($member['body_type_goal'] ?? null, '—');
$goalLabel = ($member['fitness_goal'] ?? '') !== '' ? fitnessGoalLabel($member['fitness_goal']) : '—';
$envLabel = ($member['workout_environment'] ?? '') !== '' ? ucfirst($member['workout_environment']) : '—';
$levelLabel = ($member['experience_level'] ?? '') !== '' ? ucfirst($member['experience_level']) : '—';
$bmiLabel = profileFloat($member['bmi'] ?? null) !== null ? (string) $member['bmi'] : '—';
$bmiCatLabel = ($member['bmi_category'] ?? '') !== '' ? ucfirst($member['bmi_category']) : '—';

$completedExercises = $progress['completed_exercises'];
$completedMeals = $progress['completed_meals'];
$totalExercises = count($todayWorkout['exercises'] ?? []);
$totalMeals = count($mealPlan['meals'] ?? []);
$exercisePct = $totalExercises ? (int) round(count($completedExercises) / $totalExercises * 100) : 0;
$mealPct = $totalMeals ? (int) round(count($completedMeals) / $totalMeals * 100) : 0;
$overallPct = ($totalExercises + $totalMeals) > 0
    ? (int) round((count($completedExercises) + count($completedMeals)) / ($totalExercises + $totalMeals) * 100)
    : 0;

$weekDays = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
$todayIndex = (int) date('N') - 1;
$initials = strtoupper(substr($member['full_name'], 0, 1));
$user = $member;
?>
<?php require_once __DIR__ . '/includes/header.php'; ?>
<link rel="stylesheet" href="assets/css/dashboard-premium.css">
<link rel="stylesheet" href="assets/css/recovery.css">

<main class="dash-app" id="dashApp"
  data-date="<?= escape(date('Y-m-d')) ?>"
  data-member="<?= escape($member['full_name']) ?>"
  data-goal="<?= escape($goalLabel) ?>"
  data-insight="<?= escape($member['ai_recommendation'] ?? '') ?>"
  data-points="<?= $auraPoints ?>"
  data-streak="<?= $auraStreak ?>">
  <?php if ($flash): ?>
  <div class="flash flash--<?= escape($flash['type']) ?>" id="flash"><?= escape($flash['message']) ?></div>
  <?php endif; ?>

  <aside class="dash-sidebar">
    <div class="dash-sidebar__profile">
      <div class="dash-avatar"><?= escape($initials) ?></div>
      <div>
        <strong><?= escape($user['full_name']) ?></strong>
        <span><?= escape($user['email']) ?></span>
      </div>
    </div>

    <nav class="dash-sidebar__nav" role="tablist">
      <button class="dash-nav-btn active" data-tab="overview" type="button">
        <span class="dash-nav-btn__icon"><?= icon('overview', 18) ?></span> Overview
      </button>
      <button class="dash-nav-btn" data-tab="workout" type="button">
        <span class="dash-nav-btn__icon"><?= icon('workout', 18) ?></span> Workout
      </button>
      <button class="dash-nav-btn" data-tab="meals" type="button">
        <span class="dash-nav-btn__icon"><?= icon('meals', 18) ?></span> Meals
      </button>
      <button class="dash-nav-btn" data-tab="progress" type="button">
        <span class="dash-nav-btn__icon"><?= icon('progress', 18) ?></span> Progress
      </button>
      <button class="dash-nav-btn" data-tab="recovery" type="button">
        <span class="dash-nav-btn__icon"><?= icon('recovery', 18) ?></span> Recovery
      </button>
      <button class="dash-nav-btn" data-tab="arena" type="button">
        <span class="dash-nav-btn__icon"><?= icon('leaderboard', 18) ?></span> Arena
      </button>
    </nav>

    <div class="dash-aura-card">
      <span class="dash-aura-card__label">AuraPoints</span>
      <strong id="auraPointsTotal"><?= $auraPoints ?></strong>
      <span class="dash-aura-card__streak"><?= icon('flame', 14) ?> <span id="auraStreakDays"><?= $auraStreak ?></span> day streak</span>
    </div>

    <div class="dash-sidebar__mini-stats">
      <div><span>BMI</span><strong><?= escape($bmiLabel) ?></strong></div>
      <div><span>Height</span><strong><?= escape($heightDisplay) ?></strong></div>
      <div><span>Weight</span><strong><?= escape($weightDisplay) ?></strong></div>
      <div><span>Today</span><strong id="sidebarPct"><?= $overallPct ?>%</strong></div>
    </div>

    <!-- WebBluetooth Heart Rate (BLE) Widget -->
    <div class="dash-ble-card" id="bleCard" style="border-top: 1px solid var(--border); padding-top: 16px; text-align: center;">
      <span style="display: block; font-size: 0.65rem; text-transform: uppercase; color: var(--gray); margin-bottom: 4px; letter-spacing: 0.08em;">Live Heart Rate (BLE)</span>
      <div style="display: flex; align-items: center; justify-content: center; gap: 8px; margin-bottom: 6px; height: 32px;">
        <span id="bleHeartIcon" style="color: var(--accent); font-size: 1.2rem; display: none; transform-origin: center;">❤️</span>
        <strong id="bleBpmText" style="font-size: 1.3rem; font-family: var(--font-display); color: var(--white);">Disconnected</strong>
      </div>
      <button type="button" class="btn btn--outline btn--sm" id="bleConnectBtn" style="width: 100%; font-size: 0.75rem; padding: 6px 12px; height: auto;">
        Connect Strap
      </button>
    </div>
  </aside>

  <div class="dash-main">
    <header class="dash-topbar">
      <button type="button" class="dash-sidebar-toggle" id="dashSidebarToggle" aria-label="Toggle Sidebar">
        <span></span><span></span><span></span>
      </button>
      <div>
        <p class="dash-topbar__date"><?= escape($todayDate) ?></p>
        <h1 class="dash-topbar__title">Hello, <span class="text-accent"><?= escape(explode(' ', $user['full_name'])[0]) ?></span></h1>
      </div>
      <div class="dash-topbar__chips">
        <span class="dash-chip"><?= escape($goalLabel) ?></span>
        <span class="dash-chip dash-chip--accent"><?= escape($envLabel) ?> · <?= escape($levelLabel) ?></span>
        <span class="dash-chip dash-chip--gold">Rank #<?= $myRank ?> · <?= $auraPoints ?> pts</span>
      </div>
    </header>

    <div class="dash-actions">
      <a href="form-correction.php" class="dash-action-btn dash-action-btn--accent">
        <span class="dash-action-btn__icon"><?= icon('workout', 16) ?></span> AI Form Correction
      </a>
      <a href="export-plan.php" class="dash-action-btn" download>
        <span class="dash-action-btn__icon"><?= icon('download', 16) ?></span> Download PDF
      </a>
      <button type="button" class="dash-action-btn" id="sharePlanBtn">
        <span class="dash-action-btn__icon"><?= icon('share', 16) ?></span> Share Plan
      </button>
      <?php if (!empty($user['ai_recommendation'])): ?>
      <button type="button" class="dash-action-btn" id="copyInsightBtn">
        <span class="dash-action-btn__icon"><?= icon('copy', 16) ?></span> Copy AI Insight
      </button>
      <?php endif; ?>
      <button type="button" class="dash-action-btn" id="printPlanBtn">
        <span class="dash-action-btn__icon"><?= icon('print', 16) ?></span> Print
      </button>
      <button type="button" class="dash-action-btn dash-action-btn--accent" data-goto="arena">
        <span class="dash-action-btn__icon"><?= icon('trophy', 16) ?></span> Arena
      </button>
    </div>

    <div class="aura-toast" id="auraToast" aria-live="polite"></div>

    <!-- Overview -->
    <section class="dash-panel active" id="panel-overview">
      <div class="dash-bento">
        <article class="bento-card bento-card--hero">
          <div class="bento-card__label">Today's Workout · <?= escape($todayName) ?></div>
          <?php if ($todayWorkout): ?>
          <h2><?= escape($todayWorkout['focus'] ?? 'Training') ?></h2>
          <p><?= $totalExercises ?> exercises · <?= (int)($todayWorkout['duration_minutes'] ?? 45) ?> min</p>
          <div class="bento-progress">
            <div class="bento-progress__bar"><span style="width:<?= $exercisePct ?>%"></span></div>
            <span><?= $exercisePct ?>% complete</span>
          </div>
          <button type="button" class="btn btn--primary btn--sm" data-goto="workout">Start Workout</button>
          <?php else: ?>
          <h2>Rest Day</h2>
          <p>Recovery and light mobility recommended.</p>
          <?php endif; ?>
        </article>

        <article class="bento-card bento-card--profile">
          <div class="bento-card__label">Your Profile</div>
          <dl class="profile-grid">
            <div><dt>Gender</dt><dd><?= escape($genderLabel) ?></dd></div>
            <div><dt>Height</dt><dd><?= escape($heightDisplay) ?></dd></div>
            <div><dt>Weight</dt><dd><?= escape($weightDisplay) ?></dd></div>
            <div><dt>BMI</dt><dd><?= escape($bmiLabel) ?> <small>(<?= escape($bmiCatLabel) ?>)</small></dd></div>
            <div><dt>Goal</dt><dd><?= escape($goalLabel) ?></dd></div>
            <div><dt>Body Type</dt><dd><?= escape($bodyTypeLabel) ?></dd></div>
            <div><dt>Environment</dt><dd><?= escape($envLabel) ?></dd></div>
            <div><dt>Level</dt><dd><?= escape($levelLabel) ?></dd></div>
            <div><dt>Phone</dt><dd><?= escape(profileDisplayValue($user['phone'] ?? null)) ?></dd></div>
            <div><dt>Membership</dt><dd><?= escape($planLabels[$user['membership_plan']] ?? 'Member') ?></dd></div>
          </dl>
        </article>

        <article class="bento-card">
          <div class="bento-card__label">Nutrition Today</div>
          <h2><?= escape((string)(($mealPlan ?? [])['daily_calories'] ?? '—')) ?> <small>kcal target</small></h2>
          <div class="bento-progress">
            <div class="bento-progress__bar bento-progress__bar--green"><span style="width:<?= $mealPct ?>%"></span></div>
            <span><?= count($completedMeals) ?>/<?= $totalMeals ?> meals logged</span>
          </div>
          <button type="button" class="btn btn--outline btn--sm" data-goto="meals">Log Meals</button>
        </article>

        <article class="bento-card bento-card--points">
          <div class="bento-card__label">AuraPoints</div>
          <h2><span id="overviewAuraPoints"><?= $auraPoints ?></span> <small>total points</small></h2>
          <p>1% daily progress = 1 point · 100% day = <strong>+50 bonus</strong></p>
          <div class="bento-progress">
            <div class="bento-progress__bar"><span id="overviewDayPct" style="width:<?= $overallPct ?>%"></span></div>
            <span>Today: <?= $overallPct ?>% · Rank #<?= $myRank ?></span>
          </div>
        </article>

        <?php if (!empty($user['ai_recommendation'])): ?>
        <article class="bento-card bento-card--insight" id="aiInsightCard">
          <div class="bento-card__label">AuraFit AI Insight</div>
          <p id="aiInsightText"><?= escape($user['ai_recommendation']) ?></p>
        </article>
        <?php endif; ?>
      </div>

      <div class="week-strip">
        <h3>This Week</h3>
        <div class="week-strip__days">
          <?php foreach ($weekDays as $i => $label):
            $dayData = $days[$i] ?? null;
            $isToday = $i === $todayIndex;
          ?>
          <div class="week-strip__day <?= $isToday ? 'is-today' : '' ?>">
            <span><?= $label ?></span>
            <strong><?= $dayData ? escape(substr($dayData['focus'] ?? 'Train', 0, 10)) : 'Rest' ?></strong>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

    <!-- Workout (today only) -->
    <section class="dash-panel" id="panel-workout">
      <div class="panel-head">
        <div>
          <h2><?= escape($todayName) ?>'s Session</h2>
          <p><?= escape($workoutPlan['summary'] ?? 'Your personalized AI workout') ?></p>
        </div>
        <div class="panel-head__badge"><?= $exercisePct ?>% done</div>
      </div>

      <?php if ($todayWorkout && !empty($todayWorkout['exercises'])): ?>
      <div class="today-workout-card">
        <header>
          <h3><?= escape($todayWorkout['focus'] ?? '') ?></h3>
          <span><?= (int)($todayWorkout['duration_minutes'] ?? 0) ?> min total</span>
        </header>
        <div class="exercise-list">
          <?php foreach ($todayWorkout['exercises'] as $i => $ex):
            $exId = 'ex_' . $i;
            $isDone = in_array($exId, $completedExercises, true);
          ?>
          <article class="exercise-row <?= $isDone ? 'is-done' : '' ?>" data-id="<?= escape($exId) ?>">
            <div class="exercise-row__num"><?= $i + 1 ?></div>
            <div class="exercise-row__body">
              <h4><?= escape($ex['name'] ?? '') ?></h4>
              <p><?= escape($ex['notes'] ?? '') ?></p>
              <div class="exercise-row__tags">
                <span><?= (int)($ex['sets'] ?? 0) ?> sets</span>
                <span><?= escape($ex['reps'] ?? '') ?> reps</span>
                <span><?= (int)($ex['rest_sec'] ?? 0) ?>s rest</span>
              </div>
            </div>
            <label class="toggle-done">
              <input type="checkbox" class="exercise-done" data-id="<?= escape($exId) ?>" <?= $isDone ? 'checked' : '' ?>>
              <span>Done</span>
            </label>
          </article>
          <?php endforeach; ?>
        </div>
      </div>
      <?php else: ?>
      <div class="empty-state">
        <h3>Rest & Recovery</h3>
        <p>No structured workout scheduled for <?= escape($todayName) ?>. Enjoy active recovery or light stretching.</p>
      </div>
      <?php endif; ?>
    </section>

    <!-- Meals -->
    <section class="dash-panel" id="panel-meals">
      <div class="panel-head">
        <div>
          <h2>Today's Nutrition</h2>
          <p>Did you follow your meal plan? Tap yes to track progress.</p>
        </div>
        <div class="panel-head__badge panel-head__badge--green"><?= $mealPct ?>% logged</div>
      </div>

      <?php if ($mealPlan): ?>
      <div class="macro-row">
        <?php $m = $mealPlan['macros'] ?? []; ?>
        <div class="macro-card"><span>Protein</span><strong><?= (int)($m['protein_g'] ?? 0) ?>g</strong></div>
        <div class="macro-card"><span>Carbs</span><strong><?= (int)($m['carbs_g'] ?? 0) ?>g</strong></div>
        <div class="macro-card"><span>Fat</span><strong><?= (int)($m['fat_g'] ?? 0) ?>g</strong></div>
        <div class="macro-card macro-card--accent"><span>Water</span><strong><?= escape((string)($mealPlan['hydration_liters'] ?? 2)) ?>L</strong></div>
      </div>

      <div class="meal-list">
        <?php foreach ($mealPlan['meals'] ?? [] as $i => $meal):
          $mealId = 'meal_' . $i;
          $isDone = in_array($mealId, $completedMeals, true);
        ?>
        <article class="meal-row <?= $isDone ? 'is-done' : '' ?>" data-id="<?= escape($mealId) ?>">
          <div class="meal-row__time"><?= escape($meal['time'] ?? '') ?></div>
          <div class="meal-row__content">
            <h4><?= escape($meal['meal'] ?? '') ?></h4>
            <ul>
              <?php foreach ($meal['items'] ?? [] as $item): ?>
              <li><?= escape(is_string($item) ? $item : '') ?></li>
              <?php endforeach; ?>
            </ul>
            <div class="meal-row__meta">
              <span><?= (int)($meal['calories'] ?? 0) ?> kcal</span>
              <span><?= (int)($meal['protein_g'] ?? 0) ?>g protein</span>
            </div>
          </div>
          <div class="meal-row__actions">
            <p class="meal-question">Did you do this?</p>
            <div class="meal-btns">
              <button type="button" class="meal-btn meal-btn--yes <?= $isDone ? 'active' : '' ?>" data-meal="<?= escape($mealId) ?>" data-done="1">Yes</button>
              <button type="button" class="meal-btn meal-btn--no <?= !$isDone ? 'active' : '' ?>" data-meal="<?= escape($mealId) ?>" data-done="0">Not yet</button>
            </div>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </section>

    <!-- Progress -->
    <section class="dash-panel" id="panel-progress">
      <div class="dash-bento dash-bento--progress">
        <article class="bento-card bento-card--ring">
          <h3>Today's Completion</h3>
          <div class="progress-ring-wrap">
            <svg class="progress-ring" viewBox="0 0 120 120">
              <circle class="progress-ring__bg" cx="60" cy="60" r="52"/>
              <circle class="progress-ring__fill" cx="60" cy="60" r="52" id="ringFill"/>
            </svg>
            <span class="progress-ring__pct" id="ringPct"><?= $overallPct ?>%</span>
          </div>
          <p class="ring-legend"><span id="ringExLabel"><?= count($completedExercises) ?>/<?= $totalExercises ?></span> exercises · <span id="ringMealLabel"><?= count($completedMeals) ?>/<?= $totalMeals ?></span> meals</p>
        </article>

        <article class="bento-card">
          <h3>7-Day Activity</h3>
          <div class="stat-blocks">
            <div class="stat-block">
              <strong id="statWorkoutDays"><?= (int) $weekStats['workout_streak'] ?></strong>
              <span>Workout days logged</span>
            </div>
            <div class="stat-block">
              <strong id="statMealDays"><?= (int) $weekStats['meal_streak'] ?></strong>
              <span>Meal days logged</span>
            </div>
            <div class="stat-block">
              <strong><?= escape($bmiLabel) ?></strong>
              <span>Current BMI</span>
            </div>
            <div class="stat-block">
              <strong><?= escape($weightDisplay) ?></strong>
              <span>Current weight</span>
            </div>
          </div>
        </article>

        <article class="bento-card bento-card--wide">
          <h3>Body Profile</h3>
          <div class="chart-bars" id="metricsChart">
            <div class="chart-bar" data-val="<?= min(100, (float)($user['bmi'] ?? 0) * 3) ?>">
              <span>BMI Health</span>
              <div class="chart-bar__track"><div class="chart-bar__fill"></div></div>
            </div>
            <div class="chart-bar" data-val="<?= $exercisePct ?>">
              <span>Workout (today)</span>
              <div class="chart-bar__track"><div class="chart-bar__fill"></div></div>
            </div>
            <div class="chart-bar" data-val="<?= $mealPct ?>">
              <span>Meals (today)</span>
              <div class="chart-bar__track"><div class="chart-bar__fill"></div></div>
            </div>
          </div>
        </article>
      </div>
    </section>

    <?php require __DIR__ . '/includes/panels/recovery-panel.php'; ?>
    <?php require __DIR__ . '/includes/panels/arena-panel.php'; ?>
  </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

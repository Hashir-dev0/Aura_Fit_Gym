<?php
declare(strict_types=1);

/**
 * Build branded HTML for plan export (PDF or print).
 */
function buildPlanDocumentHtml(array $member, ?array $workoutPlan, ?array $mealPlan, string $goalLabel): string
{
    $esc = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $name = $esc($member['full_name'] ?? '');
    $env = $esc(ucfirst((string) ($member['workout_environment'] ?? '')));
    $level = $esc(ucfirst((string) ($member['experience_level'] ?? '')));
    $goal = $esc($goalLabel);
    $accent = '#b91c2c';
    $generated = date('F j, Y');

    ob_start();
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>AuraFit Plan — <?= $name ?></title>
  <style>
    @page { margin: 28px 32px; }
    body { font-family: DejaVu Sans, 'Segoe UI', Helvetica, Arial, sans-serif; font-size: 11pt; color: #1a1a1a; line-height: 1.45; margin: 0; word-wrap: break-word; }
    .doc-header { border-bottom: 3px solid <?= $accent ?>; padding-bottom: 12px; margin-bottom: 20px; }
    .doc-header h1 { margin: 0; font-size: 22pt; letter-spacing: 0.06em; color: <?= $accent ?>; }
    .doc-header .tagline { margin: 4px 0 0; font-size: 9pt; color: #666; text-transform: uppercase; letter-spacing: 0.12em; }
    .meta-box { background: #f8f4f4; border-left: 4px solid <?= $accent ?>; padding: 12px 16px; margin-bottom: 24px; font-size: 10pt; }
    .meta-box strong { color: #111; }
    h2 { font-size: 13pt; color: <?= $accent ?>; margin: 28px 0 10px; border-bottom: 1px solid #e5e5e5; padding-bottom: 4px; }
    h3 { font-size: 11pt; margin: 16px 0 8px; color: #333; }
    table { width: 100%; border-collapse: collapse; margin: 8px 0 20px; font-size: 9.5pt; }
    th, td { border: 1px solid #ddd; padding: 8px 10px; text-align: left; vertical-align: top; }
    th { background: #f0f0f0; font-weight: 600; }
    tr:nth-child(even) td { background: #fafafa; }
    .meal-block { margin-bottom: 12px; padding: 10px 12px; background: #faf8f8; border-left: 3px solid <?= $accent ?>; font-size: 10pt; }
    .meal-block strong { display: block; margin-bottom: 4px; color: #111; }
    .macros { font-size: 10pt; margin-bottom: 16px; }
    .insight { font-style: italic; color: #444; margin-bottom: 20px; }
    .footer { margin-top: 36px; padding-top: 12px; border-top: 1px solid #ddd; font-size: 8pt; color: #888; text-align: center; }
    ul { margin: 8px 0; padding-left: 18px; }
    li { margin-bottom: 4px; font-size: 10pt; }
  </style>
</head>
<body>
  <div class="doc-header">
    <h1>AURAFIT</h1>
    <p class="tagline">Personal Fitness &amp; Nutrition Plan</p>
  </div>

  <div class="meta-box">
    <strong><?= $name ?></strong><br>
    Goal: <?= $goal ?> &middot; <?= $env ?> &middot; <?= $level ?><br>
    Document generated: <?= $generated ?>
  </div>

  <?php if (!empty($member['ai_recommendation'])): ?>
  <h2>AI Coach Insight</h2>
  <p class="insight"><?= $esc($member['ai_recommendation'] ?? '') ?></p>
  <?php endif; ?>

  <h2>Weekly Workout Schedule</h2>
  <?php if (!empty($workoutPlan['summary'])): ?>
  <p><?= $esc($workoutPlan['summary']) ?></p>
  <?php endif; ?>
  <?php foreach ($workoutPlan['weekly_schedule'] ?? [] as $day): ?>
  <h3><?= $esc($day['day'] ?? '') ?> &mdash; <?= $esc($day['focus'] ?? '') ?> (<?= (int)($day['duration_minutes'] ?? 0) ?> min)</h3>
  <table>
    <thead><tr><th>Exercise</th><th>Sets</th><th>Reps</th><th>Rest</th></tr></thead>
    <tbody>
      <?php foreach ($day['exercises'] ?? [] as $ex): ?>
      <tr>
        <td><?= $esc($ex['name'] ?? '') ?></td>
        <td><?= (int)($ex['sets'] ?? 0) ?></td>
        <td><?= $esc($ex['reps'] ?? '') ?></td>
        <td><?= (int)($ex['rest_sec'] ?? 0) ?>s</td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?php endforeach; ?>

  <h2>Daily Nutrition Plan</h2>
  <p class="macros">
    <strong><?= (int)($mealPlan['daily_calories'] ?? 0) ?> kcal/day</strong> &mdash;
    Protein: <?= (int)($mealPlan['macros']['protein_g'] ?? 0) ?>g,
    Carbs: <?= (int)($mealPlan['macros']['carbs_g'] ?? 0) ?>g,
    Fat: <?= (int)($mealPlan['macros']['fat_g'] ?? 0) ?>g
  </p>
  <?php foreach ($mealPlan['meals'] ?? [] as $meal): ?>
  <div class="meal-block">
    <strong><?= $esc($meal['meal'] ?? '') ?></strong> (<?= $esc($meal['time'] ?? '') ?>) &mdash; <?= (int)($meal['calories'] ?? 0) ?> kcal
    <?php
      $items = array_filter($meal['items'] ?? [], static fn($item) => is_string($item) && trim($item) !== '');
      $safeItems = array_map($esc, $items);
    ?>
    <br><?= implode(' • ', $safeItems) ?>
  </div>
  <?php endforeach; ?>

  <?php if (!empty($mealPlan['tips'])): ?>
  <h2>Nutrition Tips</h2>
  <ul>
    <?php foreach ($mealPlan['tips'] as $tip): ?>
    <li><?= $esc(is_string($tip) ? $tip : '') ?></li>
    <?php endforeach; ?>
  </ul>
  <?php endif; ?>

  <p class="footer">&copy; <?= date('Y') ?> AuraFit Gym. This plan is personalized for <?= $name ?> only.</p>
</body>
</html>
    <?php
    return (string) ob_get_clean();
}

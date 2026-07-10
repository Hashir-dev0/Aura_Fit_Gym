<?php
declare(strict_types=1);

function calculateBmi(float $heightCm, float $weightKg): float
{
    if ($heightCm <= 0) {
        return 0.0;
    }
    $heightM = $heightCm / 100;
    return round($weightKg / ($heightM * $heightM), 1);
}

function bmiCategory(float $bmi): string
{
    if ($bmi < 18.5) {
        return 'underweight';
    }
    if ($bmi < 25) {
        return 'normal';
    }
    if ($bmi < 30) {
        return 'overweight';
    }
    return 'obese';
}

function bmiRecommendation(float $bmi, string $category): array
{
    $messages = [
        'underweight' => 'Based on your BMI, you should focus on a Weight Gain program.',
        'normal' => 'Based on your BMI, you are in a healthy range. We recommend a Body Toning & Strength program.',
        'overweight' => 'Based on your BMI, we recommend a Lose Weight program with cardio and strength.',
        'obese' => 'Based on your BMI, we recommend a structured Lose Weight program with progressive training.',
    ];

    $suggestedGoals = [
        'underweight' => 'gain_weight_muscle',
        'normal' => 'body_toning',
        'overweight' => 'lose_weight',
        'obese' => 'lose_weight',
    ];

    return [
        'message' => $messages[$category] ?? $messages['normal'],
        'suggested_goal' => $suggestedGoals[$category] ?? 'body_toning',
        'bmi' => $bmi,
        'category' => $category,
    ];
}

function fitnessGoalLabel(string $goal): string
{
    $labels = [
        'gain_weight_muscle' => 'Gain Weight with Muscle Training',
        'weight_gain' => 'Weight Gain Program',
        'lose_weight' => 'Lose Weight',
        'body_toning' => 'Body Toning',
        'maintain' => 'Maintain Fitness',
    ];
    return $labels[$goal] ?? ucwords(str_replace('_', ' ', $goal));
}

function bodyTypeGoalsForGender(string $gender): array
{
    if ($gender === 'female') {
        return [
            'toned_lean' => 'Toned & Lean',
            'curvy_fit' => 'Curvy Fit',
            'athletic' => 'Athletic Build',
            'slim_strong' => 'Slim & Strong',
        ];
    }
    return [
        'lean_athletic' => 'Lean Athletic',
        'muscular_bulk' => 'Muscular Bulk',
        'shredded' => 'Shredded Physique',
        'powerlifter' => 'Powerlifter Build',
    ];
}

function getUserProfile(int $userId): ?array
{
    $stmt = getDB()->prepare('SELECT * FROM user_profiles WHERE user_id = ?');
    $stmt->execute([$userId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function ensureUserProfile(int $userId): void
{
    $stmt = getDB()->prepare('SELECT user_id FROM user_profiles WHERE user_id = ?');
    $stmt->execute([$userId]);
    if (!$stmt->fetch()) {
        $insert = getDB()->prepare('INSERT INTO user_profiles (user_id) VALUES (?)');
        $insert->execute([$userId]);
    }
}

function hasCompletedOnboarding(?array $profile): bool
{
    return $profile && (int)($profile['onboarding_completed'] ?? 0) === 1;
}

function decodePlanJson(mixed $json): ?array
{
    if ($json === null || $json === '') {
        return null;
    }
    if (is_array($json)) {
        return $json;
    }
    if (!is_string($json)) {
        return null;
    }
    $data = json_decode($json, true);
    return is_array($data) ? $data : null;
}

function getTodayWorkout(?array $workoutPlan): ?array
{
    if (!$workoutPlan || empty($workoutPlan['weekly_schedule'])) {
        return null;
    }
    $schedule = $workoutPlan['weekly_schedule'];
    $todayName = date('l');

    foreach ($schedule as $day) {
        if (strcasecmp((string)($day['day'] ?? ''), $todayName) === 0) {
            return $day;
        }
    }

    $idx = (int) date('N') - 1;
    return $schedule[$idx] ?? $schedule[0] ?? null;
}

function profileFloat(mixed $value): ?float
{
    if ($value === null || $value === '') {
        return null;
    }
    $n = (float) $value;
    return $n > 0 ? $n : null;
}

function formatHeightDisplay(mixed $cm): string
{
    $cm = profileFloat($cm);
    if ($cm === null) {
        return '—';
    }
    $totalIn = $cm / 2.54;
    $ft = (int) floor($totalIn / 12);
    $in = (int) round($totalIn - ($ft * 12));
    return round($cm) . ' cm · ' . $ft . "'" . $in . '"';
}

function formatWeightDisplay(mixed $kg): string
{
    $kg = profileFloat($kg);
    if ($kg === null) {
        return '—';
    }
    return round($kg, 1) . ' kg';
}

function profileDisplayValue(?string $value, string $fallback = '—'): string
{
    $value = trim((string)($value ?? ''));
    return $value !== '' ? $value : $fallback;
}

function getDailyProgress(int $userId, ?string $date = null): array
{
    $date = $date ?? date('Y-m-d');
    $stmt = getDB()->prepare(
        'SELECT completed_exercises, completed_meals FROM daily_progress WHERE user_id = ? AND progress_date = ?'
    );
    $stmt->execute([$userId, $date]);
    $row = $stmt->fetch();

    if (!$row) {
        return ['completed_exercises' => [], 'completed_meals' => []];
    }

    $exercises = json_decode($row['completed_exercises'] ?? '[]', true);
    $meals = json_decode($row['completed_meals'] ?? '[]', true);

    return [
        'completed_exercises' => is_array($exercises) ? $exercises : [],
        'completed_meals' => is_array($meals) ? $meals : [],
    ];
}

function saveDailyProgress(int $userId, string $date, array $exercises, array $meals): void
{
    $stmt = getDB()->prepare(
        'INSERT INTO daily_progress (user_id, progress_date, completed_exercises, completed_meals)
         VALUES (?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE
           completed_exercises = VALUES(completed_exercises),
           completed_meals = VALUES(completed_meals),
           updated_at = CURRENT_TIMESTAMP'
    );
    $stmt->execute([
        $userId,
        $date,
        json_encode(array_values($exercises), JSON_UNESCAPED_UNICODE),
        json_encode(array_values($meals), JSON_UNESCAPED_UNICODE),
    ]);
}

function getWeeklyProgressStats(int $userId): array
{
    $stmt = getDB()->prepare(
        'SELECT progress_date, completed_exercises, completed_meals
         FROM daily_progress
         WHERE user_id = ? AND progress_date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
         ORDER BY progress_date ASC'
    );
    $stmt->execute([$userId]);
    $rows = $stmt->fetchAll();

    $workoutDays = 0;
    $mealDays = 0;
    $totalExercises = 0;
    $doneExercises = 0;
    $totalMeals = 0;
    $doneMeals = 0;

    foreach ($rows as $row) {
        $ex = json_decode($row['completed_exercises'] ?? '[]', true) ?: [];
        $me = json_decode($row['completed_meals'] ?? '[]', true) ?: [];
        if (count($ex) > 0) {
            $workoutDays++;
        }
        if (count($me) > 0) {
            $mealDays++;
        }
        $doneExercises += count($ex);
        $doneMeals += count($me);
    }

    return [
        'workout_streak' => $workoutDays,
        'meal_streak' => $mealDays,
        'exercises_logged' => $doneExercises,
        'meals_logged' => $doneMeals,
    ];
}

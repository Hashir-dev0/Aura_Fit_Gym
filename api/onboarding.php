<?php
declare(strict_types=1);

header('Content-Type: application/json');

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/leaderboard.php';

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$userId = (int) $_SESSION['user_id'];
$input = json_decode(file_get_contents('php://input') ?: '{}', true);
if (!is_array($input)) {
    $input = [];
}

$action = $input['action'] ?? $_GET['action'] ?? '';

try {
    ensureUserProfile($userId);

    if ($action === 'bmi') {
        $heightCm = (float)($input['height_cm'] ?? 0);
        $weightKg = (float)($input['weight_kg'] ?? 0);
        if ($heightCm <= 0 || $weightKg <= 0) {
            throw new RuntimeException('Invalid height or weight.');
        }
        $bmi = calculateBmi($heightCm, $weightKg);
        $category = bmiCategory($bmi);
        $rec = bmiRecommendation($bmi, $category);
        echo json_encode(['success' => true, 'data' => $rec]);
        exit;
    }

    if ($action === 'complete') {
        $gender = $input['gender'] ?? '';
        $heightCm = (float)($input['height_cm'] ?? 0);
        $weightKg = (float)($input['weight_kg'] ?? 0);
        $fitnessGoal = trim($input['fitness_goal'] ?? '');
        $bodyTypeGoal = trim($input['body_type_goal'] ?? '');
        $environment = $input['workout_environment'] ?? '';
        $level = $input['experience_level'] ?? '';

        if (!in_array($gender, ['male', 'female'], true)) {
            throw new RuntimeException('Please select your gender.');
        }
        if ($heightCm < 100 || $heightCm > 250) {
            throw new RuntimeException('Please enter a valid height.');
        }
        if ($weightKg < 30 || $weightKg > 300) {
            throw new RuntimeException('Please enter a valid weight.');
        }
        if ($fitnessGoal === '') {
            throw new RuntimeException('Please select a fitness goal.');
        }
        if ($bodyTypeGoal === '') {
            throw new RuntimeException('Please select a body type goal.');
        }
        if (!in_array($environment, ['home', 'gym'], true)) {
            throw new RuntimeException('Please select workout environment.');
        }
        if (!in_array($level, ['beginner', 'intermediate', 'pro'], true)) {
            throw new RuntimeException('Please select experience level.');
        }

        $bmi = calculateBmi($heightCm, $weightKg);
        $category = bmiCategory($bmi);
        $rec = bmiRecommendation($bmi, $category);

        $stmt = getDB()->prepare(
            'UPDATE user_profiles SET
                gender = ?, height_cm = ?, weight_kg = ?, bmi = ?, bmi_category = ?,
                fitness_goal = ?, body_type_goal = ?, workout_environment = ?,
                experience_level = ?, ai_recommendation = ?, onboarding_completed = 1
             WHERE user_id = ?'
        );
        $stmt->execute([
            $gender, $heightCm, $weightKg, $bmi, $category,
            $fitnessGoal, $bodyTypeGoal, $environment, $level,
            $rec['message'], $userId,
        ]);

        require_once __DIR__ . '/../includes/PlanGenerator.php';
        $profile = getUserProfile($userId);
        $generator = new PlanGenerator($profile);
        $plans = $generator->generate();

        $update = getDB()->prepare(
            'UPDATE user_profiles SET workout_plan = ?, meal_plan = ?, plan_generated_at = NOW() WHERE user_id = ?'
        );
        $update->execute([
            json_encode($plans['workout_plan'], JSON_UNESCAPED_UNICODE),
            json_encode($plans['meal_plan'], JSON_UNESCAPED_UNICODE),
            $userId,
        ]);

        ensureLeaderboardRow($userId);

        echo json_encode([
            'success' => true,
            'redirect' => 'dashboard.php',
            'ai_summary' => $plans['ai_summary'] ?? '',
            'source' => $plans['source'] ?? 'aurafit_ai',
        ]);
        exit;
    }

    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid action']);
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

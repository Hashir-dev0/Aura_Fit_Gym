<?php
declare(strict_types=1);

/**
 * Seed demo athletes for global community view (password: AuraFit123!)
 */
function seedDummyUsers(?PDO $pdo = null): int
{
    $pdo = $pdo ?? getDB();

    $check = $pdo->query("SELECT COUNT(*) FROM users WHERE email LIKE '%@aurafit.demo'");
    if ((int) $check->fetchColumn() > 0) {
        return 0;
    }

    $hash = password_hash('AuraFit123!', PASSWORD_DEFAULT);
    $workoutJson = json_encode([
        'weekly_schedule' => [
            ['day' => 'Monday', 'focus' => 'Strength', 'exercises' => [
                ['id' => 'w1', 'name' => 'Barbell Squat', 'sets' => 4, 'reps' => '8'],
                ['id' => 'w2', 'name' => 'Bench Press', 'sets' => 4, 'reps' => '8'],
            ]],
        ],
    ], JSON_UNESCAPED_UNICODE);

    $mealJson = json_encode([
        'meals' => [
            ['id' => 'm1', 'name' => 'Breakfast', 'items' => 'Oats, eggs, berries'],
            ['id' => 'm2', 'name' => 'Lunch', 'items' => 'Chicken, rice, greens'],
        ],
    ], JSON_UNESCAPED_UNICODE);

    $demoUsers = [
        ['Marcus Reed', 'marcus.reed@aurafit.demo', 'male', 'gain_weight_muscle', 'athletic', 'gym', 'pro', 82, 178, 420, 14],
        ['Elena Vasquez', 'elena.vasquez@aurafit.demo', 'female', 'lose_weight', 'toned', 'gym', 'intermediate', 62, 165, 310, 9],
        ['James Okonkwo', 'james.okonkwo@aurafit.demo', 'male', 'body_toning', 'lean', 'gym', 'intermediate', 75, 182, 385, 11],
        ['Sofia Chen', 'sofia.chen@aurafit.demo', 'female', 'lose_weight', 'slim', 'home', 'beginner', 58, 160, 180, 5],
        ['Tyler Brooks', 'tyler.brooks@aurafit.demo', 'male', 'gain_weight_muscle', 'muscular', 'gym', 'pro', 88, 185, 510, 18],
        ['Aisha Khan', 'aisha.khan@aurafit.demo', 'female', 'body_toning', 'athletic', 'gym', 'intermediate', 64, 168, 290, 7],
        ['Diego Morales', 'diego.morales@aurafit.demo', 'male', 'lose_weight', 'lean', 'home', 'beginner', 78, 175, 220, 4],
        ['Priya Nair', 'priya.nair@aurafit.demo', 'female', 'gain_weight_muscle', 'curvy', 'gym', 'intermediate', 68, 170, 340, 8],
        ['Liam O\'Connor', 'liam.oconnor@aurafit.demo', 'male', 'body_toning', 'athletic', 'gym', 'pro', 80, 180, 455, 15],
        ['Zara Williams', 'zara.williams@aurafit.demo', 'female', 'lose_weight', 'toned', 'home', 'beginner', 55, 162, 150, 3],
    ];

    $userStmt = $pdo->prepare(
        'INSERT INTO users (full_name, email, phone, password_hash, membership_plan) VALUES (?, ?, NULL, ?, ?)'
    );
    $profileStmt = $pdo->prepare(
        'INSERT INTO user_profiles (
            user_id, gender, height_cm, weight_kg, bmi, bmi_category,
            fitness_goal, body_type_goal, workout_environment, experience_level,
            ai_recommendation, onboarding_completed, workout_plan, meal_plan, plan_generated_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?, NOW())'
    );
    $boardStmt = $pdo->prepare(
        'INSERT INTO aurafit_leaderboard (user_id, total_points, streak_days) VALUES (?, ?, ?)'
    );

    $created = 0;
    foreach ($demoUsers as $row) {
        [$name, $email, $gender, $goal, $body, $env, $level, $weight, $height, $points, $streak] = $row;
        $userStmt->execute([$name, $email, $hash, 'none']);
        $userId = (int) $pdo->lastInsertId();
        $bmi = round($weight / (($height / 100) ** 2), 1);
        $bmiCat = $bmi < 18.5 ? 'underweight' : ($bmi < 25 ? 'normal' : ($bmi < 30 ? 'overweight' : 'obese'));
        $profileStmt->execute([
            $userId, $gender, $height, $weight, $bmi, $bmiCat,
            $goal, $body, $env, $level,
            'AuraFit demo athlete — train hard, stay consistent.',
            $workoutJson, $mealJson,
        ]);
        $boardStmt->execute([$userId, $points, $streak]);
        $created++;
    }

    return $created;
}

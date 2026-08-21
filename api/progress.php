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
$date = $_GET['date'] ?? date('Y-m-d');

try {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $progress = getDailyProgress($userId, $date);
        $stats = getWeeklyProgressStats($userId);
        ensureLeaderboardRow($userId);
        $board = getLeaderboardEntry($userId);
        echo json_encode([
            'success' => true,
            'data' => $progress,
            'stats' => $stats,
            'aura' => [
                'total_points' => (int)($board['total_points'] ?? 0),
                'streak_days' => (int)($board['streak_days'] ?? 0),
            ],
        ]);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'error' => 'Method not allowed']);
        exit;
    }

    $input = json_decode(file_get_contents('php://input') ?: '{}', true);
    if (!is_array($input)) {
        throw new RuntimeException('Invalid request.');
    }

    requireCsrfApi($input);

    $type = $input['type'] ?? '';
    $itemId = trim((string)($input['id'] ?? ''));
    $completed = !empty($input['completed']);
    $progressDate = $input['date'] ?? date('Y-m-d');

    if (!in_array($type, ['exercise', 'meal'], true) || $itemId === '') {
        throw new RuntimeException('Invalid progress item.');
    }

    $progress = getDailyProgress($userId, $progressDate);
    $key = $type === 'exercise' ? 'completed_exercises' : 'completed_meals';
    $list = $progress[$key];

    if ($completed) {
        if (!in_array($itemId, $list, true)) {
            $list[] = $itemId;
        }
    } else {
        $list = array_values(array_filter($list, fn($id) => $id !== $itemId));
    }

    $progress[$key] = $list;
    saveDailyProgress($userId, $progressDate, $progress['completed_exercises'], $progress['completed_meals']);

    $totals = getUserPlanTotals($userId);
    $totalExercises = $totals['total_exercises'];
    $totalMeals = $totals['total_meals'];
    $doneEx = count($progress['completed_exercises']);
    $doneMeals = count($progress['completed_meals']);

    $overallPct = calculateDailyCompletionPct($doneEx, $totalExercises, $doneMeals, $totalMeals);
    $exercisePct = $totalExercises ? (int) round($doneEx / $totalExercises * 100) : 0;
    $mealPct = $totalMeals ? (int) round($doneMeals / $totalMeals * 100) : 0;

    $aura = syncAuraPoints($userId, $progressDate, $overallPct);
    $stats = getWeeklyProgressStats($userId);

    echo json_encode([
        'success' => true,
        'data' => $progress,
        'stats' => $stats,
        'aura' => $aura,
        'completion' => [
            'overall_pct' => $overallPct,
            'exercises_pct' => $exercisePct,
            'meals_pct' => $mealPct,
        ],
    ]);
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

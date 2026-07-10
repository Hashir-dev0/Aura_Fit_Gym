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
ensureLeaderboardRow($userId);

$rankings = getLeaderboardRankings(25);
$me = getLeaderboardEntry($userId);
$myRank = getUserLeaderboardRank($userId);

echo json_encode([
    'success' => true,
    'rankings' => $rankings,
    'me' => [
        'rank' => $myRank,
        'total_points' => (int)($me['total_points'] ?? 0),
        'streak_days' => (int)($me['streak_days'] ?? 0),
    ],
]);

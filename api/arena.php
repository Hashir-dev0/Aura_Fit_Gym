<?php
declare(strict_types=1);

header('Content-Type: application/json');

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/arena.php';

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

// ── CSRF protection for POST mutations ──
if ($method === 'POST' || (!empty($input) && $_SERVER['REQUEST_METHOD'] === 'POST')) {
    requireCsrfApi($input);
}

try {
    switch ($action) {
        case 'feed':
            echo json_encode([
                'success' => true,
                'challenges' => getActiveChallenges(),
                'global_members' => getGlobalCommunityMembers(40),
                'active_attempt' => getUserActiveAttempt($userId),
                'invites' => getRecentInvites($userId),
            ]);
            break;

        case 'start':
            $challengeId = (int) ($input['challenge_id'] ?? 0);
            if ($challengeId <= 0) {
                throw new RuntimeException('Invalid challenge.');
            }
            $active = getUserActiveAttempt($userId);
            if ($active && (int) $active['challenge_id'] !== $challengeId) {
                throw new RuntimeException('Finish your current challenge first.');
            }
            $attempt = $active ?: startChallengeAttempt($userId, $challengeId);
            echo json_encode(['success' => true, 'attempt' => enrichAttempt($attempt)]);
            break;

        case 'rep':
            $attemptId = (int) ($input['attempt_id'] ?? 0);
            $delta = (int) ($input['delta'] ?? 1);
            $attempt = recordChallengeRep($userId, $attemptId, $delta);
            echo json_encode(['success' => true, 'attempt' => $attempt]);
            break;

        case 'sync':
            $attemptId = (int) ($input['attempt_id'] ?? 0);
            $elapsed = (int) ($input['elapsed_seconds'] ?? 0);
            $attempt = syncChallengeElapsed($userId, $attemptId, $elapsed);
            echo json_encode(['success' => true, 'attempt' => $attempt]);
            break;

        case 'complete':
            $attemptId = (int) ($input['attempt_id'] ?? 0);
            $attempt = completeChallengeAttempt($userId, $attemptId, 'completed');
            echo json_encode(['success' => true, 'attempt' => $attempt]);
            break;

        case 'invite':
            $email = trim($input['email'] ?? '');
            $invite = createFriendInvite($userId, $email);
            echo json_encode(['success' => true, 'invite' => $invite]);
            break;

        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Invalid action']);
    }
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

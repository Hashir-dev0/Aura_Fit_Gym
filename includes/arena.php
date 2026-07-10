<?php
declare(strict_types=1);

require_once __DIR__ . '/fitness.php';
require_once __DIR__ . '/leaderboard.php';

function ensureDailyChallenges(): void
{
    $db = getDB();
    $stmt = $db->query(
        "SELECT COUNT(*) AS c FROM community_challenges
         WHERE status = 'active' AND DATE(created_at) = CURDATE()"
    );
    if ((int) ($stmt->fetch()['c'] ?? 0) > 0) {
        return;
    }

    $templates = [
        [
            'title' => '100 Push-ups in 30 min',
            'description' => 'Aura AI challenge: hit 100 push-ups before the timer ends. Tap +1 for each rep.',
            'exercise_type' => 'pushups',
            'target_reps' => 100,
            'duration_seconds' => 1800,
        ],
        [
            'title' => '75 Burpees in 20 min',
            'description' => 'High-intensity global challenge — every rep counts toward the community goal.',
            'exercise_type' => 'burpees',
            'target_reps' => 75,
            'duration_seconds' => 1200,
        ],
        [
            'title' => '150 Squats in 25 min',
            'description' => 'Leg burner for the AuraFit arena. Start the timer and track each squat.',
            'exercise_type' => 'squats',
            'target_reps' => 150,
            'duration_seconds' => 1500,
        ],
    ];

    $insert = $db->prepare(
        'INSERT INTO community_challenges
         (title, description, exercise_type, target_reps, duration_seconds, ai_generated, status, expires_at)
         VALUES (?, ?, ?, ?, ?, 1, ?, DATE_ADD(NOW(), INTERVAL 7 DAY))'
    );

    foreach ($templates as $t) {
        $insert->execute([
            $t['title'], $t['description'], $t['exercise_type'],
            $t['target_reps'], $t['duration_seconds'], 'active',
        ]);
    }
}

function getActiveChallenges(): array
{
    ensureDailyChallenges();
    $stmt = getDB()->query(
        'SELECT id, title, description, exercise_type, target_reps, duration_seconds, created_at
         FROM community_challenges
         WHERE status = \'active\'
         ORDER BY id DESC
         LIMIT 12'
    );
    $rows = $stmt->fetchAll();
    foreach ($rows as &$row) {
        $row['participant_count'] = getChallengeParticipantCount((int) $row['id']);
        $row['duration_label'] = formatDurationLabel((int) $row['duration_seconds']);
    }
    return $rows;
}

function getChallengeParticipantCount(int $challengeId): int
{
    $stmt = getDB()->prepare(
        'SELECT COUNT(DISTINCT user_id) AS c FROM challenge_attempts WHERE challenge_id = ?'
    );
    $stmt->execute([$challengeId]);
    return (int) ($stmt->fetch()['c'] ?? 0);
}

function getUserActiveAttempt(int $userId): ?array
{
    $stmt = getDB()->prepare(
        'SELECT a.*, c.title, c.exercise_type, c.target_reps, c.duration_seconds
         FROM challenge_attempts a
         INNER JOIN community_challenges c ON c.id = a.challenge_id
         WHERE a.user_id = ? AND a.status = \'active\'
         ORDER BY a.started_at DESC
         LIMIT 1'
    );
    $stmt->execute([$userId]);
    $row = $stmt->fetch();
    return $row ? enrichAttempt($row) : null;
}

function startChallengeAttempt(int $userId, int $challengeId): array
{
    $existing = getDB()->prepare(
        'SELECT id FROM challenge_attempts WHERE user_id = ? AND challenge_id = ? AND status = \'active\''
    );
    $existing->execute([$userId, $challengeId]);
    if ($row = $existing->fetch()) {
        return getAttemptById((int) $row['id'], $userId);
    }

    $ch = getDB()->prepare('SELECT * FROM community_challenges WHERE id = ? AND status = \'active\'');
    $ch->execute([$challengeId]);
    $challenge = $ch->fetch();
    if (!$challenge) {
        throw new RuntimeException('Challenge not found or expired.');
    }

    $stmt = getDB()->prepare(
        'INSERT INTO challenge_attempts (challenge_id, user_id, status, reps_completed, started_at)
         VALUES (?, ?, \'active\', 0, NOW())'
    );
    $stmt->execute([$challengeId, $userId]);
    return getAttemptById((int) getDB()->lastInsertId(), $userId);
}

function getAttemptById(int $attemptId, int $userId): array
{
    $stmt = getDB()->prepare(
        'SELECT a.*, c.title, c.exercise_type, c.target_reps, c.duration_seconds
         FROM challenge_attempts a
         INNER JOIN community_challenges c ON c.id = a.challenge_id
         WHERE a.id = ? AND a.user_id = ?'
    );
    $stmt->execute([$attemptId, $userId]);
    $row = $stmt->fetch();
    if (!$row) {
        throw new RuntimeException('Attempt not found.');
    }
    return enrichAttempt($row);
}

function enrichAttempt(array $row): array
{
    $started = strtotime($row['started_at']);
    $elapsed = max(0, time() - $started);
    $limit = (int) $row['duration_seconds'];
    $row['elapsed_seconds'] = min($elapsed, $limit);
    $row['remaining_seconds'] = max(0, $limit - $elapsed);
    $row['time_expired'] = $elapsed >= $limit;
    $row['target_met'] = (int) $row['reps_completed'] >= (int) $row['target_reps'];
    return $row;
}

function recordChallengeRep(int $userId, int $attemptId, int $delta = 1): array
{
    $attempt = getAttemptById($attemptId, $userId);
    if ($attempt['status'] !== 'active') {
        throw new RuntimeException('This challenge is already finished.');
    }

    $attempt = enrichAttempt($attempt);
    if ($attempt['time_expired']) {
        return completeChallengeAttempt($userId, $attemptId, 'expired');
    }

    $newReps = min(
        (int) $attempt['target_reps'],
        (int) $attempt['reps_completed'] + max(1, $delta)
    );
    $elapsed = (int) $attempt['elapsed_seconds'];

    $upd = getDB()->prepare(
        'UPDATE challenge_attempts SET reps_completed = ?, elapsed_seconds = ? WHERE id = ? AND user_id = ?'
    );
    $upd->execute([$newReps, $elapsed, $attemptId, $userId]);

    if ($newReps >= (int) $attempt['target_reps']) {
        return completeChallengeAttempt($userId, $attemptId, 'completed');
    }

    return getAttemptById($attemptId, $userId);
}

function syncChallengeElapsed(int $userId, int $attemptId, int $elapsedSeconds): array
{
    $attempt = getAttemptById($attemptId, $userId);
    if ($attempt['status'] !== 'active') {
        return $attempt;
    }

    $limit = (int) $attempt['duration_seconds'];
    $elapsed = min($limit, max(0, $elapsedSeconds));

    $upd = getDB()->prepare(
        'UPDATE challenge_attempts SET elapsed_seconds = ? WHERE id = ? AND user_id = ?'
    );
    $upd->execute([$elapsed, $attemptId, $userId]);

    if ($elapsed >= $limit) {
        return completeChallengeAttempt($userId, $attemptId, 'expired');
    }

    return getAttemptById($attemptId, $userId);
}

function completeChallengeAttempt(int $userId, int $attemptId, string $status = 'completed'): array
{
    if (!in_array($status, ['completed', 'expired'], true)) {
        $status = 'completed';
    }

    $attempt = getAttemptById($attemptId, $userId);
    $bonus = 0;
    if ($status === 'completed' && (int) $attempt['reps_completed'] >= (int) $attempt['target_reps']) {
        $bonus = 25;
    } elseif ((int) $attempt['reps_completed'] >= (int) ($attempt['target_reps'] * 0.5)) {
        $bonus = 10;
    }

    $upd = getDB()->prepare(
        'UPDATE challenge_attempts SET status = ?, finished_at = NOW(), elapsed_seconds = ?
         WHERE id = ? AND user_id = ?'
    );
    $upd->execute([
        $status,
        (int) $attempt['elapsed_seconds'],
        $attemptId,
        $userId,
    ]);

    if ($bonus > 0) {
        ensureLeaderboardRow($userId);
        $pts = getDB()->prepare(
            'UPDATE aurafit_leaderboard SET total_points = total_points + ? WHERE user_id = ?'
        );
        $pts->execute([$bonus, $userId]);
    }

    $result = getAttemptById($attemptId, $userId);
    $result['points_earned'] = $bonus;
    return $result;
}

function getGlobalCommunityMembers(int $limit = 30): array
{
    $stmt = getDB()->prepare(
        'SELECT u.id AS user_id, u.full_name, u.email,
                p.fitness_goal, p.experience_level,
                l.total_points, l.streak_days,
                (SELECT c.title FROM challenge_attempts a
                 INNER JOIN community_challenges c ON c.id = a.challenge_id
                 WHERE a.user_id = u.id AND a.status = \'active\'
                 LIMIT 1) AS active_challenge
         FROM users u
         INNER JOIN user_profiles p ON p.user_id = u.id AND p.onboarding_completed = 1
         LEFT JOIN aurafit_leaderboard l ON l.user_id = u.id
         ORDER BY l.total_points DESC, u.full_name ASC
         LIMIT ?'
    );
    $stmt->bindValue(1, $limit, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll();

    foreach ($rows as &$row) {
        $row['initials'] = strtoupper(substr($row['full_name'], 0, 1));
        $row['is_demo'] = str_ends_with($row['email'], '@aurafit.demo');
        $row['goal_label'] = fitnessGoalLabel($row['fitness_goal'] ?? '') ?: 'Athlete';
        $row['total_points'] = (int) ($row['total_points'] ?? 0);
        $row['streak_days'] = (int) ($row['streak_days'] ?? 0);
        $totals = getUserPlanTotals((int) $row['user_id']);
        $progress = getDailyProgress((int) $row['user_id']);
        $row['today_pct'] = calculateDailyCompletionPct(
            count($progress['completed_exercises']),
            $totals['total_exercises'],
            count($progress['completed_meals']),
            $totals['total_meals']
        );
    }

    return $rows;
}

function createFriendInvite(int $userId, string $email): array
{
    $email = strtolower(trim($email));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('Please enter a valid email address.');
    }

    $user = currentUser();
    if ($user && strtolower($user['email']) === $email) {
        throw new RuntimeException('You cannot invite yourself.');
    }

    $code = 'AURA-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));

    $stmt = getDB()->prepare(
        'INSERT INTO friend_invites (inviter_id, friend_email, invite_code) VALUES (?, ?, ?)'
    );
    $stmt->execute([$userId, $email, $code]);

    $protocol  = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host      = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $base      = $protocol . '://' . $host;
    $registerUrl = $base . '/Aura_Fit_Gym/register.php?invite=' . urlencode($code);

    // Attempt to send invite email
    $inviterName = $user['full_name'] ?? 'An AuraFit member';
    $subject     = $inviterName . ' invited you to AuraFit Arena!';
    $body        = "Hi there!\n\n"
        . $inviterName . " wants to train with you on AuraFit Gym.\n\n"
        . "Click the link below to register and join the Arena:\n"
        . $registerUrl . "\n\n"
        . "Your invite code: " . $code . "\n\n"
        . "See you in the gym!\n— The AuraFit Team";
    $headers = 'From: noreply@aurafit.local' . "\r\n" .
               'X-Mailer: PHP/' . phpversion();

    @mail($email, $subject, $body, $headers);

    return [
        'invite_code'  => $code,
        'friend_email' => $email,
        'register_url' => $registerUrl,
    ];
}

function getRecentInvites(int $userId, int $limit = 5): array
{
    $stmt = getDB()->prepare(
        'SELECT friend_email, invite_code, status, created_at
         FROM friend_invites WHERE inviter_id = ? ORDER BY created_at DESC LIMIT ?'
    );
    $stmt->bindValue(1, $userId, PDO::PARAM_INT);
    $stmt->bindValue(2, $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * Returns accepted friends for a user (bidirectional via friend_invites).
 */
function getFriendsList(int $userId): array
{
    // Accepted invites WHERE this user is the inviter OR the accepted user
    $stmt = getDB()->prepare(
        "SELECT
            CASE WHEN fi.inviter_id = ? THEN fi.accepted_by_user_id ELSE fi.inviter_id END AS friend_id,
            u.full_name, u.email,
            l.total_points, l.streak_days,
            fi.invite_code
         FROM friend_invites fi
         INNER JOIN users u ON u.id = CASE WHEN fi.inviter_id = ? THEN fi.accepted_by_user_id ELSE fi.inviter_id END
         LEFT JOIN aurafit_leaderboard l ON l.user_id = u.id
         WHERE fi.status = 'accepted'
           AND (fi.inviter_id = ? OR fi.accepted_by_user_id = ?)
         ORDER BY u.full_name ASC"
    );
    $stmt->execute([$userId, $userId, $userId, $userId]);
    $rows = $stmt->fetchAll();
    foreach ($rows as &$row) {
        $row['initials']     = strtoupper(substr($row['full_name'], 0, 1));
        $row['total_points'] = (int)($row['total_points'] ?? 0);
        $row['streak_days']  = (int)($row['streak_days']  ?? 0);
    }
    return $rows;
}

/**
 * Returns pending challenge invites sent to this user by friends.
 */
function getFriendChallengesForUser(int $userId): array
{
    if (!tableExists('friend_challenge_invites')) return [];
    $stmt = getDB()->prepare(
        "SELECT fci.id, fci.from_user_id, fci.challenge_id, fci.status, fci.created_at,
                u.full_name AS from_name,
                c.title AS challenge_title, c.target_reps, c.duration_seconds
         FROM friend_challenge_invites fci
         INNER JOIN users u ON u.id = fci.from_user_id
         INNER JOIN community_challenges c ON c.id = fci.challenge_id
         WHERE fci.to_user_id = ? AND fci.status = 'pending'
         ORDER BY fci.created_at DESC LIMIT 10"
    );
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

/**
 * Send a challenge invite to a friend.
 */
function sendFriendChallenge(int $fromUserId, int $toUserId, int $challengeId): array
{
    if (!tableExists('friend_challenge_invites')) {
        throw new RuntimeException('Challenge invites table not set up. Run the DB migration.');
    }
    // Verify they are friends
    $friends = getFriendsList($fromUserId);
    $isFriend = array_filter($friends, fn($f) => (int)$f['friend_id'] === $toUserId);
    if (empty($isFriend)) {
        throw new RuntimeException('You can only challenge your friends.');
    }
    $stmt = getDB()->prepare(
        'INSERT INTO friend_challenge_invites (from_user_id, to_user_id, challenge_id) VALUES (?, ?, ?)'
    );
    $stmt->execute([$fromUserId, $toUserId, $challengeId]);
    return ['id' => (int)getDB()->lastInsertId(), 'status' => 'pending'];
}

/**
 * Mark a friend_invite as accepted and link the registered user.
 */
function acceptFriendInviteByCode(string $code, int $newUserId): bool
{
    $code = strtoupper(trim($code));
    $stmt = getDB()->prepare(
        "SELECT id FROM friend_invites WHERE invite_code = ? AND status = 'pending'"
    );
    $stmt->execute([$code]);
    $row = $stmt->fetch();
    if (!$row) return false;

    $upd = getDB()->prepare(
        "UPDATE friend_invites SET status = 'accepted', accepted_by_user_id = ? WHERE id = ?"
    );
    $upd->execute([$newUserId, (int)$row['id']]);
    return true;
}

/**
 * Returns pending invites sent TO this user's email (not yet accepted).
 */
function getPendingReceivedInvites(string $email): array
{
    $stmt = getDB()->prepare(
        "SELECT fi.invite_code, fi.created_at, u.full_name AS inviter_name
         FROM friend_invites fi
         INNER JOIN users u ON u.id = fi.inviter_id
         WHERE fi.friend_email = ? AND fi.status = 'pending'
         ORDER BY fi.created_at DESC LIMIT 5"
    );
    $stmt->execute([strtolower(trim($email))]);
    return $stmt->fetchAll();
}

/** Check if a table exists (used for graceful degradation). */
function tableExists(string $table): bool
{
    try {
        $stmt = getDB()->prepare('SELECT 1 FROM ' . $table . ' LIMIT 1');
        $stmt->execute();
        return true;
    } catch (\Throwable) {
        return false;
    }
}

function formatDurationLabel(int $seconds): string
{
    if ($seconds >= 3600) {
        return (int) floor($seconds / 3600) . ' hr';
    }
    return (int) round($seconds / 60) . ' min';
}

function formatTimerClock(int $seconds): string
{
    $m = (int) floor($seconds / 60);
    $s = $seconds % 60;
    return sprintf('%02d:%02d', $m, $s);
}

<?php
declare(strict_types=1);

require_once __DIR__ . '/fitness.php';

function ensureLeaderboardRow(int $userId): void
{
    $stmt = getDB()->prepare('SELECT user_id FROM aurafit_leaderboard WHERE user_id = ?');
    $stmt->execute([$userId]);
    if (!$stmt->fetch()) {
        $insert = getDB()->prepare('INSERT INTO aurafit_leaderboard (user_id) VALUES (?)');
        $insert->execute([$userId]);
    }
}

function calculateDailyCompletionPct(int $completedExercises, int $totalExercises, int $completedMeals, int $totalMeals): int
{
    $total = $totalExercises + $totalMeals;
    if ($total === 0) {
        return 0;
    }
    return (int) min(100, round(($completedExercises + $completedMeals) / $total * 100));
}

function getUserPlanTotals(int $userId): array
{
    $profile = getUserProfile($userId);
    $workoutPlan = decodePlanJson($profile['workout_plan'] ?? null);
    $mealPlan = decodePlanJson($profile['meal_plan'] ?? null);
    $today = getTodayWorkout($workoutPlan);

    return [
        'total_exercises' => count($today['exercises'] ?? []),
        'total_meals' => count($mealPlan['meals'] ?? []),
    ];
}

function getDailyPointsLog(int $userId, string $date): ?array
{
    $stmt = getDB()->prepare(
        'SELECT completion_pct, streak_bonus_awarded FROM daily_points_log WHERE user_id = ? AND progress_date = ?'
    );
    $stmt->execute([$userId, $date]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function syncAuraPoints(int $userId, string $date, int $completionPct): array
{
    ensureLeaderboardRow($userId);

    $log = getDailyPointsLog($userId, $date);
    $oldPct = (int)($log['completion_pct'] ?? 0);
    $bonusAlready = (int)($log['streak_bonus_awarded'] ?? 0) === 1;

    $pointsDelta = max(0, $completionPct - $oldPct);
    $bonusPoints = 0;
    $bonusAwarded = false;

    if ($completionPct >= 100 && !$bonusAlready) {
        $bonusPoints = 50;
        $bonusAwarded = true;
    }

    $totalAdd = $pointsDelta + $bonusPoints;

    if ($totalAdd > 0 || $completionPct !== $oldPct || $bonusAwarded) {
        $upd = getDB()->prepare(
            'UPDATE aurafit_leaderboard SET total_points = total_points + ? WHERE user_id = ?'
        );
        $upd->execute([$totalAdd, $userId]);
    }

    if ($completionPct >= 100) {
        updateStreak($userId, $date);
    }

    $stmt = getDB()->prepare(
        'INSERT INTO daily_points_log (user_id, progress_date, completion_pct, streak_bonus_awarded)
         VALUES (?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE
           completion_pct = VALUES(completion_pct),
           streak_bonus_awarded = GREATEST(streak_bonus_awarded, VALUES(streak_bonus_awarded)),
           updated_at = CURRENT_TIMESTAMP'
    );
    $stmt->execute([
        $userId,
        $date,
        $completionPct,
        ($bonusAlready || $bonusAwarded) ? 1 : 0,
    ]);

    $board = getLeaderboardEntry($userId);

    return [
        'points_earned' => $totalAdd,
        'completion_pct' => $completionPct,
        'streak_bonus' => $bonusPoints,
        'total_points' => (int)($board['total_points'] ?? 0),
        'streak_days' => (int)($board['streak_days'] ?? 0),
    ];
}

function updateStreak(int $userId, string $date): void
{
    $stmt = getDB()->prepare('SELECT streak_days, last_perfect_date FROM aurafit_leaderboard WHERE user_id = ?');
    $stmt->execute([$userId]);
    $row = $stmt->fetch();
    if (!$row) {
        return;
    }

    $last = $row['last_perfect_date'] ?? null;
    if ($last === $date) {
        return;
    }

    $yesterday = date('Y-m-d', strtotime($date . ' -1 day'));
    $newStreak = 1;
    if ($last === $yesterday) {
        $newStreak = (int)$row['streak_days'] + 1;
    }

    $upd = getDB()->prepare(
        'UPDATE aurafit_leaderboard SET streak_days = ?, last_perfect_date = ? WHERE user_id = ?'
    );
    $upd->execute([$newStreak, $date, $userId]);
}

function getLeaderboardEntry(int $userId): ?array
{
    $stmt = getDB()->prepare(
        'SELECT user_id, total_points, streak_days, last_perfect_date FROM aurafit_leaderboard WHERE user_id = ?'
    );
    $stmt->execute([$userId]);
    return $stmt->fetch() ?: null;
}

function getLeaderboardRankings(int $limit = 25): array
{
    $stmt = getDB()->prepare(
        'SELECT l.user_id, l.total_points, l.streak_days, u.full_name, u.email
         FROM aurafit_leaderboard l
         INNER JOIN users u ON u.id = l.user_id
         INNER JOIN user_profiles p ON p.user_id = l.user_id AND p.onboarding_completed = 1
         ORDER BY l.total_points DESC, l.streak_days DESC, u.full_name ASC
         LIMIT ?'
    );
    $stmt->bindValue(1, $limit, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll();

    $maxPoints = 1;
    foreach ($rows as $r) {
        $maxPoints = max($maxPoints, (int)$r['total_points']);
    }

    $rank = 0;
    foreach ($rows as &$row) {
        $rank++;
        $row['rank'] = $rank;
        $row['initials'] = strtoupper(substr($row['full_name'], 0, 1));
        $row['progress_pct'] = $maxPoints > 0
            ? (int) round((int)$row['total_points'] / $maxPoints * 100)
            : 0;
        if ($rank === 1) {
            $row['badge'] = 'gold';
        } elseif ($rank === 2) {
            $row['badge'] = 'silver';
        } elseif ($rank === 3) {
            $row['badge'] = 'bronze';
        } else {
            $row['badge'] = '';
        }
    }

    return $rows;
}

function getUserLeaderboardRank(int $userId): int
{
    $entry = getLeaderboardEntry($userId);
    if (!$entry) {
        return 0;
    }
    $stmt = getDB()->prepare(
        'SELECT COUNT(*) + 1 AS rank FROM aurafit_leaderboard
         WHERE total_points > ? OR (total_points = ? AND user_id < ?)'
    );
    $pts = (int)$entry['total_points'];
    $stmt->execute([$pts, $pts, $userId]);
    return (int)($stmt->fetch()['rank'] ?? 1);
}

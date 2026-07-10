<?php
declare(strict_types=1);

/**
 * RecoverySystem — Core engine for Recovery & Readiness scoring.
 * Standalone module: depends only on config/database.php.
 */
require_once __DIR__ . '/../config/database.php';

/* ────────────────────────── Weights ────────────────────────── */
define('RECOVERY_WEIGHT_SLEEP_HOURS',    0.30);
define('RECOVERY_WEIGHT_SLEEP_QUALITY',  0.20);
define('RECOVERY_WEIGHT_ENERGY',         0.20);
define('RECOVERY_WEIGHT_SORENESS',       0.15);
define('RECOVERY_WEIGHT_STRESS',         0.10);
define('RECOVERY_WEIGHT_PREV_INTENSITY', 0.05);

/* ────────────────────────── Submit / Upsert ────────────────────────── */

/**
 * Save (or update) a daily recovery log and return calculated scores.
 */
function submitRecoveryLog(int $userId, string $date, array $input): array
{
    $sleepHours       = clamp((float)($input['sleep_hours'] ?? 0), 0, 12);
    $sleepQuality     = clamp((int)($input['sleep_quality'] ?? 3), 1, 5);
    $energyLevel      = clamp((int)($input['energy_level'] ?? 3), 1, 5);
    $stressLevel      = clamp((int)($input['stress_level'] ?? 3), 1, 5);
    $sorenessLevel    = clamp((int)($input['soreness_level'] ?? 3), 1, 5);
    $prevIntensity    = clamp((int)($input['previous_intensity'] ?? 3), 1, 5);

    // Optional smartwatch fields
    $rhr       = isset($input['resting_heart_rate']) ? (int)$input['resting_heart_rate'] : null;
    $hrv       = isset($input['hrv']) ? (float)$input['hrv'] : null;
    $steps     = isset($input['steps']) ? (int)$input['steps'] : null;
    $calories  = isset($input['calories_burned']) ? (int)$input['calories_burned'] : null;
    $swSource  = $input['smartwatch_source'] ?? null;

    // ── Calculate Recovery Score ──
    $recoveryScore = calculateRecoveryScore(
        $sleepHours, $sleepQuality, $energyLevel,
        $sorenessLevel, $stressLevel, $prevIntensity,
        $rhr, $hrv
    );

    // ── Calculate Readiness Score (uses recovery + trend + fatigue) ──
    $readinessScore = calculateReadinessScore($userId, $recoveryScore, $date);

    $status = readinessStatus($readinessScore);

    // ── Upsert ──
    $sql = 'INSERT INTO recovery_logs
              (user_id, log_date, sleep_hours, sleep_quality, energy_level,
               stress_level, soreness_level, previous_intensity,
               resting_heart_rate, hrv, steps, calories_burned, smartwatch_source,
               recovery_score, readiness_score, status)
            VALUES
              (:uid, :dt, :sh, :sq, :el, :sl, :stl, :pi,
               :rhr, :hrv, :steps, :cal, :sw,
               :rs, :rds, :stat)
            ON DUPLICATE KEY UPDATE
              sleep_hours = VALUES(sleep_hours),
              sleep_quality = VALUES(sleep_quality),
              energy_level = VALUES(energy_level),
              stress_level = VALUES(stress_level),
              soreness_level = VALUES(soreness_level),
              previous_intensity = VALUES(previous_intensity),
              resting_heart_rate = VALUES(resting_heart_rate),
              hrv = VALUES(hrv),
              steps = VALUES(steps),
              calories_burned = VALUES(calories_burned),
              smartwatch_source = VALUES(smartwatch_source),
              recovery_score = VALUES(recovery_score),
              readiness_score = VALUES(readiness_score),
              status = VALUES(status)';

    $db = getDB();
    $stmt = $db->prepare($sql);
    $stmt->execute([
        ':uid'   => $userId,
        ':dt'    => $date,
        ':sh'    => $sleepHours,
        ':sq'    => $sleepQuality,
        ':el'    => $energyLevel,
        ':sl'    => $stressLevel,
        ':stl'   => $sorenessLevel,
        ':pi'    => $prevIntensity,
        ':rhr'   => $rhr,
        ':hrv'   => $hrv,
        ':steps' => $steps,
        ':cal'   => $calories,
        ':sw'    => $swSource,
        ':rs'    => $recoveryScore,
        ':rds'   => $readinessScore,
        ':stat'  => $status,
    ]);

    return [
        'date'            => $date,
        'recovery_score'  => $recoveryScore,
        'readiness_score' => $readinessScore,
        'status'          => $status,
        'status_label'    => statusLabel($status),
    ];
}

/* ────────────────────────── Score Calculations ────────────────────────── */

/**
 * Recovery Score (0–100): weighted formula from daily inputs.
 * Smartwatch data (RHR / HRV) adjusts the score when available.
 */
function calculateRecoveryScore(
    float $sleepHours,
    int   $sleepQuality,
    int   $energy,
    int   $soreness,
    int   $stress,
    int   $prevIntensity,
    ?int  $rhr = null,
    ?float $hrv = null
): int {
    // Normalize each input to 0-100
    $sleepScore    = ($sleepHours / 12) * 100;                      // 0-12 → 0-100
    $qualityScore  = (($sleepQuality - 1) / 4) * 100;               // 1-5  → 0-100
    $energyScore   = (($energy - 1) / 4) * 100;
    $sorenessScore = (1 - ($soreness - 1) / 4) * 100;               // inverted: low soreness = high score
    $stressScore   = (1 - ($stress - 1) / 4) * 100;                 // inverted
    $intensityScore = (1 - ($prevIntensity - 1) / 4) * 100;         // inverted

    $base =
        $sleepScore    * RECOVERY_WEIGHT_SLEEP_HOURS +
        $qualityScore  * RECOVERY_WEIGHT_SLEEP_QUALITY +
        $energyScore   * RECOVERY_WEIGHT_ENERGY +
        $sorenessScore * RECOVERY_WEIGHT_SORENESS +
        $stressScore   * RECOVERY_WEIGHT_STRESS +
        $intensityScore * RECOVERY_WEIGHT_PREV_INTENSITY;

    // ── Smartwatch adjustments (optional) ──
    if ($rhr !== null) {
        // RHR 40-60 optimal, >80 fatigued
        if ($rhr <= 60) {
            $base = min(100, $base + 5);
        } elseif ($rhr >= 80) {
            $base = max(0, $base - 8);
        } elseif ($rhr >= 70) {
            $base = max(0, $base - 3);
        }
    }

    if ($hrv !== null) {
        // HRV >60 good, <30 poor
        if ($hrv >= 60) {
            $base = min(100, $base + 5);
        } elseif ($hrv < 30) {
            $base = max(0, $base - 8);
        } elseif ($hrv < 45) {
            $base = max(0, $base - 3);
        }
    }

    return clamp((int)round($base), 0, 100);
}

/**
 * Readiness Score (0–100):
 *   60% today's recovery score
 *   20% 7-day trend (average recovery)
 *   10% workout consistency (days logged in last 7)
 *   10% fatigue accumulation (inverse of avg soreness+stress)
 */
function calculateReadinessScore(int $userId, int $todayRecovery, string $date): int
{
    $db = getDB();

    // ── 7-day average recovery ──
    $stmt = $db->prepare(
        'SELECT AVG(recovery_score) AS avg_rec,
                COUNT(*) AS days_logged,
                AVG(soreness_level) AS avg_sore,
                AVG(stress_level) AS avg_stress
         FROM recovery_logs
         WHERE user_id = :uid
           AND log_date BETWEEN DATE_SUB(:dt_from, INTERVAL 7 DAY) AND :dt_to'
    );
    $stmt->execute([':uid' => $userId, ':dt_from' => $date, ':dt_to' => $date]);
    $row = $stmt->fetch() ?: [];

    $avgRec    = (float)($row['avg_rec'] ?? $todayRecovery);
    $daysLogged = (int)($row['days_logged'] ?? 0);
    $avgSore   = (float)($row['avg_sore'] ?? 3);
    $avgStress = (float)($row['avg_stress'] ?? 3);

    // Recovery component (60%)
    $recoveryComponent = $todayRecovery;

    // Trend component (20%) — 7-day average recovery
    $trendComponent = $avgRec;

    // Consistency component (10%) — days logged out of 7
    $consistencyComponent = min(100, ($daysLogged / 7) * 100);

    // Fatigue component (10%) — low soreness+stress = high score
    $fatigueScore = (1 - (($avgSore - 1) / 4 + ($avgStress - 1) / 4) / 2) * 100;
    $fatigueComponent = clamp((int)round($fatigueScore), 0, 100);

    $readiness =
        $recoveryComponent    * 0.60 +
        $trendComponent       * 0.20 +
        $consistencyComponent * 0.10 +
        $fatigueComponent     * 0.10;

    return clamp((int)round($readiness), 0, 100);
}

/* ────────────────────────── Status Zones ────────────────────────── */

function readinessStatus(int $score): string
{
    if ($score >= 80) return 'green';
    if ($score >= 60) return 'yellow';
    return 'red';
}

function statusLabel(string $status): string
{
    return match ($status) {
        'green'  => 'Ready for Heavy Training',
        'yellow' => 'Moderate Training',
        'red'    => 'Recovery Recommended',
        default  => 'Unknown',
    };
}

function statusEmoji(string $status): string
{
    return match ($status) {
        'green'  => '🟢',
        'yellow' => '🟡',
        'red'    => '🔴',
        default  => '⚪',
    };
}

/* ────────────────────────── Queries ────────────────────────── */

/**
 * Get today's recovery log (or null).
 */
function getTodayRecovery(int $userId, ?string $date = null): ?array
{
    $date = $date ?? date('Y-m-d');
    $stmt = getDB()->prepare(
        'SELECT * FROM recovery_logs WHERE user_id = :uid AND log_date = :dt LIMIT 1'
    );
    $stmt->execute([':uid' => $userId, ':dt' => $date]);
    $row = $stmt->fetch();
    return $row ?: null;
}

/**
 * Get recovery history for the last N days.
 */
function getRecoveryHistory(int $userId, int $days = 7): array
{
    $stmt = getDB()->prepare(
        'SELECT log_date, sleep_hours, sleep_quality, energy_level,
                stress_level, soreness_level, previous_intensity,
                resting_heart_rate, hrv, steps, calories_burned,
                smartwatch_source,
                recovery_score, readiness_score, status
         FROM recovery_logs
         WHERE user_id = :uid
         ORDER BY log_date DESC
         LIMIT :lim'
    );
    $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
    $stmt->bindValue(':lim', $days, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll() ?: [];
}

/**
 * Get 7-day average stats for the AI insights engine.
 */
function getRecoveryStats(int $userId): array
{
    $stmt = getDB()->prepare(
        'SELECT
            AVG(recovery_score) AS avg_recovery,
            AVG(readiness_score) AS avg_readiness,
            AVG(sleep_hours) AS avg_sleep,
            AVG(soreness_level) AS avg_soreness,
            AVG(stress_level) AS avg_stress,
            AVG(resting_heart_rate) AS avg_rhr,
            AVG(hrv) AS avg_hrv,
            COUNT(*) AS days_logged,
            MIN(readiness_score) AS min_readiness,
            MAX(readiness_score) AS max_readiness
         FROM recovery_logs
         WHERE user_id = :uid
           AND log_date BETWEEN DATE_SUB(CURDATE(), INTERVAL 30 DAY) AND CURDATE()'
    );
    $stmt->execute([':uid' => $userId]);
    return $stmt->fetch() ?: [];
}

/* ────────────────────────── AI Insights Generator ────────────────────────── */

/**
 * Generate plain-text insights based on recovery patterns.
 * These can be read by the AI Coach module via the API.
 */
function generateRecoveryInsights(int $userId): array
{
    $stats = getRecoveryStats($userId);
    $history = getRecoveryHistory($userId, 14);
    $insights = [];

    if (empty($stats) || (int)($stats['days_logged'] ?? 0) === 0) {
        return ['Log your daily recovery data to receive personalized insights.'];
    }

    $avgSleep    = (float)($stats['avg_sleep'] ?? 0);
    $avgRecovery = (float)($stats['avg_recovery'] ?? 0);
    $avgSoreness = (float)($stats['avg_soreness'] ?? 3);
    $avgStress   = (float)($stats['avg_stress'] ?? 3);
    $avgRHR      = $stats['avg_rhr'] !== null ? (float)$stats['avg_rhr'] : null;
    $avgHRV      = $stats['avg_hrv'] !== null ? (float)$stats['avg_hrv'] : null;
    $daysLogged  = (int)($stats['days_logged'] ?? 0);

    // Sleep insight
    if ($avgSleep < 6) {
        $insights[] = "Your average sleep is {$avgSleep}h. Aim for 7–9 hours to significantly boost recovery.";
    } elseif ($avgSleep >= 7) {
        $insights[] = "Your recovery improves when sleep exceeds 7 hours — keep it up!";
    }

    // Soreness insight
    if ($avgSoreness >= 4) {
        $insights[] = "High muscle soreness detected recently. Consider adding a rest or active recovery day.";
    }

    // Stress insight
    if ($avgStress >= 4) {
        $insights[] = "Elevated stress levels may be hindering recovery. Try mindfulness or light yoga.";
    }

    // HRV insight (smartwatch)
    if ($avgHRV !== null) {
        if ($avgHRV >= 60) {
            $insights[] = "High HRV correlates with better performance days — your nervous system is well-recovered.";
        } elseif ($avgHRV < 35) {
            $insights[] = "Low HRV trend detected. This may indicate overtraining or insufficient recovery.";
        }
    }

    // RHR insight (smartwatch)
    if ($avgRHR !== null && $avgRHR >= 75) {
        $insights[] = "You may be overtraining based on recent resting heart rate increase (avg {$avgRHR} bpm).";
    }

    // Trend detection (last 3 days vs previous 7)
    if (count($history) >= 5) {
        $recent3 = array_slice($history, 0, 3);
        $prev7   = array_slice($history, 3, 7);
        $recentAvg = array_sum(array_column($recent3, 'recovery_score')) / count($recent3);
        $prevAvg   = array_sum(array_column($prev7, 'recovery_score')) / count($prev7);

        if ($recentAvg > $prevAvg + 10) {
            $insights[] = "Your recovery is trending upward — great time to push harder in training!";
        } elseif ($recentAvg < $prevAvg - 10) {
            $insights[] = "Recovery is declining. Consider deloading or taking extra rest days this week.";
        }
    }

    // Consistency
    if ($daysLogged >= 7) {
        $insights[] = "You've logged {$daysLogged} days of recovery data — consistent tracking leads to better insights.";
    }

    // Overall
    if ($avgRecovery >= 75) {
        $insights[] = "Your average recovery score is {$avgRecovery} — you're managing training load well.";
    } elseif ($avgRecovery < 50) {
        $insights[] = "Average recovery is only {$avgRecovery}. Review sleep, nutrition, and training volume.";
    }

    return $insights ?: ['Keep logging daily data for more personalized insights.'];
}

/**
 * Quick readiness recommendation for AI Coach integration.
 */
function getTrainingRecommendation(int $userId): array
{
    $today = getTodayRecovery($userId);

    if (!$today) {
        return [
            'ready'       => false,
            'recommendation' => 'No recovery data logged today. Submit your daily check-in first.',
            'readiness'   => null,
            'status'      => null,
        ];
    }

    $score  = (int)$today['readiness_score'];
    $status = $today['status'];

    $recommendation = match ($status) {
        'green'  => "Readiness is {$score}/100 — you're cleared for heavy training. Go all out!",
        'yellow' => "Readiness is {$score}/100 — moderate training recommended. Avoid max-effort sets.",
        'red'    => "Readiness is {$score}/100 — recovery day recommended. Light stretching or walk only.",
        default  => 'Submit your daily recovery check-in for a personalized recommendation.',
    };

    return [
        'ready'          => $status !== 'red',
        'recommendation' => $recommendation,
        'readiness'      => $score,
        'recovery'       => (int)$today['recovery_score'],
        'status'         => $status,
        'status_label'   => statusLabel($status),
        'emoji'          => statusEmoji($status),
    ];
}

/* ────────────────────────── Helpers ────────────────────────── */

function clamp(int|float $value, int|float $min, int|float $max): int|float
{
    return max($min, min($max, $value));
}

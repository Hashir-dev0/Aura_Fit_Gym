<?php
declare(strict_types=1);

/**
 * Recovery & Readiness API
 *
 * Endpoints (action-based, like existing arena.php):
 *   POST { action: "submit", ...data }   — Submit daily recovery log
 *   GET  ?action=today                    — Get today's recovery & readiness
 *   GET  ?action=history&days=7           — Get last N days history
 *   GET  ?action=insights                 — AI-generated recovery insights
 *   GET  ?action=recommendation           — Training recommendation for AI Coach
 *   GET  ?action=smartwatch               — List smartwatch providers + status
 *   POST { action: "connect", provider }  — Connect a smartwatch provider
 *   POST { action: "disconnect", provider } — Disconnect a smartwatch
 *   GET  ?action=overtraining             — Overtraining detection signals
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/recovery.php';
require_once __DIR__ . '/../includes/smartwatch.php';

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$userId = (int) $_SESSION['user_id'];
$method = $_SERVER['REQUEST_METHOD'];

// Parse input
$input = [];
if ($method === 'POST') {
    $raw = file_get_contents('php://input') ?: '{}';
    $input = json_decode($raw, true);
    if (!is_array($input)) {
        $input = [];
    }
}

$action = $input['action'] ?? $_GET['action'] ?? '';

// ── CSRF protection for POST mutations ──
if ($method === 'POST') {
    requireCsrfApi($input);
}

try {
    switch ($action) {

        /* ── Submit daily recovery data ── */
        case 'submit':
            if ($method !== 'POST') {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'POST required']);
                exit;
            }

            $date = $input['date'] ?? date('Y-m-d');

            // Merge optional smartwatch data if available
            $swData = fetchSmartwatchData($userId, $date);
            if ($swData !== null) {
                // Smartwatch data supplements manual input
                if (!isset($input['resting_heart_rate']) && isset($swData['resting_heart_rate'])) {
                    $input['resting_heart_rate'] = $swData['resting_heart_rate'];
                }
                if (!isset($input['hrv']) && isset($swData['hrv'])) {
                    $input['hrv'] = $swData['hrv'];
                }
                if (!isset($input['steps']) && isset($swData['steps'])) {
                    $input['steps'] = $swData['steps'];
                }
                if (!isset($input['calories_burned']) && isset($swData['calories_burned'])) {
                    $input['calories_burned'] = $swData['calories_burned'];
                }
                $input['smartwatch_source'] = $swData['provider'];
            }

            $result = submitRecoveryLog($userId, $date, $input);

            echo json_encode([
                'success' => true,
                'data'    => $result,
            ]);
            break;

        /* ── Get today's recovery & readiness ── */
        case 'today':
            $date = $_GET['date'] ?? date('Y-m-d');
            $log  = getTodayRecovery($userId, $date);

            if (!$log) {
                echo json_encode([
                    'success' => true,
                    'data'    => null,
                    'message' => 'No recovery data logged today.',
                ]);
                exit;
            }

            // Format for frontend
            echo json_encode([
                'success' => true,
                'data'    => [
                    'date'             => $log['log_date'],
                    'recovery_score'   => (int)$log['recovery_score'],
                    'readiness_score'  => (int)$log['readiness_score'],
                    'status'           => $log['status'],
                    'status_label'     => statusLabel($log['status']),
                    'status_emoji'     => statusEmoji($log['status']),
                    'inputs'           => [
                        'sleep_hours'       => (float)$log['sleep_hours'],
                        'sleep_quality'     => (int)$log['sleep_quality'],
                        'energy_level'      => (int)$log['energy_level'],
                        'stress_level'      => (int)$log['stress_level'],
                        'soreness_level'    => (int)$log['soreness_level'],
                        'previous_intensity' => (int)$log['previous_intensity'],
                    ],
                    'smartwatch'       => [
                        'resting_heart_rate' => $log['resting_heart_rate'] !== null ? (int)$log['resting_heart_rate'] : null,
                        'hrv'               => $log['hrv'] !== null ? (float)$log['hrv'] : null,
                        'steps'             => $log['steps'] !== null ? (int)$log['steps'] : null,
                        'calories_burned'   => $log['calories_burned'] !== null ? (int)$log['calories_burned'] : null,
                        'source'            => $log['smartwatch_source'],
                    ],
                ],
            ]);
            break;

        /* ── History (7 or 30 days) ── */
        case 'history':
            $days = (int)($_GET['days'] ?? 7);
            $days = max(1, min(90, $days));

            $history = getRecoveryHistory($userId, $days);

            // Format each entry
            $formatted = array_map(function ($row) {
                return [
                    'date'            => $row['log_date'],
                    'recovery_score'  => (int)$row['recovery_score'],
                    'readiness_score' => (int)$row['readiness_score'],
                    'status'          => $row['status'],
                    'sleep_hours'     => (float)$row['sleep_hours'],
                    'resting_heart_rate' => $row['resting_heart_rate'] !== null ? (int)$row['resting_heart_rate'] : null,
                    'hrv'             => $row['hrv'] !== null ? (float)$row['hrv'] : null,
                ];
            }, $history);

            // Reverse for chronological order (oldest first)
            $formatted = array_reverse($formatted);

            echo json_encode([
                'success' => true,
                'days'    => $days,
                'count'   => count($formatted),
                'data'    => $formatted,
            ]);
            break;

        /* ── AI Insights ── */
        case 'insights':
            $insights = generateRecoveryInsights($userId);

            echo json_encode([
                'success'  => true,
                'insights' => $insights,
            ]);
            break;

        /* ── Training Recommendation (for AI Coach) ── */
        case 'recommendation':
            $rec = getTrainingRecommendation($userId);

            echo json_encode([
                'success' => true,
                'data'    => $rec,
            ]);
            break;

        /* ── Smartwatch Providers (delegates to wearables module) ── */
        case 'smartwatch':
            $providers = getWearableProviders($userId);
            $status    = getWearableSyncStatus($userId);

            echo json_encode([
                'success'   => true,
                'providers' => $providers,
                'status'    => $status,
            ]);
            break;

        /* ── Connect Smartwatch → returns OAuth URL ── */
        case 'connect':
            if ($method !== 'POST') {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'POST required']);
                exit;
            }

            $provider = trim($input['provider'] ?? '');
            if ($provider === '') {
                throw new RuntimeException('Provider is required.');
            }

            $authUrl = getWearableAuthUrl($provider);
            echo json_encode([
                'success'  => true,
                'auth_url' => $authUrl,
                'provider' => $provider,
            ]);
            break;

        /* ── Disconnect Smartwatch ── */
        case 'disconnect':
            if ($method !== 'POST') {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'POST required']);
                exit;
            }

            $provider = trim($input['provider'] ?? '');
            if ($provider === '') {
                throw new RuntimeException('Provider is required.');
            }

            $result = disconnectWearable($userId, $provider);
            echo json_encode(['success' => true, 'data' => $result]);
            break;

        /* ── Trigger wearable sync ── */
        case 'sync':
            $provider = trim($input['provider'] ?? $_GET['provider'] ?? '');
            if (empty($provider)) {
                $connections = getAllConnections($userId);
                $active = array_filter($connections, fn($c) => (int)$c['is_active'] === 1);
                $provider = !empty($active) ? array_key_first($active) : '';
            }
            if (empty($provider)) {
                throw new RuntimeException('No active wearable to sync.');
            }
            $syncResult = syncWearableData($userId, $provider);
            echo json_encode([
                'success' => true,
                'data'    => $syncResult,
            ]);
            break;

        /* ── Wearable live data + status ── */
        case 'wearable_status':
            $status = getWearableSyncStatus($userId);
            echo json_encode(['success' => true, 'data' => $status]);
            break;

        /* ── Overtraining Detection ── */
        case 'overtraining':
            $signals = detectOvertrainingSignals($userId);

            echo json_encode([
                'success' => true,
                'signals' => $signals,
                'count'   => count($signals),
            ]);
            break;

        /* ── Simulator Mode: populate dummy biometrics for live demo ── */
        case 'simulate':
            if ($method !== 'POST') {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'POST required']);
                exit;
            }

            $date = $input['date'] ?? date('Y-m-d');

            // Generate realistic randomized biometric data
            $simData = [
                'sleep_hours'          => round(6.5 + (mt_rand(0, 30) / 10), 1),       // 6.5–9.5h
                'sleep_quality'        => mt_rand(3, 5),                                  // 3–5
                'energy_level'         => mt_rand(3, 5),
                'soreness_level'       => mt_rand(1, 3),
                'stress_level'         => mt_rand(1, 3),
                'previous_intensity'   => mt_rand(2, 4),
                'resting_heart_rate'   => mt_rand(52, 68),                                // 52–68 bpm
                'hrv'                  => round(40 + (mt_rand(0, 350) / 10), 1),          // 40–75 ms
                'steps'                => mt_rand(4500, 12000),
                'calories_burned'      => mt_rand(1800, 3200),
                'smartwatch_source'    => 'simulator',
            ];

            $result = submitRecoveryLog($userId, $date, $simData);

            echo json_encode([
                'success'    => true,
                'data'       => $result,
                'simulated'  => $simData,
                'message'    => 'Simulator data injected successfully.',
            ]);
            break;

        default:
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error'   => 'Invalid action. Use: submit, today, history, insights, recommendation, smartwatch, connect, disconnect, overtraining',
            ]);
    }
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

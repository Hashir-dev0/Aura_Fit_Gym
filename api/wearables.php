<?php
declare(strict_types=1);

/**
 * Wearables API — OAuth flow + sync endpoints.
 *
 * Endpoints:
 *   GET  ?action=auth_url&provider=fitbit       → Get OAuth URL to redirect user
 *   GET  ?action=callback&code=...&state=...     → OAuth callback handler
 *   POST { action: "disconnect", provider }      → Disconnect a provider
 *   GET  ?action=sync&provider=fitbit            → Trigger manual sync
 *   GET  ?action=status                          → Full wearable connection status
 *   GET  ?action=providers                       → List all providers + status
 *   GET  ?action=overtraining                    → Overtraining detection signals
 *   GET  ?action=live_data                       → Get latest synced wearable data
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

$input = [];
if ($method === 'POST') {
    $raw = file_get_contents('php://input') ?: '{}';
    $input = json_decode($raw, true);
    if (!is_array($input)) $input = [];
}

$action   = $input['action'] ?? $_GET['action'] ?? '';
$provider = $input['provider'] ?? $_GET['provider'] ?? '';

// ── CSRF protection for POST mutations ──
if ($method === 'POST') {
    requireCsrfApi($input);
}

try {
    switch ($action) {

        /* ── Get OAuth URL for a provider ── */
        case 'auth_url':
            if (empty($provider)) {
                throw new RuntimeException('Provider parameter is required.');
            }
            $url = getWearableAuthUrl($provider);
            echo json_encode([
                'success'   => true,
                'auth_url'  => $url,
                'provider'  => $provider,
            ]);
            break;

        /* ── OAuth Callback (browser redirects here) ── */
        case 'callback':
            $code  = $_GET['code'] ?? $_POST['code'] ?? '';
            $state = $_GET['state'] ?? $_POST['state'] ?? '';
            $prov  = $_GET['provider'] ?? $_POST['provider'] ?? '';

            if (empty($code)) {
                $error = $_GET['error'] ?? 'unknown';
                // Redirect back to dashboard with error
                header('Location: ../dashboard.php?tab=recovery&sw_error=' . urlencode($error));
                exit;
            }

            // Validate CSRF state
            $sessionState = $_SESSION['wearable_oauth_state'] ?? '';
            $sessionProv  = $_SESSION['wearable_oauth_provider'] ?? '';
            unset($_SESSION['wearable_oauth_state'], $_SESSION['wearable_oauth_provider']);

            if (!empty($sessionState) && $state !== $sessionState) {
                throw new RuntimeException('Invalid OAuth state — possible CSRF attack.');
            }

            $targetProvider = $prov ?: $sessionProv;
            if (empty($targetProvider)) {
                throw new RuntimeException('Could not determine provider from callback.');
            }

            $result = handleOAuthCallback($targetProvider, $code);

            // Redirect to dashboard with success
            header('Location: ../dashboard.php?tab=recovery&sw_connected=' . urlencode($targetProvider));
            exit;

        /* ── Disconnect a provider ── */
        case 'disconnect':
            if (empty($provider)) {
                throw new RuntimeException('Provider parameter is required.');
            }
            $result = disconnectWearable($userId, $provider);
            echo json_encode(['success' => true, 'data' => $result]);
            break;

        /* ── Trigger manual sync ── */
        case 'sync':
            if (empty($provider)) {
                // Sync from primary active provider
                $connections = getAllConnections($userId);
                $active = array_filter($connections, fn($c) => (int)$c['is_active'] === 1);
                if (empty($active)) {
                    throw new RuntimeException('No active wearable connections.');
                }
                $provider = array_key_first($active);
            }

            $syncResult = syncWearableData($userId, $provider);
            echo json_encode([
                'success' => true,
                'data'    => $syncResult,
                'message' => $syncResult ? 'Sync completed successfully' : 'No data returned from device',
            ]);
            break;

        /* ── Full status (for live dashboard) ── */
        case 'status':
            $status = getWearableSyncStatus($userId);
            echo json_encode([
                'success' => true,
                'data'    => $status,
            ]);
            break;

        /* ── List all providers ── */
        case 'providers':
            $providers = getWearableProviders($userId);
            echo json_encode([
                'success'   => true,
                'providers' => $providers,
            ]);
            break;

        /* ── Overtraining signals ── */
        case 'overtraining':
            $signals = detectOvertrainingSignals($userId);
            echo json_encode([
                'success' => true,
                'signals' => $signals,
                'count'   => count($signals),
            ]);
            break;

        /* ── Get latest synced data ── */
        case 'live_data':
            $data = fetchSmartwatchData($userId);
            $status = getWearableSyncStatus($userId);

            echo json_encode([
                'success'       => true,
                'data'          => $data,
                'status'        => $status,
                'has_wearable'  => $data !== null,
            ]);
            break;

        /* ── Update sync frequency ── */
        case 'set_frequency':
            if ($method !== 'POST') {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'POST required']);
                exit;
            }
            if (empty($provider)) {
                throw new RuntimeException('Provider parameter is required.');
            }
            $minutes = (int)($input['minutes'] ?? 15);
            $minutes = max(5, min(1440, $minutes)); // 5 min to 24h

            getDB()->prepare(
                'UPDATE smartwatch_connections SET sync_frequency_minutes = :min WHERE user_id = :uid AND provider = :prov'
            )->execute([':min' => $minutes, ':uid' => $userId, ':prov' => $provider]);

            echo json_encode([
                'success'  => true,
                'provider' => $provider,
                'sync_frequency_minutes' => $minutes,
            ]);
            break;

        default:
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error'   => 'Invalid action. Use: auth_url, callback, disconnect, sync, status, providers, overtraining, live_data, set_frequency',
            ]);
    }
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

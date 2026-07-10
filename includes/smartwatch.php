<?php
declare(strict_types=1);

/**
 * WearableService — Real smartwatch integration with OAuth 2.0 + live API calls.
 *
 * Supports: Fitbit, Garmin Connect, Google Fit, Apple Health, Samsung Health
 * Features:
 *   - Real OAuth 2.0 authorization code flow
 *   - AES-256-CBC encrypted token storage
 *   - Automatic token refresh
 *   - Live data fetching with normalized schema
 *   - Data quality scoring
 *   - Sync logging + audit trail
 *   - Overtraining detection from wearable signals
 *
 * Depends only on config/database.php + config/wearables.php.
 */
require_once __DIR__ . '/../config/database.php';

$wearablesConfig = require __DIR__ . '/../config/wearables.php';
define('WEARABLE_CFG', $wearablesConfig);

/* ═══════════════════════════ CRYPTO ═══════════════════════════ */

function encryptToken(string $plain): array
{
    $key = substr(hash('sha256', WEARABLE_CFG['encryption_key'], true), 0, 32);
    $iv  = random_bytes(16);
    $encrypted = openssl_encrypt($plain, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv);
    return [
        'ciphertext' => base64_encode($encrypted),
        'iv'         => bin2hex($iv),
    ];
}

function decryptToken(string $ciphertext, string $ivHex): string
{
    $key = substr(hash('sha256', WEARABLE_CFG['encryption_key'], true), 0, 32);
    $iv  = hex2bin($ivHex);
    $decrypted = openssl_decrypt(base64_decode($ciphertext), 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv);
    if ($decrypted === false) {
        throw new RuntimeException('Token decryption failed');
    }
    return $decrypted;
}

/* ═══════════════════════════ OAUTH FLOW ═══════════════════════════ */

/**
 * Build the real OAuth authorization URL for a provider.
 */
function getWearableAuthUrl(string $provider): string
{
    $cfg = getProviderConfig($provider);
    if (empty($cfg['client_id'])) {
        throw new RuntimeException("{$cfg['name']} is not configured. Set API credentials in environment variables.");
    }

    $state = bin2hex(random_bytes(32));
    // Store state for CSRF validation
    $_SESSION['wearable_oauth_state'] = $state;
    $_SESSION['wearable_oauth_provider'] = $provider;

    $params = array_merge($cfg['auth_extra'] ?? [], [
        'client_id'    => $cfg['client_id'],
        'redirect_uri' => WEARABLE_CFG['redirect_uri'] . '&provider=' . urlencode($provider),
        'scope'        => $cfg['scopes'],
        'state'        => $state,
    ]);

    if ($provider === 'fitbit') {
        $params['code_challenge'] = '';
        $params['code_challenge_method'] = 'plain';
    }

    return $cfg['auth_url'] . '?' . http_build_query($params);
}

/**
 * Handle the OAuth callback: exchange code for tokens, store encrypted.
 */
function handleOAuthCallback(string $provider, string $code): array
{
    $cfg = getProviderConfig($provider);

    // Exchange authorization code for access token
    $tokenData = exchangeCodeForToken($cfg, $code, $provider);

    $accessToken  = $tokenData['access_token'] ?? '';
    $refreshToken = $tokenData['refresh_token'] ?? null;
    $expiresIn    = (int)($tokenData['expires_in'] ?? 3600);
    $expiresAt    = date('Y-m-d H:i:s', time() + $expiresIn);
    $scope        = $tokenData['scope'] ?? $cfg['scopes'];

    if (empty($accessToken)) {
        throw new RuntimeException('No access token received from ' . $cfg['name']);
    }

    // Encrypt tokens before storage
    $encAccess = encryptToken($accessToken);
    $encRefresh = null;
    if ($refreshToken) {
        $encRefresh = encryptToken($refreshToken);
    }

    $userId = (int)$_SESSION['user_id'];

    $sql = 'INSERT INTO smartwatch_connections
              (user_id, provider, encrypted_token, encryption_iv, refresh_token,
               scopes_granted, token_expires_at, oauth_state, data_quality)
            VALUES (:uid, :prov, :etok, :eiv, :rtok, :scope, :exp, :state, :dq)
            ON DUPLICATE KEY UPDATE
              encrypted_token = VALUES(encrypted_token),
              encryption_iv   = VALUES(encryption_iv),
              refresh_token   = VALUES(refresh_token),
              scopes_granted  = VALUES(scopes_granted),
              token_expires_at = VALUES(token_expires_at),
              oauth_state     = VALUES(oauth_state),
              data_quality    = VALUES(data_quality),
              is_active       = 1,
              connected_at    = NOW(),
              sync_error      = NULL';

    getDB()->prepare($sql)->execute([
        ':uid'   => $userId,
        ':prov'  => $provider,
        ':etok'  => $encAccess['ciphertext'],
        ':eiv'   => $encAccess['iv'],
        ':rtok'  => $encRefresh ? $encRefresh['ciphertext'] . '|' . $encRefresh['iv'] : null,
        ':scope' => $scope,
        ':exp'   => $expiresAt,
        ':state' => 'connected',
        ':dq'    => 'partial',
    ]);

    // Trigger initial sync
    $syncResult = syncWearableData($userId, $provider);

    return [
        'provider'   => $provider,
        'name'       => $cfg['name'],
        'connected'  => true,
        'scopes'     => $scope,
        'initial_sync' => $syncResult,
    ];
}

/**
 * Exchange OAuth code for tokens via provider's token endpoint.
 */
function exchangeCodeForToken(array $cfg, string $code, string $provider): array
{
    $params = [
        'grant_type'    => 'authorization_code',
        'code'          => $code,
        'redirect_uri'  => WEARABLE_CFG['redirect_uri'] . '&provider=' . urlencode($provider),
        'client_id'     => $cfg['client_id'],
    ];

    // Fitbit uses Basic auth instead of client_secret in body
    $headers = ['Content-Type: application/x-www-form-urlencoded'];
    if ($provider === 'fitbit') {
        $headers[] = 'Authorization: Basic ' . base64_encode($cfg['client_id'] . ':' . $cfg['client_secret']);
    } else {
        $params['client_secret'] = $cfg['client_secret'];
    }

    return httpPost($cfg['token_url'], $params, $headers);
}

/**
 * Refresh an expired OAuth token.
 */
function refreshOAuthToken(int $userId, string $provider): string
{
    $conn = getConnection($userId, $provider);
    if (!$conn || !$conn['refresh_token']) {
        throw new RuntimeException("No refresh token available for {$provider}");
    }

    // Decrypt refresh token
    $parts = explode('|', $conn['refresh_token']);
    if (count($parts) !== 2) {
        throw new RuntimeException('Invalid refresh token format');
    }
    $refreshToken = decryptToken($parts[0], $parts[1]);

    $cfg = getProviderConfig($provider);

    $params = [
        'grant_type'    => 'refresh_token',
        'refresh_token' => $refreshToken,
        'client_id'     => $cfg['client_id'],
    ];

    $headers = ['Content-Type: application/x-www-form-urlencoded'];
    if ($provider === 'fitbit') {
        $headers[] = 'Authorization: Basic ' . base64_encode($cfg['client_id'] . ':' . $cfg['client_secret']);
    } else {
        $params['client_secret'] = $cfg['client_secret'];
    }

    $tokenData = httpPost($cfg['token_url'], $params, $headers);

    $newAccess  = $tokenData['access_token'] ?? '';
    $newRefresh = $tokenData['refresh_token'] ?? $refreshToken;
    $expiresIn  = (int)($tokenData['expires_in'] ?? 3600);

    if (empty($newAccess)) {
        throw new RuntimeException('Token refresh failed — no access token returned');
    }

    // Re-encrypt and store
    $encAccess  = encryptToken($newAccess);
    $encRefresh = encryptToken($newRefresh);

    getDB()->prepare(
        'UPDATE smartwatch_connections
         SET encrypted_token = :etok, encryption_iv = :eiv,
             refresh_token = :rtok, token_expires_at = :exp
         WHERE user_id = :uid AND provider = :prov'
    )->execute([
        ':etok'  => $encAccess['ciphertext'],
        ':eiv'   => $encAccess['iv'],
        ':rtok'  => $encRefresh['ciphertext'] . '|' . $encRefresh['iv'],
        ':exp'   => date('Y-m-d H:i:s', time() + $expiresIn),
        ':uid'   => $userId,
        ':prov'  => $provider,
    ]);

    return $newAccess;
}

/* ═══════════════════════════ DATA SYNC ═══════════════════════════ */

/**
 * Sync wearable data from a provider's API.
 * Returns normalized health data or null on failure.
 */
function syncWearableData(int $userId, string $provider, ?string $date = null): ?array
{
    $date = $date ?? date('Y-m-d');
    $startTime = microtime(true);

    $accessToken = getValidAccessToken($userId, $provider);
    if (!$accessToken) {
        logSync($userId, $provider, 'error', null, 'No valid access token', $startTime);
        return null;
    }

    try {
        $rawData = fetchLiveProviderData($accessToken, $provider, $date);
        if ($rawData === null) {
            logSync($userId, $provider, 'error', null, 'No data returned from API', $startTime);
            return null;
        }

        $normalized = normalizeWearableData($rawData, $provider, $date);

        // Determine data quality
        $quality = assessDataQuality($normalized);

        // Store sync result in connection record
        getDB()->prepare(
            'UPDATE smartwatch_connections
             SET last_sync_at = NOW(),
                 last_sync_data = :data,
                 data_quality = :qual,
                 sync_error = NULL
             WHERE user_id = :uid AND provider = :prov'
        )->execute([
            ':data'  => json_encode($normalized),
            ':qual'  => $quality,
            ':uid'   => $userId,
            ':prov'  => $provider,
        ]);

        // Also write wearable data into recovery_logs if available
        mergeWearableIntoRecovery($userId, $normalized);

        logSync($userId, $provider, 'success', $normalized, null, $startTime);
        return $normalized;

    } catch (Throwable $e) {
        // Store error
        getDB()->prepare(
            'UPDATE smartwatch_connections SET sync_error = :err WHERE user_id = :uid AND provider = :prov'
        )->execute([':err' => $e->getMessage(), ':uid' => $userId, ':prov' => $provider]);

        logSync($userId, $provider, 'error', null, $e->getMessage(), $startTime);
        return null;
    }
}

/**
 * Get a valid (non-expired) access token, refreshing if needed.
 */
function getValidAccessToken(int $userId, string $provider): ?string
{
    $conn = getConnection($userId, $provider);
    if (!$conn) return null;

    // Check if token is still valid
    if ($conn['token_expires_at'] && strtotime($conn['token_expires_at']) > time() + 60) {
        // Token still valid
        if ($conn['encrypted_token'] && $conn['encryption_iv']) {
            return decryptToken($conn['encrypted_token'], $conn['encryption_iv']);
        }
        return $conn['access_token']; // fallback for old records
    }

    // Token expired — try refresh
    if ($conn['refresh_token']) {
        try {
            return refreshOAuthToken($userId, $provider);
        } catch (Throwable $e) {
            return null;
        }
    }

    return null;
}

/**
 * Fetch raw data from a specific provider's API.
 */
function fetchLiveProviderData(string $accessToken, string $provider, string $date): ?array
{
    $cfg = getProviderConfig($provider);
    $headers = ["Authorization: Bearer {$accessToken}"];

    switch ($provider) {
        case 'fitbit':
            return fetchFitbitData($cfg['api_base'], $headers, $date);

        case 'google_fit':
            return fetchGoogleFitData($cfg['api_base'], $headers, $date);

        case 'garmin':
            return fetchGarminData($cfg['api_base'], $headers, $date);

        case 'samsung_health':
            return fetchSamsungData($cfg['api_base'], $headers, $date);

        case 'apple_health':
            // Apple HealthKit is device-side only — no server API
            // Data must be pushed from iOS app to our endpoint
            return null;

        default:
            return null;
    }
}

/* ─── Fitbit API ─── */
function fetchFitbitData(string $apiBase, array $headers, string $date): array
{
    $dateFmt = date('Y-m-d', strtotime($date));

    // Fetch activities (steps, calories)
    $activities = httpGet("{$apiBase}/activities/date/{$dateFmt}.json", $headers);

    // Fetch sleep
    $sleep = httpGet("{$apiBase}/sleep/date/{$dateFmt}.json", $headers);

    // Fetch heart rate intraday
    $heart = httpGet("{$apiBase}/activities/heart/date/{$dateFmt}.json", $headers);

    return [
        'activities' => $activities,
        'sleep'      => $sleep,
        'heart'      => $heart,
    ];
}

/* ─── Google Fit API ─── */
function fetchGoogleFitData(string $apiBase, array $headers, string $date): array
{
    $startMs = strtotime($date) * 1000;
    $endMs   = $startMs + 86400000; // +24h

    $headers[] = 'Content-Type: application/json';

    $body = json_encode([
        'aggregateBy' => [
            ['dataType' => ['name' => 'com.google.step_count.delta']],
            ['dataType' => ['name' => 'com.google.calories.expended']],
            ['dataType' => ['name' => 'com.google.heart_rate.bpm']],
            ['dataType' => ['name' => 'com.google.sleep.segment']],
        ],
        'bucketByTime' => ['durationMillis' => 86400000],
        'startTimeMillis' => $startMs,
        'endTimeMillis'   => $endMs,
    ]);

    $result = httpPostRaw("{$apiBase}/dataset:aggregate", $body, $headers);
    return ['aggregate' => $result];
}

/* ─── Garmin API ─── */
function fetchGarminData(string $apiBase, array $headers, string $date): array
{
    $startSec = strtotime($date);
    $endSec   = $startSec + 86400;

    $dailies = httpGet(
        "{$apiBase}/dailies?uploadStartTimeInSeconds={$startSec}&uploadEndTimeInSeconds={$endSec}",
        $headers
    );

    $hrv = httpGet(
        "{$apiBase}/hrv?uploadStartTimeInSeconds={$startSec}&uploadEndTimeInSeconds={$endSec}",
        $headers
    );

    $sleep = httpGet(
        "{$apiBase}/sleeps?uploadStartTimeInSeconds={$startSec}&uploadEndTimeInSeconds={$endSec}",
        $headers
    );

    return ['dailies' => $dailies, 'hrv' => $hrv, 'sleep' => $sleep];
}

/* ─── Samsung Health API ─── */
function fetchSamsungData(string $apiBase, array $headers, string $date): array
{
    $startSec = strtotime($date);
    $endSec   = $startSec + 86400;

    $steps = httpGet("{$apiBase}/step-count?startTime={$startSec}&endTime={$endSec}", $headers);
    $heart = httpGet("{$apiBase}/heart-rate?startTime={$startSec}&endTime={$endSec}", $headers);
    $sleep = httpGet("{$apiBase}/sleep?startTime={$startSec}&endTime={$endSec}", $headers);

    return ['steps' => $steps, 'heart' => $heart, 'sleep' => $sleep];
}

/* ═══════════════════════════ NORMALIZATION ═══════════════════════════ */

/**
 * Normalize raw provider data into a unified schema.
 */
function normalizeWearableData(array $raw, string $provider, string $date): array
{
    $normalized = [
        'provider'           => $provider,
        'date'               => $date,
        'resting_heart_rate' => null,
        'hrv'                => null,
        'sleep_hours'        => null,
        'steps'              => null,
        'calories_burned'    => null,
        'workout_heart_rate' => null,
    ];

    switch ($provider) {
        case 'fitbit':
            // Resting heart rate
            $hrArr = $raw['heart']['activities-heart'] ?? [];
            if (!empty($hrArr)) {
                $normalized['resting_heart_rate'] = (int)($hrArr[0]['value']['restingHeartRate'] ?? null);
            }
            // Steps & calories
            $steps = $raw['activities']['summary'] ?? [];
            $normalized['steps'] = (int)($steps['steps'] ?? null);
            $normalized['calories_burned'] = (int)($steps['caloriesOut'] ?? null);
            // Sleep
            $sleepArr = $raw['sleep']['sleep'] ?? [];
            if (!empty($sleepArr)) {
                $minutesAsleep = (int)($sleepArr[0]['minutesAsleep'] ?? 0);
                $normalized['sleep_hours'] = round($minutesAsleep / 60, 1);
            }
            break;

        case 'google_fit':
            $buckets = $raw['aggregate']['bucket'] ?? [];
            foreach ($buckets as $bucket) {
                foreach ($bucket['dataset'] ?? [] as $dataset) {
                    $points = $dataset['point'] ?? [];
                    foreach ($points as $point) {
                        $typeName = $point['dataTypeName'] ?? '';
                        $vals = $point['value'] ?? [];
                        if ($typeName === 'com.google.step_count.delta' && !empty($vals)) {
                            $normalized['steps'] = (int)($vals[0]['intVal'] ?? 0);
                        }
                        if ($typeName === 'com.google.calories.expended' && !empty($vals)) {
                            $normalized['calories_burned'] = (int)($vals[0]['fpVal'] ?? 0);
                        }
                        if ($typeName === 'com.google.heart_rate.bpm' && !empty($vals)) {
                            $normalized['resting_heart_rate'] = (int)($vals[0]['fpVal'] ?? 0);
                        }
                    }
                }
            }
            break;

        case 'garmin':
            $dailies = $raw['dailies']['dailies'] ?? [];
            if (!empty($dailies)) {
                $d = $dailies[0];
                $normalized['steps'] = (int)($d['steps'] ?? null);
                $normalized['calories_burned'] = (int)($d['totalKilocalories'] ?? null);
                $normalized['resting_heart_rate'] = (int)($d['restingHeartRate'] ?? null);
            }
            $hrvArr = $raw['hrv']['hrvReadings'] ?? [];
            if (!empty($hrvArr)) {
                $hrvValues = array_column($hrvArr, 'hrvValue');
                if (!empty($hrvValues)) {
                    $normalized['hrv'] = round(array_sum($hrvValues) / count($hrvValues), 1);
                }
            }
            $sleepArr = $raw['sleep']['sleeps'] ?? [];
            if (!empty($sleepArr)) {
                $durationSec = (int)($sleepArr[0]['duration'] ?? 0);
                $normalized['sleep_hours'] = round($durationSec / 3600, 1);
            }
            break;

        case 'samsung_health':
            $stepsArr = $raw['steps']['data'] ?? [];
            if (!empty($stepsArr)) {
                $normalized['steps'] = (int)($stepsArr[0]['count'] ?? null);
            }
            $heartArr = $raw['heart']['data'] ?? [];
            if (!empty($heartArr)) {
                $normalized['resting_heart_rate'] = (int)($heartArr[0]['min'] ?? null);
            }
            $sleepArr = $raw['sleep']['data'] ?? [];
            if (!empty($sleepArr)) {
                $durationMin = (int)($sleepArr[0]['duration'] ?? 0);
                $normalized['sleep_hours'] = round($durationMin / 60, 1);
            }
            break;
    }

    return $normalized;
}

/**
 * Assess data quality based on how many metrics were actually retrieved.
 */
function assessDataQuality(array $data): string
{
    $fields = ['resting_heart_rate', 'hrv', 'sleep_hours', 'steps', 'calories_burned'];
    $filled = 0;
    foreach ($fields as $f) {
        if ($data[$f] !== null) {
            $filled++;
        }
    }

    if ($filled >= 4) return 'high';
    if ($filled >= 2) return 'partial';
    return 'none';
}

/**
 * Merge wearable data into today's recovery_logs entry.
 */
function mergeWearableIntoRecovery(int $userId, array $wearable): void
{
    $date = $wearable['date'];

    // Check if recovery log exists
    $stmt = getDB()->prepare('SELECT id FROM recovery_logs WHERE user_id = :uid AND log_date = :dt');
    $stmt->execute([':uid' => $userId, ':dt' => $date]);
    $existing = $stmt->fetch();

    if ($existing) {
        // Update existing row with wearable data
        $updates = [];
        $params = [':uid' => $userId, ':dt' => $date];

        if ($wearable['resting_heart_rate'] !== null) {
            $updates[] = 'resting_heart_rate = :rhr';
            $params[':rhr'] = $wearable['resting_heart_rate'];
        }
        if ($wearable['hrv'] !== null) {
            $updates[] = 'hrv = :hrv';
            $params[':hrv'] = $wearable['hrv'];
        }
        if ($wearable['steps'] !== null) {
            $updates[] = 'steps = :steps';
            $params[':steps'] = $wearable['steps'];
        }
        if ($wearable['calories_burned'] !== null) {
            $updates[] = 'calories_burned = :cal';
            $params[':cal'] = $wearable['calories_burned'];
        }
        $updates[] = 'smartwatch_source = :src';
        $params[':src'] = $wearable['provider'];

        if (!empty($updates)) {
            getDB()->prepare(
                'UPDATE recovery_logs SET ' . implode(', ', $updates) .
                ' WHERE user_id = :uid AND log_date = :dt'
            )->execute($params);
        }
    } else {
        // Create new recovery log entry with wearable data only
        getDB()->prepare(
            'INSERT IGNORE INTO recovery_logs
              (user_id, log_date, resting_heart_rate, hrv, steps, calories_burned, smartwatch_source,
               recovery_score, readiness_score, status)
             VALUES (:uid, :dt, :rhr, :hrv, :steps, :cal, :src, 0, 0, "yellow")'
        )->execute([
            ':uid'   => $userId,
            ':dt'    => $date,
            ':rhr'   => $wearable['resting_heart_rate'],
            ':hrv'   => $wearable['hrv'],
            ':steps' => $wearable['steps'],
            ':cal'   => $wearable['calories_burned'],
            ':src'   => $wearable['provider'],
        ]);
    }
}

/* ═══════════════════════════ CONNECTION MANAGEMENT ═══════════════════════════ */

function getWearableProviders(int $userId): array
{
    $providerList = [
        'fitbit'         => ['name' => 'Fitbit',          'icon' => 'fitbit',    'color' => '#00B0B9'],
        'garmin'         => ['name' => 'Garmin Connect',  'icon' => 'garmin',    'color' => '#007CC3'],
        'google_fit'     => ['name' => 'Google Fit',      'icon' => 'googlefit', 'color' => '#4285F4'],
        'apple_health'   => ['name' => 'Apple Health',    'icon' => 'apple',     'color' => '#FF375F'],
        'samsung_health' => ['name' => 'Samsung Health',  'icon' => 'samsung',   'color' => '#1428A0'],
    ];

    $connections = getAllConnections($userId);

    $result = [];
    foreach ($providerList as $key => $info) {
        $conn = $connections[$key] ?? null;
        $connected = $conn && (int)$conn['is_active'] === 1;

        $result[] = [
            'id'              => $key,
            'name'            => $info['name'],
            'icon'            => $info['icon'],
            'color'           => $info['color'],
            'connected'       => $connected,
            'data_quality'    => $connected ? ($conn['data_quality'] ?? 'none') : 'none',
            'last_sync'       => $connected ? ($conn['last_sync_at'] ?? null) : null,
            'last_sync_data'  => $connected && $conn['last_sync_data']
                ? json_decode($conn['last_sync_data'], true) : null,
            'sync_frequency'  => $connected ? (int)($conn['sync_frequency_minutes'] ?? 15) : null,
            'sync_error'      => $connected ? ($conn['sync_error'] ?? null) : null,
            'scopes_granted'  => $connected ? ($conn['scopes_granted'] ?? '') : '',
            'connected_at'    => $connected ? ($conn['connected_at'] ?? null) : null,
            'configured'      => !empty(getProviderConfig($key)['client_id']),
        ];
    }
    return $result;
}

function disconnectWearable(int $userId, string $provider): array
{
    getDB()->prepare(
        'UPDATE smartwatch_connections SET is_active = 0 WHERE user_id = :uid AND provider = :prov'
    )->execute([':uid' => $userId, ':prov' => $provider]);

    return ['provider' => $provider, 'connected' => false];
}

function getWearableSyncStatus(int $userId): array
{
    $connections = getAllConnections($userId);
    $active = array_filter($connections, fn($c) => (int)$c['is_active'] === 1);

    if (empty($active)) {
        return [
            'has_device'       => false,
            'active_count'     => 0,
            'data_quality'     => 'none',
            'last_sync'        => null,
            'live_data'        => null,
            'mode'             => 'manual',
            'mode_description' => 'Using manual tracking (less accurate)',
        ];
    }

    // Use the most recently synced active connection
    usort($active, fn($a, $b) => strcmp($b['last_sync_at'] ?? '', $a['last_sync_at'] ?? ''));
    $primary = $active[0];

    $lastSyncData = null;
    if ($primary['last_sync_data']) {
        $lastSyncData = json_decode($primary['last_sync_data'], true);
    }

    // Check staleness: if no sync in 24h, downgrade to manual mode
    $stale = false;
    if ($primary['last_sync_at']) {
        $hoursSinceSync = (time() - strtotime($primary['last_sync_at'])) / 3600;
        $stale = $hoursSinceSync > 24;
    }

    $quality = $primary['data_quality'] ?? 'none';
    if ($stale) {
        $quality = 'none';
    }

    return [
        'has_device'       => true,
        'active_count'     => count($active),
        'primary_provider' => $primary['provider'],
        'data_quality'     => $quality,
        'quality_label'    => match($quality) {
            'high'    => '🟢 High Accuracy (continuous sync active)',
            'partial' => '🟡 Partial Data (some metrics missing)',
            'none'    => '🔴 No Device Data (manual mode only)',
            default   => 'Unknown',
        },
        'last_sync'        => $primary['last_sync_at'] ?? null,
        'stale'            => $stale,
        'live_data'        => $lastSyncData,
        'mode'             => $stale ? 'manual' : 'wearable',
        'mode_description' => $stale
            ? 'Last sync over 24h ago — using manual tracking'
            : 'Wearable data active — auto-syncing',
    ];
}

/* ═══════════════════════════ OVERTRAINING DETECTION ═══════════════════════════ */

function detectOvertrainingSignals(int $userId): array
{
    $signals = [];

    $stmt = getDB()->prepare(
        'SELECT resting_heart_rate, hrv, log_date
         FROM recovery_logs
         WHERE user_id = :uid AND resting_heart_rate IS NOT NULL
         ORDER BY log_date DESC LIMIT 14'
    );
    $stmt->execute([':uid' => $userId]);
    $rows = $stmt->fetchAll() ?: [];

    if (count($rows) < 3) return $signals;

    $recentRHR = array_slice(array_column($rows, 'resting_heart_rate'), 0, 3);
    $olderRHR  = array_slice(array_column($rows, 'resting_heart_rate'), 3, 7);

    if (!empty($olderRHR)) {
        $recentAvg = array_sum($recentRHR) / count($recentRHR);
        $olderAvg  = array_sum($olderRHR) / count($olderRHR);
        if ($recentAvg > $olderAvg + 5) {
            $signals[] = [
                'type'     => 'rhr_rising',
                'message'  => "Resting heart rate trending upward (" . round($recentAvg) . " bpm vs " . round($olderAvg) . " bpm avg). Possible overtraining.",
                'severity' => $recentAvg > $olderAvg + 10 ? 'high' : 'moderate',
            ];
        }
    }

    $hrvStmt = getDB()->prepare(
        'SELECT hrv FROM recovery_logs WHERE user_id = :uid AND hrv IS NOT NULL ORDER BY log_date DESC LIMIT 14'
    );
    $hrvStmt->execute([':uid' => $userId]);
    $hrvRows = $hrvStmt->fetchAll() ?: [];

    if (count($hrvRows) >= 5) {
        $recentHRV = array_slice(array_column($hrvRows, 'hrv'), 0, 3);
        $olderHRV  = array_slice(array_column($hrvRows, 'hrv'), 3, 7);
        if (!empty($olderHRV)) {
            $rAvg = array_sum($recentHRV) / count($recentHRV);
            $oAvg = array_sum($olderHRV) / count($olderHRV);
            if ($rAvg < $oAvg - 10) {
                $signals[] = [
                    'type'     => 'hrv_declining',
                    'message'  => "HRV declining (" . round($rAvg) . " ms vs " . round($oAvg) . " ms avg). Nervous system may be fatigued.",
                    'severity' => $rAvg < $oAvg - 20 ? 'high' : 'moderate',
                ];
            }
        }
    }

    $latest = $rows[0] ?? null;
    if ($latest && (int)$latest['resting_heart_rate'] >= 75) {
        $hrvVal = $latest['hrv'] ?? null;
        if ($hrvVal !== null && (float)$hrvVal < 35) {
            $signals[] = [
                'type'     => 'combined_overtraining',
                'message'  => "High RHR ({$latest['resting_heart_rate']} bpm) + Low HRV ({$hrvVal} ms) = strong overtraining signal. Consider rest.",
                'severity' => 'high',
            ];
        }
    }

    return $signals;
}

/**
 * Get the latest wearable data for use in recovery scoring.
 */
function fetchSmartwatchData(int $userId, ?string $date = null): ?array
{
    $date = $date ?? date('Y-m-d');
    $connections = getAllConnections($userId);
    $active = array_filter($connections, fn($c) => (int)$c['is_active'] === 1);

    if (empty($active)) return null;

    // Try to use cached last_sync_data first
    foreach ($active as $conn) {
        if ($conn['last_sync_data']) {
            $data = json_decode($conn['last_sync_data'], true);
            if ($data && ($data['date'] ?? '') === $date) {
                return $data;
            }
        }
    }

    // Try live sync from first available provider
    $priority = ['fitbit', 'garmin', 'google_fit', 'samsung_health', 'apple_health'];
    foreach ($priority as $provider) {
        if (isset($active[$provider])) {
            $data = syncWearableData($userId, $provider, $date);
            if ($data !== null) return $data;
        }
    }

    return null;
}

/* ═══════════════════════════ INTERNAL HELPERS ═══════════════════════════ */

function getProviderConfig(string $provider): array
{
    $cfg = WEARABLE_CFG['providers'][$provider] ?? null;
    if (!$cfg) {
        throw new RuntimeException("Unknown wearable provider: {$provider}");
    }
    return $cfg;
}

function getConnection(int $userId, string $provider): ?array
{
    $stmt = getDB()->prepare(
        'SELECT * FROM smartwatch_connections WHERE user_id = :uid AND provider = :prov LIMIT 1'
    );
    $stmt->execute([':uid' => $userId, ':prov' => $provider]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function getAllConnections(int $userId): array
{
    $stmt = getDB()->prepare('SELECT * FROM smartwatch_connections WHERE user_id = :uid');
    $stmt->execute([':uid' => $userId]);
    $rows = $stmt->fetchAll() ?: [];
    $map = [];
    foreach ($rows as $r) {
        $map[$r['provider']] = $r;
    }
    return $map;
}

function logSync(int $userId, string $provider, string $status, ?array $metrics, ?string $error, float $startTime): void
{
    $durationMs = (int)((microtime(true) - $startTime) * 1000);
    try {
        getDB()->prepare(
            'INSERT INTO wearable_sync_log (user_id, provider, sync_type, status, metrics_synced, error_message, duration_ms)
             VALUES (:uid, :prov, :stype, :stat, :met, :err, :dur)'
        )->execute([
            ':uid'   => $userId,
            ':prov'  => $provider,
            ':stype' => 'manual',
            ':stat'  => $status,
            ':met'   => $metrics ? json_encode($metrics) : null,
            ':err'   => $error,
            ':dur'   => $durationMs,
        ]);
    } catch (Throwable $e) {
        // Don't fail the main flow if logging fails
    }
}

/* ─── HTTP Helpers ─── */

function httpPost(string $url, array $params, array $headers = []): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => http_build_query($params),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err      = curl_error($ch);
    curl_close($ch);

    if ($err) {
        throw new RuntimeException("HTTP request failed: {$err}");
    }
    if ($httpCode >= 400) {
        throw new RuntimeException("API error (HTTP {$httpCode}): " . substr($response, 0, 500));
    }

    return json_decode($response, true) ?: [];
}

function httpPostRaw(string $url, string $body, array $headers = []): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $body,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err      = curl_error($ch);
    curl_close($ch);

    if ($err) {
        throw new RuntimeException("HTTP request failed: {$err}");
    }
    if ($httpCode >= 400) {
        throw new RuntimeException("API error (HTTP {$httpCode}): " . substr($response, 0, 500));
    }

    return json_decode($response, true) ?: [];
}

function httpGet(string $url, array $headers = []): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err      = curl_error($ch);
    curl_close($ch);

    if ($err) {
        throw new RuntimeException("HTTP request failed: {$err}");
    }
    if ($httpCode >= 400) {
        throw new RuntimeException("API error (HTTP {$httpCode}): " . substr($response, 0, 500));
    }

    return json_decode($response, true) ?: [];
}

/* ─── Back-compat shims (used by old recovery.php calls) ─── */

function getConnectedProviders(int $userId): array
{
    $all = getAllConnections($userId);
    $map = [];
    foreach ($all as $prov => $conn) {
        if ((int)$conn['is_active'] === 1) {
            $map[$prov] = $conn['last_sync_at'];
        }
    }
    return $map;
}

function connectSmartwatchProvider(int $userId, string $provider, ?string $accessToken = null, ?string $refreshToken = null, ?string $expiresAt = null): array
{
    // Legacy shim — redirect to OAuth flow
    return handleOAuthCallback($provider, $accessToken ?? '');
}

function disconnectSmartwatchProvider(int $userId, string $provider): array
{
    return disconnectWearable($userId, $provider);
}

function getSmartwatchProviders(int $userId): array
{
    return getWearableProviders($userId);
}

function getSmartwatchAuthUrl(string $provider): string
{
    return getWearableAuthUrl($provider);
}

function getProviderScopes(string $provider): string
{
    $cfg = WEARABLE_CFG['providers'][$provider] ?? null;
    return $cfg['scopes'] ?? '';
}

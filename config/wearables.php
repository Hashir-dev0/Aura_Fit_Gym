<?php
declare(strict_types=1);

/**
 * Wearable API Credentials Configuration
 *
 * Set these via environment variables or .env file.
 * NEVER hardcode real secrets in source code.
 *
 * Usage in .env (or server environment):
 *   FITBIT_CLIENT_ID=your_client_id
 *   FITBIT_CLIENT_SECRET=your_client_secret
 *   GARMIN_CONSUMER_KEY=your_key
 *   ...
 */

// Base URL for OAuth callbacks (adjust for your domain)
$baseUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http')
    . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
$basePath = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/\\');

// Load local secrets (gitignored) if present.
$secretsPath = __DIR__ . '/secrets.local.php';
$secrets = file_exists($secretsPath) ? require $secretsPath : [];
$encryptionKey = $secrets['wearable_encryption_key']
    ?? (getenv('WEARABLE_ENCRYPTION_KEY') ?: '');

return [
    'base_url'     => $baseUrl,
    'redirect_uri' => $baseUrl . $basePath . '/api/wearables.php?action=callback',

    // Encryption key for storing OAuth tokens (set via secrets.local.php or env)
    'encryption_key' => $encryptionKey,

    'providers' => [
        'fitbit' => [
            'name'          => 'Fitbit',
            'client_id'     => getenv('FITBIT_CLIENT_ID') ?: '',
            'client_secret' => getenv('FITBIT_CLIENT_SECRET') ?: '',
            'auth_url'      => 'https://www.fitbit.com/oauth2/authorize',
            'token_url'     => 'https://api.fitbit.com/oauth2/token',
            'api_base'      => 'https://api.fitbit.com/1/user/-',
            'scopes'        => 'activity heartrate sleep profile',
            'auth_extra'    => ['response_type' => 'code'],
        ],
        'garmin' => [
            'name'          => 'Garmin Connect',
            'client_id'     => getenv('GARMIN_CONSUMER_KEY') ?: '',
            'client_secret' => getenv('GARMIN_CONSUMER_SECRET') ?: '',
            'auth_url'      => 'https://connectapi.garmin.com/oauth-service/oauth/preauthorized',
            'token_url'     => 'https://connectapi.garmin.com/oauth-service/oauth/access_token',
            'api_base'      => 'https://apis.garmin.com/wellness-api/rest',
            'scopes'        => '',
            'auth_extra'    => [],
        ],
        'google_fit' => [
            'name'          => 'Google Fit',
            'client_id'     => getenv('GOOGLE_CLIENT_ID') ?: '',
            'client_secret' => getenv('GOOGLE_CLIENT_SECRET') ?: '',
            'auth_url'      => 'https://accounts.google.com/o/oauth2/v2/auth',
            'token_url'     => 'https://oauth2.googleapis.com/token',
            'api_base'      => 'https://fitness.googleapis.com/fitness/v1/users/me',
            'scopes'        => 'https://www.googleapis.com/auth/fitness.activity.read https://www.googleapis.com/auth/fitness.heart_rate.read https://www.googleapis.com/auth/fitness.sleep.read',
            'auth_extra'    => [
                'response_type'   => 'code',
                'access_type'     => 'offline',
                'prompt'          => 'consent',
            ],
        ],
        'apple_health' => [
            'name'          => 'Apple Health',
            'client_id'     => getenv('APPLE_CLIENT_ID') ?: '',
            'client_secret' => getenv('APPLE_CLIENT_SECRET') ?: '',
            'auth_url'      => 'https://appleid.apple.com/auth/authorize',
            'token_url'     => 'https://appleid.apple.com/auth/token',
            'api_base'      => '',  // Apple HealthKit is device-side only
            'scopes'        => 'name email',
            'auth_extra'    => [
                'response_type' => 'code',
                'response_mode' => 'form_post',
            ],
        ],
        'samsung_health' => [
            'name'          => 'Samsung Health',
            'client_id'     => getenv('SAMSUNG_CLIENT_ID') ?: '',
            'client_secret' => getenv('SAMSUNG_CLIENT_SECRET') ?: '',
            'auth_url'      => 'https://account.samsung.com/accounts/check/authorize',
            'token_url'     => 'https://account.samsung.com/accounts/oauth/token',
            'api_base'      => 'https://api.samsunghealth.com/v1',
            'scopes'        => 'health.read',
            'auth_extra'    => ['response_type' => 'code'],
        ],
    ],
];

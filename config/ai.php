<?php
declare(strict_types=1);

/**
 * AI configuration.
 *
 * The OpenAI API key is loaded from (in order):
 *   1. config/secrets.local.php  (gitignored)
 *   2. OPENAI_API_KEY environment variable
 * If neither is set, AuraFit falls back to its rule-based plan engine.
 */

$secretsPath = __DIR__ . '/secrets.local.php';
$secrets = file_exists($secretsPath) ? require $secretsPath : [];

$apiKey = $secrets['openai_api_key'] ?? '';
if ($apiKey === '') {
    $apiKey = getenv('OPENAI_API_KEY') ?: '';
}

return [
    'openai_api_key' => $apiKey,
    'openai_model'   => 'gpt-4o-mini',
];

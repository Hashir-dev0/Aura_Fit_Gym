<?php
declare(strict_types=1);

/**
 * Copy to config/ai.php and set your OpenAI API key for live AI plan generation.
 * Without a key, AuraFit uses an intelligent rule-based plan engine.
 */
return [
    'openai_api_key' => '',
    'openai_model' => 'gpt-4o-mini',
];

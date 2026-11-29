<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default AI provider and model
    |--------------------------------------------------------------------------
    |
    | Any provider supported by Prism (anthropic, openai, gemini, mistral,
    | ollama, groq, deepseek, xai, openrouter, ...). API keys are configured
    | in config/prism.php / your .env file (e.g. ANTHROPIC_API_KEY).
    |
    | These values can be overridden per panel with the plugin's fluent API.
    |
    */

    'provider' => env('AI_PROMPTER_PROVIDER', 'anthropic'),

    'model' => env('AI_PROMPTER_MODEL', 'claude-sonnet-5-5'),

    'max_tokens' => (int) env('AI_PROMPTER_MAX_TOKENS', 2048),

    'temperature' => null,

    /*
    |--------------------------------------------------------------------------
    | Conversation
    |--------------------------------------------------------------------------
    */

    // Number of previous messages sent back to the model on each turn.
    'history_limit' => 20,

    // Number of recent records included when a resource is chosen as scope.
    'scope_records_limit' => 25,

    // Attributes that are never sent to the AI provider, for any model.
    'hidden_attributes' => [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'api_token',
    ],

];

<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Enable / Disable Logging
    |--------------------------------------------------------------------------
    */
    'enabled' => env('AI_LEDGER_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Storage Driver
    |--------------------------------------------------------------------------
    | Supported: "database", "file"
    |
    | The "file" driver is lightweight and intended for local development only.
    | It does not support full filtering or aggregation in the dashboard.
    */
    'driver' => env('AI_LEDGER_DRIVER', 'database'),

    'drivers' => [

        'database' => [
            'connection' => env('AI_LEDGER_DB_CONNECTION'),
        ],

        'file' => [
            'path' => storage_path('logs/ai-log'),
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Dashboard
    |--------------------------------------------------------------------------
    */
    'dashboard' => [
        'enabled' => true,
        'path' => 'ai-ledger',
        'middleware' => ['web'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Pruning
    |--------------------------------------------------------------------------
    */
    'pruning' => [
        'enabled' => env('AI_LEDGER_PRUNING_ENABLED', true),
        'days' => env('AI_LEDGER_PRUNING_DAYS', 30),
    ],

    /*
    |--------------------------------------------------------------------------
    | Recording Controls
    |--------------------------------------------------------------------------
    */
    'recording' => [
        'prompt_text' => true,
        'response_text' => true,
        'tool_arguments' => true,
        'tool_results' => true,
        'max_prompt_length' => null,
        'max_response_length' => null,
        'max_tool_result_length' => 5000,

        // Capture the fully rendered prompt in addition to the last user turn.
        // Disabled by default so existing installs do not grow unexpectedly.
        'instructions' => false,
        'messages' => false,
        'max_instructions_length' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Pricing (USD per million tokens)
    |--------------------------------------------------------------------------
    | Keys: provider name (as returned by provider->name()) => model => rates
    | Supported rate keys: input, output, cache_write, cache_read
    | Missing models return null cost — no error is thrown.
    */
    'pricing' => [

        'openai' => [
            // GPT-5 generation
            'gpt-5.5' => ['input' => 5.00, 'output' => 30.00, 'cache_read' => 0.50],
            'gpt-5.4' => ['input' => 2.50, 'output' => 15.00, 'cache_read' => 0.25],
            'gpt-5.4-mini' => ['input' => 0.75, 'output' => 4.50,  'cache_read' => 0.075],
            'gpt-5.4-nano' => ['input' => 0.20, 'output' => 1.25,  'cache_read' => 0.02],
            'gpt-5.3-codex' => ['input' => 1.75, 'output' => 14.00, 'cache_read' => 0.175],
            // GPT-4.1 generation
            'gpt-4.1' => ['input' => 2.00, 'output' => 8.00,  'cache_read' => 0.50],
            'gpt-4.1-mini' => ['input' => 0.40, 'output' => 1.60,  'cache_read' => 0.10],
            'gpt-4.1-nano' => ['input' => 0.10, 'output' => 0.40,  'cache_read' => 0.025],
            // GPT-4o generation (legacy)
            'gpt-4o' => ['input' => 2.50, 'output' => 10.00, 'cache_read' => 1.25],
            'gpt-4o-mini' => ['input' => 0.15, 'output' => 0.60,  'cache_read' => 0.075],
            // o-series reasoning
            'o3' => ['input' => 2.00, 'output' => 8.00,  'cache_read' => 0.50],
            'o4-mini' => ['input' => 1.10, 'output' => 4.40,  'cache_read' => 0.275],
        ],

        'anthropic' => [
            'claude-fable-5' => ['input' => 10.00, 'output' => 50.00, 'cache_write' => 12.50, 'cache_read' => 1.00],
            'claude-opus-4-8' => ['input' => 5.00,  'output' => 25.00, 'cache_write' => 6.25,  'cache_read' => 0.50],
            'claude-opus-4-7' => ['input' => 5.00,  'output' => 25.00, 'cache_write' => 6.25,  'cache_read' => 0.50],
            'claude-opus-4-6' => ['input' => 5.00,  'output' => 25.00, 'cache_write' => 6.25,  'cache_read' => 0.50],
            'claude-sonnet-4-6' => ['input' => 3.00,  'output' => 15.00, 'cache_write' => 3.75,  'cache_read' => 0.30],
            'claude-haiku-4-5' => ['input' => 1.00,  'output' => 5.00,  'cache_write' => 1.25,  'cache_read' => 0.10],
        ],

        'gemini' => [
            'gemini-3.5-flash' => ['input' => 1.50, 'output' => 9.00],
            'gemini-2.5-pro' => ['input' => 1.25, 'output' => 10.00],
            'gemini-2.5-flash' => ['input' => 0.30, 'output' => 2.50],
            'gemini-2.5-flash-lite' => ['input' => 0.10, 'output' => 0.40],
            'gemini-2.0-flash' => ['input' => 0.10, 'output' => 0.40],
        ],

        'groq' => [
            'llama-4-scout' => ['input' => 0.11, 'output' => 0.34],
            'llama-3.3-70b-versatile' => ['input' => 0.59, 'output' => 0.79],
            'llama-3.1-8b-instant' => ['input' => 0.05, 'output' => 0.08],
        ],

        'deepseek' => [
            'deepseek-v4-pro' => ['input' => 0.435,  'output' => 0.87,   'cache_read' => 0.003625],
            'deepseek-v4-flash' => ['input' => 0.14,   'output' => 0.28,   'cache_read' => 0.0028],
        ],

        'mistral' => [
            'mistral-large-latest' => ['input' => 2.00, 'output' => 6.00],
            'mistral-small-latest' => ['input' => 0.10, 'output' => 0.30],
        ],

    ],

];

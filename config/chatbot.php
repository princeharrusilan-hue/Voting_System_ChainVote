<?php

return [

    /*
    | "claude": call the Anthropic Messages API from the server.
    | "faq":    rule-based answers from the COMELEC-managed FAQ table.
    | When "claude" is selected but no API key is set, or the API fails,
    | the bot falls back to FAQ matching automatically.
    */
    'driver' => env('CHATBOT_DRIVER', 'claude'),

    'anthropic' => [
        'api_key' => env('ANTHROPIC_API_KEY'),
        'model' => env('CHATBOT_MODEL', 'claude-haiku-5-5'),
        'endpoint' => 'https://api.anthropic.com/v1/messages',
        // Latest API version as of Oct 2026. Requests from this app send only
        // model, max_tokens, system and messages, so they are compatible.
        'version' => env('ANTHROPIC_VERSION', '2026-10-21'),
        'max_tokens' => 600,
        'timeout_seconds' => 20,
    ],

    /*
    | Guardrails.
    */
    'max_message_length' => 500,
    'history_turns' => 6,          // previous exchanges sent as context
    'faq_min_score' => 2,          // keyword overlap needed for an FAQ match

    /*
    | Rate limits (per user, or per IP for guests).
    */
    'per_minute' => 10,
    'per_day' => 100,

    /*
    | Chat logs older than this are deleted by the daily prune job.
    */
    'retention_days' => (int) env('CHATBOT_RETENTION_DAYS', 90),

    'quick_questions' => [
        'How do I vote?',
        'When does voting close?',
        'Show candidate platforms',
        'What is my vote receipt?',
        'How does the blockchain protect my vote?',
    ],

];

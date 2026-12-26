<?php

return [
    'webhook' => [
        'timeout_seconds' => (int) env('GUARDRAIL_WEBHOOK_TIMEOUT', 10),
        'connect_timeout_seconds' => (int) env('GUARDRAIL_WEBHOOK_CONNECT_TIMEOUT', 3),
        'max_attempts' => (int) env('GUARDRAIL_WEBHOOK_MAX_ATTEMPTS', 3),
        'backoff_seconds' => [10, 60, 300],
        'signature_header' => 'X-Guardrail-Signature',
        'timestamp_header' => 'X-Guardrail-Timestamp',
        'tolerance_seconds' => (int) env('GUARDRAIL_WEBHOOK_TOLERANCE', 300),
    ],
    'callback' => [
        'allow_http' => (bool) env('GUARDRAIL_CALLBACK_ALLOW_HTTP', false),
    ],
    'notifications' => [
        'slack_webhook_url' => env('GUARDRAIL_SLACK_WEBHOOK_URL'),
        'discord_webhook_url' => env('GUARDRAIL_DISCORD_WEBHOOK_URL'),
        'webpush_enabled' => (bool) env('GUARDRAIL_WEBPUSH_ENABLED', false),
        'vapid' => [
            'public_key' => env('GUARDRAIL_VAPID_PUBLIC_KEY'),
            'private_key' => str_replace('\\n', "\n", (string) env('GUARDRAIL_VAPID_PRIVATE_KEY')),
            'subject' => env('GUARDRAIL_VAPID_SUBJECT', 'mailto:aprovador@guardrailhub.test'),
        ],
    ],
    'rate_limit' => [
        'actions_per_minute' => (int) env('GUARDRAIL_ACTIONS_PER_MINUTE', 60),
        'login_per_minute' => (int) env('GUARDRAIL_LOGIN_PER_MINUTE', 5),
    ],
    'gateway' => [
        'pii_ttl_seconds' => (int) env('GUARDRAIL_PII_TTL_SECONDS', 300),
        'circuit_failure_threshold' => (int) env('GUARDRAIL_CIRCUIT_FAILURE_THRESHOLD', 3),
        'circuit_open_seconds' => (int) env('GUARDRAIL_CIRCUIT_OPEN_SECONDS', 30),
        'openai_api_key' => env('OPENAI_API_KEY'),
        'anthropic_api_key' => env('ANTHROPIC_API_KEY'),
        'gemini_api_key' => env('GEMINI_API_KEY'),
        'prices' => [
            'openai' => ['input_cents_per_1k' => 15, 'output_cents_per_1k' => 60],
            'anthropic' => ['input_cents_per_1k' => 25, 'output_cents_per_1k' => 75],
            'gemini' => ['input_cents_per_1k' => 10, 'output_cents_per_1k' => 40],
            'fake' => ['input_cents_per_1k' => 1, 'output_cents_per_1k' => 1],
        ],
    ],
];

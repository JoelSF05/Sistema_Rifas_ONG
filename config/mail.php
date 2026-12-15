<?php

return [
    'default' => env('MAIL_MAILER', 'log'),
    'mailers' => [
        'smtp' => [
            'transport' => 'smtp',
            'scheme' => env('MAIL_SCHEME'),
            'url' => env('MAIL_URL'),
            'host' => env('MAIL_HOST', '127.0.0.1'),
            'port' => env('MAIL_PORT', 2525),
            'username' => env('MAIL_USERNAME'),
            'password' => env('MAIL_PASSWORD'),
            'timeout' => null,
            'local_domain' => env('MAIL_EHLO_DOMAIN', parse_url((string) env('APP_URL', 'http://localhost'), PHP_URL_HOST)),
        ],
        'raffle_announcement' => [
            'transport' => 'smtp',
            'scheme' => env('RAFFLE_MAIL_SCHEME', env('MAIL_SCHEME')),
            'url' => env('RAFFLE_MAIL_URL'),
            'host' => env('RAFFLE_MAIL_HOST', env('MAIL_HOST', '127.0.0.1')),
            'port' => env('RAFFLE_MAIL_PORT', env('MAIL_PORT', 2525)),
            'username' => env('RAFFLE_MAIL_USERNAME', env('MAIL_USERNAME')),
            'password' => env('RAFFLE_MAIL_PASSWORD', env('MAIL_PASSWORD')),
            'timeout' => null,
            'local_domain' => env('MAIL_EHLO_DOMAIN', parse_url((string) env('APP_URL', 'http://localhost'), PHP_URL_HOST)),
        ],
        'donations' => [
            'transport' => 'smtp',
            'scheme' => env('DONATION_MAIL_SCHEME', env('MAIL_SCHEME')),
            'url' => env('DONATION_MAIL_URL'),
            'host' => env('DONATION_MAIL_HOST', env('MAIL_HOST', '127.0.0.1')),
            'port' => env('DONATION_MAIL_PORT', env('MAIL_PORT', 2525)),
            'username' => env('DONATION_MAIL_USERNAME') ?: env('MAIL_USERNAME'),
            'password' => env('DONATION_MAIL_PASSWORD') ?: env('MAIL_PASSWORD'),
            'timeout' => null,
            'local_domain' => env('MAIL_EHLO_DOMAIN', parse_url((string) env('APP_URL', 'http://localhost'), PHP_URL_HOST)),
        ],
        'log' => [
            'transport' => 'log',
            'channel' => env('MAIL_LOG_CHANNEL'),
        ],
        'array' => [
            'transport' => 'array',
        ],
        'failover' => [
            'transport' => 'failover',
            'mailers' => ['smtp', 'log'],
            'retry_after' => 60,
        ],
    ],
    'from' => [
        'address' => env('MAIL_FROM_ADDRESS', 'hello@example.com'),
        'name' => env('MAIL_FROM_NAME', env('APP_NAME', 'Laravel')),
    ],
    'raffle_announcement_from' => [
        'address' => env('RAFFLE_MAIL_FROM_ADDRESS', env('MAIL_FROM_ADDRESS', 'hello@example.com')),
        'name' => env('RAFFLE_MAIL_FROM_NAME', env('MAIL_FROM_NAME', env('APP_NAME', 'Laravel'))),
    ],
    'donation_from' => [
        'address' => env('DONATION_MAIL_FROM_ADDRESS') ?: env('MAIL_FROM_ADDRESS', 'hello@example.com'),
        'name' => env('DONATION_MAIL_FROM_NAME') ?: env('MAIL_FROM_NAME', env('APP_NAME', 'Laravel')),
    ],
];

<?php

declare(strict_types=1);

use DevinciIT\CerberusWeb\Config;

return [
    // Secret lives in the environment only (see .env.example). Generate with:
    //   vendor/bin/cerberus hash
    'hashes' => array_values(array_filter([
        getenv('GATEWAY_PASSWORD_HASH') ?: null,
    ])),

    'mode' => Config::MODE_PROTECT_ALL,

    // Reachable WITHOUT a password: the public landing page, the health check,
    // and (as an example) a static asset dir. Everything else is gated.
    'except' => [
        '/',
        '/health',
        '/assets/**',
    ],

    'login_path' => '/gateway',
    'logout_path' => '/gateway/logout',

    // After a successful login, land on the dashboard rather than the public home.
    'redirect_after_login' => '/dashboard',
    'use_intended_url' => true,

    'session_name' => 'cerberus_demo',
    'cookie_params' => [
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => false, // set true behind HTTPS
        'path' => '/',
    ],

    // Audit logging enabled so the dashboard can show recent security events.
    'audit' => [
        'enabled' => true,
        'path' => __DIR__ . '/../storage/logs/cerberus-audit.log',
        'log_ip' => true,
        'log_user_agent' => true,
        'log_challenges' => false,
    ],

    'title' => 'CerberusWeb Demo — Sign in',
    'heading' => 'This area is password protected',
    'message' => 'Enter the demo password to reach the dashboard.',
];

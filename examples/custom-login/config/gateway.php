<?php

declare(strict_types=1);

use DevinciIT\CerberusWeb\Config;

return [
    // Secret lives in the environment only. Generate with: vendor/bin/cerberus hash
    'hashes' => array_values(array_filter([
        getenv('GATEWAY_PASSWORD_HASH') ?: null,
    ])),

    'mode' => Config::MODE_PROTECT_ALL,

    // The whole point of this example: the gateway does NOT render or own the
    // login page. It only recognizes login_path/logout_path and redirects
    // protected requests there — your app's routes and views do the rest.
    'login_mode' => Config::LOGIN_APP,
    'login_path' => '/login',
    'logout_path' => '/logout',

    'except' => [
        '/',
        '/health',
        '/assets/**',
    ],

    'redirect_after_login' => '/dashboard',
    'use_intended_url' => true,

    'session_name' => 'custom_login_demo',
    'cookie_params' => [
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => false, // set true behind HTTPS
        'path' => '/',
    ],

    // Audit logging so you can see the same security events a managed-mode app
    // would get, even though this app owns the login form itself.
    'audit' => [
        'enabled' => true,
        'path' => __DIR__ . '/../storage/logs/cerberus-audit.log',
        'log_ip' => true,
        'log_user_agent' => true,
        'log_challenges' => false,
    ],
];

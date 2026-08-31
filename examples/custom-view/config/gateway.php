<?php

declare(strict_types=1);

use DevinciIT\CerberusWeb\Config;

return [
    'hashes' => array_values(array_filter([
        getenv('GATEWAY_PASSWORD_HASH') ?: null,
    ])),

    'mode' => Config::MODE_PROTECT_ALL,

    // login_mode defaults to Config::LOGIN_MANAGED — the gateway keeps owning
    // routing, CSRF, and throttling for /login and /logout. The ONLY thing we
    // change is which template renders the form.
    'login_path' => '/login',
    'logout_path' => '/logout',

    // Swap in our own template. It receives the same variables as the
    // shipped resources/views/login.php — see that file's docblock, or
    // resources/views/login.php in this example.
    'view_path' => __DIR__ . '/../resources/views/login.php',

    'except' => [
        '/health',
        '/assets/**',
    ],

    'redirect_after_login' => '/',
    'use_intended_url' => true,

    'session_name' => 'custom_view_demo',
    'cookie_params' => [
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => false, // set true behind HTTPS
        'path' => '/',
    ],

    'audit' => [
        'enabled' => true,
        'path' => __DIR__ . '/../storage/logs/cerberus-audit.log',
        'log_ip' => true,
        'log_user_agent' => true,
        'log_challenges' => false,
    ],

    // Still used: the default template reads these, and so does ours below.
    'title' => 'Beacon Analytics — Sign in',
    'heading' => 'Sign in to Beacon Analytics',
    'message' => 'This dashboard is restricted. Enter the shared access password.',
];

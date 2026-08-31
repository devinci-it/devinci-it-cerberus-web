<?php

/**
 * Password gateway configuration.
 *
 * Copy this file into your app (e.g. config/gateway.php) and point the gateway
 * at it. Generate the hash with:  vendor/bin/cerberus hash
 *
 * Prefer supplying the hash via environment variable so it never lands in VCS.
 */

declare(strict_types=1);

use DevinciIT\CerberusWeb\Config;

return [
    // One or more password_hash() digests. A single string is also accepted.
    // Reading from the environment keeps the secret out of source control.
    'hashes' => array_values(array_filter([
        getenv('GATEWAY_PASSWORD_HASH') ?: null,
    ])),

    // protect_all  = everything is behind the gate except `except`
    // protect_listed = only paths in `only` are behind the gate
    'mode' => Config::MODE_PROTECT_ALL,

    // 'managed' = the gateway owns the login/logout routes and renders the form.
    // 'app'     = YOUR app owns those routes and the form; on a protected request
    //             the gateway redirects to login_path instead of rendering, and
    //             you call gateway($cfg)->login()/logout()/csrfToken() yourself.
    'login_mode' => Config::LOGIN_MANAGED,

    // Used only in protect_listed mode.
    'only' => [
        // '/admin/**',
    ],

    // Always reachable without a password. Add asset dirs and health checks so
    // the login page can style itself and monitors keep working.
    'except' => [
        '/favicon.ico',
        '/robots.txt',
        '/assets/**',
        '/css/**',
        '/js/**',
        '/health',
    ],

    // Where the login form and the logout link live.
    'login_path' => '/gateway',
    'logout_path' => '/gateway/logout',

    // After login, send the visitor to the page they first requested; fall back
    // to this when there is no remembered destination.
    'redirect_after_login' => '/',
    'use_intended_url' => true,

    // Session lifetime, in seconds. 0 disables that check.
    'idle_timeout' => 0,       // e.g. 1800 = log out after 30 min idle
    'absolute_timeout' => 0,   // e.g. 43200 = force re-auth after 12 h

    // Brute-force throttle (session-scoped; see docs for the caveat).
    'max_attempts' => 5,
    'lock_seconds' => 300,
    'decay_seconds' => 900,

    // Session cookie. For HTTPS sites set 'secure' => true.
    'session_name' => 'pwgw_session',
    'cookie_params' => [
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => false,
        'path' => '/',
    ],

    // Login page copy.
    'title' => 'Restricted Area',
    'heading' => 'This site is password protected',
    'message' => 'Enter the access password to continue.',

    // Absolute path to a custom login template, or null for the bundled one.
    'view_path' => null,

    // Audit logging. Off by default. When enabled with a path, security events
    // (login success/failure, CSRF failure, lockout, logout, session expiry) are
    // appended as JSON Lines. The password/token/hash are never logged; the
    // session id is stored only as a truncated fingerprint. Rotation (logrotate)
    // is your responsibility. To send events to an existing PSR-3 logger instead,
    // pass an Audit\Psr3AuditLogger to the Gateway constructor.
    'audit' => [
        'enabled' => false,
        'path' => __DIR__ . '/../storage/logs/cerberus-audit.log',
        'log_ip' => true,            // REMOTE_ADDR only (X-Forwarded-For is not trusted)
        'log_user_agent' => true,
        'log_challenges' => false,   // set true to also record unauth hits on protected paths (noisy)
    ],
];

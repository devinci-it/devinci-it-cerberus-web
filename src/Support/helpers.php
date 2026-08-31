<?php

declare(strict_types=1);

use DevinciIT\CerberusWeb\Config;
use DevinciIT\CerberusWeb\Gateway;
use DevinciIT\CerberusWeb\Http\GateResult;
use DevinciIT\CerberusWeb\Http\LoginResult;
use DevinciIT\CerberusWeb\Support\Hasher;

if (!function_exists('gateway')) {
    /**
     * Build a reusable Gateway from a Config, config array, or config file path.
     * Use this when you own the login/logout routes (login_mode = 'app') and want
     * to call ->csrfToken(), ->login(), ->logout(), ->check() from your controllers.
     *
     * @param Config|array<string,mixed>|string $config
     */
    function gateway(Config|array|string $config): Gateway
    {
        return Gateway::make($config);
    }
}

if (!function_exists('gateway_protect')) {
    /**
     * Front-controller one-liner: protect the current request. Emits the login
     * page (or a redirect) and exits unless the visitor is authenticated.
     *
     * @param Config|array<string,mixed>|string $config
     */
    function gateway_protect(Config|array|string $config): GateResult
    {
        return Gateway::protect($config);
    }
}

if (!function_exists('gateway_hash')) {
    /**
     * Generate a password_hash() digest suitable for the gateway config.
     */
    function gateway_hash(string $plaintext, string $algo = PASSWORD_DEFAULT, array $options = []): string
    {
        return Hasher::make($plaintext, $algo, $options);
    }
}

if (!function_exists('gateway_login')) {
    /**
     * Process a submitted password from your own form and establish the session
     * on success. Convenience wrapper over gateway($config)->login(...).
     *
     * @param Config|array<string,mixed>|string $config
     */
    function gateway_login(Config|array|string $config, string $password, ?string $csrfToken): LoginResult
    {
        return Gateway::make($config)->login($password, $csrfToken);
    }
}

if (!function_exists('gateway_logout')) {
    /**
     * Clear the session and return where to send the visitor next.
     *
     * @param Config|array<string,mixed>|string $config
     */
    function gateway_logout(Config|array|string $config): string
    {
        return Gateway::make($config)->logout();
    }
}

if (!function_exists('gateway_csrf')) {
    /**
     * CSRF token to embed in your own login form.
     *
     * @param Config|array<string,mixed>|string $config
     */
    function gateway_csrf(Config|array|string $config): string
    {
        return Gateway::make($config)->csrfToken();
    }
}

if (!function_exists('gateway_check')) {
    /**
     * Is the current visitor authenticated?
     *
     * @param Config|array<string,mixed>|string $config
     */
    function gateway_check(Config|array|string $config): bool
    {
        return Gateway::make($config)->check();
    }
}

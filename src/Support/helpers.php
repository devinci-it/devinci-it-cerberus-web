<?php

declare(strict_types=1);

use DevinciIT\CerberusWeb\Config;
use DevinciIT\CerberusWeb\Gateway;
use DevinciIT\CerberusWeb\Http\GateResult;
use DevinciIT\CerberusWeb\Support\Hasher;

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

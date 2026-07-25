<?php

declare(strict_types=1);

namespace DevinciIT\CerberusWeb\Support;

use DevinciIT\CerberusWeb\Contracts\SessionStoreInterface;

/**
 * Per-session CSRF token for the login form. The token lives in the session
 * store and is compared with hash_equals() to avoid timing leaks. A fresh
 * token is minted on first use and rotated after a successful login.
 */
final class Csrf
{
    private const KEY = 'pwgw.csrf';

    public function __construct(private readonly SessionStoreInterface $session)
    {
    }

    public function token(): string
    {
        $token = $this->session->get(self::KEY);

        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->put(self::KEY, $token);
        }

        return $token;
    }

    public function validate(?string $candidate): bool
    {
        if (!is_string($candidate) || $candidate === '') {
            return false;
        }

        $known = $this->session->get(self::KEY);

        return is_string($known) && $known !== '' && hash_equals($known, $candidate);
    }

    public function rotate(): void
    {
        $this->session->forget(self::KEY);
    }
}

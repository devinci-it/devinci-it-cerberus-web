<?php

declare(strict_types=1);

namespace DevinciIT\CerberusWeb\Http;

/**
 * Outcome of a programmatic login attempt (Gateway::login()). Lets a custom
 * login controller decide what to render/redirect without knowing the gateway's
 * internals.
 *
 *   $r->authenticated  true  -> redirect to $r->redirectTo
 *   $r->isLocked()     true  -> too many attempts; $r->lockedUntil is the unix ts
 *   otherwise                -> show $r->error on the form
 *
 * $code is a stable machine-readable reason: 'ok' | 'bad_csrf' | 'bad_password'
 * | 'locked'. Use it if you want to branch precisely; $error is the display text.
 */
final class LoginResult
{
    public function __construct(
        public readonly bool $authenticated,
        public readonly string $code = 'ok',
        public readonly ?string $redirectTo = null,
        public readonly ?string $error = null,
        public readonly ?int $lockedUntil = null,
    ) {
    }

    public function isLocked(): bool
    {
        return $this->lockedUntil !== null;
    }

    /** Seconds remaining on the lockout, or 0 if not locked. */
    public function retryAfter(): int
    {
        return $this->lockedUntil === null ? 0 : max(0, $this->lockedUntil - time());
    }

    public static function success(string $redirectTo): self
    {
        return new self(true, 'ok', $redirectTo);
    }

    public static function failure(string $error, string $code = 'bad_password'): self
    {
        return new self(false, $code, null, $error);
    }

    public static function locked(int $lockedUntil, string $error): self
    {
        return new self(false, 'locked', null, $error, $lockedUntil);
    }
}

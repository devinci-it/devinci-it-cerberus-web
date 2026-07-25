<?php

declare(strict_types=1);

namespace DevinciIT\CerberusWeb\Contracts;

/**
 * Brute-force throttle. The gateway asks the throttle two things:
 *   - lockedUntil(): is the current visitor currently blocked, and until when?
 *   - hit()/clear(): record a failed attempt / reset after success.
 *
 * The bundled SessionThrottle keys off the session, which is convenient but weak:
 * an attacker who discards the cookie starts fresh. For anything internet-facing,
 * implement this against a persistent, IP-keyed store (Redis, DB, fail2ban, or a
 * WAF in front of the app).
 */
interface ThrottleInterface
{
    /**
     * @return int|null Unix timestamp the lock expires at, or null if not locked.
     */
    public function lockedUntil(string $identifier): ?int;

    /** Record one failed attempt for the identifier. */
    public function hit(string $identifier): void;

    /** Reset attempts for the identifier (call on successful auth). */
    public function clear(string $identifier): void;
}

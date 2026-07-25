<?php

declare(strict_types=1);

namespace DevinciIT\CerberusWeb\Contracts;

/**
 * Verifies a submitted plaintext password against the configured secret(s).
 * Swap this out if you need, e.g., per-user passwords pulled from a database
 * instead of the static hash list the default Hasher uses.
 */
interface PasswordVerifierInterface
{
    public function verify(string $plaintext): bool;
}

<?php

declare(strict_types=1);

namespace DevinciIT\CerberusWeb\Support;

use DevinciIT\CerberusWeb\Contracts\PasswordVerifierInterface;

/**
 * Default password verifier. Holds one or more password_hash() digests and
 * checks a submitted plaintext against each with password_verify(). Multiple
 * hashes let you issue distinct passwords (e.g. per contractor) without a
 * database. Also exposes helpers for generating and re-hashing.
 */
final class Hasher implements PasswordVerifierInterface
{
    /** @var string[] */
    private array $hashes;

    /**
     * @param string|string[] $hashes One or more password_hash() digests.
     */
    public function __construct(string|array $hashes)
    {
        $hashes = is_string($hashes) ? [$hashes] : $hashes;
        $this->hashes = array_values(array_filter($hashes, static fn ($h) => is_string($h) && $h !== ''));
    }

    public function verify(string $plaintext): bool
    {
        if ($plaintext === '' || $this->hashes === []) {
            return false;
        }

        $ok = false;
        // Check every hash even after a match so verification time does not leak
        // how many secrets are configured or which one matched.
        foreach ($this->hashes as $hash) {
            if (password_verify($plaintext, $hash)) {
                $ok = true;
            }
        }

        return $ok;
    }

    public static function make(string $plaintext, string $algo = PASSWORD_DEFAULT, array $options = []): string
    {
        return password_hash($plaintext, $algo, $options);
    }

    public function needsRehash(string $matchedHash, string $algo = PASSWORD_DEFAULT, array $options = []): bool
    {
        return password_needs_rehash($matchedHash, $algo, $options);
    }
}

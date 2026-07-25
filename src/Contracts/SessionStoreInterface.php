<?php

declare(strict_types=1);

namespace DevinciIT\CerberusWeb\Contracts;

/**
 * Abstraction over wherever the gateway keeps its "is this visitor authenticated"
 * state. The default implementation is backed by native PHP sessions ($_SESSION),
 * but you can supply your own (Redis, database, encrypted cookie) by implementing
 * this interface and passing it to the Gateway.
 */
interface SessionStoreInterface
{
    /** Ensure the underlying session is available/started. Idempotent. */
    public function start(): void;

    public function get(string $key, mixed $default = null): mixed;

    public function put(string $key, mixed $value): void;

    public function has(string $key): bool;

    public function forget(string $key): void;

    /** Wipe every value this store owns (used on logout). */
    public function flush(): void;

    /**
     * Rotate the session identifier while preserving data. Called immediately
     * after a successful login to defend against session fixation. Implementations
     * that have no notion of an ID may treat this as a no-op.
     */
    public function regenerate(): void;

    /**
     * Current session identifier, if the store has one. Used only to derive a
     * non-reversible fingerprint for audit correlation — never logged verbatim.
     * Return null if the concept does not apply to this store.
     */
    public function id(): ?string;
}

<?php

declare(strict_types=1);

namespace DevinciIT\CerberusWeb\Audit;

/**
 * An immutable record of one auditable moment. The gateway builds these and
 * hands them to an AuditLoggerInterface. The raw session id is carried here so a
 * logger can fingerprint it; loggers must not write it verbatim.
 */
final class AuditEvent
{
    /**
     * @param array<string,scalar|null> $context Extra key/values (e.g. retry_after).
     */
    public function __construct(
        public readonly AuditEventType $type,
        public readonly string $method,
        public readonly string $path,
        public readonly ?string $clientIp = null,
        public readonly ?string $userAgent = null,
        public readonly ?string $sessionId = null,
        public readonly array $context = [],
    ) {
    }
}

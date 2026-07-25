<?php

declare(strict_types=1);

namespace DevinciIT\CerberusWeb\Audit;

use DevinciIT\CerberusWeb\Contracts\AuditLoggerInterface;

/**
 * Default logger: discards everything. Auditing is opt-in, so an install never
 * fails by trying to write to a path that isn't there.
 */
final class NullAuditLogger implements AuditLoggerInterface
{
    public function log(AuditEvent $event): void
    {
        // intentionally empty
    }
}

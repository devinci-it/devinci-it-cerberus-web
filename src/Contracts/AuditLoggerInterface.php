<?php

declare(strict_types=1);

namespace DevinciIT\CerberusWeb\Contracts;

use DevinciIT\CerberusWeb\Audit\AuditEvent;

/**
 * Sink for gateway audit events. Implement this to route events wherever you
 * keep security logs (file, syslog, database, SIEM). Implementations MUST NOT
 * throw — a failing audit sink must never take the application down; log the
 * failure out-of-band instead.
 */
interface AuditLoggerInterface
{
    public function log(AuditEvent $event): void;
}

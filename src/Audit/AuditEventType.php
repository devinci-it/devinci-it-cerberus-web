<?php

declare(strict_types=1);

namespace DevinciIT\CerberusWeb\Audit;

/**
 * Security-relevant events the gateway records. The string values are stable
 * identifiers suitable for log filtering and SIEM ingestion.
 */
enum AuditEventType: string
{
    case LoginSucceeded = 'login.succeeded';
    case LoginFailed = 'login.failed';
    case CsrfFailed = 'login.csrf_failed';
    case LockedOut = 'login.locked_out';
    case Logout = 'session.logout';
    case SessionExpired = 'session.expired';
    case Challenged = 'access.challenged';
}

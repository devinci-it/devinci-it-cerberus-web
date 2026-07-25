<?php

declare(strict_types=1);

namespace DevinciIT\CerberusWeb\Audit;

use DevinciIT\CerberusWeb\Contracts\AuditLoggerInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\LogLevel;

/**
 * Adapts any PSR-3 logger (Monolog, etc.) as an audit sink, so gateway events
 * land in your app's existing log stream. Requires psr/log (a suggested, not
 * required, dependency). Successful/benign events log at INFO; failures and
 * lockouts at WARNING.
 */
final class Psr3AuditLogger implements AuditLoggerInterface
{
    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly bool $logIp = true,
        private readonly bool $logUserAgent = true,
    ) {
    }

    public function log(AuditEvent $event): void
    {
        $context = [
            'event' => $event->type->value,
            'method' => $event->method,
            'path' => $event->path,
        ];
        if ($this->logIp && $event->clientIp !== null) {
            $context['ip'] = $event->clientIp;
        }
        if ($this->logUserAgent && $event->userAgent !== null) {
            $ua = $event->userAgent;
            $context['ua'] = function_exists('mb_substr') ? mb_substr($ua, 0, 256) : substr($ua, 0, 256);
        }
        if ($event->sessionId !== null && $event->sessionId !== '') {
            $context['sid'] = substr(hash('sha256', $event->sessionId), 0, 16);
        }
        $context += $event->context;

        $level = match ($event->type) {
            AuditEventType::LoginFailed,
            AuditEventType::CsrfFailed,
            AuditEventType::LockedOut => LogLevel::WARNING,
            default => LogLevel::INFO,
        };

        $this->logger->log($level, 'cerberus.' . $event->type->value, $context);
    }
}

<?php

declare(strict_types=1);

namespace DevinciIT\CerberusWeb\Audit;

use DevinciIT\CerberusWeb\Contracts\AuditLoggerInterface;

/**
 * Appends one JSON object per line (JSON Lines) to a file. Chosen so entries are
 * greppable, tail-able, and trivially parsed into a pipeline.
 *
 * Privacy/security choices:
 *   - The password, CSRF token, and password hash are never available here.
 *   - The session id is written only as a truncated SHA-256 fingerprint, so a
 *     leaked log cannot be replayed to hijack a session but attempts from one
 *     session can still be correlated.
 *   - IP and User-Agent logging can each be turned off.
 *
 * Failure handling: this never throws. If the line cannot be written it falls
 * back to PHP's error_log so the failure is visible without taking the app down.
 * Rotation is the operator's job (logrotate, etc.) — this only appends.
 */
final class FileAuditLogger implements AuditLoggerInterface
{
    public function __construct(
        private readonly string $path,
        private readonly bool $logIp = true,
        private readonly bool $logUserAgent = true,
    ) {
    }

    public function log(AuditEvent $event): void
    {
        $record = [
            'ts' => gmdate('Y-m-d\TH:i:s\Z'),
            'event' => $event->type->value,
            'method' => $event->method,
            'path' => $event->path,
        ];

        if ($this->logIp && $event->clientIp !== null) {
            $record['ip'] = $event->clientIp;
        }
        if ($this->logUserAgent && $event->userAgent !== null) {
            $ua = $event->userAgent;
            $record['ua'] = function_exists('mb_substr') ? mb_substr($ua, 0, 256) : substr($ua, 0, 256);
        }
        if ($event->sessionId !== null && $event->sessionId !== '') {
            $record['sid'] = substr(hash('sha256', $event->sessionId), 0, 16);
        }
        foreach ($event->context as $k => $v) {
            $record['ctx_' . $k] = $v;
        }

        $line = json_encode($record, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($line === false) {
            error_log('CerberusWeb audit: failed to encode event ' . $event->type->value);

            return;
        }

        $this->ensureDir();

        if (@file_put_contents($this->path, $line . "\n", FILE_APPEND | LOCK_EX) === false) {
            error_log('CerberusWeb audit: could not write to ' . $this->path . ' — ' . $line);
        }
    }

    private function ensureDir(): void
    {
        $dir = \dirname($this->path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
    }
}

<?php

declare(strict_types=1);

namespace DevinciIT\CerberusWeb\Http;

/**
 * Framework-neutral snapshot of the inbound request. Both the standalone gate
 * and the PSR-15 middleware normalize their input into one of these before
 * handing it to the engine, so the core decision logic never touches
 * superglobals or PSR interfaces directly.
 */
final class RequestContext
{
    /**
     * @param array<string,mixed> $parsedBody Parsed POST body (form fields).
     * @param array<string,mixed> $queryParams Parsed query string (GET params).
     */
    public function __construct(
        public readonly string $method,
        public readonly string $path,
        public readonly string $fullUri,
        public readonly array $parsedBody = [],
        public readonly ?string $clientIp = null,
        public readonly ?string $userAgent = null,
        public readonly ?string $referer = null,
        public readonly array $queryParams = [],
    ) {
    }

    public static function fromGlobals(): self
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $path = (string) parse_url($uri, PHP_URL_PATH);

        return new self(
            method: $method,
            path: $path === '' ? '/' : $path,
            fullUri: $uri,
            parsedBody: $_POST,
            // REMOTE_ADDR only: the connecting peer. X-Forwarded-For is spoofable
            // and is deliberately NOT trusted here. Behind a trusted proxy, resolve
            // the real client IP yourself and construct RequestContext directly.
            clientIp: isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : null,
            userAgent: isset($_SERVER['HTTP_USER_AGENT']) ? (string) $_SERVER['HTTP_USER_AGENT'] : null,
            referer: isset($_SERVER['HTTP_REFERER']) ? (string) $_SERVER['HTTP_REFERER'] : null,
            queryParams: $_GET,
        );
    }

    public function input(string $key, ?string $default = null): ?string
    {
        $v = $this->parsedBody[$key] ?? $default;

        return is_string($v) ? $v : $default;
    }

    public function query(string $key, ?string $default = null): ?string
    {
        $v = $this->queryParams[$key] ?? $default;

        return is_string($v) ? $v : $default;
    }
}

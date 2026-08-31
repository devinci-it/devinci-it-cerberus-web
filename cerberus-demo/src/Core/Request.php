<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Thin wrapper over the current request. Kept deliberately small — the point of
 * the template is to show the CerberusWeb integration, not to be a framework.
 */
final class Request
{
    public readonly string $method;
    public readonly string $path;

    public function __construct()
    {
        $this->method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $normalized = $path === '' ? '/' : rtrim($path, '/');
        $this->path = $normalized === '' ? '/' : $normalized;
    }

    public function input(string $key, ?string $default = null): ?string
    {
        $v = $_POST[$key] ?? $_GET[$key] ?? $default;

        return is_string($v) ? $v : $default;
    }
}

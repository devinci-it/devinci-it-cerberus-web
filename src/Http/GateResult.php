<?php

declare(strict_types=1);

namespace DevinciIT\CerberusWeb\Http;

/**
 * The engine's answer for a single request. Adapters translate this into
 * whatever their environment needs (echo + header(), or a PSR-7 Response).
 */
final class GateResult
{
    /**
     * @param array<string,string> $headers
     */
    public function __construct(
        public readonly Decision $decision,
        public readonly int $statusCode = 200,
        public readonly ?string $body = null,
        public readonly ?string $redirectTo = null,
        public readonly array $headers = [],
    ) {
    }

    public function isAllow(): bool
    {
        return $this->decision === Decision::Allow;
    }

    public static function allow(): self
    {
        return new self(Decision::Allow);
    }

    public static function challenge(string $html, int $status = 401): self
    {
        return new self(Decision::Challenge, $status, $html, null, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    public static function locked(string $html, int $retryAfter): self
    {
        return new self(
            Decision::Locked,
            429,
            $html,
            null,
            ['Content-Type' => 'text/html; charset=UTF-8', 'Retry-After' => (string) $retryAfter],
        );
    }

    public static function redirect(string $to, int $status = 302): self
    {
        return new self(Decision::Redirect, $status, null, $to, ['Location' => $to]);
    }
}

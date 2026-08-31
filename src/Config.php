<?php

declare(strict_types=1);

namespace DevinciIT\CerberusWeb;

/**
 * Immutable configuration for the gateway. Build it from an array (typically the
 * published config/gateway.php) via Config::fromArray(), or construct directly.
 *
 * Only 'hashes' is truly required. Everything else has a working default.
 */
final class Config
{
    public const MODE_PROTECT_ALL = 'protect_all';
    public const MODE_PROTECT_LISTED = 'protect_listed';

    /** Gateway owns the login/logout routes and renders the form. */
    public const LOGIN_MANAGED = 'managed';
    /** Your app owns the login/logout routes; the gateway redirects to them. */
    public const LOGIN_APP = 'app';

    /**
     * @param string[] $hashes    One or more password_hash() digests.
     * @param string[] $only      Paths to protect when mode is protect_listed.
     * @param string[] $except    Paths to always leave open (assets, health checks).
     */
    public function __construct(
        public readonly array $hashes,
        public readonly string $mode = self::MODE_PROTECT_ALL,
        public readonly string $loginMode = self::LOGIN_MANAGED,
        public readonly array $only = [],
        public readonly array $except = [],
        public readonly string $loginPath = '/gateway',
        public readonly string $logoutPath = '/gateway/logout',
        public readonly string $redirectAfterLogin = '/',
        public readonly bool $useIntendedUrl = true,
        public readonly int $idleTimeout = 0,
        public readonly int $absoluteTimeout = 0,
        public readonly int $maxAttempts = 5,
        public readonly int $lockSeconds = 300,
        public readonly int $decaySeconds = 900,
        public readonly string $sessionName = 'pwgw_session',
        public readonly array $cookieParams = [],
        public readonly string $title = 'Restricted Area',
        public readonly string $heading = 'This site is password protected',
        public readonly string $message = 'Enter the access password to continue.',
        public readonly ?string $viewPath = null,
        public readonly bool $auditEnabled = false,
        public readonly ?string $auditPath = null,
        public readonly bool $auditLogIp = true,
        public readonly bool $auditLogUserAgent = true,
        public readonly bool $auditLogChallenges = false,
    ) {
        if ($this->hashes === []) {
            throw new \InvalidArgumentException(
                'Password gateway: no password hashes configured. Generate one with '
                    . '`vendor/bin/cerberus hash` and set it in your config or environment.'
            );
        }

        if (!in_array($this->mode, [self::MODE_PROTECT_ALL, self::MODE_PROTECT_LISTED], true)) {
            throw new \InvalidArgumentException("Password gateway: unknown mode '{$this->mode}'.");
        }

        if (!in_array($this->loginMode, [self::LOGIN_MANAGED, self::LOGIN_APP], true)) {
            throw new \InvalidArgumentException("Password gateway: unknown login_mode '{$this->loginMode}'.");
        }
    }

    /**
     * @param array<string,mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $hashes = $data['hashes'] ?? $data['hash'] ?? [];
        $hashes = is_string($hashes) ? [$hashes] : (array) $hashes;
        $hashes = array_values(array_filter($hashes, static fn($h) => is_string($h) && $h !== ''));

        $cookie = $data['cookie_params'] ?? [];
        $audit = is_array($data['audit'] ?? null) ? $data['audit'] : [];

        return new self(
            hashes: $hashes,
            mode: (string) ($data['mode'] ?? self::MODE_PROTECT_ALL),
            loginMode: (string) ($data['login_mode'] ?? self::LOGIN_MANAGED),
            only: array_values((array) ($data['only'] ?? [])),
            except: array_values((array) ($data['except'] ?? [])),
            loginPath: (string) ($data['login_path'] ?? '/gateway'),
            logoutPath: (string) ($data['logout_path'] ?? '/gateway/logout'),
            redirectAfterLogin: (string) ($data['redirect_after_login'] ?? '/'),
            useIntendedUrl: (bool) ($data['use_intended_url'] ?? true),
            idleTimeout: (int) ($data['idle_timeout'] ?? 0),
            absoluteTimeout: (int) ($data['absolute_timeout'] ?? 0),
            maxAttempts: (int) ($data['max_attempts'] ?? 5),
            lockSeconds: (int) ($data['lock_seconds'] ?? 300),
            decaySeconds: (int) ($data['decay_seconds'] ?? 900),
            sessionName: (string) ($data['session_name'] ?? 'pwgw_session'),
            cookieParams: is_array($cookie) ? $cookie : [],
            title: (string) ($data['title'] ?? 'Restricted Area'),
            heading: (string) ($data['heading'] ?? 'This site is password protected'),
            message: (string) ($data['message'] ?? 'Enter the access password to continue.'),
            viewPath: isset($data['view_path']) ? (string) $data['view_path'] : null,
            auditEnabled: (bool) ($audit['enabled'] ?? false),
            auditPath: isset($audit['path']) ? (string) $audit['path'] : null,
            auditLogIp: (bool) ($audit['log_ip'] ?? true),
            auditLogUserAgent: (bool) ($audit['log_user_agent'] ?? true),
            auditLogChallenges: (bool) ($audit['log_challenges'] ?? false),
        );
    }
}

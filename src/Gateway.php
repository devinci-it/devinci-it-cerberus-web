<?php

declare(strict_types=1);

namespace DevinciIT\CerberusWeb;

use DevinciIT\CerberusWeb\Audit\AuditEvent;
use DevinciIT\CerberusWeb\Audit\AuditEventType;
use DevinciIT\CerberusWeb\Audit\FileAuditLogger;
use DevinciIT\CerberusWeb\Audit\NullAuditLogger;
use DevinciIT\CerberusWeb\Contracts\AuditLoggerInterface;
use DevinciIT\CerberusWeb\Contracts\PasswordVerifierInterface;
use DevinciIT\CerberusWeb\Contracts\SessionStoreInterface;
use DevinciIT\CerberusWeb\Contracts\ThrottleInterface;
use DevinciIT\CerberusWeb\Http\Decision;
use DevinciIT\CerberusWeb\Http\GateResult;
use DevinciIT\CerberusWeb\Http\RequestContext;
use DevinciIT\CerberusWeb\Http\StandaloneGate;
use DevinciIT\CerberusWeb\Store\NativeSessionStore;
use DevinciIT\CerberusWeb\Support\Csrf;
use DevinciIT\CerberusWeb\Support\Hasher;
use DevinciIT\CerberusWeb\Support\PathMatcher;
use DevinciIT\CerberusWeb\Throttle\SessionThrottle;
use DevinciIT\CerberusWeb\View\LoginRenderer;

/**
 * The password gateway. Everything is wired here; the adapters (StandaloneGate,
 * PsrGatewayMiddleware) only translate transport in and out. The one method that
 * matters is evaluate(): given a normalized request, it returns a GateResult.
 */
final class Gateway
{
    public const FIELD_PASSWORD = 'password';
    public const FIELD_CSRF = '_pwgw_csrf';

    private const K_AUTH = 'auth';
    private const K_AUTH_AT = 'auth_at';
    private const K_SEEN = 'last_seen';
    private const K_INTENDED = 'intended';
    private const THROTTLE_ID = 'gate';

    private readonly SessionStoreInterface $session;
    private readonly PasswordVerifierInterface $verifier;
    private readonly ThrottleInterface $throttle;
    private readonly PathMatcher $matcher;
    private readonly Csrf $csrf;
    private readonly LoginRenderer $renderer;
    private readonly AuditLoggerInterface $audit;

    public function __construct(
        public readonly Config $config,
        ?SessionStoreInterface $session = null,
        ?PasswordVerifierInterface $verifier = null,
        ?ThrottleInterface $throttle = null,
        ?AuditLoggerInterface $audit = null,
    ) {
        $this->session = $session ?? new NativeSessionStore($config->sessionName, $config->cookieParams);
        $this->verifier = $verifier ?? new Hasher($config->hashes);
        $this->throttle = $throttle ?? new SessionThrottle(
            $this->session,
            $config->maxAttempts,
            $config->lockSeconds,
            $config->decaySeconds,
        );
        $this->matcher = new PathMatcher();
        $this->csrf = new Csrf($this->session);
        $this->renderer = new LoginRenderer($config);
        $this->audit = $audit ?? $this->defaultAuditLogger($config);
    }

    private function defaultAuditLogger(Config $config): AuditLoggerInterface
    {
        if ($config->auditEnabled && $config->auditPath !== null && $config->auditPath !== '') {
            return new FileAuditLogger($config->auditPath, $config->auditLogIp, $config->auditLogUserAgent);
        }

        return new NullAuditLogger();
    }

    // -- Factories -----------------------------------------------------------

    /**
     * @param array<string,mixed> $overrides Merged over the file's returned array.
     */
    public static function fromConfigFile(string $path, array $overrides = []): self
    {
        if (!is_file($path)) {
            throw new \RuntimeException("Password gateway: config file not found at {$path}");
        }

        $data = require $path;
        if (!is_array($data)) {
            throw new \RuntimeException("Password gateway: config file {$path} must return an array");
        }

        return new self(Config::fromArray(array_replace($data, $overrides)));
    }

    /**
     * One-liner for a front controller. Boots the gateway, evaluates the current
     * request, and — unless the visitor is allowed through — emits the response
     * and exits. On allow it simply returns so the host application continues.
     *
     * @param Config|array<string,mixed>|string $config A Config, a config array, or a path to a config file.
     */
    public static function protect(Config|array|string $config): GateResult
    {
        $gateway = match (true) {
            $config instanceof Config => new self($config),
            is_string($config) => self::fromConfigFile($config),
            default => new self(Config::fromArray($config)),
        };

        $gate = new StandaloneGate($gateway);
        $result = $gate->run();

        if (!$result->isAllow()) {
            $gate->send($result);
            exit;
        }

        return $result;
    }

    // -- Engine --------------------------------------------------------------

    public function evaluate(RequestContext $ctx): GateResult
    {
        $this->session->start();

        // Logout: clear state and bounce to the login page, regardless of method.
        if ($this->pathIs($ctx->path, $this->config->logoutPath)) {
            $wasAuthed = $this->session->get(self::K_AUTH) === true;
            if ($wasAuthed) {
                $this->record(AuditEventType::Logout, $ctx);
            }
            $this->session->flush();

            return GateResult::redirect($this->config->loginPath);
        }

        // Login POST: this is an authentication attempt, not app traffic.
        if ($ctx->method === 'POST' && $this->pathIs($ctx->path, $this->config->loginPath)) {
            return $this->attemptLogin($ctx);
        }

        // Already authenticated: refresh idle clock and let the app handle it.
        if ($this->isAuthenticated($ctx)) {
            $this->session->put(self::K_SEEN, time());

            return GateResult::allow();
        }

        // Login GET while unauthenticated: render the form (200, not 401 — it is the form itself).
        if ($this->pathIs($ctx->path, $this->config->loginPath)) {
            return $this->challenge($ctx, status: 200);
        }

        // Always-open paths (assets, health checks).
        if ($this->matcher->matchesAny($ctx->path, $this->config->except)) {
            return GateResult::allow();
        }

        // Protected? If so, remember where they wanted to go and challenge.
        if ($this->isProtected($ctx->path)) {
            if ($ctx->method === 'GET' && $this->config->useIntendedUrl) {
                $this->session->put(self::K_INTENDED, $ctx->fullUri);
            }

            if ($this->config->auditLogChallenges) {
                $this->record(AuditEventType::Challenged, $ctx);
            }

            return $this->challenge($ctx, status: 401);
        }

        // protect_listed mode, path not on the list.
        return GateResult::allow();
    }

    // -- Steps ---------------------------------------------------------------

    private function attemptLogin(RequestContext $ctx): GateResult
    {
        if (($until = $this->throttle->lockedUntil(self::THROTTLE_ID)) !== null) {
            $this->record(AuditEventType::LoginFailed, $ctx, ['blocked_by_lockout' => 1]);

            return $this->locked($ctx, $until);
        }

        if (!$this->csrf->validate($ctx->input(self::FIELD_CSRF))) {
            $this->record(AuditEventType::CsrfFailed, $ctx);
            // Rotate so the re-rendered form carries a fresh, valid token.
            $this->csrf->rotate();

            return $this->challenge($ctx, status: 400, error: 'Your session expired. Please try again.');
        }

        $password = (string) $ctx->input(self::FIELD_PASSWORD, '');

        if ($this->verifier->verify($password)) {
            $this->throttle->clear(self::THROTTLE_ID);
            $this->session->regenerate();
            $this->session->put(self::K_AUTH, true);
            $this->session->put(self::K_AUTH_AT, time());
            $this->session->put(self::K_SEEN, time());
            $this->csrf->rotate();

            $target = $this->config->redirectAfterLogin;
            if ($this->config->useIntendedUrl) {
                $intended = $this->session->get(self::K_INTENDED);
                if (is_string($intended) && $intended !== '') {
                    $target = $intended;
                }
            }
            $this->session->forget(self::K_INTENDED);

            // Fire after regenerate() so the sid fingerprint reflects the new session.
            $this->record(AuditEventType::LoginSucceeded, $ctx);

            // 303 so a refresh of the destination does not re-POST the password.
            return GateResult::redirect($target, 303);
        }

        $this->throttle->hit(self::THROTTLE_ID);

        if (($until = $this->throttle->lockedUntil(self::THROTTLE_ID)) !== null) {
            $this->record(AuditEventType::LoginFailed, $ctx);
            $this->record(AuditEventType::LockedOut, $ctx, ['retry_after' => max(1, $until - time())]);

            return $this->locked($ctx, $until);
        }

        $this->record(AuditEventType::LoginFailed, $ctx);

        return $this->challenge($ctx, status: 401, error: 'Incorrect password.');
    }

    private function isAuthenticated(RequestContext $ctx): bool
    {
        if ($this->session->get(self::K_AUTH) !== true) {
            return false;
        }

        $now = time();

        if ($this->config->absoluteTimeout > 0) {
            $authAt = (int) $this->session->get(self::K_AUTH_AT, 0);
            if ($authAt > 0 && ($now - $authAt) > $this->config->absoluteTimeout) {
                $this->expire($ctx, 'absolute_timeout');

                return false;
            }
        }

        if ($this->config->idleTimeout > 0) {
            $seen = (int) $this->session->get(self::K_SEEN, 0);
            if ($seen > 0 && ($now - $seen) > $this->config->idleTimeout) {
                $this->expire($ctx, 'idle_timeout');

                return false;
            }
        }

        return true;
    }

    private function expire(RequestContext $ctx, string $reason): void
    {
        $this->record(AuditEventType::SessionExpired, $ctx, ['reason' => $reason]);
        $this->session->forget(self::K_AUTH);
        $this->session->forget(self::K_AUTH_AT);
        $this->session->forget(self::K_SEEN);
    }

    private function isProtected(string $path): bool
    {
        if ($this->pathIs($path, $this->config->loginPath) || $this->pathIs($path, $this->config->logoutPath)) {
            return false;
        }

        if ($this->matcher->matchesAny($path, $this->config->except)) {
            return false;
        }

        if ($this->config->mode === Config::MODE_PROTECT_LISTED) {
            return $this->matcher->matchesAny($path, $this->config->only);
        }

        return true;
    }

    private function challenge(RequestContext $ctx, int $status, ?string $error = null): GateResult
    {
        $html = $this->renderer->render(
            action: $this->config->loginPath,
            fieldName: self::FIELD_PASSWORD,
            csrfToken: $this->csrf->token(),
            error: $error,
        );

        return GateResult::challenge($html, $status);
    }

    private function locked(RequestContext $ctx, int $until): GateResult
    {
        $seconds = max(1, $until - time());
        $html = $this->renderer->render(
            action: $this->config->loginPath,
            fieldName: self::FIELD_PASSWORD,
            csrfToken: $this->csrf->token(),
            error: sprintf('Too many attempts. Try again in %d second%s.', $seconds, $seconds === 1 ? '' : 's'),
            lockedUntil: $until,
        );

        return GateResult::locked($html, $seconds);
    }

    private function pathIs(string $path, string $configured): bool
    {
        return $this->matcher->matches($path, $configured);
    }

    /**
     * @param array<string,scalar|null> $context
     */
    private function record(AuditEventType $type, RequestContext $ctx, array $context = []): void
    {
        $this->audit->log(new AuditEvent(
            type: $type,
            method: $ctx->method,
            path: $ctx->path,
            clientIp: $ctx->clientIp,
            userAgent: $ctx->userAgent,
            sessionId: $this->session->id(),
            context: $context,
        ));
    }
}

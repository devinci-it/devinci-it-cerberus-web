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
use DevinciIT\CerberusWeb\Http\LoginResult;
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
     * Build a Gateway from a Config, a config array, or a path to a config file.
     * @param Config|array<string,mixed>|string $config
     */
    public static function make(Config|array|string $config): self
    {
        return match (true) {
            $config instanceof Config => new self($config),
            is_string($config) => self::fromConfigFile($config),
            default => new self(Config::fromArray($config)),
        };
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
        $gate = new StandaloneGate(self::make($config));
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

        $managed = $this->config->loginMode === Config::LOGIN_MANAGED;

        // Managed mode only: the gateway owns the login/logout routes. In 'app'
        // mode your controllers own them and call login()/logout() directly.
        if ($managed) {
            // Logout: clear state and bounce to the login page, regardless of method.
            // flush() below tears down the session cookie entirely (see
            // NativeSessionStore::flush()), so nothing survives in session
            // storage to carry "where they were" across to the next login —
            // that has to ride along in the redirect URL itself instead (a
            // `next` query param, sanitized to a same-origin path). The
            // login page picks it up below and seeds it as the intended URL
            // through the exact same mechanism a normal mid-navigation
            // challenge already uses, so a manual "Lock" behaves like any
            // other challenge: sign back in, land back where you were.
            if ($this->pathIs($ctx->path, $this->config->logoutPath)) {
                $wasAuthed = $this->session->get(self::K_AUTH) === true;
                if ($wasAuthed) {
                    $this->record(AuditEventType::Logout, $ctx);
                }
                $this->session->flush();

                $loginPath = $this->config->loginPath;
                if ($this->config->useIntendedUrl && $ctx->referer !== null) {
                    $return = $this->sanitizeLocalPath($ctx->referer);
                    if ($return !== null && !$this->pathIs($return, $this->config->logoutPath)) {
                        $loginPath .= '?next=' . rawurlencode($return);
                    }
                }

                return GateResult::redirect($loginPath);
            }

            // Login POST: this is an authentication attempt, not app traffic.
            if ($ctx->method === 'POST' && $this->pathIs($ctx->path, $this->config->loginPath)) {
                return $this->handleManagedLogin($ctx);
            }
        }

        // Already authenticated: refresh idle clock and let the app handle it.
        if ($this->isAuthenticated($ctx)) {
            $this->session->put(self::K_SEEN, time());

            return GateResult::allow();
        }

        // Login GET while unauthenticated (managed only): render the form.
        if ($managed && $this->pathIs($ctx->path, $this->config->loginPath)) {
            // Seeds intended from a `next` query param (only ever one this
            // same class set, on the logout redirect above) through the
            // same K_INTENDED slot a mid-navigation challenge already uses
            // below — performLogin() needs no separate code path for it.
            if ($this->config->useIntendedUrl) {
                $next = $this->sanitizeLocalPath((string) $ctx->query('next', ''));
                if ($next !== null) {
                    $this->session->put(self::K_INTENDED, $next);
                }
            }

            return $this->challenge($ctx, status: 200);
        }

        // Always-open paths (assets, health checks).
        if ($this->matcher->matchesAny($ctx->path, $this->config->except)) {
            return GateResult::allow();
        }

        // Protected? Remember where they wanted to go, then challenge or redirect.
        if ($this->isProtected($ctx->path)) {
            if ($ctx->method === 'GET' && $this->config->useIntendedUrl) {
                $this->session->put(self::K_INTENDED, $ctx->fullUri);
            }

            if ($this->config->auditLogChallenges) {
                $this->record(AuditEventType::Challenged, $ctx);
            }

            // 'app' mode: send the visitor to your login page instead of rendering.
            if (!$managed) {
                return GateResult::redirect($this->config->loginPath);
            }

            return $this->challenge($ctx, status: 401);
        }

        // protect_listed mode, path not on the list.
        return GateResult::allow();
    }

    // -- Steps ---------------------------------------------------------------

    // -- Public API for custom (app-owned) login/logout flows ----------------

    /**
     * CSRF token to embed in your own login form. Field name is up to you —
     * whatever you render it as, pass the submitted value back to login().
     */
    public function csrfToken(): string
    {
        $this->session->start();

        return $this->csrf->token();
    }

    /** The URL the visitor was trying to reach before being sent to login, if any. */
    public function intendedUrl(): ?string
    {
        $this->session->start();
        $v = $this->session->get(self::K_INTENDED);

        return is_string($v) && $v !== '' ? $v : null;
    }

    /** Is the current visitor authenticated? For guarding UI or your own routes. */
    public function check(?RequestContext $ctx = null): bool
    {
        $this->session->start();

        return $this->isAuthenticated($ctx ?? RequestContext::fromGlobals());
    }

    /**
     * Verify a submitted password (and CSRF token) from your own form and, on
     * success, establish the session. Returns a LoginResult describing what to do
     * next. If $ctx is omitted it is derived from the current request (for audit
     * IP/User-Agent).
     */
    public function login(string $password, ?string $csrfToken, ?RequestContext $ctx = null): LoginResult
    {
        $this->session->start();

        return $this->performLogin($password, $csrfToken, $ctx ?? RequestContext::fromGlobals());
    }

    /**
     * Clear the session and return where to send the visitor next (the configured
     * login path). Call this from your own logout route.
     */
    public function logout(?RequestContext $ctx = null): string
    {
        $this->session->start();
        $ctx ??= RequestContext::fromGlobals();

        if ($this->session->get(self::K_AUTH) === true) {
            $this->record(AuditEventType::Logout, $ctx);
        }
        $this->session->flush();

        return $this->config->loginPath;
    }

    // -- Login core (shared by managed + app flows) --------------------------

    /**
     * The single source of truth for an authentication attempt: throttle, CSRF,
     * verify, session establishment, and audit. Both the managed route handler
     * and the public login() method go through here.
     */
    private function performLogin(string $password, ?string $csrfToken, RequestContext $ctx): LoginResult
    {
        if (($until = $this->throttle->lockedUntil(self::THROTTLE_ID)) !== null) {
            $this->record(AuditEventType::LoginFailed, $ctx, ['blocked_by_lockout' => 1]);

            return LoginResult::locked($until, $this->lockMessage($until));
        }

        if (!$this->csrf->validate($csrfToken)) {
            $this->record(AuditEventType::CsrfFailed, $ctx);
            // Rotate so the re-rendered form carries a fresh, valid token.
            $this->csrf->rotate();

            return LoginResult::failure('Your session expired. Please try again.', 'bad_csrf');
        }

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

            $this->record(AuditEventType::LoginSucceeded, $ctx);

            return LoginResult::success($target);
        }

        $this->throttle->hit(self::THROTTLE_ID);

        if (($until = $this->throttle->lockedUntil(self::THROTTLE_ID)) !== null) {
            $this->record(AuditEventType::LoginFailed, $ctx);
            $this->record(AuditEventType::LockedOut, $ctx, ['retry_after' => max(1, $until - time())]);

            return LoginResult::locked($until, $this->lockMessage($until));
        }

        $this->record(AuditEventType::LoginFailed, $ctx);

        return LoginResult::failure('Incorrect password.');
    }

    /** Managed-mode adapter: run the login core and translate to a GateResult. */
    private function handleManagedLogin(RequestContext $ctx): GateResult
    {
        $result = $this->performLogin(
            (string) $ctx->input(self::FIELD_PASSWORD, ''),
            $ctx->input(self::FIELD_CSRF),
            $ctx,
        );

        return match ($result->code) {
            'ok' => GateResult::redirect((string) $result->redirectTo, 303),
            'locked' => $this->locked($ctx, (int) $result->lockedUntil),
            'bad_csrf' => $this->challenge($ctx, status: 400, error: $result->error),
            default => $this->challenge($ctx, status: 401, error: $result->error),
        };
    }

    private function lockMessage(int $until): string
    {
        $seconds = max(1, $until - time());

        return sprintf('Too many attempts. Try again in %d second%s.', $seconds, $seconds === 1 ? '' : 's');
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
     * Strips a URL down to just its same-origin path(+query), or returns
     * null if it isn't one — used any time a "where to go back to" value
     * (Referer on logout, `next` on the login page) is about to feed a
     * redirect target. Discarding scheme/host/fragment outright means the
     * result can never carry an attacker-supplied absolute URL through to
     * an open redirect, regardless of where the raw value came from.
     */
    private function sanitizeLocalPath(string $raw): ?string
    {
        if ($raw === '') {
            return null;
        }

        $path = parse_url($raw, PHP_URL_PATH);
        if (!is_string($path) || $path === '' || $path[0] !== '/') {
            return null;
        }

        $query = parse_url($raw, PHP_URL_QUERY);

        return is_string($query) && $query !== '' ? $path . '?' . $query : $path;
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

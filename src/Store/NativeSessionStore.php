<?php

declare(strict_types=1);

namespace DevinciIT\CerberusWeb\Store;

use DevinciIT\CerberusWeb\Contracts\SessionStoreInterface;

/**
 * SessionStoreInterface backed by native PHP sessions. All keys are namespaced
 * under a single array in $_SESSION so the gateway never collides with the host
 * application's own session data.
 *
 * If a session is already active when the gateway boots, this store attaches to
 * it. Otherwise it starts one using the cookie params you configure. It never
 * starts a session for requests it does not need to (see start()).
 */
final class NativeSessionStore implements SessionStoreInterface
{
    private const NS = 'pwgw';

    private bool $started = false;

    /**
     * @param array<string,mixed> $cookieParams Passed to session_set_cookie_params().
     */
    public function __construct(
        private readonly string $sessionName = 'pwgw_session',
        private readonly array $cookieParams = [],
    ) {
    }

    public function start(): void
    {
        if ($this->started) {
            return;
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            $this->started = true;
        } elseif (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            if ($this->cookieParams !== []) {
                session_set_cookie_params($this->cookieParams);
            }
            if ($this->sessionName !== '') {
                session_name($this->sessionName);
            }
            session_start();
            $this->started = true;
        }

        if ($this->started && !is_array($_SESSION[self::NS] ?? null)) {
            $_SESSION[self::NS] = [];
        }
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $this->start();

        return $_SESSION[self::NS][$key] ?? $default;
    }

    public function put(string $key, mixed $value): void
    {
        $this->start();
        $_SESSION[self::NS][$key] = $value;
    }

    public function has(string $key): bool
    {
        $this->start();

        return array_key_exists($key, $_SESSION[self::NS] ?? []);
    }

    public function forget(string $key): void
    {
        $this->start();
        unset($_SESSION[self::NS][$key]);
    }

    /**
     * A "logout" needs to end the session the browser is presenting, not
     * just clear this store's own namespace inside it — otherwise the
     * exact same session cookie stays valid, with only the auth flag
     * inside it switched off; nothing stops that cookie's session id from
     * decoding to real (if now unflagged) session storage. This still
     * clears the namespace first (unchanged, and cheap insurance if the
     * teardown below can't run — headers already sent, cookies off), then
     * does what PHP's own session_destroy() docs call a real logout:
     * destroy the session's storage and expire the cookie the browser is
     * holding. It deliberately leaves $_SESSION itself alone otherwise —
     * this store still only owns its own namespace, per the class doc
     * comment — a later start() (e.g. to seed the login page's CSRF
     * token) transparently begins a fresh session with a fresh cookie.
     */
    public function flush(): void
    {
        $this->start();
        $_SESSION[self::NS] = [];

        if (session_status() === PHP_SESSION_ACTIVE) {
            if (ini_get('session.use_cookies') && !headers_sent()) {
                $params = session_get_cookie_params();
                setcookie(session_name(), '', [
                    'expires' => time() - 42000,
                    'path' => $params['path'],
                    'domain' => $params['domain'],
                    'secure' => $params['secure'],
                    'httponly' => $params['httponly'],
                    'samesite' => $params['samesite'] ?? 'Lax',
                ]);
            }

            session_destroy();
            $this->started = false;
        }
    }

    public function regenerate(): void
    {
        $this->start();
        if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
            session_regenerate_id(true);
        }
    }

    public function id(): ?string
    {
        $this->start();
        $id = session_id();

        return is_string($id) && $id !== '' ? $id : null;
    }
}

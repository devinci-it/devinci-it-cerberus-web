<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Base controller. Gives actions a view() helper and a simple app-level CSRF
 * token for the app's OWN forms.
 *
 * Note: this CSRF token is separate from the one CerberusWeb uses on its login
 * form. The gateway protects its login POST; your application is responsible for
 * protecting its own state-changing requests, which is what this demonstrates.
 */
abstract class Controller
{
    protected function view(string $template, array $data = [], ?string $layout = 'layout'): void
    {
        (new View())->render($template, $data, $layout);
    }

    protected function redirect(string $to, int $status = 303): void
    {
        http_response_code($status);
        header('Location: ' . $to);
    }

    protected function csrfToken(): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }
        if (empty($_SESSION['app_csrf'])) {
            $_SESSION['app_csrf'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['app_csrf'];
    }

    protected function csrfValid(?string $candidate): bool
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }
        $known = $_SESSION['app_csrf'] ?? '';

        return is_string($candidate) && $candidate !== '' && is_string($known)
            && $known !== '' && hash_equals($known, $candidate);
    }
}

<?php

declare(strict_types=1);

/**
 * The smallest possible view layer: render an inner view, then wrap it in the
 * app's own layout. This is the mechanism that "wraps" CerberusWeb's login
 * form in the consumer app's own header/nav/footer — nothing CerberusWeb-
 * specific about it, it's just plain PHP includes + output buffering.
 */

/**
 * The ONLY place our login form's field names are defined. In app login_mode
 * the gateway doesn't know or care what we call these — resources/views/login.php
 * and public/index.php both read from these constants instead of repeating
 * the literal strings, so the two ends of the form can't drift apart.
 */
const LOGIN_FIELD_PASSWORD = 'password';
const LOGIN_FIELD_CSRF = 'csrf_token';

/** @param array<string,mixed> $data */
function view(string $name, array $data = []): string
{
    extract($data, EXTR_SKIP);
    ob_start();
    require __DIR__ . "/../resources/views/{$name}.php";

    return (string) ob_get_clean();
}

/** @param array<string,mixed> $data */
function render(string $name, array $data, string $title, bool $authenticated): void
{
    $content = view($name, $data);
    echo view('layout', ['content' => $content, 'title' => $title, 'authenticated' => $authenticated]);
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Tiny .env loader — real env vars always win. Swap for phpdotenv in a real app. */
function load_env(string $path): void
{
    if (!is_file($path)) {
        return;
    }
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        if (str_starts_with(trim($line), '#') || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        if (getenv($key) === false) {
            putenv($key . '=' . trim($value));
        }
    }
}

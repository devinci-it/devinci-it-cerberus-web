<?php

declare(strict_types=1);

/**
 * Front controller for the "custom view" example. Compare to
 * examples/custom-login/public/index.php: there the APP owns /login and
 * /logout entirely. Here CerberusWeb still owns them — routing, CSRF,
 * throttling — we only replaced the template it renders (see
 * config/gateway.php's 'view_path'). The integration is still one line.
 */

use DevinciIT\CerberusWeb\Gateway;

$root = \dirname(__DIR__);
require $root . '/vendor/autoload.php';

if (is_file($root . '/.env')) {
    foreach (file($root . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        if (str_starts_with(trim($line), '#') || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        if (getenv(trim($key)) === false) {
            putenv(trim($key) . '=' . trim($value));
        }
    }
}

// Unauthenticated visitors get OUR template (resources/views/login.php),
// rendered by CerberusWeb; this call exits for them. Authenticated visitors
// fall through to the app below.
Gateway::protect($root . '/config/gateway.php');

// ---- Everything below only runs for authenticated visitors ----
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

if ($path === '/health') {
    header('Content-Type: application/json');
    echo json_encode(['status' => 'ok']);
    return;
}

header('Content-Type: text/html; charset=UTF-8');
$p = htmlspecialchars($path, ENT_QUOTES, 'UTF-8');
echo <<<HTML
<!doctype html><meta charset=utf-8><title>Beacon Analytics</title>
<body style="font:15px sans-serif;max-width:640px;margin:64px auto;">
<h1>You're in</h1>
<p>Requested path: <code>{$p}</code></p>
<p><a href="/logout">Log out</a></p>
</body>
HTML;

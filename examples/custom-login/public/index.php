<?php

declare(strict_types=1);

/**
 * Front controller for the "custom login" example.
 *
 * CerberusWeb owns none of the HTML here. In 'app' login_mode it only:
 *   - redirects protected requests to login_path (/login) if not authenticated
 *   - recognizes login_path/logout_path as always-reachable (never gated)
 *
 * Everything else — routing, the login form, the layout it's wrapped in — is
 * ordinary app code. The gateway API surface used below is exactly four calls:
 * ->handle(), ->csrfToken(), ->login(), ->logout() (plus ->check() for the nav).
 */

use DevinciIT\CerberusWeb\Http\StandaloneGate;

$root = \dirname(__DIR__);
require $root . '/vendor/autoload.php';
require $root . '/src/support.php';

load_env($root . '/.env');

$gate = gateway($root . '/config/gateway.php'); // helper: builds a reusable Gateway

// Protect everything not in `except`. Unauthenticated visitors hitting a
// protected path are redirected to /login; /login, /logout, and exempt paths
// always fall through to our own routing below.
(new StandaloneGate($gate))->handle();

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = rtrim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', '/') ?: '/';
$authed = $gate->check();

if ($path === '/' && $method === 'GET') {
    render('home', [], 'Home', $authed);
    return;
}

if ($path === '/health' && $method === 'GET') {
    header('Content-Type: application/json');
    echo json_encode(['status' => 'ok']);
    return;
}

if ($path === '/login' && $method === 'GET') {
    if ($authed) {
        header('Location: /dashboard', true, 303);
        return;
    }
    render('login', [
        'csrfToken' => $gate->csrfToken(),
        'loginPath' => '/login',
        'error' => null,
        'lockedUntil' => null,
    ], 'Sign in', false);
    return;
}

if ($path === '/login' && $method === 'POST') {
    // Read OUR field names (LOGIN_FIELD_* — same constants the view used to
    // name its inputs) and hand the values to the gateway.
    $result = $gate->login(
        (string) ($_POST[LOGIN_FIELD_PASSWORD] ?? ''),
        $_POST[LOGIN_FIELD_CSRF] ?? null,
    );

    if ($result->authenticated) {
        header('Location: ' . $result->redirectTo, true, 303); // intended URL, else redirect_after_login
        return;
    }

    http_response_code($result->isLocked() ? 429 : 401);
    render('login', [
        'csrfToken' => $gate->csrfToken(), // fresh token for the re-rendered form
        'loginPath' => '/login',
        'error' => $result->error,
        'lockedUntil' => $result->lockedUntil,
    ], 'Sign in', false);
    return;
}

if ($path === '/logout') {
    header('Location: ' . $gate->logout(), true, 303);
    return;
}

if ($path === '/dashboard' && $method === 'GET') {
    // Reached only when authenticated — StandaloneGate::handle() already
    // redirected anyone else to /login.
    render('dashboard', [], 'Dashboard', true);
    return;
}

http_response_code(404);
echo 'Not found';

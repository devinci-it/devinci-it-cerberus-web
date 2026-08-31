<?php

declare(strict_types=1);

/**
 * Front controller. The ONLY CerberusWeb-specific line is Gateway::protect().
 * Everything else is ordinary app bootstrap and routing.
 */

use App\Controllers\DashboardController;
use App\Controllers\HealthController;
use App\Controllers\HomeController;
use App\Core\Env;
use App\Core\Request;
use App\Core\Router;
use DevinciIT\CerberusWeb\Gateway;

$root = \dirname(__DIR__);

require $root . '/vendor/autoload.php';

// Load .env into the environment (real env vars still win). Swap for
// vlucas/phpdotenv if you prefer — then delete App\Core\Env.
Env::load($root . '/.env');

// --- The gate. Unauthenticated visitors get the login page and this exits;
// --- authenticated visitors (and exempt paths) fall through. ---
Gateway::protect($root . '/config/gateway.php');

// --- Normal application from here on ---
$router = new Router();
$router->get('/', HomeController::class, 'index');
$router->get('/health', HealthController::class, 'index');
$router->get('/dashboard', DashboardController::class, 'index');
$router->post('/dashboard/notes', DashboardController::class, 'store');

$router->dispatch(new Request());

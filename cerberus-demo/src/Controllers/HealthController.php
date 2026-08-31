<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;

/**
 * Health check. Listed under `except` in the gateway config so monitors can hit
 * it without a password. Returns JSON, not HTML.
 */
final class HealthController extends Controller
{
    public function index(Request $request): void
    {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'ok', 'time' => date('c')]);
    }
}

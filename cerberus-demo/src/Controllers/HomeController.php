<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;

/**
 * Public landing page. This route is listed under `except` in the gateway config,
 * so it is reachable WITHOUT logging in — it explains the demo and links to the
 * protected area.
 */
final class HomeController extends Controller
{
    public function index(Request $request): void
    {
        $this->view('home', [
            'title' => 'CerberusWeb Demo',
        ]);
    }
}

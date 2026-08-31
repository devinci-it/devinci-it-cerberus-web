<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Models\AuditLog;
use App\Models\Note;

/**
 * Protected area. Reaching any action here at all means CerberusWeb already let
 * the request through — the gate runs in the front controller before routing, so
 * an unauthenticated visitor never gets here; they see the login page instead.
 */
final class DashboardController extends Controller
{
    public function index(Request $request): void
    {
        $this->view('dashboard/index', [
            'title' => 'Dashboard',
            'notes' => (new Note())->all(),
            'events' => (new AuditLog())->recent(),
            'csrf' => $this->csrfToken(),
            'error' => $request->input('error'),
        ]);
    }

    public function store(Request $request): void
    {
        // App-level CSRF (separate from the gateway's login CSRF).
        if (!$this->csrfValid($request->input('_csrf'))) {
            $this->redirect('/dashboard?error=' . rawurlencode('Session expired. Try again.'));

            return;
        }

        $title = trim((string) $request->input('title', ''));
        $body = trim((string) $request->input('body', ''));

        if ($title === '') {
            $this->redirect('/dashboard?error=' . rawurlencode('Title is required.'));

            return;
        }

        (new Note())->add($title, $body);
        $this->redirect('/dashboard');
    }
}

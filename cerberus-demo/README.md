# CerberusWeb Demo

A minimal PHP MVC app that puts a whole site behind [CerberusWeb](https://github.com/devinci-it/cerberus-web)
with a single line in the front controller. Clone it, set a password, run it, and
you have a working example of a public page, a health check, and a
password-protected dashboard with real (flat-file) data.

The entire integration is one line in `public/index.php`:

```php
Gateway::protect($root . '/config/gateway.php');
```

Everything below that runs only for authenticated visitors (or exempt paths).

---

## Layout

```
public/index.php            Front controller — autoload, env, Gateway::protect(), route
config/
  app.php                   App settings
  gateway.php               CerberusWeb config (reads GATEWAY_PASSWORD_HASH from env)
src/
  Core/                     Env, Request, Router, Controller, View — a tiny MVC kernel
  Controllers/
    HomeController.php       GET /            (public, exempt)
    HealthController.php     GET /health      (public JSON, exempt)
    DashboardController.php  GET /dashboard, POST /dashboard/notes (protected)
  Models/Note.php           Flat-file JSON store
resources/views/            Layout + templates (server-rendered PHP)
storage/notes.example.json  Seed data; writes go to storage/notes.json
```

Routes are exact-match and registered in `public/index.php`. `/gateway` and
`/gateway/logout` are **not** app routes — CerberusWeb intercepts them before the
router runs.

---

## Run it

```bash
# 1. Install (pulls in devinci-it/cerberus-web)
composer install

# 2. Set a password
cp .env.example .env
vendor/bin/cerberus hash            # prints a hash; paste it into .env as GATEWAY_PASSWORD_HASH

# 3. Serve
php -S 127.0.0.1:8000 -t public
```

Open <http://127.0.0.1:8000>:

- `/` is public — the landing page loads without a password.
- `/health` returns `{"status":"ok",...}` without a password (for monitors).
- `/dashboard` sends you to the login page. Enter your password and you land on
  the dashboard; add a note and it persists to `storage/notes.json`.
- The **Log out** link clears the session and re-locks the protected area.

Password not on Packagist yet? This template's `composer.json` already sets
`minimum-stability: dev`; add the repository to install from source:

```json
"repositories": [
    { "type": "vcs", "url": "https://github.com/devinci-it/cerberus-web" }
]
```

---

## What each piece demonstrates

- **One-line gating.** `Gateway::protect()` at the top of the front controller
  guards everything; you write no auth code.
- **Exempt paths.** `/` and `/health` are in the gateway's `except` list, so
  they stay public while the rest of the app is gated.
- **Intended-URL return.** Hitting `/dashboard` while signed out, then logging
  in, returns you to `/dashboard` — not a generic home page.
- **App vs gateway CSRF.** The login form's CSRF is CerberusWeb's concern. The
  "add note" form has its **own** app-level CSRF token (`App\Core\Controller`),
  because the gateway protects access, not your app's individual write actions.
- **Real data behind the gate.** `App\Models\Note` reads and writes a flat JSON
  file — swap it for a database without touching the gate.

---

## Adapting it to your app

1. Copy `config/gateway.php` and edit `except` to match your public paths and
   asset directories.
2. Add `Gateway::protect(...)` as the first real statement in your own front
   controller (after autoload/env, before routing/output).
3. Set `cookie_params['secure'] => true` and serve over HTTPS in production.

See the [CerberusWeb README](https://github.com/devinci-it/cerberus-web) for the
full config reference, PSR-15 usage, and the security notes.

---

## License

MIT.

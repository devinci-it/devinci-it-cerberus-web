# CerberusWeb — Quick Start

A step-by-step walkthrough for wiring CerberusWeb into a consumer app. By the end
you'll have a working app sitting behind a password login, with a verified
request flow you can reproduce.

Two tracks:

- **Track A — Standalone** for a plain-PHP or hand-rolled MVC app (one line in
  your front controller). Start here if unsure.
- **Track B — PSR-15** for a Slim / Mezzio / Laminas app.

A runnable example lives in [`examples/standalone/`](examples/standalone) — the
snippets below mirror it.

---

## Prerequisites

- PHP **8.1+** (`php -v`)
- Composer (`composer --version`)
- An existing PHP app with a single front controller (e.g. `public/index.php`).
  If you don't have one, the example app is a complete minimal target.

---

## Track A — Standalone (plain PHP / custom MVC)

### Step 1 — Install

From your app's root:

```bash
composer require devinci-it/cerberus-web
```

Not on Packagist yet? Add the repo to your app's `composer.json` first, then
require it:

```json
{
    "repositories": [
        { "type": "vcs", "url": "https://github.com/devinci-it/cerberus-web" }
    ]
}
```

```bash
composer require devinci-it/cerberus-web:dev-main
```

### Step 2 — Generate a password hash

```bash
vendor/bin/cerberus hash
```

It prompts for a password (input hidden) and prints a hash, e.g.:

```
$2y$10$nkE3lwE8Ak6jWIqweG.bj.RC2kao5ZGBCWj9Q414ZJXWSyQZxM9j2
```

The app only ever stores this hash — never the plaintext. You can also pass the
password inline for scripting: `vendor/bin/cerberus hash 'my-password'`.

### Step 3 — Provide the hash to the app

Keep the secret out of source control by putting it in the environment. For
local dev:

```bash
export GATEWAY_PASSWORD_HASH='$2y$10$nkE3lwE8Ak6jWIqweG.bj...'
```

In production, set it the way your host does env vars (systemd unit, Apache
`SetEnv`, `.env` loader, container env, etc.). The published config reads this
variable by default.

### Step 4 — Publish and review the config

```bash
vendor/bin/cerberus publish config
```

This writes `config/gateway.php`. Open it and confirm two things:

- `except` lists your **asset directories and health checks** so the login page
  can load its own styles and monitors keep working. Defaults cover
  `/assets/**`, `/css/**`, `/js/**`, `/favicon.ico`, `/robots.txt`, `/health`.
- On an **HTTPS** site, set `cookie_params => ['secure' => true, ...]`.

Everything else has a working default; the full table is in the
[README](README.md#configuration-reference).

### Step 5 — Add one line to your front controller

At the **very top** of `public/index.php`, before any output and before your
router runs:

```php
<?php
require __DIR__ . '/../vendor/autoload.php';

use DevinciIT\CerberusWeb\Gateway;

// Not authenticated → emits the login page (or a redirect) and exits.
// Authenticated → returns, and your app continues normally.
Gateway::protect(__DIR__ . '/../config/gateway.php');

// ---- your existing bootstrap / routing continues below ----
```

That's the whole integration. You do **not** create routes for `/gateway` or
`/gateway/logout` — CerberusWeb intercepts those itself.

### Step 6 — Run it and log in

Serve the app (built-in server shown; use your normal setup in production):

```bash
GATEWAY_PASSWORD_HASH='...your hash...' php -S 127.0.0.1:8000 -t public
```

Open `http://127.0.0.1:8000/`. You'll see the login page. Enter the password
from Step 2. On success you're sent to the page you originally requested (or the
`redirect_after_login` fallback), and normal browsing works from there.

Here is the actual request sequence, verified against a live server:

| # | Request | Result |
|---|---------|--------|
| 1 | `GET /secret` (no session) | `401` — login page rendered |
| 2 | `POST /gateway` wrong password | `401` — "Incorrect password." |
| 3 | `POST /gateway` correct password | `303` redirect to `/secret` (your original destination) |
| 4 | `GET /secret` (with session cookie) | `200` — your app |
| 5 | `GET /gateway/logout` | `302` redirect to `/gateway`; session cleared |
| 6 | `GET /secret` again | `401` — challenged again |
| 7 | `GET /health` (exempt, no session) | `200` — open |

### Step 7 — Log out

Link anywhere in your app to the logout path:

```html
<a href="/gateway/logout">Log out</a>
```

It clears the session and bounces to the login page.

---

## Track B — PSR-15 (Slim example)

### Step 1 — Install

```bash
composer require devinci-it/cerberus-web
```

Make sure a PSR-7/PSR-17 implementation is present. Slim ships one; if not:
`composer require nyholm/psr7`.

### Step 2–4 — Same as Track A

Generate the hash (`vendor/bin/cerberus hash`), export
`GATEWAY_PASSWORD_HASH`, and publish/review the config.

### Step 5 — Add the middleware

```php
use DevinciIT\CerberusWeb\Config;
use DevinciIT\CerberusWeb\Gateway;
use DevinciIT\CerberusWeb\Http\PsrGatewayMiddleware;
use Nyholm\Psr7\Factory\Psr17Factory;

$config  = Config::fromArray(require __DIR__ . '/../config/gateway.php');
$gateway = new Gateway($config);
$factory = new Psr17Factory();

// Add near the TOP of the pipeline so it runs before your routes.
$app->add(new PsrGatewayMiddleware($gateway, $factory, $factory));

// Slim: enable body parsing so the login POST can read the password.
$app->addBodyParsingMiddleware();
```

Order matters: the gateway must run before your route handlers, and body
parsing must run before the gateway (otherwise the submitted password is
invisible). On "allow" the middleware passes the request through untouched.

---

## Verifying it works (optional curl walkthrough)

With the server from Step 6 running, this reproduces the table above using a
cookie jar:

```bash
B=http://127.0.0.1:8000
J=cookies.txt

# 1. Unauthenticated request → 401 + login form
curl -s -c "$J" -o login.html -w "GET /secret -> %{http_code}\n" "$B/secret"

# 2. Pull the CSRF token out of the form
CSRF=$(grep -o '_pwgw_csrf" value="[a-f0-9]*' login.html | grep -o '[a-f0-9]\{16,\}')

# 3. Log in (use your real password)
curl -s -b "$J" -c "$J" -o /dev/null -D - \
  --data-urlencode "password=letmein" \
  --data-urlencode "_pwgw_csrf=$CSRF" "$B/gateway" | grep -i '^location'

# 4. Authenticated request → 200
curl -s -b "$J" -o /dev/null -w "GET /secret (authed) -> %{http_code}\n" "$B/secret"

# 5. Log out
curl -s -b "$J" -c "$J" -o /dev/null -w "logout -> %{http_code}\n" "$B/gateway/logout"
```

The CSRF token is required on the login POST — a request without it gets `400`,
by design.

---

## Common issues

| Symptom | Cause | Fix |
|---------|-------|-----|
| Login page has no styling; CSS 404s | Asset path isn't exempt | Add your asset dir to `except`, e.g. `/assets/**`. |
| Redirect loop or "session expired" on every submit | Output sent before `Gateway::protect()` | Move the `protect()` call above **all** output, including whitespace before `<?php`. |
| Login POST always says "Incorrect password" with the right password (PSR-15) | Body not parsed | Add body-parsing middleware **before** the gateway. |
| Everyone shares one login; can't tell who | By design — this is a shared-password gate, not per-user auth | Use real authentication if you need identity. |
| Password change didn't log existing users out | Sessions persist until they expire | Set `absolute_timeout` to force periodic re-auth. |
| Not locked out after many wrong guesses from a script | Bundled throttle is session-scoped | See the throttle caveat below. |

---

## Before production

Two things from the [Security notes](README.md#security-notes) that matter most
for a first deploy:

1. **Serve over TLS** and set `cookie_params => ['secure' => true, 'httponly' =>
   true, 'samesite' => 'Lax']`. A shared password over plain HTTP is exposed on
   the wire.
2. **The bundled throttle is a speed bump, not a wall** — it keys off the
   session, so a client that discards its cookie between attempts is never
   locked. For anything internet-facing, implement `ThrottleInterface` against a
   persistent, IP-keyed store, or put a WAF / fail2ban in front.

---

## Next steps

- [Configuration reference](README.md#configuration-reference) — every option.
- [Route gatekeeping](README.md#route-gatekeeping) — protect only some paths,
  path-pattern syntax.
- [Extension points](README.md#extension-points) — custom session store,
  throttle, password verifier, or login view.
- [Publishing to Packagist](README.md#publishing-to-packagist).

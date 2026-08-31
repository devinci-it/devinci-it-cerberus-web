# Recipes

Copy-paste, step-by-step integration for each of the three ways to run
CerberusWeb, followed by a deep-dive on how the post-login redirect actually
works, and a consolidated do's/don'ts list. For the conceptual comparison
between the two customization recipes, see [customization.md](customization.md);
for what each mechanism is protecting against, see [security.md](security.md).

---

## Recipe 1 — Quickstart (managed mode, default view)

Gateway owns everything: routing, rendering, CSRF, throttling. You write no
auth code at all.

1. **Install**
   ```bash
   composer require devinci-it/cerberus-web
   ```
2. **Generate a hash**
   ```bash
   vendor/bin/cerberus hash
   ```
   Put the printed digest in an env var, e.g. `GATEWAY_PASSWORD_HASH`.
3. **Publish a config**
   ```bash
   vendor/bin/cerberus publish config/
   ```
   Edit `config/gateway.php`:
   ```php
   return [
       'hashes' => [getenv('GATEWAY_PASSWORD_HASH')],
       'except' => ['/health', '/assets/**'],   // whatever should stay public
   ];
   ```
4. **Protect your front controller** — first real line after autoload/env,
   before routing:
   ```php
   DevinciIT\CerberusWeb\Gateway::protect(__DIR__ . '/../config/gateway.php');
   ```
5. **Run it.** Unauthenticated visitors see the default login page and never
   reach your routing; authenticated visitors (and `except` paths) fall
   through untouched.

Runnable copy: [`examples/standalone/`](../examples/standalone).

---

## Recipe 2 — Custom view (`view_path`, still managed)

Same as Recipe 1, plus: swap the template. No new routes, no controller
code, the gateway still validates everything.

1. Do steps 1–3 of Recipe 1.
2. Add one key to `config/gateway.php`:
   ```php
   'view_path' => __DIR__ . '/../resources/views/login.php',
   ```
3. Write `resources/views/login.php`. It's included by `LoginRenderer` and
   receives these variables — accept exactly these, nothing else:
   ```php
   /**
    * @var string      $title
    * @var string      $heading
    * @var string      $message
    * @var string|null $error
    * @var string      $csrfToken
    * @var string      $csrfField   Pre-built <input type="hidden">, echo raw.
    * @var string      $action      POST target — must equal login_path.
    * @var string      $fieldName   Password input's required name.
    * @var int|null    $lockedUntil
    */
   ```
4. Build the form using those variables, not hardcoded strings:
   ```php
   <form method="post" action="<?= htmlspecialchars($action, ENT_QUOTES) ?>">
     <?= $csrfField ?>
     <input type="password" name="<?= htmlspecialchars($fieldName, ENT_QUOTES) ?>">
     <button <?= $lockedUntil !== null ? 'disabled' : '' ?>>Sign in</button>
   </form>
   ```
5. Step 4 of Recipe 1 (`Gateway::protect(...)`) — unchanged. Step 5 —
   unchanged.

Runnable copy: [`examples/custom-view/`](../examples/custom-view).

---

## Recipe 3 — Custom login (`login_mode => app`, your routes)

The gateway stops rendering; your app owns `/login` and `/logout` and calls
a small API. More work, full control over the page (it lives inside your own
layout, not a page the gateway assembles).

1. Do steps 1–2 of Recipe 1 (install, hash).
2. Config:
   ```php
   return [
       'hashes' => [getenv('GATEWAY_PASSWORD_HASH')],
       'login_mode' => Config::LOGIN_APP,
       'login_path' => '/login',
       'logout_path' => '/logout',
       'except' => ['/', '/health'],
   ];
   ```
3. **Define your field names once**, not twice. Put them somewhere both the
   view and the controller can reach — a constants file, an enum, whatever
   fits your app:
   ```php
   const LOGIN_FIELD_PASSWORD = 'password';
   const LOGIN_FIELD_CSRF = 'csrf_token';
   ```
4. Front controller:
   ```php
   $gate = gateway($root . '/config/gateway.php');
   (new DevinciIT\CerberusWeb\Http\StandaloneGate($gate))->handle();
   ```
   This redirects any protected, unauthenticated request to `login_path`;
   `login_path`, `logout_path`, and `except` paths always fall through to
   your routing.
5. Route `GET /login` — render your form, wrapped in your own layout:
   ```php
   $token = $gate->csrfToken();
   // ... your view, using LOGIN_FIELD_PASSWORD / LOGIN_FIELD_CSRF as the
   //     input names and $token as the hidden field's value ...
   ```
6. Route `POST /login` — read your own field names, hand the values over:
   ```php
   $result = $gate->login(
       (string) ($_POST[LOGIN_FIELD_PASSWORD] ?? ''),
       $_POST[LOGIN_FIELD_CSRF] ?? null,
   );
   if ($result->authenticated) {
       header('Location: ' . $result->redirectTo, true, 303);
       exit;
   }
   http_response_code($result->isLocked() ? 429 : 401);
   // re-render your form with $result->error and a FRESH $gate->csrfToken()
   ```
7. Route `/logout`:
   ```php
   header('Location: ' . $gate->logout(), true, 303);
   ```
8. Anywhere you need to know auth state for UI (nav, etc.): `$gate->check()`.

Runnable copy, including the field-constant pattern and the layout wrap:
[`examples/custom-login/`](../examples/custom-login).

---

## How the redirect works

Two independent things decide where a visitor lands after signing in:

- **`redirect_after_login`** — a fixed fallback path in config (e.g. `/dashboard`).
- **The intended URL** — where they were actually headed before being sent
  to log in, remembered automatically.

The sequence, on every unauthenticated request:

1. A **GET** to a protected path arrives (say `/dashboard/reports?month=6`).
2. If `use_intended_url` is true (the default), `Gateway::evaluate()` saves
   `$ctx->fullUri` — the path *and query string, exactly as the server
   received it* — into the session, under a key namespaced away from your
   app's own session data. This is `$_SERVER['REQUEST_URI']`: never a
   scheme or host, so there's no way to turn it into a redirect off your
   domain.
3. The visitor is challenged (managed mode) or redirected to `login_path`
   (app mode).
4. They submit the correct password. `Gateway::performLogin()` (shared by
   both modes — one code path) picks the target:
   - if `use_intended_url` is true **and** something was saved in step 2,
     that saved URL wins;
   - otherwise, `redirect_after_login` is used.
5. The saved intended URL is discarded either way — it's one-time use, so a
   later login (e.g. after a manual logout) falls back to
   `redirect_after_login` again, not a stale destination.
6. Managed mode: the gateway issues the redirect itself. App mode: you get
   the already-resolved destination as `LoginResult::$redirectTo` — send the
   visitor there yourself; don't recompute it.

**What does *not* get remembered as "intended":** a POST to a protected path
(only GET requests are captured — replaying a POST after login would be the
wrong behavior anyway), and requests to `login_path`/`logout_path`
themselves (they're never treated as "protected" in the first place).

---

## Do's and don'ts

**Do:**
- Serve over TLS and set `cookie_params['secure'] => true` before this goes
  anywhere real.
- Keep hashes in env vars / secrets, never in committed config.
- In a custom view, use the `$fieldName` / `$action` / `$csrfField` variables
  you're handed rather than hardcoding names (Recipe 2) — that's what keeps
  the form and the gateway in sync.
- In app mode, define your field names in exactly one place and reference
  them from both the view and the controller (Recipe 3, step 3).
- Call `$gate->csrfToken()` again every time you re-render the form after a
  failed attempt — the token rotates on failure, so reusing the old one just
  fails again.
- Branch on `LoginResult::$authenticated` / `isLocked()` / `retryAfter()`
  explicitly, and disable the form / show the wait time on a lockout instead
  of a generic error.
- Keep `<meta name="robots" content="noindex, nofollow">` on any custom
  login page.

**Don't:**
- Don't invent your own "is authenticated" flag or session key in app mode —
  the only door in is `$gate->login()`; if you're tempted to set one
  yourself, that's a sign something's bypassing the gate.
- Don't put sensitive functionality at the literal `login_path`/`logout_path`
  — those are always excluded from protection, by design, in both modes.
- Don't recompute `redirect_after_login` yourself in an app-mode controller
  — `LoginResult::$redirectTo` is already the resolved target (intended URL
  or fallback); redoing that logic risks disagreeing with the gateway.
- Don't rely on the bundled `SessionThrottle` for real brute-force
  protection on an internet-facing app — see [security.md](security.md#brute-force-throttling).
- Don't pre-validate, trim, or mutate the submitted password before handing
  it to `login()` — pass through exactly what was submitted.

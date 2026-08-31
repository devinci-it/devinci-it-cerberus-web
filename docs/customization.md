# Customization

Two independent ways to make the login page your own. They answer different
questions — pick based on which one you're actually asking.

| | Option A — custom view | Option B — app-owned routes |
| --- | --- | --- |
| Question | "Same `/login`, same CSRF/throttle/routing — I just want my own markup" | "I want `/login` and `/logout` to be *my* routes, rendered by *my* layout" |
| Config | `login_mode` left at default (`Config::LOGIN_MANAGED`), plus `view_path` | `login_mode => Config::LOGIN_APP` |
| Who owns routing/CSRF/throttling | The gateway | The gateway (you still call its API) |
| Who owns the HTML | You (one template file) | You (your whole page, layout included) |
| New routes to write | None | `/login` (GET+POST), `/logout` |
| Effort | One config key + one template | A small controller wired to 4 gateway calls |
| Example | [`examples/custom-view/`](../examples/custom-view) | [`examples/custom-login/`](../examples/custom-login) |

Both keep every security mechanism described in [security.md](security.md) —
CSRF, throttling, session fixation defense, audit logging. Neither one asks
you to reimplement any of it.

---

## Option A — custom view (`view_path`)

Stay in managed mode. The gateway still owns `/login`, still validates CSRF,
still throttles, still establishes the session — it just renders your file
instead of the shipped card.

```php
// config/gateway.php
return [
    'hashes' => [...],
    'view_path' => __DIR__ . '/../resources/views/login.php',
    'title' => 'Beacon Analytics — Sign in',
    'heading' => 'Sign in to Beacon Analytics',
    'message' => 'This dashboard is restricted.',
];
```

Your template must accept exactly what `LoginRenderer` hands it:

| Variable | Type | Notes |
| --- | --- | --- |
| `$title`, `$heading`, `$message` | `string` | From config; escape yourself |
| `$error` | `?string` | Failure message, or `null` |
| `$csrfToken` | `string` | Raw token, if you want to build your own field |
| `$csrfField` | `string` | Pre-built `<input type="hidden">`, safe to echo raw |
| `$action` | `string` | POST target — must match `login_path` |
| `$fieldName` | `string` | Password input's required `name` |
| `$lockedUntil` | `?int` | Unix timestamp if throttled, else `null` |

Requirements: POST to `$action`, include `$csrfField`, name the password
input `$fieldName`. Escape everything except `$csrfField` yourself — nothing
else is pre-escaped. See the shipped default
([`resources/views/login.php`](../resources/views/login.php)) or the example
app's version for a working template to start from.

Nothing else changes — `public/index.php` is still the one-line
`Gateway::protect(...)` call.

Full runnable copy: [`examples/custom-view/`](../examples/custom-view).

---

## Option B — app-owned routes (`login_mode => app`)

The gateway stops rendering. In `Config::LOGIN_APP` mode it only redirects
protected requests to `login_path`, and treats `login_path`/`logout_path` as
always-reachable. Your app owns those routes and drives authentication
through a small, explicit API:

```php
$gate = gateway($root . '/config/gateway.php');       // reusable Gateway

(new DevinciIT\CerberusWeb\Http\StandaloneGate($gate))->handle(); // redirect-to-/login if needed

// GET /login  — your controller renders your form, wrapped in your layout
$token = $gate->csrfToken();

// POST /login — your controller reads its own field names, hands them over
$result = $gate->login($_POST['password'] ?? '', $_POST['csrf_token'] ?? null);
if ($result->authenticated) {
    header('Location: ' . $result->redirectTo, true, 303);
}
// else: $result->error / $result->isLocked() / $result->retryAfter()

// /logout
header('Location: ' . $gate->logout(), true, 303);

// anywhere — drive nav/UI
$gate->check();
```

Field names are entirely yours; whatever you name the password and CSRF
inputs, pass those exact `$_POST` values to `login()`. This is what lets the
form live inside your app's real layout — header, nav, brand, the works —
instead of a page the gateway assembles for you. Full API and `LoginResult`
reference: root README's
[Custom login & logout (app mode)](../README.md#custom-login--logout-app-mode).

Full runnable copy, including the layout wrap:
[`examples/custom-login/`](../examples/custom-login).

---

## Combining with route gatekeeping

Both options compose with `mode` / `only` / `except` exactly as in managed
mode — see the root README's
[Route gatekeeping](../README.md#route-gatekeeping). Customizing the login
page doesn't change what's protected, only how the prompt looks and who
renders it.

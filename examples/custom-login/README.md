# Custom Login Example

A minimal PHP app ("Northwind Ops") that owns its own `/login` and `/logout`
routes and renders the login form inside its **own** layout — nav, brand
colors, footer — instead of CerberusWeb's default page. This is `login_mode
=> Config::LOGIN_APP`: the gateway stops rendering anything and just tells you
(via redirects and a small API) when to show your form.

For the other customization style — keep the gateway's own `/login` route and
routing, but swap in your own view file — see
[`examples/custom-view/`](../custom-view). The trade-offs are covered in
[`docs/customization.md`](../../docs/customization.md).

---

## Quickstart

```bash
# from examples/custom-login/
composer install
cp .env.example .env
vendor/bin/cerberus hash            # paste the printed hash into .env as GATEWAY_PASSWORD_HASH
php -S 127.0.0.1:8001 -t public
```

Open <http://127.0.0.1:8001>:

- `/` is public.
- `/dashboard` redirects you to `/login` (Northwind Ops's own page, own
  styling). Sign in and you land back on `/dashboard` — CerberusWeb remembers
  where you were headed.
- `/logout` clears the session and re-locks the app.

---

## How the wrap works

```
public/index.php          Front controller: gateway()->handle(), then routes
                           /, /health, /login (GET+POST), /logout, /dashboard
src/support.php            view()/render() — output-buffer a view, wrap it in layout.php
resources/views/
  layout.php               Northwind Ops's own header/nav/footer/brand
  partials/nav.php          Log in / Dashboard / Log out, based on $gate->check()
  login.php                 The form itself — plain markup, our field names
  home.php, dashboard.php   Public and protected page content
```

`render('login', [...], 'Sign in', false)` builds `login.php`'s HTML, then
hands it to `layout.php` as `$content` — so the password field you see in the
browser sits inside Northwind Ops's own chrome, not CerberusWeb's card.

The gateway calls, all in `public/index.php`:

| Call | When | Purpose |
| --- | --- | --- |
| `(new StandaloneGate($gate))->handle()` | every request | Redirects protected paths to `/login`; leaves `/login`, `/logout`, exempt paths alone |
| `$gate->check()` | every request | Drives the nav (Log in vs. Dashboard/Log out) |
| `$gate->csrfToken()` | `GET /login` | Token to embed in our form (any field name) |
| `$gate->login($password, $csrf)` | `POST /login` | Verifies, throttles, establishes the session, returns a `LoginResult` |
| `$gate->logout()` | `/logout` | Clears the session, returns where to redirect |

Field names are ours — CerberusWeb doesn't know or care what we call them.
Rather than repeating the literal strings in both the view and the
controller (and risking them drifting apart), they're defined once as
`LOGIN_FIELD_PASSWORD` / `LOGIN_FIELD_CSRF` in `src/support.php`, and both
`resources/views/login.php` (the `name="..."` attributes) and
`public/index.php` (the `$_POST[...]` reads) reference those constants.

---

## Adapting it

1. Copy `config/gateway.php`, set `login_path`/`logout_path` to match your
   routes, and edit `except` for your public paths.
2. Copy the `view()`/`render()` pattern (or use your framework's own view
   layer — Blade, Twig, whatever) and write your own `login.php` content view.
3. Wire the five calls above into your own controller/router.
4. Set `cookie_params['secure'] => true` and serve over HTTPS in production.

See [`docs/security.md`](../../docs/security.md) for what the gateway is (and
isn't) protecting against.

## License

MIT.

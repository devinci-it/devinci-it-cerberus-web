# Custom View Example

The lightest-touch customization: CerberusWeb keeps owning `/login` and
`/logout` — routing, CSRF issuance/validation, throttling, session
establishment — but renders **your** template instead of its default card.
One config key (`view_path`), zero new routes, zero new controller code.

For the other extreme — your app owns `/login`/`/logout` entirely and calls
the gateway's API directly — see [`examples/custom-login/`](../custom-login).
Trade-offs: [`docs/customization.md`](../../docs/customization.md).

---

## Quickstart

```bash
# from examples/custom-view/
composer install
cp .env.example .env
vendor/bin/cerberus hash            # paste the printed hash into .env as GATEWAY_PASSWORD_HASH
php -S 127.0.0.1:8002 -t public
```

Open <http://127.0.0.1:8002> — you'll see "Beacon Analytics", a dark
split-screen login page, nothing like the shipped default. Sign in and you
reach the protected app.

---

## How it works

Two lines of diff from the plainest possible integration:

```php
// config/gateway.php
'view_path' => __DIR__ . '/../resources/views/login.php',
```

```php
// public/index.php — unchanged from examples/standalone
Gateway::protect($root . '/config/gateway.php');
```

`resources/views/login.php` gets included by `LoginRenderer` with the same
variables as the library's own default template
(`resources/views/login.php` at the repo root): `$title`, `$heading`,
`$message`, `$error`, `$csrfToken`, `$csrfField` (a pre-built, safe hidden
input), `$action`, `$fieldName`, `$lockedUntil`. Match that contract and you
can render anything — a different framework's Blade/Twig include, your
design system's components, a totally different layout — CerberusWeb never
inspects the HTML it gets back.

---

## Adapting it

1. Point `view_path` at your own file.
2. Implement the variable contract above (copy the docblock in
   `resources/views/login.php` here, or the root
   [`resources/views/login.php`](../../resources/views/login.php), as a
   starting point).
3. Escape everything yourself except `$csrfField` — nothing else is
   pre-escaped.
4. Set `cookie_params['secure'] => true` and serve over HTTPS in production.

See [`docs/security.md`](../../docs/security.md) for what stays protected
regardless of which template renders the form.

## License

MIT.

# Quickstart

The fastest path to a working gate: default config, default login page, the
gateway owns everything. Customize later — see [customization.md](customization.md).

## 1. Install

```bash
composer require devinci-it/cerberus-web
```

Not on Packagist yet? Add the repo first (see the root
[README's install note](../README.md#installation) or
[QUICKSTART.md](../QUICKSTART.md) for the exact `composer.json` snippet).

## 2. Generate a password hash

```bash
vendor/bin/cerberus hash
```

Prompts for a password, prints a `password_hash()` digest. Put it somewhere
your config can read it — an env var is the usual choice:

```bash
export GATEWAY_PASSWORD_HASH='$2y$...'
```

## 3. Publish a config

```bash
vendor/bin/cerberus publish config/
```

Writes `config/gateway.php`. The only key you must set is `hashes`; every
other key has a working default (see the root README's
[Configuration reference](../README.md#configuration-reference)).

```php
// config/gateway.php
return [
    'hashes' => [getenv('GATEWAY_PASSWORD_HASH')],
];
```

## 4. Protect your front controller

One line, as the first thing after autoload/env, before routing:

```php
require __DIR__ . '/../vendor/autoload.php';

DevinciIT\CerberusWeb\Gateway::protect(__DIR__ . '/../config/gateway.php');

// --- everything below only runs for authenticated visitors ---
```

That's the whole integration. `Gateway::protect()`:

- shows the default login page (styled, dark-mode aware, CSRF-protected) to
  anyone unauthenticated, and exits;
- lets authenticated visitors — and any path in `except` — fall through to
  your app;
- remembers where they were headed and returns them there after login.

## 5. Verify

```bash
php -S 127.0.0.1:8000 -t public
```

Visit `http://127.0.0.1:8000` — you should see the login page. Enter your
password; you should land on your app and stay signed in on refresh. Visit
`/gateway/logout` (the default `logout_path`) — you should be signed out.

A complete runnable version of exactly this is in
[`examples/standalone/`](../examples/standalone).

## Next

- Want your own look on that login page, without owning any routes? →
  [Customization: custom view](customization.md#option-a-custom-view-view_path)
- Want `/login` and `/logout` to be your app's own routes, rendered by your
  own layout? → [Customization: app-owned routes](customization.md#option-b-app-owned-routes-login_mode--app)
- Read [security.md](security.md) before this sits in front of anything real.

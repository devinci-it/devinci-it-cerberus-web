# Security

What CerberusWeb actually protects against, how, where in the source, and
what stays your responsibility — especially once you're rendering your own
login page (see [customization.md](customization.md)). Read this before
putting either customization option in front of anything that matters.

## Threat model

CerberusWeb is a **shared-secret gatekeeper**, not a user-authentication
system. One password (or a small fixed set of them) unlocks access for
whoever has it; there are no accounts, roles, or per-user identity. It's
built for staging sites, internal tools, client previews, and "coming soon"
pages — situations where "does this visitor know the password" is a
sufficient answer. If you need per-user identity or authorization, this is
the wrong tool regardless of how it's configured.

Everything below is scoped to that model: it protects the gate itself
(the login form and the session behind it), not your application's business
logic.

## Mechanisms

### Password verification

`Hasher` (`src/Support/Hasher.php`) checks a submitted password against every
configured `password_hash()` digest with `password_verify()` — and
deliberately keeps checking all of them even after a match, so verification
time doesn't leak how many secrets are configured or which one matched.
Digests live in config/env, never plaintext.

### CSRF protection

`Csrf` (`src/Support/Csrf.php`) issues a per-session token and validates
submissions with `hash_equals()` (constant-time, avoids timing side-channels
on the comparison itself). The token rotates after a successful login and
after a failed CSRF check, so a stale form can't be replayed. This applies
identically whether the gateway renders the form (managed mode) or your app
does (`login_mode => app`, via `$gate->csrfToken()` / `$gate->login()`).

### Session fixation defense

On successful login, `Gateway::performLogin()` calls
`NativeSessionStore::regenerate()` (`session_regenerate_id(true)`) before
marking the session authenticated — a session ID that existed before login
can't be reused to hijack the post-login session.

### Session isolation

All gateway state lives under a single namespaced key (`pwgw`) inside
`$_SESSION`, so it never collides with your application's own session data,
even when the gateway attaches to a session your app already started.

### Cookie hardening

`cookie_params` in config controls `httponly`, `samesite`, `secure`, and
`path`, applied via `session_set_cookie_params()`. The defaults are safe for
local dev; **set `secure => true` and serve over TLS in production** — a
shared password sent over plain HTTP is exposed on the wire regardless of
every other protection here.

### Brute-force throttling

`SessionThrottle` (`src/Throttle/SessionThrottle.php`) locks an identifier
out for `lock_seconds` after `max_attempts` failures within `decay_seconds`.

**Documented limitation:** state lives in the session, so an attacker who
discards the cookie between attempts is never locked out. This is a speed
bump against casual guessing, not a real defense. For anything
internet-facing, implement `ThrottleInterface` against a persistent, IP-keyed
store, or put a WAF / fail2ban in front. This holds regardless of which
customization option you use — the throttle logic is identical in managed
and app mode.

### Session timeouts

`idle_timeout` and `absolute_timeout` (both `0`/off by default) force
re-authentication after inactivity or a fixed session age, checked on every
request in `Gateway::isAuthenticated()`. Useful when password rotation alone
isn't enough — rotating the hash doesn't invalidate sessions already
established, but an absolute timeout does, eventually.

### Intended-URL redirect

When `use_intended_url` is on, the gateway remembers the path a visitor was
trying to reach **server-side, in the session** (`Gateway::evaluate()`), not
via a client-supplied redirect parameter — so there's no open-redirect vector
through it.

### Audit logging

`FileAuditLogger` / `Psr3AuditLogger` (or `NullAuditLogger` if disabled)
record login success/failure, CSRF failures, lockouts, logout, and session
expiry — with the identifiers to investigate an incident: method, path,
client IP, user agent, session ID. `audit.log_ip` / `log_user_agent` let you
opt out of collecting either for privacy/compliance reasons; `log_challenges`
(off by default) additionally logs every time an unauthenticated visitor
hits a protected path, which is noisy but useful for detecting scanning.
Audit calls happen inside `Gateway` itself, so they fire the same way in
managed mode and app mode — a custom login controller doesn't need to (and
shouldn't try to) log these events itself.

### Login page not indexed

The shipped login template sends
`<meta name="robots" content="noindex, nofollow">`. If you replace it (either
customization option), keep that tag — it's not enforced by the library, and
a search-engine-indexed login page is free reconnaissance for an attacker.

## What it deliberately does not do

- **No per-user identity, roles, or revocation.** Anyone with the password
  has full access; there's no way to revoke one visitor without rotating the
  hash (which signs everyone out). That's the trade-off for a zero-database
  gate — if it's unacceptable, use real auth.
- **No MFA.** One factor, by design.
- **No protection for your app's own forms.** The gateway secures the gate;
  your application's write actions still need their own CSRF/authorization
  if they need any. (`cerberus-demo`'s "add note" form demonstrates keeping
  an app-level CSRF token separate from the gateway's.)
- **The bundled throttle is not brute-force-hardened**, as above.

## Extra responsibility when you customize

### Option A — `view_path`

The gateway still owns CSRF issuance/validation, throttling, and routing —
your template only needs to actually **use** what it's handed: POST to
`$action`, include `$csrfField` (or a field built from `$csrfToken` named
correctly), and name the password input `$fieldName`. Get any of those wrong
and logins simply fail closed (broken UX, not a vulnerability) — but also
don't invent your own CSRF handling here; there's nothing to add.

### Option B — `login_mode => app`

Your controller drives the state machine, so it can introduce gaps the
gateway can't see:

- Always branch on `LoginResult::$authenticated` / `isLocked()` — don't
  short-circuit past `$gate->login()`'s result.
- Never mark a visitor authenticated yourself; the only way in is through
  `$gate->login()`. There's no public "set authenticated" call — if you find
  yourself wanting one, that's a sign auth is being bypassed somewhere.
- `login_path` and `logout_path` are excluded from protection by design —
  don't put anything sensitive at those exact paths beyond the login/logout
  flow itself.
- Field names are yours, but whatever you name them, pass the *exact*
  submitted values to `login()` — don't pre-validate or mutate the password
  before verification.

## Pre-launch checklist

- [ ] `cookie_params.secure = true`, served over TLS.
- [ ] Password hash comes from an env var / secret store, never committed.
- [ ] Unique `session_name` per app sharing a domain, to avoid cookie
      collisions.
- [ ] `idle_timeout` / `absolute_timeout` set if the app is sensitive enough
      that "stays signed in forever" is a risk.
- [ ] Internet-facing? Replace `SessionThrottle` with a persistent, IP-keyed
      `ThrottleInterface`, or front it with a WAF/fail2ban.
- [ ] Audit log path is writable, rotated, and not web-accessible.
- [ ] Custom login view keeps `noindex, nofollow` and the CSRF field.
- [ ] Everyone who has the password is someone you're comfortable giving
      full access to — rotate it when that stops being true.

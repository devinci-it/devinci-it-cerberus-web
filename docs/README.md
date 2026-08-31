# CerberusWeb Manual

This is the reference manual, separate from the [top-level README](../README.md)
(API surface, config keys, PSR-15 usage) and the [step-by-step Quick
Start](../QUICKSTART.md). Start here if you want the concepts, not just the
snippets.

- **[Quickstart](quickstart.md)** — protect an app in under five minutes with
  the default, gateway-rendered login page.
- **[Customization](customization.md)** — the two ways to make the login page
  your own: a custom view (`view_path`) vs. app-owned `/login`/`/logout`
  routes, with a decision table and runnable examples for each.
- **[Recipes](recipes.md)** — copy-paste step-by-step for all three setups,
  plus a deep-dive on how the post-login redirect works and a do's/don'ts list.
- **[Security](security.md)** — every protection mechanism the gateway
  applies, what it does *not* do, and a pre-launch checklist.

## Runnable examples

| Example | Shows |
| --- | --- |
| [`examples/standalone/`](../examples/standalone) | The one-line integration, default login page. |
| [`examples/custom-view/`](../examples/custom-view) | Gateway keeps owning `/login`; you supply the template. |
| [`examples/custom-login/`](../examples/custom-login) | Your app owns `/login` and `/logout`, wraps the form in its own layout. |
| [`cerberus-demo/`](../cerberus-demo) | A fuller MVC app (routing, controllers, flat-file data) gated end to end. |

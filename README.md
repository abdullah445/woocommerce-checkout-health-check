# WooCommerce Checkout Health Check (Demo)

A small WordPress plugin demo that checks the signals most likely to break a
WooCommerce checkout, and reports them as pass / warn / fail with an overall
status (`healthy`, `needs_attention`, `critical`) and a 0–100 score.

**Honest labelling:** this is an original demo built to show the kind of
checkout diagnosis work I do commercially. It contains no client code, no
client data, and is **not production-ready** — do not install it on a live
store without review.

## What it checks

- Site served over HTTPS (fail if not)
- Payment gateways enabled: 0 = fail, 1 = warn (no fallback), 2+ = pass
- Store currency set and a standard 3-letter code
- Tax calculation enabled (warn if off — sometimes intentional)
- REST API reachable (block checkout and integrations depend on it)
- PHP / WordPress / WooCommerce versions against recommended minimums

## Architecture

- `src/CheckoutHealthChecker.php` — pure logic, no WordPress calls. Takes a
  plain array of signals, returns checks + score + status. This is what the
  tests exercise.
- `woocommerce-checkout-health-check.php` — thin plugin wrapper that collects
  real signals from WordPress/WooCommerce and shows an admin notice when the
  checkout is not healthy.
- `tests/CheckoutHealthCheckerTest.php` — plain-PHP assertions, no PHPUnit or
  WordPress needed.

Keeping signal collection separate from logic is deliberate: the rules can be
tested in milliseconds and reused in a CLI or cron context.

## Run the tests

```bash
php tests/CheckoutHealthCheckerTest.php
```

## Next steps (if this were production)

- Settings page with per-check toggles and dismissals
- Scheduled checks with email/Slack alerting on status change
- Gateway-specific checks (test mode left on, webhook secret present)
- WP-CLI command for agency multisite audits

## Disclosure

Built with AI-assisted workflows, reviewed and tested by me. Fake/demo signals
only; no client material.

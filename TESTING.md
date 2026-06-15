# Testing & local verification — MatchLift

MatchLift is **display-only**, so verification focuses on three layers: the PHP passes the
WordPress standard, the business logic computes correctly, and the frontend multiplies the right
DOM nodes (and leaves the wrong ones alone). All of this runs **locally, without Docker**.

## 1. Static analysis (lint + coding standards)

Requires PHP 7.4+ and Composer (this repo was verified with PHP 8.5 + WPCS 3.3).

```bash
# Syntax check every file
find . -name '*.php' -not -path './vendor/*' -print0 | xargs -0 -n1 php -l

# WordPress Coding Standards
composer install
composer run lint     # phpcs against phpcs.xml.dist  -> 0 errors
composer run fix      # phpcbf auto-fixer
```

Status: **`php -l` clean; PHPCS (WordPress standard) exits 0.**

## 2. PHP logic tests (no WordPress required)

`tests/logic-tests.php` exercises the pure business logic with WordPress functions stubbed
(`tests/wp-stubs.php`) — multiplier/currency/enabled resolution, settings sanitization, and the
legacy-migration mapping. No database, no WP install.

```bash
php tests/logic-tests.php     # prints PASS/FAIL per assertion, then "RESULT: N passed, 0 failed"
```

## 3. Frontend JS harness (headless browser)

`tests/test-harness.html` reproduces the exact GiveWP markup (progress bar in an open shadow root,
donor wall with simulated "Load More", goal shortcode, and negative controls) and loads the real
`frontend/matchlift-frontend.js`. `tests/test-harness-euro.html` covers `.`/`,` separator handling.

```bash
# Edge or Chrome, headless. NOTE: the file path must not contain spaces — copy the
# repo to a space-free path first if needed (a file:// URL won't load spaces).
msedge --headless=new --disable-gpu --virtual-time-budget=12000 \
  --dump-dom "file:///C:/path/to/matchlift-lite/tests/test-harness.html"
# Look for "ALL 18 CHECKS PASSED" in the dumped #dddp-test-results block.
```

Status: **test-harness.html → ALL 18 CHECKS PASSED; test-harness-euro.html → ALL 4 CHECKS PASSED**
(verified headless). Covers: shadow-DOM total+goal doubled (count untouched), donor-wall tripled
once incl. Load More with decimal precision, "R1.5K" human format skipped, R10,000 doubled, and the
donation-form/negative controls left unchanged.

## 4. Activation smoke test against real WordPress + GiveWP (Docker-free)

[WordPress Playground](https://wordpress.github.io/wordpress-playground/) boots a real WP (PHP-WASM,
SQLite) with no Docker, installs GiveWP from wordpress.org, installs MatchLift, activates both, and
asserts MatchLift booted (constants + `MatchLift_Renderer` loaded, shortcode filter registered).

```bash
npx @wp-playground/cli@latest run-blueprint --blueprint=blueprint.json
# blueprint installs `give` + MatchLift Lite, then runPHP prints:
#   SMOKE_RESULT GiveWP=… MatchLift=1.0.0 accessor=yes renderer_loaded=yes shortcode_filter=yes
#   SMOKE_PASS MatchLift Lite activated and booted against live GiveWP
```

A reusable `blueprint.json` lives in `tests/`.

## 5. Full manual test on a real site

For end-to-end checks (Elementor, block themes, caching, GiveWP 4.x Campaign blocks):

- **`wp-now`** (Docker-free, uses your local PHP): `npx @wp-now/wp-now start` from the plugin folder.
- **wp-env** (Docker): `npx @wordpress/env start` with GiveWP added to `.wp-env.json`.
- **Local / Studio by WP Engine**: create a site, install GiveWP + MatchLift, run a matching campaign.

Manual checklist: enable a campaign → set the global multiplier → view the campaign page → confirm
the progress bar total/goal, donor-wall amounts, and goal shortcode reflect the multiplier; confirm
the donation form's own amount buttons and the receipt/reports are unchanged; purge any page cache
after changing settings.

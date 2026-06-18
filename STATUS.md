# MatchLift Lite — Status

**Free, open-source (GPLv2) GiveWP match-display core.** The acquisition funnel + WordPress.org listing.

## State — built & verified
- Global multiplier + per-campaign on/off; frontend display on progress bar / goal / donor wall via
  shortcode, Gutenberg block, and Elementor; shadow-DOM aware; format-preserving.
- Frozen **extension API** (`matchlift/*` filters + `window.MatchLift` JS registry) that Pro + every
  companion build on.
- Legacy "Double Donation Display" migration.

## Verification (all green)
- `php -l` clean · **PHPCS WordPress standard exit 0** · **37 PHP logic assertions** pass.
- **Frontend JS harness: 18 + 4 checks pass** headless (`tests/test-harness*.html`).
- **WP + GiveWP activation smoke test PASS** (Docker-free Playground; `tests/blueprint.json`).
- **GitHub Actions CI: green.** Full detail in `TESTING.md`.
- WordPress.org assets ready in `.wordpress-org/` (icon, banner, 4 screenshots).

## Next (human-gated — see Linear)
- DIGITAL-4 live manual QA · DIGITAL-6 submit to WordPress.org · DIGITAL-7 tag v1.0.0 release.
- Gated by **DIGITAL-9 (IP/ownership)** before any commercial step.

_Part of the MatchLift line — full record in `matchlift-pro/docs/SESSION-SUMMARY.md`._

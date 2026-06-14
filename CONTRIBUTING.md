# Contributing to MatchLift Lite

Thanks for helping improve MatchLift! This repository is the free, GPLv2 core.

## Ground rules

- **Display only.** MatchLift must never write to, alter, or interfere with actual donation data,
  receipts, gateways, or GiveWP reports. Any PR that touches real amounts will be rejected.
- Keep the free core focused. Per-campaign multipliers, scheduling, sponsors, analytics, multi-
  currency, and recurring-match display belong to **MatchLift Pro** and should be added via the
  documented extension hooks, not baked into Lite.
- Match the existing code style (WordPress Coding Standards).

## Getting set up

1. A local WordPress with **GiveWP** active.
2. Clone into `wp-content/plugins/matchlift` (folder name `matchlift`).
3. Install dev tooling: `composer install` (PHPCS with the WordPress standard).

## Before you open a PR

- `composer run lint` — PHP_CodeSniffer must pass (`phpcs.xml.dist`).
- Test against the manual browser harnesses in `tests/` (progress bar, donor wall, goal — including
  shadow DOM and Euro-format separators).
- Update `CHANGELOG.md` and bump the version in `matchlift.php` + `readme.txt` if user-facing.

## Reporting bugs

Open an issue with: WordPress version, PHP version, GiveWP version, the component affected
(progress bar / goal / donor wall), whether it renders via shortcode / block / Elementor, and any
browser console output with Debug mode on.

## Security

Please report security issues privately to **security@matchlift.dev**, not in public issues.

## License

By contributing you agree your contributions are licensed under GPL-2.0-or-later.

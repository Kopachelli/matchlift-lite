# Changelog

All notable changes to MatchLift Lite are documented here. This project adheres to
[Semantic Versioning](https://semver.org/) and [Keep a Changelog](https://keepachangelog.com/).

## [1.0.0] — 2026-06-14

### Added
- Initial public release of **MatchLift Lite**.
- Global match multiplier and per-campaign on/off toggle.
- Frontend display multiplication across the GiveWP Multi-Form Goals progress bar, goal display,
  and donor wall — via shortcodes, Gutenberg blocks, and Elementor.
- Correct handling of GiveWP web-component shadow DOM and donor-wall "Load More" insertions.
- Format-preserving multiplication (currency symbol/position, separators, decimal precision).
- Extension API (`matchlift/*` filters + actions, `window.MatchLift` JS registry) for add-ons.
- One-time migration from the legacy "Double Donation Display" plugin.
- Debug mode.

### Notes
- Display only — no donation, receipt, gateway, or report data is ever modified.

[1.0.0]: https://github.com/Kopachelli/matchlift-lite/releases/tag/v1.0.0

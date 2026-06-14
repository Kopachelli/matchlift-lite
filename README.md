# MatchLift Lite — Donation Match Display for GiveWP

> **Show donors the full impact of every match.**
> MatchLift visually multiplies the donation totals [GiveWP](https://givewp.com) displays during
> matching-gift campaigns — the progress bar, the goal, and the donor wall — while the real
> transactions, receipts, and reports stay exactly as they are.

[![CI](https://github.com/Kopachelli/matchlift-lite/actions/workflows/ci.yml/badge.svg)](https://github.com/Kopachelli/matchlift-lite/actions/workflows/ci.yml)
[![License: GPL v2](https://img.shields.io/badge/License-GPLv2-blue.svg)](LICENSE)

This is the free, open-source core. The commercial add-on is **[MatchLift Pro](https://matchlift.dev)**.

---

## Why

A sponsor matches every gift 2× during your year-end appeal. A donor gives R100 — the real impact
is R200. But GiveWP shows R100, quietly undercutting the urgency that makes matches work. MatchLift
closes that gap: it doubles (or triples, or any multiplier) the **displayed** amounts so donors see
the momentum in real time.

It is **display only**. MatchLift never writes to a donation, a receipt, a gateway, or a report.

## Features (Lite)

- Global multiplier (2× = double, 3× = triple, or any value).
- Per-campaign on/off toggle — only the campaigns you choose are affected.
- Works on the Multi-Form Goals **progress bar**, **goal**, and **donor wall**.
- Supports GiveWP **shortcodes, Gutenberg blocks, and Elementor** widgets.
- Correctly multiplies amounts inside GiveWP's web-component **shadow DOM**.
- Preserves currency symbol, symbol position, separators, and decimal precision.
- Debug mode for troubleshooting.

See the full **[Lite vs Pro matrix](https://matchlift.dev/features/)**.

## How it works

1. **Server side** — a renderer wraps each enabled GiveWP display component in a
   `.matchlift-scope` element carrying the resolved multiplier and currency
   (`do_shortcode_tag`, `render_block_give/progress-bar`, `render_block_give/donor-wall`,
   `elementor/widget/render_content`).
2. **Client side** — a small script multiplies only the numeric portion of the amounts inside each
   scope, exactly once, preserving formatting. It never touches the donation form's own fields.

## Requirements

- WordPress 5.7+
- PHP 7.4+
- GiveWP 3.0+

## Install (development)

```bash
git clone https://github.com/Kopachelli/matchlift-lite.git
# Symlink or copy into wp-content/plugins/matchlift, then activate.
```

## Extension API

MatchLift exposes a small, frozen hook contract so add-ons (including MatchLift Pro) extend behavior
without forking. The renderer reads everything through resolvers backed by filters:

| Filter | Purpose |
|---|---|
| `matchlift/multiplier` | The multiplier for a form (Pro: per-campaign, schedule-aware). |
| `matchlift/is_enabled` | Whether matching is active for a form right now (Pro: schedules, caps). |
| `matchlift/currency_symbol` | The currency symbol for a form (Pro: multi-currency). |
| `matchlift/scope_attributes` | Extra `data-ml-*` attributes on the scope wrapper (Pro: sponsors). |
| `matchlift/frontend_config` | Config localized to the frontend script. |

Admin actions: `matchlift/admin/after_global_fields`, `matchlift/admin/campaign_row_controls`,
`matchlift/admin/tabs`, `matchlift/settings/saved`, `matchlift/campaign/saved`.

JS runtime: `window.MatchLift.registerTransform(fn)`, `.formatAmount()`, `.multiplyScope()`.

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md). Bug reports and PRs welcome.

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).

MatchLift is an independent add-on and is **not** affiliated with, endorsed by, or sponsored by
GiveWP or StellarWP. "GiveWP" is a trademark of its respective owner.

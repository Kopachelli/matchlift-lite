# MatchLift manual QA harnesses

These standalone HTML files reproduce the GiveWP markup MatchLift targets so the frontend
multiplier can be verified without a full WordPress + GiveWP install.

## What they cover

- `test-harness.html` — progress bar (open shadow DOM), donor wall (incl. "Load More"
  insertions), and goal shortcode output; verifies amounts multiply exactly once and that
  the currency symbol/position and separators are preserved.
- `test-harness-euro.html` — European number format (`.` thousands, `,` decimals) to confirm
  separators come from config, not the browser locale.

## Run headless

```bash
# Chromium/Edge
msedge --headless=new --virtual-time-budget=5000 --dump-dom tests/test-harness.html
```

The harness prints a pass/fail summary per assertion. The scope wrapper, data attributes
(`data-ml-multiplier`, `data-ml-currency`, `data-ml-form-id`) and classes (`.matchlift-scope`)
mirror what the PHP renderer emits.

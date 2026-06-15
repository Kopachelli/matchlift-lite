=== MatchLift Lite — Donation Match Display for GiveWP ===
Contributors: matchlift
Tags: givewp, donations, matching gift, fundraising, nonprofit
Requires at least: 5.7
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Show donors the full impact of every match. Visually doubles (or triples) the donation totals GiveWP displays during matching-gift campaigns.

== Description ==

Running a matching-gift campaign where a sponsor matches every donation? **MatchLift** makes that match visible. When a donor gives R100 and a sponsor matches it, your GiveWP progress bar, goal, and donor wall can show **R200** — the real impact — instead of only the raw amount.

MatchLift is **display only**. It never changes a single transaction: receipts, bank records, payment gateways, and GiveWP's own reports always show the true amounts. It simply multiplies the *displayed* numbers on your public campaign pages so donors feel the momentum of a match.

= What it does =

* Adds a configurable multiplier (2× = double, 3× = triple, or any value) to the amounts GiveWP shows on the front end.
* Works on the **Multi-Form Goals progress bar**, the **goal** display, and the **donor wall**.
* Supports GiveWP **shortcodes, Gutenberg blocks, and Elementor** widgets.
* Handles GiveWP's web-components / shadow DOM correctly, so the big progress-bar total updates too.
* Turn matching on per campaign — only the campaigns you choose are affected.
* Preserves your currency symbol, its position, your thousands/decimal separators, and decimal precision.

= What it never touches =

* Actual donation amounts stored in your database.
* Email receipts and tax receipts.
* Payment gateway and bank records.
* GiveWP analytics and reports.
* The donation form's own amount buttons.

= Free vs Pro =

MatchLift Lite (this plugin) gives you a global multiplier and per-campaign on/off — everything you need to run a simple match.

**[MatchLift Pro](https://matchlift.dev/pricing/)** adds a different multiplier per campaign, scheduled match windows (auto on/off by date), "Matched by [Sponsor]" badges, match caps, multi-currency, recurring-gift match display, match-impact analytics, automatic updates, and priority support.

MatchLift is an independent add-on and is not affiliated with or endorsed by GiveWP or StellarWP.

== Installation ==

1. Install and activate **GiveWP**.
2. Upload MatchLift Lite, or install it from Plugins → Add New, and activate it.
3. Go to **Donations → MatchLift**.
4. On **Global Settings**, set your multiplier (e.g. 2 for double) and save.
5. On **Campaigns**, switch on the campaigns where the match should show.
6. Visit a campaign page — the displayed totals now reflect the match.

If you use page caching, purge the cache after changing settings.

== Frequently Asked Questions ==

= Does this change the real donation amounts? =
No. MatchLift only changes what visitors *see* on the page. Every record, receipt, and report keeps the true amount.

= Will donors be confused? =
Use a sponsor line like "Every gift is doubled by our match sponsor" near your form. MatchLift Pro can add a "Matched by [Sponsor]" badge automatically.

= Amounts aren't updating =
Make sure MatchLift is enabled globally and the campaign is switched on, then purge any page cache. Enable Debug mode (Global Settings) to log details to the browser console.

= Can I set a different multiplier per campaign? =
That's a Pro feature. Lite applies one global multiplier to every enabled campaign.

== Screenshots ==

1. The MatchLift campaigns screen — switch matching on per campaign.
2. Global settings (multiplier, currency, debug) and the Pro upgrade.
3. What your donors see — a campaign showing the matched total in real time.
4. MatchLift Pro: per-campaign multiplier, schedule, sponsor, cap and recurring.

== Changelog ==

= 1.0.0 =
* Initial public release of MatchLift Lite.

== Upgrade Notice ==

= 1.0.0 =
First release.

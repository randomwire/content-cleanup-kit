# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## 0.3.1 - 2026-12-05

- Updated the bundled Plugin Update Checker library to 6.0 (newer Markdown parser for release notes, a security precaution).
- Tested with WordPress 7.1.

## 0.3.0 - 2026-05-31

### Added

- "Arbitrary inline colours" can now **strip the colour** automatically, not just
  flag it. A per-rule strategy (Settings) chooses **Strip the colour** (default —
  removes the `color` declaration, keeps other styles and `background-color`, and
  drops the `style` attribute if it empties) or **Flag for review only** (the
  previous behaviour).

## 0.2.0 - 2026-05-31

First functional release: the full rule catalogue plus the scan → review → apply
workflow. Beta — test on a staging site before production.

### Fixed

- **Stray control characters: false positives and content corruption.** The
  `<code>`/`<pre>` masking used the byte `\x01` to delimit its placeholder
  tokens — but that byte is exactly what the control-character rule strips. So
  any post containing a `<code>`/`<pre>` block was wrongly flagged (the
  delimiters were counted as stray characters), and applying the fix stripped
  the delimiters mid-pass, leaking raw placeholders (`CCK0`, `CCK1`…) into the
  content and destroying the code block. Mask tokens are now delimited with a
  Unicode private-use character (U+E000) that no rule touches.

### Performance

- **Batched bulk apply.** Bulk apply previously sent one `admin-ajax` request per
  finding, so applying hundreds of fixes meant hundreds of round-trips — which
  on small servers (e.g. a Local dev site) saturates the PHP worker pool and
  stalls. Bulk apply now sends up to 20 findings per request, grouped by post
  server-side so each post is updated once, via a new `cck_apply_batch` endpoint.
  The apply queue also advances whether a request resolves or rejects, so one
  bad chunk can no longer freeze the whole run. Per-row apply is unchanged.
- Disabled WordPress Heartbeat on the Content Cleanup Kit screen (no editor here)
  so its periodic requests stop competing for PHP workers during scan/apply.

### Changed

- Removed the Dashboard tab (it added little over the scan view). **Scan Content**
  (formerly "Review Queue") is now the default tab, followed by Settings.
- "Inconsistent quote characters" now defaults to **smart (curly) quotes**
  (was straight); the straight option remains available per rule in Settings.

### Added

- Settings: **exclude specific post IDs** from all scans (a safe list — one per
  line or comma/space separated).
- CSV export: date-stamped filename (`content-cleanup-YYYY-MM-DD.csv`) and a new
  **Status** column (pending / fixed / error) reflecting what's been applied.
- Scan Content: **select all matching items across every page**. Ticking the
  header checkbox now offers a banner — "All N on this page are selected. Select
  all M matching items" — that selects every auto-fixable finding matching the
  current filters (with a "Clear selection" counterpart). Wires up the
  previously-dormant `selectAllMatching` flag in the shared scan-UI engine.
- Scan Content: filter the results table by **issue type** and by **severity**
  via dropdowns in the toolbar, alongside the existing status tabs and search
  (all combine). Implemented as a generic, multi-facet `facetFilters` option in
  the shared scan-UI engine (supports an explicit value order, used to keep
  severity as critical → warning → info).

### Added — Milestone 5 (external resources & accessibility)

Six new rules — this completes the SPEC §3 catalogue (34 rules):

- **External resources (SPEC §3.8):** upgrade insecure http:// iframes to https;
  modernise legacy YouTube embeds ([youtube] shortcodes → responsive iframe,
  and existing YouTube iframes get https + lazy-load with the obsolete wmode
  parameter dropped); flag hotlinked external images for review.
- **Accessibility (SPEC §3.9):** flag images with missing/empty alt text, links
  with generic anchor text ("click here", "read more"…), and tables lacking a
  header row or scope attributes — all review-only.

### Added — Milestone 4 (structural & encoding)

Nine new rules (catalogue now 28):

- **Structural (SPEC §3.6):** deprecated `<a name>` → `id`; empty `<p>&nbsp;</p>`
  spacer paragraphs removed; nested `<p>` and block-in-inline elements flagged
  (review-only); attribute-less empty `<div>`/`<span>` removed.
- **Encoding (SPEC §3.7):** mojibake repair (`Ã©`→`é`, `â€™`→`’`… via a generated
  corruption map, partial + always previewed); typographic entities
  (`&#8217;`, `&mdash;`, `&copy;`…) → real characters, preserving `&amp;`/`&lt;`/
  `&gt;`/`&quot;`; stray null/control bytes stripped; smart-quote consistency
  with a straight/curly direction option.
- Added a tag-masking helper (`CCK_Content_Helper::mask_tags`) so text rewrites
  like smart-quote normalisation never touch HTML attribute values.

### Added — Milestone 3 (links & inline styles)

Nine new rules plus the first per-rule fix-strategy settings:

- **Links (SPEC §3.3):** unsafe `target="_blank"` (auto — choose *add
  rel="noreferrer noopener"* or *remove target* in Settings); http→https
  internal links; absolute internal links → root-relative; broken internal
  links (review-only, checked against the database).
- **Inline styles (SPEC §3.5):** junk copy-paste spans (strip wrappers whose
  style is only box-sizing/margin/padding noise); inline `line-height` (removed,
  dropping the style attribute if it empties); arbitrary `color` (review-only,
  excludes background-color); inline `font-size` (review-only);
  `<p><small>` → `<p class="has-small-font-size">`.
- **Per-rule options:** rules can now expose configurable fix strategies via
  `get_options_schema()`; surfaced in the Settings rule table and passed to the
  Fixer per rule. First user: the `target="_blank"` strategy.

### Fixed

- Review Queue post titles showing raw HTML entities (e.g. `&#8230;`, `&#8217;`)
  instead of the real characters. `get_the_title()` is texturized via the
  `the_title` filter; the scanner now decodes entities before the title is
  passed to the JS layer (which re-escapes it safely).
- Review Queue "Issue" column showing only `→` for the tag-conversion rules:
  the scanner ran the rule name through `wp_strip_all_tags()`, which deleted the
  literal `<b>`/`<strong>` from labels like "`<b> → <strong>`". The name is now
  passed through unmodified (the JS escapes it). Rule names were also reworded
  to be self-explanatory ("Convert &lt;b&gt; to &lt;strong&gt;", etc.).

### Added — Milestone 2 (deprecated tags & headings)

Nine new rules, all surfacing automatically in the Review Queue and Settings:

- **Deprecated tags (SPEC §3.1):** `<i>`→`<em>`, `<strike>`→`<s>`,
  `<acronym>`→`<abbr>` (all auto, sharing a new `CCK_Rule_Tag_Swap` base that
  `<b>`→`<strong>` was refactored onto); `<u>` (review-only — flags but doesn't
  guess intent); `<font>` (partial — strips the tag, drops color/size/face);
  `<center>` → `<div style="text-align:center">`.
- **Heading structure (SPEC §3.2):** strip redundant `<strong>`/`<b>` inside
  h1–h6; remove empty headings; flag skipped heading levels (review-only).

### Added — Milestone 1 (vertical slice)

The full scan → review → apply pipeline, proven end-to-end through one rule
(`<b>` → `<strong>`):

- **Rule engine:** abstract `CCK_Rule`, the `CCK_Rules` registry, and
  `CCK_Content_Helper` which masks `<code>`/`<pre>` so those regions are never
  modified. First rule `CCK_Rule_Bold`, ported from `sample-scripts/bold-convert.php`.
- **Scanner** (`CCK_Scanner`): batched, read-only scan of the in-scope posts,
  emitting one finding per (post, rule).
- **Fixer** (`CCK_Fixer`): applies rules and saves via `wp_update_post()` — the
  recovery path is the native WordPress revision it creates. Also renders a
  before/after diff for preview via `wp_text_diff()`.
- **Admin UI** under Tools → Content Cleanup Kit: Dashboard, Review Queue, and
  Settings tabs, built on the shared `scan-ui.js` review/apply engine and modal
  adapted from Media Cleanup Kit. Review Queue scans, previews diffs on demand,
  and applies fixes per-row or in bulk.
- **Settings:** post types/statuses to scan and per-rule enable/disable.
- `uninstall.php`: removes `cck_`-prefixed options/transients/user meta
  (multisite-aware), honouring an opt-in `cck_preserve_data` flag.

## 0.1.0 - 2026-05-31

Initial development scaffold. No end-user functionality yet — the scanner, rule
engine, and admin UI are being built out against [SPEC.md](SPEC.md).

### Added
- Main plugin bootstrap (`content-cleanup-kit.php`) with header metadata, `CCK_*`
  constants, and a class autoloader mapping `CCK_*` / `CCK_Rules_*` to
  `includes/` and `includes/rules/`.
- GitHub-Releases auto-update pipeline per the workspace standard: vendored
  Plugin Update Checker (v5), `includes/updater.php`, `build.sh`, and the
  `release.yml` GitHub Actions workflow.
- Release metadata: `readme.txt`, `LICENSE` (GPLv2), and this changelog.

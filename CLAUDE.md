# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What this is

Content Cleanup Kit is a WordPress admin plugin (**Tools → Content Cleanup Kit**) that audits and
safely fixes accumulated HTML debt in `post_content` via a **scan → review → apply** workflow. It
is implemented and at **v0.2.0 (beta)**. [`SPEC.md`](SPEC.md) is the original design document; the
implementation follows it but **deviates deliberately** in the ways noted below — treat the code as
the source of truth and SPEC.md as background intent.

This is a randomwire GitHub-only plugin and follows the workspace auto-updater + build/release
standard in [`../CLAUDE.md`](../CLAUDE.md) (vendored Plugin Update Checker, `includes/updater.php`,
`build.sh`, `.github/workflows/release.yml`).

## Build / release

- `./build.sh` → `dist/content-cleanup-kit-<version>.zip` (single top-level folder; dev files
  excluded via `.distignore`). No JS/CSS build step — `assets/` ships as-is.
- Version lives in the `content-cleanup-kit.php` header `Version:` and the `CCK_VERSION` constant;
  keep them in sync with `readme.txt` (Stable tag + changelog) and `CHANGELOG.md`. Tagging
  `vX.Y.Z` (matching the header) builds + publishes a GitHub Release via the workflow.
- Checks: `php -l` on PHP, `node --check` on the JS.

## Architecture

The heart is a **rule engine**: one Scanner runs many rule classes over each post; the Fixer
applies selected rules.

- **`CCK_Rule`** (`includes/class-rule.php`) — abstract base. A rule implements
  `get_id/get_name/get_description/get_severity` (info|warning|critical), `get_auto_fixable`
  (yes|no|partial), `detect()`, and optionally `fix()` and `get_options_schema()` (per-rule
  settings). `CCK_Rule_Tag_Swap` is a shared base for simple tag renames.
- **`CCK_Rules`** (`includes/class-rules.php`) — registry; all rules registered in
  `build_default()`. `enabled()` filters by settings.
- **`includes/rules/class-*.php`** — one concrete rule per file (34 rules, SPEC §3.1–3.9). The
  autoloader maps `CCK_Rule_Foo` → `includes/rules/class-foo.php`.
- **`CCK_Scanner`** (`includes/class-scanner.php`) — batched, read-only; one finding per
  (post, rule). Honours post-type/status/excluded-ID settings.
- **`CCK_Fixer`** (`includes/class-fixer.php`) — applies rules and saves via `wp_update_post()`
  (the resulting revision is the recovery path); `wp_text_diff()` powers the preview.
- **`CCK_Content_Helper`** (`includes/class-content-helper.php`) — `mask()` / `mask_tags()` /
  `unmask()`. **Every rule masks `<code>`/`<pre>` before touching content** (smart-quotes also
  masks all tags) — this is the hard invariant. Tokens are delimited with U+E000 (a private-use
  char, not a control byte) so the control-character rule can't corrupt them.
- **`CCK_Settings`** (`includes/class-settings.php`) — one `cck_settings` option (post
  types/statuses, per-rule enable, per-rule options, excluded post IDs). `cck_preserve_data` is a
  separate option read during uninstall.
- **Admin** (`includes/admin/`) — `CCK_Admin_Page` (Tools menu, tab shell, nonce `cck_nonce`) plus
  two tabs: `CCK_Tab_Review` ("Scan Content", default) and `CCK_Tab_Settings`. AJAX actions:
  `cck_scan`, `cck_apply`, `cck_apply_batch`, `cck_preview`.
- **Front-end** (`assets/`) — `scan-ui.js` is the generic scan/review/apply engine (adapted by
  copy from the sibling `media-cleanup-kit`, renamed to `cck`/`.cck-`); `review.js` configures it;
  `admin.js` (AJAX helper + tabs) and `modal.js` round it out. `uninstall.php` removes `cck_*`
  data (multisite-aware) unless `cck_preserve_data` is set.

Prefixes: PHP `CCK_`, AJAX/option/meta `cck_`, JS `window.cck*`, CSS `.cck-`.

## Deliberate deviations from SPEC.md

Chosen during the build; SPEC.md still describes the original intent.

- **No WP-Cron.** Scans and applies run via client-side AJAX batch loops in `scan-ui.js`. Bulk
  apply batches ~20 findings per request (`cck_apply_batch`, grouped by post so each post is
  updated once).
- **No custom tables, no bespoke rollback.** Recovery relies on native WordPress post revisions.
  The `wp_cck_scan_results` / `wp_cck_changelog` tables and `_cck_backup_*` meta in SPEC are not
  built.
- **No Dashboard tab** (removed; Scan Content is the landing tab).
- Smart-quote rule defaults to **smart (curly)**; arbitrary-colour rule defaults to **strip**.

## Adding a rule

1. Create `includes/rules/class-<slug>.php` with `class CCK_Rule_<Slug> extends CCK_Rule` (or
   `CCK_Rule_Tag_Swap`). Mask `<code>`/`<pre>` in `detect()`/`fix()`.
2. Register it in `CCK_Rules::build_default()`.
3. It then appears automatically in Scan Content and the Settings rule table. For configurable
   behaviour add `get_options_schema()` (see `class-link-target-blank.php`, `class-smart-quotes.php`,
   `class-style-color.php`).

Targets WordPress 6.0+, PHP 8.0+.

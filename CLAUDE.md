# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Status: pre-implementation

This repo currently contains **only a design spec and proof-of-concept scripts** — no plugin
code, no `content-cleanup-kit.php`, no git repo yet. The two things that exist:

- [`SPEC.md`](SPEC.md) — the authoritative design document for the whole plugin. Read it before
  writing any feature; it defines every issue rule (with severity + auto-fixable status), the
  admin modules, the database schema, and the safety model. When implementing, treat SPEC.md as
  the source of truth and keep it in sync if the design changes.
- [`sample-scripts/`](sample-scripts/) — standalone WP-CLI scripts that prototype individual
  fix transformations. These are the **reference implementations** for the regex/DOM logic that
  the plugin's `Rules/` classes will wrap. Port their patterns; don't reinvent them.

When building this out, this is a randomwire GitHub-only plugin and **must** follow the
workspace-wide auto-updater + build/release standard described in the parent
[`../CLAUDE.md`](../CLAUDE.md) — vendor Plugin Update Checker, add `includes/updater.php`, copy
`build.sh` and the release workflow. Do that setup as part of scaffolding the main plugin file.

## The sample scripts (current "commands")

Each script in `sample-scripts/` is run against a live WordPress install via WP-CLI:

```bash
# Dry run (default — prints what would change, saves nothing):
wp eval-file sample-scripts/bold-convert.php

# Live run (commits via wp_update_post):
wp eval-file sample-scripts/bold-convert.php live
```

Shared convention across all transform scripts: **dry-run by default**, pass `live` as an arg to
commit (`$dry_run = ! in_array( 'live', $args, true )`). Note `convert-small-tags.php` /
`link-convert.php` usage comments say `--live` but the code checks for bare `live` — the bare
`live` is what actually works. They load all `publish` posts of `post_type=post`, run a
non-greedy regex (`[\s\S]*?`) over `post_content`, and only call `wp_update_post` on a live run
when content actually changed. `broken-links.php` is read-only (reports, never writes) and checks
link validity against the posts table via `get_page_by_path`, not HTTP.

What each maps to (see SPEC.md §3 for the full rule catalogue):
- `bold-convert.php` → `<b>`→`<strong>` · `italic-convert.php` → `<i>`→`<em>`
- `box-convert.php` → strip junk copy-paste `box-sizing` spans
- `heading-convert.php` → strip `<strong>` from inside `h1`–`h6`
- `convert-small-tags.php` → `<p><small>` → `<p class="has-small-font-size">`
- `link-convert.php` → add `rel="noreferrer noopener"` to `target="_blank"` links
- `broken-links.php` → report internal links whose slug no longer exists

## Architecture intent (from SPEC.md)

The plugin formalises these one-off scripts into a safe, reviewable admin workflow. The design's
three non-negotiable principles: **never modify content without confirmation**, **always preview
(diff) before committing**, **always allow rollback**.

Key structural decisions to preserve when implementing:
- **Rule classes** (`includes/Rules/*`) each encapsulate one issue: detection logic, optional
  auto-fix, severity (info/warning/critical), and whether it needs human review. The Scanner runs
  all rules; the Fixer applies them. This is the seam the sample scripts feed into.
- **Regex vs DOM**: use regex on the raw `post_content` string for pattern rules (most of them);
  reserve PHP `DOMDocument` for rules needing structural context (nesting, heading hierarchy).
- **Never touch `<code>`/`<pre>` content**, ever — exclusions are part of detection, not an
  afterthought.
- **Batched scans via WP-Cron** (100 posts/tick) with AJAX progress polling — large sites must
  not time out on shared hosting.
- **Storage**: custom tables `wp_cck_scan_results` + `wp_cck_changelog`; per-post backups in post
  meta (`_cck_backup_*`); settings/safe-lists under the `cck_` option prefix.
- **Rollback** is driven by the changelog (full original + fixed content + unified diff per change).
- **Uninstall** (`uninstall.php`, gated by `WP_UNINSTALL_PLUGIN`) must leave no trace unless the
  *Preserve data on uninstall* option is set — drops tables, deletes `cck_`-prefixed options /
  transients / user meta, removes `_cck_backup_*` post meta, clears cron hooks; multisite iterates
  `get_sites()`.

Targets WordPress 6.0+, PHP 8.0+.

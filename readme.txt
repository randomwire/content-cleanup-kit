=== Content Cleanup Kit ===
Contributors: randomwire
Donate link: https://ko-fi.com/randomwire
Tags: cleanup, html, content, accessibility, migration
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 8.0
Stable tag: 0.3.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Audit and safely fix accumulated HTML debt in post content — deprecated tags, junk styles, unsafe links, encoding corruption — with preview and rollback.

== Description ==

**Content Cleanup Kit** audits, reports on, and fixes the HTML debt that builds up in post content over years of editing — the residue of the Classic Editor, platform migrations, and copy-pasting from Word, Google Docs, and other websites. It is aimed at owners of long-running blogs and sites that predate the block editor.

Every fix follows three non-negotiable principles: **never modify content without confirmation**, **always preview the change as a diff before committing**, and **always allow rollback**.

The workflow is scan → review → apply: a background scan catalogues issues across your posts, a Review Queue lets you inspect each one with a side-by-side diff and a rendered preview, and fixes are applied per-post or in batches — with a per-post backup taken before every change and a 30-day rollback window.

= What it finds and fixes =

* **Deprecated tags** — `<b>`→`<strong>`, `<i>`→`<em>`, `<strike>`→`<s>`, `<acronym>`→`<abbr>`, plus `<font>`, `<center>`, and `<u>` handling.
* **Heading structure** — redundant `<strong>` inside headings, empty headings, skipped heading levels.
* **Link issues** — `target="_blank"` without `rel="noreferrer noopener"`, insecure `http://` internal links, broken internal links, over-qualified absolute links.
* **Inline styles** — junk copy-paste spans (`box-sizing`/`margin`/`padding` artefacts), stray `line-height`, arbitrary colour and font-size styles that ignore your theme.
* **Structural problems** — `<a name>` anchors, `<p>&nbsp;</p>` spacers, nested `<p>` tags, block elements inside inline elements, empty `<div>`/`<span>`.
* **Encoding and characters** — mojibake (UTF-8 misread as Latin-1), unnecessary HTML entities, stray null/control bytes, mixed straight/curly quotes.
* **External resources** — insecure `http://` iframes, legacy YouTube embeds, hotlinked external images.
* **Accessibility** — missing `alt` text, generic link text ("click here"), tables without headers.

Each issue carries a severity (info / warning / critical) and an auto-fixable status. Safe, unambiguous conversions can be applied in bulk; anything that depends on intent is flagged for manual review. Content inside `<code>` and `<pre>` is never touched.

= Safety =

Content Cleanup Kit modifies `post_content`. Before any change it stores the original in post meta and writes a full before/after record to its change log, from which any fix can be reverted with one click. Scans are read-only. **Even so, back up your database before running a batch apply** — and the dashboard will warn you if it can't detect a recent backup.

== Installation ==

1. In your WordPress admin, go to **Plugins → Add New → Upload Plugin** and upload the Content Cleanup Kit zip.
2. Activate the plugin.
3. Open **Tools → Content Cleanup Kit**.
4. Run a scan, then work through the Review Queue: scan → review → apply.

== Frequently Asked Questions ==

= Is this safe? Does anything write to my database during a scan? =

Scans are read-only. Nothing is changed until you explicitly apply a fix. Every applied fix takes a per-post backup first and is recorded in the change log with full original and fixed content, so it can be rolled back. The rollback window is 30 days by default (configurable). You are still responsible for keeping your own database backup before any bulk operation.

= Will it work on a large site? =

Yes. Scans run via WP-Cron in batches (100 posts per tick by default) to avoid timeouts on shared hosting, with a live progress bar. Results are cached in a custom table so the scan does not re-run on every page load.

= Does it touch code samples or page-builder content? =

Content inside `<code>` and `<pre>` is never modified under any circumstances. Page-builder content (Elementor, Divi, Beaver Builder) is stored as serialised data rather than raw HTML and is out of scope for now.

= What happens when I uninstall? =

By default, deleting the plugin removes everything it created — custom tables, options, stored backups, change log, scheduled events. If you want to keep your data for a later reinstall, enable **Preserve data on uninstall** in the settings before deleting.

== Changelog ==

= 0.3.1 =
* Updated the bundled Plugin Update Checker library to 6.0 (newer Markdown parser for release notes, a security precaution).
* Tested with WordPress 7.1.

= 0.3.0 =
* "Arbitrary inline colours" can now strip the colour automatically (the default) instead of only flagging it — a per-rule setting chooses Strip the colour or Flag for review only. Keeps other styles and background-color, and removes the style attribute if it empties.

= 0.2.0 =
* First functional release (beta). Adds the full rule catalogue (34 rules across deprecated tags, headings, links, inline styles, structural issues, encoding/mojibake, external resources, and accessibility) and the scan → review → apply workflow: batched scanning, diff previews, per-row and bulk apply (each fix saves a WordPress revision), an issue-type/severity filterable results table with select-all-across-pages, per-rule settings with a post-exclusion safe list, and CSV export.

= 0.1.0 =
* Initial development scaffold: plugin bootstrap, class autoloader, and the GitHub-Releases auto-update pipeline. Scanner, rules, and admin UI are in active development per the project specification.

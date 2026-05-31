# Content Cleanup Kit

## Overview

A WordPress admin plugin that audits, reports on, and fixes accumulated HTML debt in post content. Targeted at owners of long-running blogs and sites that predate the Gutenberg editor and have years of content written in the Classic Editor, imported from other platforms, or copy-pasted from word processors and other websites.

The plugin's guiding principles are: **never modify content without user confirmation**, **always preview before committing**, and **always allow rollback**.

---

## Target Users

- Bloggers and publishers with sites older than 5–10 years
- Site owners who have migrated platforms (Blogger, Movable Type, Tumblr, Squarespace → WordPress)
- Developers maintaining legacy client sites
- Anyone who has copy-pasted content from Word, Google Docs, or other CMS platforms

---

## Architecture

### Plugin Structure

```
content-cleanup-kit/
├── content-cleanup-kit.php        # Main plugin file
├── includes/
│   ├── Scanner.php               # Post scanning engine
│   ├── Fixer.php                 # Transformation engine
│   ├── Changelog.php             # Change logging
│   ├── Backup.php                # Backup management
│   └── Rules/                   # Individual rule classes
│       ├── DeprecatedTags.php
│       ├── InlineStyles.php
│       ├── LinkSecurity.php
│       ├── Encoding.php
│       ├── ImageMarkup.php
│       └── ...
├── admin/
│   ├── Dashboard.php
│   ├── Scanner.php
│   ├── ReviewQueue.php
│   └── Changelog.php
├── assets/
│   ├── css/
│   └── js/
└── templates/
    ├── dashboard.php
    ├── scan-results.php
    ├── review-queue.php
    └── changelog.php
```

### Data Storage

- Scan results cached in a custom database table (`wp_cck_scan_results`)
- Change log stored in `wp_cck_changelog`
- Plugin settings stored in `wp_options`
- Per-post backup snapshots stored in post meta (`_cck_backup_content`)

---

## Module 1: Dashboard

The main admin screen, accessed via **Tools → Content Cleanup Kit**.

### Summary Panel

Shows a health score (0–100) for the site's content, calculated as a weighted combination of issue severity and count. Below the score, a traffic-light indicator per issue category (green = clean, amber = minor issues found, red = significant issues found).

### Last Scan Summary

Date/time of last scan, number of posts scanned, issue counts by category, with a "Re-scan" button and scan progress indicator.

### Quick Actions

One-click access to the most common fix workflows, ordered by estimated impact. Each links through to the relevant filtered view of the Review Queue.

### Settings Panel

- Post types to include in scans (posts, pages, custom post types)
- Post statuses to include (publish, draft, private)
- Exclusion list (specific post IDs or categories to skip)
- Backup behaviour (auto-backup before each fix batch vs. manual)
- Notification email for completed batch operations

---

## Module 2: Scanner

### Scan Triggers

- Manual: "Run Full Scan" button in the dashboard
- Scheduled: Optional weekly background scan via WP-Cron
- On-save: Optional lightweight scan of a single post when it is saved

### Scan Engine

Scans `post_content` for all registered rules. Uses regex for fast detection of patterns, with PHP DOM parsing for structural issues that require context. Results are stored in the scan results table with:

- Post ID
- Rule ID
- Match count
- Sample match (first occurrence, truncated)
- Severity (info / warning / critical)
- Auto-fixable flag (yes / no / partial)
- Timestamp

### Progress

Large sites (1,000+ posts) run the scan in batches of 100 posts per WP-Cron tick to avoid timeouts. A progress bar in the dashboard shows live completion percentage via AJAX polling.

---

## Module 3: Issue Rules

Each rule has:

- A unique ID and human-readable name
- Description of what the issue is and why it matters
- Detection logic (regex pattern or DOM check)
- Auto-fix logic (if applicable)
- Severity level
- Whether it requires human review before applying

### 3.1 Deprecated HTML Tags

### `<b>` → `<strong>`

**Severity:** Warning

**Auto-fixable:** Yes

**Description:** `<b>` is a presentational tag with no semantic meaning. `<strong>` indicates importance and is preferred for accessibility and SEO. In the context of blog content, `<b>` almost always implies importance, making this a safe automatic conversion.

**Exclusions:** `<b>` tags inside `<code>` or `<pre>` blocks are skipped.

### `<i>` → `<em>`

**Severity:** Warning

**Auto-fixable:** Yes

**Description:** `<i>` is presentational; `<em>` indicates stress emphasis. As with `<b>`, blog content that uses `<i>` almost always intends emphasis. Note: `<i>` is now re-specified in HTML5 for idiomatic text (foreign words, technical terms, thoughts), but `<em>` is the correct choice for the vast majority of legacy usage.

**Exclusions:** `<i>` tags inside `<code>` or `<pre>` blocks are skipped.

### `<strike>` → `<s>`

**Severity:** Info

**Auto-fixable:** Yes

**Description:** `<strike>` is deprecated. `<s>` is the modern equivalent for text that is no longer accurate or relevant.

### `<u>` (underline)

**Severity:** Warning

**Auto-fixable:** No (requires review)

**Description:** `<u>` is technically valid in HTML5 but widely considered a bad practice in body text because it is visually indistinguishable from a hyperlink. Flag for manual review. Options presented to user: remove the tag, convert to `<em>`, or leave as-is.

### `<font>` tags

**Severity:** Critical

**Auto-fixable:** Partial

**Description:** `<font>` is fully deprecated. The tag is removed; its content is preserved. Any `color`, `size`, or `face` attributes are logged but not converted (would require CSS classes which may not exist in the theme).

### `<center>` tags

**Severity:** Warning

**Auto-fixable:** Yes

**Description:** Replaced with `style="text-align:center"` on the parent block, or converted to the appropriate WordPress block class if detectable.

### `<acronym>` → `<abbr>`

**Severity:** Info

**Auto-fixable:** Yes

**Description:** `<acronym>` is deprecated in HTML5. Converted to `<abbr>` with the same `title` attribute preserved.

### 3.2 Heading Structure

### `<strong>` inside headings

**Severity:** Warning

**Auto-fixable:** Yes

**Description:** Headings are already bold by convention and semantically important; wrapping their content in `<strong>` is redundant and can affect screen reader behaviour. Strips `<strong>` and `<b>` tags from inside `h1`–`h6` elements, preserving content.

### Empty headings

**Severity:** Warning

**Auto-fixable:** Yes

**Description:** Heading tags with no content or only whitespace. Removes the empty tag entirely.

### Skipped heading levels

**Severity:** Info

**Auto-fixable:** No

**Description:** Detects sequences where heading levels jump non-sequentially (e.g., h2 followed directly by h4). Flags for manual review; reports the post title and offending line. Does not auto-fix as the correct resolution depends on content intent.

### 3.3 Link Issues

### `target="_blank"` without security attributes

**Severity:** Warning

**Auto-fixable:** Yes (with user choice)

**Description:** Links that open in a new tab without `rel="noreferrer noopener"` expose the destination site to `window.opener` attacks. Two fix options offered:

1. Remove `target="_blank"` entirely (links open in the same tab)
2. Add `rel="noreferrer noopener"` to the existing `target="_blank"` links

The user selects their preferred resolution globally in settings before running the fix.

### HTTP links to own domain

**Severity:** Warning

**Auto-fixable:** Yes

**Description:** Internal links using `http://` rather than `https://` or a relative URL. Converts to `https://` or optionally to relative paths. Detection uses the site URL from `get_bloginfo('url')`.

### Broken internal links

**Severity:** Critical

**Auto-fixable:** No

**Description:** Internal links pointing to posts or pages that no longer exist (404). Verified by checking against the posts table rather than making HTTP requests. Flags for manual review with the post title and slug of the missing destination.

### Absolute links to own domain

**Severity:** Info

**Auto-fixable:** Yes

**Description:** Links like `https://example.com/my-post/` that could be relative paths. Converting to relative paths avoids broken links if the domain ever changes. Optional: some users prefer absolute internal links for clarity.

### 3.4 Image captions

### Missing or misplaced figure/figcaption structure

**Severity:** Info

**Auto-fixable:** Partial

**Description:** Identifies legacy caption patterns (`<p><img>
<small>`, `<div class="caption">`, etc.) and offers to convert them to proper `<figure><img><figcaption>` structure.

### 3.5 Inline Styles

### Junk copy-paste spans

**Severity:** Warning

**Auto-fixable:** Yes

**Description:** Spans with styles that are artefacts of copy-pasting from word processors or other websites — most commonly `box-sizing: border-box; margin: 0px; padding: 0px` and similar combinations that carry no visual effect. Strips the `<span>` wrapper while preserving its content. Detection uses a configurable list of known-junk style patterns.

### `style="line-height: ..."` on inline elements

**Severity:** Warning

**Auto-fixable:** Yes

**Description:** Line-height set on inline elements like `<strong>` or `<a>` tags — typically a residue of old editor behaviour. The attribute is stripped; the visual effect is negligible as line-height is better controlled at the block level.

### Arbitrary colour styles

**Severity:** Info

**Auto-fixable:** No

**Description:** `style="color: #..."` on any element. Flags for review. Colours applied this way don't respond to theme changes or dark mode. The review interface shows the original colour and offers to replace it with a named WordPress colour class if a close match exists in the current theme palette, or to strip the colour entirely.

### `style="font-size: ..."` on inline elements

**Severity:** Info

**Auto-fixable:** No

**Description:** Inline font sizes don't respond to theme typography settings. Flags for review with options to convert to a WordPress font size class (`has-small-font-size`, `has-large-font-size`, etc.) or strip.

### WordPress-generated styles (safe list)

The scanner maintains a safe list of style patterns generated by the Gutenberg block editor itself (`aspect-ratio`, `flex-basis`, `object-fit`, `width`/`height` on image blocks, `height` on spacer blocks, `background-color` on block elements using theme palette colours). These are never flagged.

### 3.6 Structural Issues

### `<a name="...">` anchors

**Severity:** Warning

**Auto-fixable:** Partial

**Description:** The `name` attribute on anchor tags is deprecated. Where the anchor is standalone (`<a name="section"></a>`), converts to an `id` attribute on the next heading or nearest block element. Where it wraps content, strips the `name` attribute and adds `id` to the element itself.

### Paragraphs containing only `&nbsp;`

**Severity:** Warning

**Auto-fixable:** Yes

**Description:** `<p>&nbsp;</p>` is a common spacer artefact from the Classic Editor. Removes entirely. Posts relying on these for spacing should use the Gutenberg Spacer block.

### Nested `<p>` tags

**Severity:** Critical

**Auto-fixable:** No

**Description:** `<p>` elements nested inside other `<p>` elements is invalid HTML and causes unpredictable rendering. Flags each occurrence for manual review as the correct fix depends on the intended structure.

### Block elements inside inline elements

**Severity:** Critical

**Auto-fixable:** No

**Description:** For example, `<span><p>...</p></span>` or `<a><div>...</div></a>`. Invalid HTML. Flags for manual review.

### Empty `<div>` or `<span>` tags

**Severity:** Info

**Auto-fixable:** Yes

**Description:** Tags with no content and no meaningful attributes. Strips entirely.

### 3.7 Encoding and Character Issues

### Mojibake (encoding corruption)

**Severity:** Critical

**Auto-fixable:** Partial

**Description:** Character sequences that indicate UTF-8 text that was incorrectly interpreted as Latin-1 at some point — most commonly during old database migrations. Common patterns: `Ã©` for `é`, `â€™` for `'`, `â€œ` for `"`, `Â` as a stray character before non-ASCII characters.

Detection runs a two-phase check: first a fast SQL-level scan for known corruption byte sequences, then PHP-level context analysis to distinguish genuine mojibake from legitimate use of these characters in content (e.g., a post actually discussing character encoding).

Auto-fix applies a known mojibake → correct character mapping. All auto-fixes are shown in a preview diff before committing. Cases that don't match known patterns are flagged for manual review.

**Known conversion table includes:** Latin-1 → UTF-8 double-encoding artefacts, Windows-1252 smart quote corruption, common emoji corruption patterns.

### HTML entities that should be plain characters

**Severity:** Info

**Auto-fixable:** Yes

**Description:** Unnecessary use of HTML entities for characters that are safe as plain UTF-8 — for example `&#8217;` for `'`, `&#8220;` for `"`, `&mdash;` for `—`. Converts to the actual Unicode character for cleaner source. (Note: `&amp;`, `&lt;`, `&gt;`, `&quot;` are always preserved as entities.)

### Stray null bytes or control characters

**Severity:** Critical

**Auto-fixable:** Yes

**Description:** Binary garbage in post content from old imports or database corruption. Strips null bytes (`\x00`) and non-printable control characters (except legitimate whitespace).

### Smart quotes consistency

**Severity:** Info

**Auto-fixable:** Yes

**Description:** Posts that mix straight quotes (`"`, `'`) with smart/curly quotes (`"`, `"`, `'`, `'`) — a common artefact of content edited across different tools. Optionally converts all to smart quotes (matching WordPress's default texturisation behaviour) or all to straight quotes. User chooses direction globally in settings.

### 3.8 External Resource Issues

### Embedded HTTP iframes

**Severity:** Warning

**Auto-fixable:** Yes

**Description:** `<iframe>` embeds using `http://` rather than `https://`. Attempts protocol upgrade; flags if the source domain is known to not support HTTPS.

### Old YouTube embed formats

**Severity:** Info

**Auto-fixable:** Yes

**Description:** Pre-Gutenberg YouTube embeds using `<iframe>` with `youtube.com/embed/` URLs or old `[youtube]` shortcodes. Converts to `<!-- wp:embed -->` blocks or `youtube.com/embed/` iframes with modern parameters (`rel=0`, no `wmode`, `loading="lazy"`).

### Hotlinked images from external domains

**Severity:** Warning

**Auto-fixable:** No

**Description:** `<img>` tags loading images from third-party domains rather than the site's own media library. These are a reliability risk (images disappear when the external site removes them). Flags each occurrence with the external URL. Optional action: download and import the image to the local media library and update the `src`.

### 3.9 Accessibility Issues

### Missing `alt` text on images

**Severity:** Warning

**Auto-fixable:** No

**Description:** `<img>` tags with missing or empty `alt` attributes. Flags each occurrence. In the review queue, the image is shown in a thumbnail so the user can write appropriate alt text inline and save it.

### Links with generic text

**Severity:** Info

**Auto-fixable:** No

**Description:** Anchor tags whose text content is `click here`, `here`, `read more`, `this`, `link`, or similar content-free phrases. Flags for manual review. The surrounding text context is shown to help the user rewrite with descriptive link text.

### Tables without headers

**Severity:** Warning

**Auto-fixable:** No

**Description:** `<table>` elements without a `<thead>` section or without `scope` attributes on `<th>` cells. Data tables without proper headers are inaccessible to screen reader users. Flags for manual review.

</table>

---

## Module 4: Review Queue

The central workflow interface for reviewing and applying changes.

### Filtering and Sorting

- Filter by rule (issue type)
- Filter by severity
- Filter by auto-fixable vs. requires review
- Filter by post type, category, date range
- Sort by number of issues, post date, post title

### List View

Each row shows:

- Post title (links to live post and to editor)
- Issue types present (as coloured badges)
- Issue count
- Auto-fixable indicator
- "Preview" and "Fix" buttons

### Single Post Review

Clicking "Preview" opens a detail panel showing:

- **Side-by-side diff view**: Original HTML on the left, proposed fixed HTML on the right, with changes highlighted
- **Rendered preview**: What the post will look like after the fix (via iframe with the current theme)
- Per-issue action buttons: Apply / Skip / Edit manually
- For issues requiring manual input (alt text, link text), an inline text field

### Batch Operations

Selecting multiple posts from the list view enables:

- "Apply all auto-fixes to selected posts"
- "Skip selected posts" (adds them to an exclusion list for the current rule)

A confirmation modal shows a count of posts that will be modified and an estimate of total changes before proceeding.

### Post Exclusions

Any post can be individually excluded from a specific rule (e.g., "never flag this post for link issues"). Exclusions are stored per post per rule and persist across scans.

---

## Module 5: Safety and Rollback

### Pre-fix Backup

Before any content modification, the original `post_content` is saved to post meta under `_cck_backup_{timestamp}`. Multiple backups can exist per post (one per fix session).

### Change Log

Every change is written to the `wp_cck_changelog` table with:

- Post ID and title
- Rule ID
- Original content (full)
- Fixed content (full)
- Diff (stored as a unified diff string)
- Timestamp
- User who applied the fix

The change log is viewable in the admin under **Tools → Content Cleanup Kit → History**.

### Rollback

From the change log, any individual change can be reverted with a single click. Rollback is available for 30 days (configurable). The rollback writes the original `post_content` back and creates a new log entry recording the rollback.

### Database Backup Recommendation

On the dashboard, a prominent notice confirms whether a recent full database backup exists (detected via presence of common backup plugin data: UpdraftPlus, BackupBuddy, WP Migrate DB). If no backup is detected, a warning is shown before any batch operation proceeds.

---

## Module 6: Settings

### General

- Post types to scan
- Post statuses to scan
- Maximum post age to include (e.g., skip posts older than 15 years)
- Batch size for scans (default: 100)
- Admin email for reports

### Rules Configuration

Per-rule toggles (enable/disable each rule independently). For rules with configurable behaviour (e.g., `target="_blank"` fix strategy, smart quote direction), settings are shown here.

### Safe Lists

- CSS style patterns to never flag as junk (addable by the user)
- External domains to never check for broken links
- Post IDs to exclude from all scanning

### Backup

- Retention period for post-level content backups (default: 30 days)
- Whether to auto-backup before every fix or require manual backup first
- Button to clear all stored backups (with confirmation)

### Advanced

- SQL query timeout limit
- WP-Cron schedule for background scanning
- Debug log enable/disable

---

## Module 7: Uninstall

When the plugin is deleted via **Plugins → Delete**, it should leave no trace behind. A standard `uninstall.php` in the plugin root handles teardown, gated by the `WP_UNINSTALL_PLUGIN` constant so it only runs through the official uninstall flow (not on simple deactivation).

### What gets removed

- Custom tables: `wp_cck_scan_results` and `wp_cck_changelog` are dropped.
- Plugin options: all entries in `wp_options` under the `cck_` prefix (settings, safe lists, schedule flags) are deleted.
- Post meta: every `_cck_backup_content` and `_cck_backup_*` entry is removed across all post types.
- Scheduled events: any WP-Cron hooks registered by the plugin (background scans, batch tasks) are cleared via `wp_clear_scheduled_hook`.
- Transients: all `cck_*` transients and site transients are deleted.
- User meta: per-user dismissed notices and review-queue preferences stored under `cck_*` keys are removed.
- Capabilities: any custom roles or capabilities added on activation are revoked.

### Multisite

On network installs, the uninstall routine iterates every site via `get_sites()` and runs the same teardown per blog, then removes network-level options. Large networks are processed in batches to avoid timeouts.

### Safety prompt

Because uninstall is irreversible, the settings page surfaces a clear warning: deleting the plugin will also discard all stored content backups and the change log. Users who want to keep the change log are pointed to the **Export** action (CSV/JSON) before deletion.

### Opt-in data retention

A single setting — *Preserve data on uninstall* — is offered for users who may reinstall later. When enabled, tables and options are kept; when disabled (the default), everything is removed. The setting itself is stored as a top-level option so it can be read during uninstall before anything is dropped.

---

## Technical Notes

### Performance

- All scans run via WP-Cron in batches to avoid timeouts on shared hosting
- Scan results are cached in the database; the scan does not re-run on every page load
- DOM parsing (via PHP's `DOMDocument`) is used only for rules that require structural analysis; all other rules use regex on the raw `post_content` string
- AJAX used for progress reporting during long batch operations

### Compatibility

- WordPress 6.0+
- PHP 8.0+
- Tested with Classic Editor, Gutenberg, and hybrid (classic blocks inside Gutenberg) content
- Compatible with Multisite (network-activatable, with per-site or network-wide settings)
- Works alongside common caching plugins (clears relevant cached posts after fixes are applied via `wp_cache_delete`)

### Limitations

- Does not parse content inside page builders (Elementor, Divi, Beaver Builder) — their content is stored as serialised data structures, not raw HTML. A future version could add builder-specific parsers.
- Does not modify content inside `<code>` or `<pre>` blocks under any circumstances
- Does not make changes to theme templates or plugin output — post content only
- Dead link checking requires external HTTP access; may be blocked on some hosting environments

---

## Potential Future Modules

- **Page builder support**: Parsers for Elementor JSON, Divi shortcodes, Beaver Builder data
- **Shortcode audit**: Lists deprecated or plugin-removed shortcodes still present in content
- **WP-CLI integration**: All operations available as WP-CLI commands for developer workflows and server-side scripting (as we used throughout this cleanup)
- **Export**: Exportable CSV/JSON of all issues found, for reporting or external processing
- **Heading Cleaner**: Incorporate the functionality of this other plugin I already made
/**
 * Content Cleanup Kit — Review Queue.
 *
 * Configures the shared scan-ui engine: scan for findings, preview each as a
 * before/after diff (loaded on demand), and apply fixes per row or in bulk.
 */
(function () {
	'use strict';

	const utils = window.cckUtils;
	const config = window.cckReview || {};
	if (!utils || !window.cckScanUI) return;

	const esc = utils.escHtml;
	const escAttr = utils.escAttr;
	const post = utils.post;

	const startBtn = document.getElementById('cck-review-scan');
	const configEl = document.getElementById('cck-review-config');
	const progressEl = document.getElementById('cck-review-progress');
	const resultsEl = document.getElementById('cck-review-results');
	if (!startBtn) return;

	function severityBadge(sev) {
		return '<span class="cck-badge cck-badge-' + escAttr(sev) + '">' + esc(sev) + '</span>';
	}

	window.cckScanUI.init({
		containers: { config: configEl, progress: progressEl, results: resultsEl },
		startButton: startBtn,
		progressTitle: 'Scanning posts…',

		scan: {
			action: config.scanAction,
			batchSize: config.batchSize || 50,
		},

		counters: [
			{ key: '_items', label: 'Issues found' },
		],

		columns: [
			{
				key: 'post_title', label: 'Post', sortable: true,
				render: function (f) {
					const link = f.edit_link || '#';
					return '<a href="' + escAttr(link) + '" target="_blank">' + esc(f.post_title || '(no title)') + '</a>' +
						' <small>(ID: ' + esc(f.post_id) + ')</small>';
				},
			},
			{
				key: 'rule_name', label: 'Issue', sortable: true,
				render: function (f) { return esc(f.rule_name); },
			},
			{
				key: 'severity', label: 'Severity', sortable: true,
				render: function (f) { return severityBadge(f.severity); },
			},
			{
				key: 'count', label: 'Count', sortable: true,
				render: function (f) { return esc(f.count); },
			},
			{
				key: 'auto_fixable', label: 'Auto-fix', sortable: true,
				render: function (f) { return esc(f.auto_fixable); },
			},
		],

		rowKey: function (f) { return String(f.id); },
		rowStatus: function (f) {
			if (f._applied) return 'applied';
			if (f._error) return 'error';
			return 'pending';
		},

		filters: [
			{ key: 'all', label: 'All', predicate: function () { return true; } },
			{ key: 'pending', label: 'Pending', predicate: function (f) { return !f._applied && !f._error; } },
			{ key: 'applied', label: 'Fixed', predicate: function (f) { return !!f._applied; } },
			{ key: 'error', label: 'Errors', predicate: function (f) { return !!f._error; } },
		],

		facetFilters: [
			{ field: 'rule_name', label: 'issues', allLabel: 'All issue types' },
			{ field: 'severity', label: 'severities', allLabel: 'All severities', values: ['critical', 'warning', 'info'] },
		],

		searchableFields: ['post_title', 'rule_name', 'severity', 'sample'],

		rowDetail: function (f) {
			let html = '<dl class="cck-review-detail">';
			html += '<dt>Sample</dt><dd><code>' + esc(f.sample) + '</code></dd>';
			html += '<dt>Rule</dt><dd>' + esc(f.rule_name) + ' — ' + severityBadge(f.severity) + '</dd>';
			if (f._error) {
				html += '<dt>Error</dt><dd class="cck-review-error">' + esc(f._error) + '</dd>';
			}
			html += '</dl>';
			html += '<div class="cck-review-diff"><em>Loading preview…</em></div>';
			return html;
		},

		// Load the before/after diff on demand when a row is expanded.
		bindRowDetail: function (cell, f) {
			const diffEl = cell.querySelector('.cck-review-diff');
			if (!diffEl || f._applied) {
				if (diffEl && f._applied) diffEl.innerHTML = '<em>Fix applied — a revision was saved.</em>';
				return;
			}
			post(config.previewAction, { post_id: f.post_id, rule_ids: [f.rule_id] })
				.then(function (resp) {
					if (!resp.success) {
						diffEl.innerHTML = '<em class="cck-review-error">Preview failed: ' + esc((resp.data && resp.data.message) || 'unknown error') + '</em>';
						return;
					}
					const d = resp.data || {};
					if (!d.changed) {
						diffEl.innerHTML = '<em>This rule is review-only — no automatic change to preview.</em>';
						return;
					}
					diffEl.innerHTML = '<div class="cck-diff-table">' + (d.diff || '') + '</div>';
				})
				.catch(function () {
					diffEl.innerHTML = '<em class="cck-review-error">Preview request failed.</em>';
				});
		},

		apply: {
			action: config.applyAction,
			// Per-row apply uses the single endpoint above; bulk apply batches
			// many findings into one request (grouped by post server-side).
			batchAction: config.batchApplyAction,
			batchSize: config.applyBatch || 20,
			getBatchParams: function (items) {
				return { pairs: JSON.stringify(items.map(function (f) { return [f.post_id, f.rule_id]; })) };
			},
			readBatchResults: function (resp) {
				return (resp.data && resp.data.results) || {};
			},
			canApply: function (f) { return !f._applied && f.auto_fixable !== 'no'; },
			getParams: function (f) {
				return { post_id: f.post_id, rule_ids: [f.rule_id] };
			},
			updateItem: function (f, result) {
				if (result.success) {
					f._applied = true;
				} else {
					f._error = result.message || 'Failed';
				}
			},
			confirmMessage: function (count) {
				return 'Apply ' + count + ' fix(es)?\n\n' +
					'Each affected post is updated and a WordPress revision is saved, ' +
					'so you can restore the previous version from the post editor.';
			},
		},
		applyButtonLabel: 'Apply Selected',
		perRowApplyLabel: 'Apply',

		csvExport: {
			filename: function () {
				const d = new Date();
				const stamp = d.getFullYear() + '-' +
					String(d.getMonth() + 1).padStart(2, '0') + '-' +
					String(d.getDate()).padStart(2, '0');
				return 'content-cleanup-' + stamp + '.csv';
			},
			columns: ['Post ID', 'Post Title', 'Edit Link', 'Rule', 'Severity', 'Auto-fixable', 'Count', 'Status', 'Sample'],
			row: function (f) {
				const status = f._applied ? 'fixed' : (f._error ? 'error' : 'pending');
				return [f.post_id, f.post_title, f.edit_link, f.rule_name, f.severity, f.auto_fixable, f.count, status, f.sample];
			},
		},

		emptyMessage: 'No issues found. Your content is clean!',
	});
})();

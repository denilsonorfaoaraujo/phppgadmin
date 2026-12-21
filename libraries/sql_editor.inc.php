<?php
if (defined('PPG_SQL_EDITOR_LOADED')) {
	return;
}
define('PPG_SQL_EDITOR_LOADED', true);
?>
<style type="text/css">
	.ppg-sql-editor {
		display: flex;
		align-items: stretch;
		background: var(--bg-surface, #ffffff);
		border: 1px solid var(--border-color, #cbd5e1);
		border-radius: var(--radius-md, 8px);
		overflow: hidden;
		font-family: var(--font-mono, ui-monospace, SFMono-Regular, Menlo, Consolas, monospace);
		font-size: 13px;
		line-height: 1.55;
		box-shadow: var(--shadow-sm, 0 1px 2px rgba(15, 23, 42, 0.06));
	}
	.ppg-sql-editor:focus-within {
		border-color: var(--accent, #2563eb);
		box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.14);
	}
	.ppg-sql-gutter {
		flex: 0 0 auto;
		min-width: 44px;
		padding: 10px 8px;
		text-align: right;
		user-select: none;
		background: var(--bg-subtle, #f8fafc);
		color: #94a3b8;
		border-right: 1px solid var(--border-subtle, #e2e8f0);
		overflow: hidden;
		white-space: pre;
	}
	.ppg-sql-stage {
		position: relative;
		flex: 1 1 auto;
		height: 240px;
		min-height: 50px;
		overflow: hidden;
	}
	.ppg-sql-highlight,
	.ppg-sql-textarea {
		margin: 0;
		padding: 10px 12px;
		width: 100%;
		height: 100%;
		min-height: 0;
		box-sizing: border-box;
		font: inherit;
		line-height: inherit;
		tab-size: 4;
		white-space: pre;
		overflow: auto;
		border: 0;
		outline: none;
	}
	.ppg-sql-highlight {
		position: absolute;
		inset: 0;
		pointer-events: none;
		color: #0f172a;
		background: transparent;
		z-index: 1;
	}
	.ppg-sql-textarea {
		position: relative;
		z-index: 2;
		color: transparent;
		caret-color: #0f172a;
		background: transparent;
		resize: vertical;
	}
	.ppg-sql-textarea::selection {
		background: rgba(37, 99, 235, 0.22);
		color: transparent;
	}
	.sql-kw  { color: #1d4ed8; font-weight: 600; } /* SELECT, FROM, WHERE, JOIN... */
	.sql-fn  { color: #7c3aed; }                   /* COUNT, COALESCE, NOW... */
	.sql-str { color: #0f766e; }                   /* 'texto' */
	.sql-num { color: #b45309; }                   /* 123 */
	.sql-cmt { color: #64748b; font-style: italic; } /* -- comentário */

	.ppg-dropzone {
		position: relative;
		display: flex;
		align-items: center;
		justify-content: space-between;
		gap: 12px;
		padding: 12px 14px;
		border: 1.5px dashed var(--border-color, #cbd5e1);
		border-radius: var(--radius-md, 10px);
		background: var(--bg-subtle, #f8fafc);
		color: var(--text-main, #0f172a);
		cursor: pointer;
		transition: border-color 0.15s ease, background-color 0.15s ease, box-shadow 0.15s ease;
		user-select: none;
		width: 100%;
		box-sizing: border-box;
	}
	.ppg-dropzone:hover,
	.ppg-dropzone:focus-within {
		border-color: var(--accent, #2563eb);
		background: var(--bg-surface, #ffffff);
	}
	.ppg-dropzone.is-dragover {
		border-style: solid;
		border-color: var(--accent, #2563eb);
		background: rgba(37, 99, 235, 0.08);
		box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.14);
	}
	.ppg-dropzone.has-file {
		border-style: solid;
		border-color: #0f766e;
		background: #f0fdfa;
	}
	.ppg-dropzone-main {
		display: flex;
		align-items: center;
		gap: 10px;
		min-width: 0;
		flex: 1 1 auto;
	}
	.ppg-dropzone-icon {
		flex: 0 0 auto;
		width: 34px;
		height: 34px;
		border-radius: 8px;
		display: inline-flex;
		align-items: center;
		justify-content: center;
		background: rgba(37, 99, 235, 0.12);
		color: var(--accent, #2563eb);
		font-size: 16px;
		font-weight: 700;
	}
	.ppg-dropzone.has-file .ppg-dropzone-icon {
		background: rgba(15, 118, 110, 0.14);
		color: #0f766e;
	}
	.ppg-dropzone-text {
		display: flex;
		flex-direction: column;
		min-width: 0;
	}
	.ppg-dropzone-title {
		font-size: 13px;
		font-weight: 600;
		white-space: nowrap;
		overflow: hidden;
		text-overflow: ellipsis;
	}
	.ppg-dropzone-sub {
		font-size: 11.5px;
		color: #64748b;
		white-space: nowrap;
		overflow: hidden;
		text-overflow: ellipsis;
	}
	.ppg-dropzone-cta {
		flex: 0 0 auto;
		padding: 6px 12px;
		border-radius: var(--radius-sm, 6px);
		background: var(--bg-surface, #ffffff);
		border: 1px solid var(--border-color, #cbd5e1);
		color: var(--text-main, #0f172a);
		font-size: 12.5px;
		font-weight: 500;
	}
	.ppg-dropzone:hover .ppg-dropzone-cta {
		border-color: var(--accent, #2563eb);
		color: var(--accent, #2563eb);
	}
	.ppg-dropzone-clear {
		flex: 0 0 auto;
		display: none;
		padding: 5px 9px;
		border-radius: var(--radius-sm, 6px);
		border: 1px solid #fecaca;
		background: #fef2f2;
		color: #991b1b;
		font-size: 12px;
		font-weight: 600;
		cursor: pointer;
	}
	.ppg-dropzone.has-file .ppg-dropzone-clear {
		display: inline-flex;
		align-items: center;
	}
	.ppg-dropzone-clear:hover {
		background: #fee2e2;
	}
	/* Esconde o input nativo sem quebrar envio nem validação */
	.ppg-dropzone input[type="file"].ppg-file-sr {
		position: absolute;
		width: 1px;
		height: 1px;
		opacity: 0;
		pointer-events: none;
	}
	.ppg-file-label-hidden {
		display: none !important;
	}
</style>

<script type="text/javascript">
(function () {
	var DROPZONE_DEFAULT_I18N = {
		dropTitle: 'Drop a SQL script here or click to choose',
		dropSub: 'Accepted formats: .sql, .txt',
		selectFile: 'Select file',
		changeFile: 'Change',
		clear: 'Clear',
		removeFileTitle: 'Remove selected file',
		readyToExecute: 'Ready to execute'
	};

	function dzText(key) {
		var ext = (window.ppgDropzoneI18n && typeof window.ppgDropzoneI18n === 'object')
			? window.ppgDropzoneI18n
			: null;
		if (ext && typeof ext[key] === 'string' && ext[key].length > 0) {
			return ext[key];
		}
		return DROPZONE_DEFAULT_I18N[key] || key;
	}

	var SQL_TEXTAREA_SELECTOR = [
		'textarea[name="query"]',
		'textarea[name="sqlquery"]',
		'textarea[name="definition"]',
		'textarea[name="source"]',
		'textarea#query',
		'textarea.sql-editor'
	].join(', ');

	var KEYWORDS = /\b(SELECT|INSERT|INTO|VALUES|UPDATE|SET|DELETE|FROM|WHERE|AND|OR|NOT|IN|IS|NULL|AS|JOIN|LEFT|RIGHT|INNER|OUTER|FULL|ON|GROUP|BY|ORDER|ASC|DESC|LIMIT|OFFSET|HAVING|DISTINCT|CASE|WHEN|THEN|ELSE|END|CREATE|ALTER|DROP|TABLE|VIEW|INDEX|SCHEMA|BEGIN|COMMIT|ROLLBACK|RETURNING|CONFLICT|DO|NOTHING|EXCLUDED|UNION|ALL|EXISTS|BETWEEN|LIKE|ILIKE)\b/gi;
	var FUNCTIONS = /\b(COUNT|SUM|AVG|MIN|MAX|COALESCE|NULLIF|LOWER|UPPER|TRIM|LENGTH|NOW|DATE_TRUNC|CAST|ARRAY_AGG|STRING_AGG|JSON_AGG|ROW_NUMBER)\s*(?=\()/gi;

	function escapeHtml(s) {
		return s
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;');
	}

	function escapeSelector(id) {
		if (window.CSS && typeof window.CSS.escape === 'function') {
			return window.CSS.escape(id);
		}
		return id.replace(/([!"#$%&'()*+,.\/:;<=>?@[\\\]^`{|}~])/g, '\\$1');
	}

	function highlightSql(code) {
		var tokens = [];
		var masked = code.replace(/(--[^\n]*|\/\*[\s\S]*?\*\/|'(?:''|[^'])*')/g, function (match) {
			var idx = tokens.length;
			var cls = (match.indexOf('--') === 0 || match.indexOf('/*') === 0) ? 'sql-cmt' : 'sql-str';
			tokens.push('<span class="' + cls + '">' + escapeHtml(match) + '</span>');
			return '\u0002TOK' + idx.toString(36).toUpperCase() + 'END\u0003';
		});

		var html = escapeHtml(masked)
			.replace(FUNCTIONS, '<span class="sql-fn">$1</span>')
			.replace(KEYWORDS, '<span class="sql-kw">$1</span>')
			.replace(/\b(\d+(?:\.\d+)?)\b/g, '<span class="sql-num">$1</span>');

		return html.replace(/\u0002TOK([0-9A-Z]+)END\u0003/g, function (_, b36) {
			var idx = parseInt(b36, 36);
			return tokens[idx] || '';
		});
	}

	function upgradeSqlTextarea(textarea) {
		if (!textarea || textarea.dataset.ppgSqlReady === '1') return;
		textarea.dataset.ppgSqlReady = '1';

		var wrapper = document.createElement('div');
		wrapper.className = 'ppg-sql-editor';

		var gutter = document.createElement('div');
		gutter.className = 'ppg-sql-gutter';
		gutter.setAttribute('aria-hidden', 'true');

		var stage = document.createElement('div');
		stage.className = 'ppg-sql-stage';

		var highlight = document.createElement('pre');
		highlight.className = 'ppg-sql-highlight';
		highlight.setAttribute('aria-hidden', 'true');

		textarea.classList.add('ppg-sql-textarea');

		var parent = textarea.parentNode;
		parent.insertBefore(wrapper, textarea);
		stage.appendChild(highlight);
		stage.appendChild(textarea);
		wrapper.appendChild(gutter);
		wrapper.appendChild(stage);

		var lastHeight = 0;
		var rafId = null;

		function sync() {
			var val = textarea.value || '';
			highlight.innerHTML = highlightSql(val) + '\n';

			var lines = val.split('\n').length;
			var nums = [];
			for (var i = 1; i <= lines; i++) nums.push(i);
			gutter.textContent = nums.join('\n');

			highlight.scrollTop = textarea.scrollTop;
			highlight.scrollLeft = textarea.scrollLeft;
			gutter.scrollTop = textarea.scrollTop;
		}

		function syncHeight() {
			var h = textarea.offsetHeight;
			if (h > 0 && h !== lastHeight) {
				lastHeight = h;
				stage.style.height = h + 'px';
				gutter.style.height = h + 'px';
			}
			highlight.scrollTop = textarea.scrollTop;
			highlight.scrollLeft = textarea.scrollLeft;
			gutter.scrollTop = textarea.scrollTop;
		}

		function scheduleSyncHeight() {
			if (rafId !== null) return;
			rafId = requestAnimationFrame(function () {
				rafId = null;
				syncHeight();
			});
		}

		if (typeof ResizeObserver !== 'undefined') {
			var ro = new ResizeObserver(function () {
				scheduleSyncHeight();
			});
			ro.observe(textarea);
		}

		textarea.addEventListener('mouseup', scheduleSyncHeight);
		textarea.addEventListener('input', sync);
		textarea.addEventListener('scroll', function () {
			highlight.scrollTop = textarea.scrollTop;
			highlight.scrollLeft = textarea.scrollLeft;
			gutter.scrollTop = textarea.scrollTop;
		});

		// Tab insere 4 espaços em vez de sair do editor
		textarea.addEventListener('keydown', function (e) {
			if (e.key === 'Tab' && !e.shiftKey) {
				e.preventDefault();
				var start = textarea.selectionStart;
				var end = textarea.selectionEnd;
				textarea.value = textarea.value.substring(0, start) + '    ' + textarea.value.substring(end);
				textarea.selectionStart = textarea.selectionEnd = start + 4;
				sync();
			}
		});

		// Garante sincronia ao clicar em Reiniciar (type="reset")
		if (textarea.form) {
			textarea.form.addEventListener('reset', function () {
				setTimeout(function () {
					sync();
					syncHeight();
				}, 0);
			});
		}

		// Ressincroniza o <pre> ao restaurar a página pelo botão Voltar (bfcache)
		function forceRestoreSync() {
			sync();
			lastHeight = 0;
			syncHeight();
			requestAnimationFrame(function () {
				sync();
				syncHeight();
			});
		}

		window.addEventListener('pageshow', function () {
			forceRestoreSync();
			setTimeout(forceRestoreSync, 60);
		});

		textarea.addEventListener('focus', function () {
			if ((textarea.value || '') !== '' && highlight.textContent.trim() === '') {
				sync();
			}
		});

		sync();
		syncHeight();
	}

	function formatBytes(bytes) {
		if (!bytes && bytes !== 0) return '';
		if (bytes < 1024) return bytes + ' B';
		if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
		return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
	}

	function upgradeFileInput(input) {
		if (!input || input.dataset.ppgDropReady === '1') return;
		input.dataset.ppgDropReady = '1';

		var parent = input.parentNode;
		if (!parent) return;

		var ownerDoc = input.ownerDocument || document;
		if (input.id) {
			var lbl = ownerDoc.querySelector('label[for="' + escapeSelector(input.id) + '"]');
			if (lbl) lbl.classList.add('ppg-file-label-hidden');
		}

		// Remove nós de texto soltos ao redor do input (como "Nenhum arquivo escolhido")
		var nodesToRemove = [];
		for (var i = 0; i < parent.childNodes.length; i++) {
			var n = parent.childNodes[i];
			if (n.nodeType === 3 && n.textContent.trim() !== '') {
				nodesToRemove.push(n);
			}
		}
		for (var j = 0; j < nodesToRemove.length; j++) {
			parent.removeChild(nodesToRemove[j]);
		}

		var zone = document.createElement('label');
		zone.className = 'ppg-dropzone';
		if (input.id) zone.setAttribute('for', input.id);

		var main = document.createElement('span');
		main.className = 'ppg-dropzone-main';

		var icon = document.createElement('span');
		icon.className = 'ppg-dropzone-icon';
		icon.setAttribute('aria-hidden', 'true');
		icon.textContent = '↑';

		var textWrap = document.createElement('span');
		textWrap.className = 'ppg-dropzone-text';

		var title = document.createElement('span');
		title.className = 'ppg-dropzone-title';
		title.textContent = dzText('dropTitle');

		var sub = document.createElement('span');
		sub.className = 'ppg-dropzone-sub';
		sub.textContent = dzText('dropSub');

		textWrap.appendChild(title);
		textWrap.appendChild(sub);
		main.appendChild(icon);
		main.appendChild(textWrap);

		var cta = document.createElement('span');
		cta.className = 'ppg-dropzone-cta';
		cta.textContent = dzText('selectFile');

		var clearBtn = document.createElement('button');
		clearBtn.type = 'button';
		clearBtn.className = 'ppg-dropzone-clear';
		clearBtn.textContent = dzText('clear');
		clearBtn.title = dzText('removeFileTitle');

		input.classList.add('ppg-file-sr');
		parent.insertBefore(zone, input);
		zone.appendChild(main);
		zone.appendChild(input);
		zone.appendChild(cta);
		zone.appendChild(clearBtn);

		function refreshState() {
			var file = (input.files && input.files.length > 0) ? input.files[0] : null;
			if (file) {
				zone.classList.add('has-file');
				icon.textContent = '✓';
				title.textContent = file.name;
				sub.textContent = formatBytes(file.size) + ' • ' + dzText('readyToExecute');
				cta.textContent = dzText('changeFile');
			} else {
				zone.classList.remove('has-file');
				icon.textContent = '↑';
				title.textContent = dzText('dropTitle');
				sub.textContent = dzText('dropSub');
				cta.textContent = dzText('selectFile');
			}
		}

		input.addEventListener('change', refreshState);

		clearBtn.addEventListener('click', function (e) {
			e.preventDefault();
			e.stopPropagation();
			input.value = '';
			refreshState();
		});

		['dragenter', 'dragover'].forEach(function (evName) {
			zone.addEventListener(evName, function (e) {
				e.preventDefault();
				e.stopPropagation();
				zone.classList.add('is-dragover');
			});
		});

		['dragleave', 'dragend'].forEach(function (evName) {
			zone.addEventListener(evName, function (e) {
				e.preventDefault();
				e.stopPropagation();
				if (e.target === zone || !zone.contains(e.relatedTarget)) {
					zone.classList.remove('is-dragover');
				}
			});
		});

		zone.addEventListener('drop', function (e) {
			e.preventDefault();
			e.stopPropagation();
			zone.classList.remove('is-dragover');

			var dt = e.dataTransfer;
			if (!dt || !dt.files || dt.files.length === 0) return;

			try {
				input.files = dt.files;
			} catch (err) {
				if (typeof DataTransfer !== 'undefined') {
					var transfer = new DataTransfer();
					transfer.items.add(dt.files[0]);
					input.files = transfer.files;
				}
			}
			refreshState();
		});

		if (input.form) {
			input.form.addEventListener('reset', function () {
				setTimeout(refreshState, 0);
			});
		}

		refreshState();
	}

	function initAll() {
		var targets = document.querySelectorAll(SQL_TEXTAREA_SELECTOR);
		for (var i = 0; i < targets.length; i++) {
			upgradeSqlTextarea(targets[i]);
		}
		var existingEditors = document.querySelectorAll('.ppg-sql-editor');
		for (var k = 0; k < existingEditors.length; k++) {
			var ta = existingEditors[k].querySelector('textarea.ppg-sql-textarea');
			var pre = existingEditors[k].querySelector('pre.ppg-sql-highlight');
			if (ta && pre && (ta.value || '') !== '' && pre.textContent.trim() === '') {
				ta.dispatchEvent(new Event('input', { bubbles: true }));
			}
		}
		var inputs = document.querySelectorAll('input[type="file"]');
		for (var j = 0; j < inputs.length; j++) {
			upgradeFileInput(inputs[j]);
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', initAll);
	} else {
		initAll();
	}

	if (typeof MutationObserver !== 'undefined' && document.body) {
		var observer = new MutationObserver(function () {
			initAll();
		});
		observer.observe(document.body, { childList: true, subtree: true });
	}
})();
</script>
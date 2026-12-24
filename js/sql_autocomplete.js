const DEFAULT_I18N = {
	emptyTitle: 'Empty SQL query',
	emptyMsg: 'Enter a SQL statement before executing.',
	invalidTitle: 'Invalid SQL structure',
	incompleteTitle: 'Incomplete SQL query',
	continueAnyway: 'Continue anyway',
	ok: 'OK',
	openSingleQuote: "There is an unclosed single quote (') in the query.",
	openDoubleQuote: 'There is an unclosed double quote (") in the query.',
	extraParen: 'There is an extra closing parenthesis ")" in the query.',
	openParen: 'There is an unclosed opening parenthesis "(" in the query.',
	invalidVerb: 'The text does not appear to start with a valid SQL command.',
	incompleteQuery: 'The SQL query is incomplete (check fields, tables, or trailing dot).',
	updateMissingSet: 'UPDATE statement missing SET clause.',
	insertMissingInto: 'INSERT statement missing INTO clause.',
	deleteMissingFrom: 'DELETE statement missing FROM clause.'
};

function t(key) {
	const ext = (window.ppgSqlI18n && typeof window.ppgSqlI18n === 'object') ? window.ppgSqlI18n : null;
	if (ext && typeof ext[key] === 'string' && ext[key].length > 0) {
		return ext[key];
	}
	return DEFAULT_I18N[key] || key;
}

(function () {
	const ENDPOINT = 'sql_autocomplete.php';

	function getTopTarget() {
		try {
			if (window.top && window.top.document && window.top.document.body) {
				return {
					win: window.top,
					doc: window.top.document
				};
			}
		} catch (_) {
			// fallback se frameset/iframe bloquear acesso ao top
		}
		return {
			win: window,
			doc: document
		};
	}

	function ensureModalStyles(targetDoc) {
		if (targetDoc.getElementById('ppg-sql-modal-styles')) return;
		const style = targetDoc.createElement('style');
		style.id = 'ppg-sql-modal-styles';
		style.textContent = `
			.ppg-sql-modal-backdrop {
				position: fixed;
				inset: 0;
				width: 100vw;
				height: 100vh;
				background: rgba(15, 23, 42, 0.45);
				backdrop-filter: blur(2px);
				display: flex;
				align-items: center;
				justify-content: center;
				z-index: 2147483647;
				opacity: 0;
				pointer-events: none;
				transition: opacity 0.16s ease;
			}
			.ppg-sql-modal-backdrop.is-open {
				opacity: 1;
				pointer-events: auto;
			}
			.ppg-sql-modal {
				width: min(92vw, 430px);
				background: var(--bg-surface, #ffffff);
				color: var(--text-main, #1e293b);
				border: 1px solid var(--border-color, #cbd5e1);
				border-radius: var(--radius-md, 10px);
				box-shadow: 0 20px 45px rgba(15, 23, 42, 0.28);
				padding: 20px 22px 18px;
				font-family: var(--font-sans, system-ui, -apple-system, sans-serif);
				transform: translateY(8px) scale(0.98);
				transition: transform 0.16s ease;
			}
			.ppg-sql-modal-backdrop.is-open .ppg-sql-modal {
				transform: translateY(0) scale(1);
			}
			.ppg-sql-modal-header {
				display: flex;
				align-items: center;
				gap: 10px;
				margin-bottom: 10px;
			}
			.ppg-sql-modal-icon {
				display: inline-flex;
				align-items: center;
				justify-content: center;
				width: 28px;
				height: 28px;
				border-radius: 999px;
				background: rgba(220, 38, 38, 0.12);
				color: #dc2626;
				font-weight: 700;
				font-size: 16px;
				flex-shrink: 0;
			}
			.ppg-sql-modal-title {
				margin: 0;
				font-size: 15px;
				font-weight: 600;
			}
			.ppg-sql-modal-body {
				margin: 0 0 18px;
				font-size: 13.5px;
				line-height: 1.45;
				color: var(--text-muted, #475569);
			}
			.ppg-sql-modal-actions {
				display: flex;
				justify-content: flex-end;
				flex-wrap: wrap;
				gap: 8px;
			}
			.ppg-sql-modal-btn {
				background: var(--accent, #2563eb);
				color: #ffffff;
				border: none;
				border-radius: var(--radius-sm, 6px);
				padding: 7px 18px;
				font-size: 13px;
				font-weight: 600;
				cursor: pointer;
				transition: filter 0.15s ease;
			}
			.ppg-sql-modal-btn:hover {
				filter: brightness(1.08);
			}
			.ppg-sql-modal-btn--secondary {
				background: transparent;
				color: var(--text-main, #1e293b);
				border: 1px solid var(--border-color, #cbd5e1);
			}
			.ppg-sql-modal-btn--secondary:hover {
				background: rgba(15, 23, 42, 0.06);
				filter: none;
			}
			.ppg-sql-modal-btn:focus-visible {
				outline: 2px solid var(--accent, #2563eb);
				outline-offset: 2px;
			}
		`;
		(targetDoc.head || targetDoc.documentElement).appendChild(style);
	}

	function showSqlValidationModal(anchorTextarea, message, title, options) {
		const opts = Object.assign({ allowContinue: false, onContinue: null }, options);
		const { win: topWin, doc: topDoc } = getTopTarget();
		ensureModalStyles(topDoc);

		let backdrop = topDoc.querySelector('.ppg-sql-modal-backdrop');
		if (!backdrop) {
			backdrop = topDoc.createElement('div');
			backdrop.className = 'ppg-sql-modal-backdrop';
			backdrop.setAttribute('role', 'dialog');
			backdrop.setAttribute('aria-modal', 'true');
			backdrop.innerHTML = `
				<div class="ppg-sql-modal">
					<div class="ppg-sql-modal-header">
						<span class="ppg-sql-modal-icon" aria-hidden="true">!</span>
						<h3 class="ppg-sql-modal-title"></h3>
					</div>
					<p class="ppg-sql-modal-body"></p>
					<div class="ppg-sql-modal-actions">
						<button type="button" class="ppg-sql-modal-btn ppg-sql-modal-btn--secondary ppg-sql-modal-continue" style="display:none;"></button>
						<button type="button" class="ppg-sql-modal-btn ppg-sql-modal-ok"></button>
					</div>
				</div>
			`;
			topDoc.body.appendChild(backdrop);
		}

		backdrop.querySelector('.ppg-sql-modal-title').textContent = title || t('invalidTitle');
		backdrop.querySelector('.ppg-sql-modal-body').textContent = message;

		const okBtn = backdrop.querySelector('.ppg-sql-modal-ok');
		const continueBtn = backdrop.querySelector('.ppg-sql-modal-continue');
		okBtn.textContent = t('ok');
		continueBtn.textContent = t('continueAnyway');
		continueBtn.style.display = opts.allowContinue ? 'inline-flex' : 'none';

		const focusables = opts.allowContinue ? [continueBtn, okBtn] : [okBtn];
		let settled = false;

		function cleanupListeners() {
			backdrop.classList.remove('is-open');
			topDoc.removeEventListener('keydown', onModalKey, true);
			topDoc.removeEventListener('mousedown', onOutsideMouseDown, true);
			if (topDoc !== document) {
				document.removeEventListener('keydown', onModalKey, true);
				document.removeEventListener('mousedown', onOutsideMouseDown, true);
			}
		}

		function closeModal() {
			if (settled) return;
			settled = true;
			cleanupListeners();
			if (anchorTextarea) {
				window.setTimeout(() => {
					try { topWin.focus(); } catch (_) {}
					anchorTextarea.focus();
				}, 10);
			}
		}

		function handleContinue(e) {
			if (e) {
				e.preventDefault();
				e.stopPropagation();
				e.stopImmediatePropagation();
			}
			if (settled) return;
			settled = true;
			const cb = opts.onContinue;
			cleanupListeners();
			if (typeof cb === 'function') {
				window.setTimeout(cb, 0);
			}
		}

		function onOutsideMouseDown(e) {
			if (!backdrop.classList.contains('is-open')) return;
			if (!backdrop.querySelector('.ppg-sql-modal').contains(e.target)) {
				e.preventDefault();
				e.stopPropagation();
				e.stopImmediatePropagation();
				okBtn.focus();
			}
		}

		function onModalKey(e) {
			if (!backdrop.classList.contains('is-open')) return;
			if (e.key === 'Tab') {
				e.preventDefault();
				e.stopPropagation();
				e.stopImmediatePropagation();
				const active = topDoc.activeElement;
				const idx = focusables.indexOf(active);
				const nextIdx = e.shiftKey
					? (idx <= 0 ? focusables.length - 1 : idx - 1)
					: (idx + 1) % focusables.length;
				focusables[nextIdx].focus();
				return;
			}
			if (e.key === 'Escape') {
				e.preventDefault();
				e.stopPropagation();
				e.stopImmediatePropagation();
				closeModal();
			} else if (e.key === 'Enter' && topDoc.activeElement !== continueBtn) {
				e.preventDefault();
				e.stopPropagation();
				e.stopImmediatePropagation();
				closeModal();
			}
		}

		okBtn.onclick = (e) => {
			if (e) {
				e.preventDefault();
				e.stopPropagation();
				e.stopImmediatePropagation();
			}
			closeModal();
		};
		continueBtn.onclick = handleContinue;
		backdrop.onclick = null;
		topDoc.addEventListener('mousedown', onOutsideMouseDown, true);
		topDoc.addEventListener('keydown', onModalKey, true);
		if (topDoc !== document) {
			document.addEventListener('mousedown', onOutsideMouseDown, true);
			document.addEventListener('keydown', onModalKey, true);
		}

		backdrop.classList.add('is-open');
		window.setTimeout(() => okBtn.focus(), 20);
	}

	function getContextParams() {
		const ctx = {};
		const pageParams = new URLSearchParams(window.location.search);

		for (const key of ['server', 'database', 'schema']) {
			const val = pageParams.get(key);
			if (val) ctx[key] = val;
		}

		if (!ctx.server || !ctx.database || !ctx.schema) {
			const formInputs = document.querySelectorAll(
				'input[name="server"], input[name="database"], input[name="schema"]'
			);
			for (const input of formInputs) {
				if (!ctx[input.name] && input.value) {
					ctx[input.name] = input.value;
				}
			}
		}

		if (!ctx.server || !ctx.database || !ctx.schema) {
			const links = document.querySelectorAll(
				'a[href*="server="], a[href*="database="]'
			);
			for (const link of links) {
				try {
					const lp = new URL(link.href, window.location.origin).searchParams;
					for (const key of ['server', 'database', 'schema']) {
						if (!ctx[key] && lp.get(key)) ctx[key] = lp.get(key);
					}
					if (ctx.server && ctx.database) break;
				} catch (_) {
					// ignora URLs inválidas
				}
			}
		}

		return ctx;
	}

	function stripSqlComments(sql) {
		return sql
			.replace(/\/\*[\s\S]*?\*\//g, ' ')
			.replace(/--[^\r\n]*/g, ' ');
	}

	function maskDollarQuotes(sql) {
		return sql.replace(/(\$[a-zA-Z0-9_]*\$)[\s\S]*?\1/g, '$1$1');
	}

	function validateSqlStructure(sql) {
		const strippedComments = stripSqlComments(sql || '');
		const trimmed = strippedComments.trim();

		if (!trimmed) {
			return {
				ok: false,
				allowContinue: false,
				title: t('emptyTitle'),
				message: t('emptyMsg')
			};
		}

		const maskedDollar = maskDollarQuotes(strippedComments);

		// Verifica aspas simples/duplas abertas fora de dollar-quoting
		let inSingle = false;
		let inDouble = false;
		for (let i = 0; i < maskedDollar.length; i++) {
			const ch = maskedDollar[i];
			if (!inDouble && ch === "'") {
				if (inSingle && maskedDollar[i + 1] === "'") {
					i++;
					continue;
				}
				inSingle = !inSingle;
			} else if (!inSingle && ch === '"') {
				if (inDouble && maskedDollar[i + 1] === '"') {
					i++;
					continue;
				}
				inDouble = !inDouble;
			}
		}

		if (inSingle) {
			return {
				ok: false,
				allowContinue: true,
				title: t('invalidTitle'),
				message: t('openSingleQuote')
			};
		}

		if (inDouble) {
			return {
				ok: false,
				allowContinue: true,
				title: t('invalidTitle'),
				message: t('openDoubleQuote')
			};
		}

		const withoutStrings = maskedDollar
			.replace(/'(?:''|[^'])*'/g, "''")
			.replace(/"(?:""|[^"])*"/g, '""');

		// Parênteses desbalanceados
		let depth = 0;
		for (let i = 0; i < withoutStrings.length; i++) {
			const ch = withoutStrings[i];
			if (ch === '(') depth++;
			else if (ch === ')') {
				depth--;
				if (depth < 0) {
					return {
						ok: false,
						allowContinue: true,
						title: t('invalidTitle'),
						message: t('extraParen')
					};
				}
			}
		}
		if (depth !== 0) {
			return {
				ok: false,
				allowContinue: true,
				title: t('invalidTitle'),
				message: t('openParen')
			};
		}

		// Analisa a última instrução não vazia
		const statements = withoutStrings
			.split(';')
			.map((s) => s.trim())
			.filter(Boolean);
		const lastStmt = statements[statements.length - 1] || '';

		const allowedVerbs = /^(?:SELECT|WITH|INSERT|UPDATE|DELETE|ALTER|DROP|CREATE|TRUNCATE|TABLE|VALUES|EXPLAIN|SHOW|FETCH|SET|GRANT|REVOKE|VACUUM|ANALYZE|COMMENT|BEGIN|COMMIT|ROLLBACK)\b/i;
		if (!allowedVerbs.test(lastStmt)) {
			return {
				ok: false,
				allowContinue: true,
				title: t('invalidTitle'),
				message: t('invalidVerb')
			};
		}

		if (/^SELECT\s*\*?\s*$/i.test(lastStmt) || /\.\s*$/.test(lastStmt)) {
			return {
				ok: false,
				allowContinue: true,
				title: t('incompleteTitle'),
				message: t('incompleteQuery')
			};
		}

		if (/^UPDATE\b/i.test(lastStmt) && !/\bSET\b/i.test(lastStmt)) {
			return {
				ok: false,
				allowContinue: true,
				title: t('invalidTitle'),
				message: t('updateMissingSet')
			};
		}

		if (/^INSERT\b/i.test(lastStmt) && !/\bINTO\b/i.test(lastStmt)) {
			return {
				ok: false,
				allowContinue: true,
				title: t('invalidTitle'),
				message: t('insertMissingInto')
			};
		}

		if (/^DELETE\b/i.test(lastStmt) && !/\bFROM\b/i.test(lastStmt)) {
			return {
				ok: false,
				allowContinue: true,
				title: t('invalidTitle'),
				message: t('deleteMissingFrom')
			};
		}

		return { ok: true };
	}

	function statementReturnsRows(sql) {
		const cleaned = stripSqlComments(sql || '').trim();
		if (!cleaned) return false;

		const statements = cleaned
			.split(';')
			.map((s) => s.trim())
			.filter(Boolean);
		const lastStmt = statements.length ? statements[statements.length - 1] : cleaned;

		if (/\bRETURNING\b/i.test(lastStmt)) {
			return true;
		}

		const firstMatch = lastStmt.match(/^(?:[\s(]*)(WITH|SELECT|TABLE|VALUES|SHOW|EXPLAIN|FETCH)\b/i);
		if (!firstMatch) {
			return false;
		}

		const verb = firstMatch[1].toUpperCase();
		if (verb !== 'WITH') {
			return true;
		}

		const withoutWith = lastStmt.replace(/^\s*WITH\s+(?:RECURSIVE\s+)?/i, '');
		const mainClauseMatch = withoutWith.match(/\)\s*(SELECT|TABLE|VALUES|INSERT|UPDATE|DELETE)\b/i);
		if (mainClauseMatch) {
			const mainVerb = mainClauseMatch[1].toUpperCase();
			return mainVerb === 'SELECT' || mainVerb === 'TABLE' || mainVerb === 'VALUES';
		}

		return /\bSELECT\b/i.test(lastStmt);
	}

	function syncPaginateCheckbox(elTextarea) {
		const form = elTextarea.closest('form');
		const checkbox =
			(form && form.querySelector('input#paginate[type="checkbox"], input[name="paginate"][type="checkbox"]')) ||
			document.querySelector('input#paginate[type="checkbox"], input[name="paginate"][type="checkbox"]');

		if (!checkbox) return;

		const shouldPaginate = statementReturnsRows(elTextarea.value);
		if (checkbox.checked !== shouldPaginate) {
			checkbox.checked = shouldPaginate;
			checkbox.dispatchEvent(new Event('change', { bubbles: true }));
		}
	}

	function attachSqlAutocomplete(textarea) {
		if (!textarea || textarea.dataset.acBound === '1') return;
		textarea.dataset.acBound = '1';

		const baseCtx = getContextParams();
		const cacheKeyPrefix = `${baseCtx.server || ''}|${baseCtx.database || ''}|`;
		const cache = { schemas: null, schemasKey: '', tablesBySchema: {}, columnsByKey: {} };
		let items = [];
		let activeIndex = 0;
		let replaceStart = 0;
		let replaceEnd = 0;
		let isOpen = false;
		let bypassUntil = 0;

		function armBypass() {
			bypassUntil = Date.now() + 2000;
		}

		function hasActiveBypass() {
			return Date.now() <= bypassUntil;
		}

		const menu = document.createElement('div');
		menu.className = 'ppg-ac-menu';
		menu.setAttribute('role', 'listbox');
		menu.style.scrollBehavior = 'auto';
		document.body.appendChild(menu);

		function hideMenu() {
			isOpen = false;
			items = [];
			activeIndex = 0;
			menu.style.display = 'none';
		}

		function findExecuteButton(elTextarea) {
			const form = elTextarea.closest('form');
			const scopes = form ? [form, document] : [document];
			const selectors = [
				'input[type="submit"][value*="Executar" i]',
				'button[type="submit"]',
				'input[type="submit"]',
				'button[name*="execute" i]',
				'input[name*="execute" i]',
				'.ppg-execute-btn',
				'#execute'
			];

			for (const scope of scopes) {
				for (const sel of selectors) {
					const candidates = Array.from(scope.querySelectorAll(sel));
					const match = candidates.find((el) => {
						if (el.disabled) return false;
						const label = (el.value || el.textContent || '').trim().toLowerCase();
						if (sel.includes('value*') || sel.includes('execute')) return true;
						return label === 'executar' || label === 'execute' || label.includes('executar');
					});
					if (match) return match;
				}
			}
			return null;
		}

		const form = textarea.closest('form');
		const execBtn = findExecuteButton(textarea);

		function submitBypassed() {
			hideMenu();
			syncPaginateCheckbox(textarea);
			armBypass();
			if (form && typeof form.requestSubmit === 'function') {
				if (execBtn) {
					form.requestSubmit(execBtn);
				} else {
					form.requestSubmit();
				}
			} else if (execBtn) {
				execBtn.click();
			} else if (form) {
				form.submit();
			}
		}
		
		function hasUploadedScript(targetForm) {
			const scopes = targetForm ? [targetForm, document] : [document];
			for (const scope of scopes) {
				const fileInput = scope.querySelector('input[type="file"][name="script"], input[type="file"]#script');
				if (fileInput && fileInput.files && fileInput.files.length > 0) {
					if (fileInput.files[0].size > 0) return true;
				}
			}
			if (window.ppgUploadedScriptFile && window.ppgUploadedScriptFile.size > 0) {
				return true;
			}
			const dz = (targetForm && targetForm.querySelector('.ppg-dropzone, .sql-dropzone')) || document.querySelector('.ppg-dropzone, .sql-dropzone');
			if (dz && (dz.classList.contains('has-file') || dz.dataset.hasFile === '1')) {
				return true;
			}
			return false;
		}

		function validateBeforeExecute(eventToCancel) {
			if (hasActiveBypass()) {
				return true;
			}

			if (hasUploadedScript(form)) {
				return true;
			}

			const check = validateSqlStructure(textarea.value);
			if (!check.ok) {
				if (eventToCancel) {
					eventToCancel.preventDefault();
					eventToCancel.stopPropagation();
					eventToCancel.stopImmediatePropagation();
				}
				hideMenu();
				showSqlValidationModal(textarea, check.message, check.title, {
					allowContinue: !!check.allowContinue,
					onContinue: submitBypassed
				});
				return false;
			}
			return true;
		}

		if (execBtn && execBtn.dataset.ppgExecGuard !== '1') {
			execBtn.dataset.ppgExecGuard = '1';
			execBtn.addEventListener('click', (e) => {
				if (hasActiveBypass()) {
					bypassUntil = 0;
					return;
				}
				validateBeforeExecute(e);
			}, true);
		}

		if (form && form.dataset.ppgSubmitGuard !== '1') {
			form.dataset.ppgSubmitGuard = '1';
			form.addEventListener('submit', (e) => {
				if (hasActiveBypass()) {
					bypassUntil = 0;
					return;
				}
				validateBeforeExecute(e);
			}, true);
		}

		function positionMenu() {
			const rect = textarea.getBoundingClientRect();
			const lineHeight = parseFloat(getComputedStyle(textarea).lineHeight) || 20;
			const linesBefore = textarea.value.slice(0, textarea.selectionStart).split('\n');
			const row = linesBefore.length - 1;
			const col = linesBefore[linesBefore.length - 1].length;

			const top = Math.min(
				window.innerHeight - 240,
				rect.top + Math.min(rect.height - 16, (row + 1) * lineHeight - textarea.scrollTop + 6)
			);
			const left = Math.min(
				window.innerWidth - 300,
				rect.left + Math.min(rect.width - 40, col * 7.5 + 12)
			);

			menu.style.top = `${Math.max(8, top + window.scrollY)}px`;
			menu.style.left = `${Math.max(8, left + window.scrollX)}px`;
		}

		function parseAliases(sql) {
			const map = {};
			const keywords = new Set([
				'set', 'where', 'on', 'group', 'order', 'having', 'limit', 'offset',
				'union', 'inner', 'left', 'right', 'full', 'cross', 'join', 'values',
				'into', 'using', 'returning', 'select', 'from', 'update', 'delete',
				'alter', 'drop', 'table', 'add', 'rename', 'column', 'type', 'cascade',
				'restrict', 'if', 'exists'
			]);

			const regex = /\b(?:FROM|JOIN|UPDATE|INTO|DELETE\s+FROM|ALTER\s+TABLE|DROP\s+(?:TABLE|VIEW|MATERIALIZED\s+VIEW|INDEX))\s+(?:IF\s+EXISTS\s+)?("?[a-zA-Z0-9_]+"?(?:\s*\.\s*"?[a-zA-Z0-9_]+"?)?)(?:\s+(?:AS\s+)?("?[a-zA-Z0-9_]+"?))?/gi;
			let m;
			while ((m = regex.exec(sql)) !== null) {
				const rawRef = m[1].replace(/"/g, '').replace(/\s+/g, '');
				const parts = rawRef.split('.');
				const schema = parts.length > 1 ? parts[0] : (baseCtx.schema || 'public');
				const table = parts.length > 1 ? parts[1] : parts[0];
				const rawAlias = m[2] ? m[2].replace(/"/g, '') : '';
				const alias = rawAlias && !keywords.has(rawAlias.toLowerCase()) ? rawAlias : table;

				map[alias.toLowerCase()] = { schema, table };
				map[table.toLowerCase()] = { schema, table };
			}
			return map;
		}

		function getAlterTargetTable(sql) {
			const m = sql.match(/\bALTER\s+TABLE\s+(?:IF\s+EXISTS\s+)?("?[a-zA-Z0-9_]+"?(?:\s*\.\s*"?[a-zA-Z0-9_]+"?)?)/i);
			if (!m) return null;
			const rawRef = m[1].replace(/"/g, '').replace(/\s+/g, '');
			const parts = rawRef.split('.');
			return {
				schema: parts.length > 1 ? parts[0] : (baseCtx.schema || 'public'),
				table: parts.length > 1 ? parts[1] : parts[0]
			};
		}

		function getInsertTargetTable(sql) {
			const m = sql.match(/\bINSERT\s+INTO\s+("?[a-zA-Z0-9_]+"?(?:\s*\.\s*"?[a-zA-Z0-9_]+"?)?)\s*\(/i);
			if (!m) return null;
			const rawRef = m[1].replace(/"/g, '').replace(/\s+/g, '');
			const parts = rawRef.split('.');
			return {
				schema: parts.length > 1 ? parts[0] : (baseCtx.schema || 'public'),
				table: parts.length > 1 ? parts[1] : parts[0]
			};
		}

		async function fetchJson(params) {
			const ctx = getContextParams();
			const merged = Object.assign({}, ctx, params);
			const qs = new URLSearchParams(merged).toString();
			const res = await fetch(`${ENDPOINT}?${qs}`, { credentials: 'same-origin' });
			const raw = await res.text();
			if (!res.ok) return null;
			try {
				return JSON.parse(raw);
			} catch (_) {
				return null;
			}
		}

		async function getSchemas() {
			const key = `${cacheKeyPrefix}schemas`;
			if (cache.schemas && cache.schemasKey === key) return cache.schemas;
			const data = await fetchJson({});
			cache.schemasKey = key;
			cache.schemas = (data && data.schemas) || [];
			return cache.schemas;
		}

		async function getTables(schema) {
			const key = `${cacheKeyPrefix}${schema.toLowerCase()}`;
			if (cache.tablesBySchema[key]) return cache.tablesBySchema[key];
			const data = await fetchJson({ schema });
			const list = (data && data.tables) || [];
			cache.tablesBySchema[key] = list;
			return list;
		}

		async function getColumns(schema, table) {
			const key = `${cacheKeyPrefix}${schema.toLowerCase()}.${table.toLowerCase()}`;
			if (cache.columnsByKey[key]) return cache.columnsByKey[key];
			const data = await fetchJson({ schema, table });
			const list = (data && data.columns) || [];
			cache.columnsByKey[key] = list;
			return list;
		}

		function ensureActiveVisible() {
			const activeEl = menu.querySelector('.ppg-ac-item.is-active');
			if (!activeEl) return;

			const itemTop = activeEl.offsetTop;
			const itemBottom = itemTop + activeEl.offsetHeight;
			const viewTop = menu.scrollTop;
			const viewBottom = viewTop + menu.clientHeight;

			if (itemTop < viewTop) {
				menu.scrollTop = itemTop;
			} else if (itemBottom > viewBottom) {
				menu.scrollTop = itemBottom - menu.clientHeight;
			}
		}

		function renderMenu(shouldPosition = false) {
			if (!items.length) {
				hideMenu();
				return;
			}

			const wasOpen = isOpen && menu.style.display === 'block';
			const prevScrollTop = wasOpen ? menu.scrollTop : 0;

			menu.innerHTML = items.map((it, idx) => `
				<div class="ppg-ac-item ${idx === activeIndex ? 'is-active' : ''}" data-idx="${idx}" role="option">
					<span class="ppg-ac-label">${escapeHtml(it.label)}</span>
					<span class="ppg-ac-meta">${escapeHtml(it.meta || '')}</span>
				</div>
			`).join('');

			if (shouldPosition || !wasOpen) {
				positionMenu();
			}

			menu.style.display = 'block';
			isOpen = true;

			if (wasOpen) {
				menu.scrollTop = prevScrollTop;
			}
			ensureActiveVisible();
		}

		function escapeHtml(s) {
			return String(s)
				.replace(/&/g, '&amp;')
				.replace(/</g, '&lt;')
				.replace(/>/g, '&gt;')
				.replace(/"/g, '&quot;');
		}

		function applySelection(idx) {
			const chosen = items[idx];
			if (!chosen) return;
			const val = textarea.value;
			textarea.value = val.slice(0, replaceStart) + chosen.insertText + val.slice(replaceEnd);
			const nextPos = replaceStart + chosen.insertText.length;
			textarea.setSelectionRange(nextPos, nextPos);
			textarea.dispatchEvent(new Event('input', { bubbles: true }));
			hideMenu();
		}

		async function collectColumnsFromRefs(refs, partial) {
			const seen = new Set();
			const suggestions = [];
			for (const ref of refs) {
				const key = `${ref.schema.toLowerCase()}.${ref.table.toLowerCase()}`;
				if (seen.has(key)) continue;
				seen.add(key);

				const cols = await getColumns(ref.schema, ref.table);
				for (const c of cols) {
					if (!partial || c.name.toLowerCase().startsWith(partial)) {
						suggestions.push({
							label: c.name,
							meta: `${ref.table} · ${c.type}`,
							insertText: c.name
						});
					}
				}
			}
			return suggestions;
		}

		async function triggerAutocomplete(manual) {
			const pos = textarea.selectionStart;
			const before = textarea.value.slice(0, pos);
			const fullSql = textarea.value;
			const aliases = parseAliases(fullSql);
			activeIndex = 0;

			// 1) Gatilho por ponto: schema. ou alias.tabela. ou tabela.
			const dotMatch = before.match(/([a-zA-Z0-9_]+(?:\.[a-zA-Z0-9_]+)?)\.([a-zA-Z0-9_]*)$/);
			if (dotMatch) {
				const prefix = dotMatch[1];
				const partial = dotMatch[2].toLowerCase();
				replaceStart = pos - dotMatch[2].length;
				replaceEnd = pos;

				const schemas = await getSchemas();
				if (schemas.some(s => s.toLowerCase() === prefix.toLowerCase())) {
					const tables = await getTables(prefix);
					items = tables
						.filter(t => t.name.toLowerCase().startsWith(partial))
						.map(t => ({ label: t.name, meta: t.type === 'VIEW' ? 'view' : 'table', insertText: t.name }));
					renderMenu(true);
					return;
				}

				const ref = aliases[prefix.toLowerCase()];
				if (ref) {
					const cols = await getColumns(ref.schema, ref.table);
					items = cols
						.filter(c => c.name.toLowerCase().startsWith(partial))
						.map(c => ({ label: c.name, meta: c.type, insertText: c.name }));
					renderMenu(true);
					return;
				}
			}

			// 2) Depois de FROM / JOIN / INTO / UPDATE / DELETE FROM / ALTER TABLE / DROP <objeto>
			const tableCtx = before.match(
				/\b(?:FROM|JOIN|INTO|UPDATE|DELETE\s+FROM|ALTER\s+TABLE|DROP\s+(?:TABLE|VIEW|MATERIALIZED\s+VIEW|INDEX))\s+(?:IF\s+EXISTS\s+)?([a-zA-Z0-9_]*)$/i
			);
			if (tableCtx) {
				const partial = tableCtx[1].toLowerCase();
				replaceStart = pos - tableCtx[1].length;
				replaceEnd = pos;

				const schemas = await getSchemas();
				const defaultSchema = baseCtx.schema || 'public';
				const defaultTables = await getTables(defaultSchema);

				const schemaSuggestions = schemas
					.filter(s => s.toLowerCase().startsWith(partial))
					.map(s => ({ label: s, meta: 'schema', insertText: `${s}.` }));
				const tableSuggestions = defaultTables
					.filter(t => t.name.toLowerCase().startsWith(partial))
					.map(t => ({ label: t.name, meta: defaultSchema, insertText: t.name }));

				items = [...schemaSuggestions, ...tableSuggestions];
				renderMenu(true);
				return;
			}

			// 2b) Colunas dentro de INSERT INTO tabela (col1, col2...)
			const insertColCtx = before.match(/\bINSERT\s+INTO\s+[^\s(]+\s*\(([^)]*)$/i);
			if (insertColCtx && (manual || insertColCtx[1].trim().endsWith(',') || /[a-zA-Z0-9_]$/.test(insertColCtx[1]))) {
				const target = getInsertTargetTable(fullSql);
				if (target) {
					const partMatch = insertColCtx[1].match(/([a-zA-Z0-9_]*)$/);
					const partial = (partMatch ? partMatch[1] : '').toLowerCase();
					replaceStart = pos - partial.length;
					replaceEnd = pos;

					const cols = await getColumns(target.schema, target.table);
					items = cols
						.filter(c => c.name.toLowerCase().startsWith(partial))
						.map(c => ({ label: c.name, meta: `${target.table} · ${c.type}`, insertText: c.name }));
					renderMenu(true);
					return;
				}
			}

			// 2c) Colunas em ALTER TABLE ... (ALTER/DROP/RENAME COLUMN ...)
			const alterColCtx = before.match(/\bALTER\s+TABLE\s+[\s\S]*?\b(?:ALTER|DROP|RENAME)\s+COLUMN\s+(?:IF\s+EXISTS\s+)?([a-zA-Z0-9_]*)$/i);
			if (alterColCtx && (manual || alterColCtx[1].length > 0)) {
				const target = getAlterTargetTable(fullSql);
				if (target) {
					const partial = alterColCtx[1].toLowerCase();
					replaceStart = pos - partial.length;
					replaceEnd = pos;

					const cols = await getColumns(target.schema, target.table);
					items = cols
						.filter(c => c.name.toLowerCase().startsWith(partial))
						.map(c => ({ label: c.name, meta: `${target.table} · ${c.type}`, insertText: c.name }));
					renderMenu(true);
					return;
				}
			}

			// 2d) Depois de SET / WHERE / AND / OR / ON / GROUP BY / ORDER BY / RETURNING
			const colCtx = before.match(/\b(?:SET|WHERE|AND|OR|ON|GROUP\s+BY|ORDER\s+BY|RETURNING)\s+(?:[^,]*,\s*)?([a-zA-Z0-9_]*)$/i);
			if (colCtx && (manual || colCtx[1].length > 0)) {
				const partial = colCtx[1].toLowerCase();
				replaceStart = pos - colCtx[1].length;
				replaceEnd = pos;

				const suggestions = await collectColumnsFromRefs(Object.values(aliases), partial);
				if (suggestions.length) {
					items = suggestions;
					renderMenu(true);
					return;
				}
			}

			// 3) Em Ctrl+Space fora dos casos acima: sugere aliases/tabelas em uso e colunas conhecidas
			if (manual) {
				const wordMatch = before.match(/([a-zA-Z0-9_]*)$/);
				const partial = (wordMatch ? wordMatch[1] : '').toLowerCase();
				replaceStart = pos - partial.length;
				replaceEnd = pos;

				const activeRefs = Object.entries(aliases)
					.filter(([k]) => k.startsWith(partial))
					.map(([k, v]) => ({ label: k, meta: `${v.schema}.${v.table}`, insertText: `${k}.` }));

				const colSuggestions = await collectColumnsFromRefs(Object.values(aliases), partial);
				items = [...activeRefs, ...colSuggestions];
				renderMenu(true);
			} else {
				hideMenu();
			}
		}

		textarea.addEventListener('keydown', (e) => {
			if (e.ctrlKey && e.code === 'Space') {
				e.preventDefault();
				triggerAutocomplete(true);
				return;
			}

			if (e.key === 'F9') {
				e.preventDefault();
				e.stopPropagation();
				if (!validateBeforeExecute(e)) return;

				submitBypassed();
				return;
			}

			if (!isOpen) return;

			if (e.key === 'ArrowDown') {
				e.preventDefault();
				activeIndex = (activeIndex + 1) % items.length;
				renderMenu(false);
			} else if (e.key === 'ArrowUp') {
				e.preventDefault();
				activeIndex = (activeIndex - 1 + items.length) % items.length;
				renderMenu(false);
			} else if (e.key === 'Enter' || e.key === 'Tab') {
				e.preventDefault();
				applySelection(activeIndex);
			} else if (e.key === 'Escape') {
				hideMenu();
			}
		});

		textarea.addEventListener('input', () => {
			const pos = textarea.selectionStart;
			const before = textarea.value.slice(0, pos);
			if (before.endsWith('.')) {
				triggerAutocomplete(false);
			} else if (isOpen) {
				triggerAutocomplete(false);
			}
		});

		menu.addEventListener('mousedown', (e) => {
			const row = e.target.closest('.ppg-ac-item');
			if (!row) return;
			e.preventDefault();
			applySelection(Number(row.dataset.idx));
		});

		document.addEventListener('click', (e) => {
			if (!menu.contains(e.target) && e.target !== textarea) hideMenu();
		});
	}

	function initAll() {
		const sqlBoxes = document.querySelectorAll(
			'textarea.ppg-sql-textarea, textarea.sql-editor, textarea[name="query"], textarea#query'
		);
		sqlBoxes.forEach(attachSqlAutocomplete);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', initAll);
	} else {
		initAll();
	}
})();
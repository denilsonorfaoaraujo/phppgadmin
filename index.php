<?php

	/**
	 * Main access point to the app.
	 *
	 * $Id: index.php,v 1.13 2007/04/18 14:08:48 mr-russ Exp $
	 */

	// Include application functions
	$_no_db_connection = true;
	include_once('./libraries/lib.inc.php');

	$rtl = (strcasecmp($lang['applangdir'], 'rtl') == 0);
	$defaultWidth = isset($conf['left_width']) ? max(200, (int)$conf['left_width']) : 260;
	$initialWidth = max(280, $defaultWidth);

	$misc->printHeader('', null, true);
?>
<style type="text/css">
	html, body {
		margin: 0;
		padding: 0;
		height: 100%;
		overflow: hidden;
		background: var(--bg-app, #f8fafc);
	}
	.ppg-shell {
		display: flex;
		flex-direction: <?php echo $rtl ? 'row-reverse' : 'row'; ?>;
		width: 100%;
		height: 100vh;
		overflow: hidden;
	}
	.ppg-pane {
		height: 100%;
		min-width: 0;
		overflow: hidden;
	}
	.ppg-pane-browser {
		width: <?php echo $initialWidth; ?>px;
		min-width: 210px;
		max-width: 70vw;
		flex: 0 0 auto;
		transition: width 0.18s ease, min-width 0.18s ease;
	}
	.ppg-shell.is-browser-collapsed .ppg-pane-browser {
		width: 48px !important;
		min-width: 48px !important;
	}
	.ppg-pane-detail {
		flex: 1 1 auto;
		width: auto;
	}
	.ppg-pane iframe {
		width: 100%;
		height: 100%;
		border: 0;
		display: block;
		background: #fff;
	}
	.ppg-splitter {
		flex: 0 0 6px;
		width: 6px;
		cursor: col-resize;
		background: var(--border-subtle, #e2e8f0);
		position: relative;
		user-select: none;
		touch-action: none;
		transition: background-color 0.15s ease;
	}
	.ppg-splitter:hover,
	.ppg-splitter.is-dragging {
		background: var(--accent-primary, #2563eb);
	}
	.ppg-splitter::after {
		content: "";
		position: absolute;
		top: 50%;
		left: 50%;
		transform: translate(-50%, -50%);
		width: 2px;
		height: 36px;
		border-radius: 2px;
		background: rgba(15, 23, 42, 0.25);
	}
	.ppg-shell.is-browser-collapsed .ppg-splitter {
		pointer-events: none;
		opacity: 0.45;
	}
	.ppg-drag-shield {
		display: none;
		position: fixed;
		inset: 0;
		z-index: 9999;
		cursor: col-resize;
		background: transparent;
	}
	.ppg-drag-shield.is-active {
		display: block;
	}
	.ppg-pane-browser {
		background: var(--bg-sidebar, #f8fafc);
	}
	.ppg-pane iframe#browser {
		background: var(--bg-sidebar, #f8fafc);
	}
</style>

<div class="ppg-shell" id="ppgShell">
	<div class="ppg-pane ppg-pane-browser" id="browserPane">
		<iframe src="browser.php" name="browser" id="browser" title="Object Browser"></iframe>
	</div>
	<div class="ppg-splitter" id="ppgSplitter" role="separator" aria-orientation="vertical" aria-label="Redimensionar painel lateral" title="Arraste para redimensionar (duplo clique para restaurar)"></div>
	<div class="ppg-pane ppg-pane-detail" id="detailPane">
		<iframe src="intro.php" name="detail" id="detail" title="Detalhes"></iframe>
	</div>
</div>
<div class="ppg-drag-shield" id="ppgDragShield"></div>

<script type="text/javascript">
(function () {
	var STORAGE_KEY = 'ppg_browser_width_v1';
	var COLLAPSED_KEY = 'ppg_browser_collapsed_v1';
	var isRtl = <?php echo $rtl ? 'true' : 'false'; ?>;
	var defaultWidth = <?php echo $initialWidth; ?>;
	var minWidth = 210;

	var shell = document.getElementById('ppgShell');
	var browserPane = document.getElementById('browserPane');
	var splitter = document.getElementById('ppgSplitter');
	var shield = document.getElementById('ppgDragShield');

	if (!shell || !browserPane || !splitter || !shield) return;

	function clampWidth(w) {
		var maxWidth = Math.max(minWidth + 80, Math.floor(window.innerWidth * 0.7));
		return Math.min(maxWidth, Math.max(minWidth, w));
	}

	function setBrowserCollapsed(collapsed, persist) {
		shell.classList.toggle('is-browser-collapsed', !!collapsed);
		if (persist) {
			try { localStorage.setItem(COLLAPSED_KEY, collapsed ? '1' : '0'); } catch (e) {}
		}
	}

	function applyWidth(w, persist) {
		var clamped = clampWidth(w);
		browserPane.style.width = clamped + 'px';
		if (persist) {
			try { localStorage.setItem(STORAGE_KEY, String(clamped)); } catch (e) {}
		}
	}

	window.ppgSetBrowserCollapsed = function (collapsed) {
		setBrowserCollapsed(collapsed, true);
	};

	try {
		var saved = localStorage.getItem(STORAGE_KEY);
		if (saved !== null && !isNaN(parseInt(saved, 10))) {
			applyWidth(parseInt(saved, 10), false);
		}
		if (localStorage.getItem(COLLAPSED_KEY) === '1') {
			setBrowserCollapsed(true, false);
		}
	} catch (e) {}

	var dragging = false;

	function onPointerMove(e) {
		if (!dragging) return;
		var rect = shell.getBoundingClientRect();
		var newWidth = isRtl ? (rect.right - e.clientX) : (e.clientX - rect.left);
		applyWidth(newWidth, true);
	}

	function stopDragging() {
		if (!dragging) return;
		dragging = false;
		splitter.classList.remove('is-dragging');
		shield.classList.remove('is-active');
		document.removeEventListener('mousemove', onPointerMove);
		document.removeEventListener('mouseup', stopDragging);
	}

	splitter.addEventListener('mousedown', function (e) {
		if (shell.classList.contains('is-browser-collapsed')) return;
		e.preventDefault();
		dragging = true;
		splitter.classList.add('is-dragging');
		shield.classList.add('is-active');
		document.addEventListener('mousemove', onPointerMove);
		document.addEventListener('mouseup', stopDragging);
	});

	splitter.addEventListener('dblclick', function () {
		setBrowserCollapsed(false, true);
		applyWidth(defaultWidth, true);
	});

	window.addEventListener('resize', function () {
		if (shell.classList.contains('is-browser-collapsed')) return;
		var current = parseInt(window.getComputedStyle(browserPane).width, 10) || defaultWidth;
		applyWidth(current, false);
	});
})();
</script>

<?php
	$misc->printFooter(false);
?>
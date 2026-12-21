<?php

	/**
	 * Main object browser.  This page first shows a list of databases and then
	 * if you click on a database it shows a list of database objects in that
	 * database.
	 *
	 * $Id: browser.php,v 1.59 2008/02/13 23:03:05 ioguix Exp $
	 */

	// Include application functions
	$_no_db_connection = true;
	$_no_bottom_link = true;
	include_once('./libraries/lib.inc.php');

	$toggleTreeLabel = $lang['strtoggletree'] ?? 'Toggle tree';
	$expandTreeLabel = $lang['strexpandtree'] ?? 'Expand tree';
	$jsonFlags = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP;

	// Output header
	$misc->printHeader('', '
		<script src="xloadtree/xtree2.js" type="text/javascript"></script>
		<script src="xloadtree/xloadtree2.js" type="text/javascript"></script>
		<style type="text/css">
			.webfx-tree-children { background-image: url("' . $misc->icon('I') . '"); }
			.browser-header { display: flex; align-items: center; justify-content: space-between; gap: 6px; padding-right: 6px; }
			.browser-header .logo { flex: 1 1 auto; min-width: 0; margin-bottom: 0; }
			.browser-actions { display: flex; align-items: center; gap: 4px; flex-shrink: 0; }
			.browser-toggle { display: inline-flex; align-items: center; justify-content: center; width: 28px; height: 28px; border: 1px solid var(--border-subtle, #cbd5e1); background: var(--bg-surface, #fff); color: var(--text-main, #1e293b); border-radius: 6px; padding: 0; font-size: 13px; cursor: pointer; }
			.browser-toggle:hover { border-color: var(--accent, #2563eb); background: var(--accent-soft, #eff6ff); }
			.browser-tree-wrap.is-collapsed { display: none; }
			body.is-tree-collapsed .browser-header { flex-direction: column; align-items: center; gap: 6px; padding: 6px 4px; }
			body.is-tree-collapsed .browser-header .logo { display: none; }
			body.is-tree-collapsed .browser-actions { flex-direction: column; }
			body.is-tree-collapsed .refreshTree { display: none; }
		</style>');

	$misc->printBody('browser');
	echo "<div dir=\"ltr\" class=\"browser-shell\">\n";
?>

	<div class="browser-header">
		<div class="logo">
			<a href="intro.php" target="detail">
				<?php echo htmlspecialchars($appName, ENT_QUOTES, 'UTF-8'); ?>
			</a>
		</div>
		<div class="browser-actions">
			<button type="button" class="browser-toggle" id="toggleTreeBtn" aria-expanded="true" title="<?php echo htmlspecialchars($toggleTreeLabel, ENT_QUOTES, 'UTF-8'); ?>">&#9776;</button>
			<div class="refreshTree">
				<a href="browser.php" target="browser">
					<img src="<?php echo htmlspecialchars($misc->icon('Refresh'), ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($lang['strrefresh'], ENT_QUOTES, 'UTF-8'); ?>" title="<?php echo htmlspecialchars($lang['strrefresh'], ENT_QUOTES, 'UTF-8'); ?>" />
				</a>
			</div>
		</div>
	</div>

	<div class="browser-tree-wrap" id="browserTreeWrap">
<script type="text/javascript">

webFXTreeConfig.rootIcon		= "<?php echo $misc->icon('Servers') ?>";
webFXTreeConfig.openRootIcon	= "<?php echo $misc->icon('Servers') ?>";
webFXTreeConfig.folderIcon		= "";
webFXTreeConfig.openFolderIcon	= "";
webFXTreeConfig.fileIcon		= "";
webFXTreeConfig.iIcon			= "<?php echo $misc->icon('I') ?>";
webFXTreeConfig.lIcon			= "<?php echo $misc->icon('L') ?>";
webFXTreeConfig.lMinusIcon		= "<?php echo $misc->icon('Lminus') ?>";
webFXTreeConfig.lPlusIcon		= "<?php echo $misc->icon('Lplus') ?>";
webFXTreeConfig.tIcon			= "<?php echo $misc->icon('T') ?>";
webFXTreeConfig.tMinusIcon		= "<?php echo $misc->icon('Tminus') ?>";
webFXTreeConfig.tPlusIcon		= "<?php echo $misc->icon('Tplus') ?>";
webFXTreeConfig.blankIcon		= "<?php echo $misc->icon('blank') ?>";
webFXTreeConfig.loadingIcon		= "<?php echo $misc->icon('Loading') ?>";
webFXTreeConfig.loadingText		= "<?php echo $lang['strloading'] ?>";
webFXTreeConfig.errorIcon		= "<?php echo $misc->icon('ObjectNotFound') ?>";
webFXTreeConfig.errorLoadingText = "<?php echo $lang['strerrorloading'] ?>";
webFXTreeConfig.reloadText		= "<?php echo $lang['strclicktoreload'] ?>";

// Set default target frame:
WebFXTreeAbstractNode.prototype.target = 'detail';

// Disable double click:
WebFXTreeAbstractNode.prototype._ondblclick = function(){}

var tree = new WebFXLoadTree("<?php echo $lang['strservers']; ?>", "servers.php?action=tree", "servers.php");

tree.write();
tree.setExpanded(true);

(function() {
	var btn = document.getElementById('toggleTreeBtn');
	var wrap = document.getElementById('browserTreeWrap');
	if (!btn || !wrap) return;

	var i18nTree = {
		toggle: <?php echo json_encode($toggleTreeLabel, $jsonFlags); ?>,
		expand: <?php echo json_encode($expandTreeLabel, $jsonFlags); ?>
	};

	function syncParent(collapsed) {
		try {
			if (window.parent && typeof window.parent.ppgSetBrowserCollapsed === 'function') {
				window.parent.ppgSetBrowserCollapsed(collapsed);
			}
		} catch (e) {}
	}

	function applyState(collapsed) {
		wrap.classList.toggle('is-collapsed', collapsed);
		document.body.classList.toggle('is-tree-collapsed', collapsed);
		btn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
		btn.setAttribute('title', collapsed ? i18nTree.expand : i18nTree.toggle);
		syncParent(collapsed);
	}

	var initialCollapsed = false;
	try {
		initialCollapsed = localStorage.getItem('ppg_browser_collapsed_v1') === '1';
	} catch (e) {}

	if (initialCollapsed) {
		applyState(true);
	}

	btn.addEventListener('click', function() {
		var next = !wrap.classList.contains('is-collapsed');
		applyState(next);
	});
})();

</script>
	</div>

<?php
   // Output footer
   echo "</div>\n";
   $misc->printFooter();

?>
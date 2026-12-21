<?php

	/**
	 * List indexes on a table
	 *
	 * $Id: indexes.php,v 1.46 2008/01/08 22:50:29 xzilla Exp $
	 */

	// Include application functions
	include_once('./libraries/lib.inc.php');
	include_once('./classes/class.select.php');

	$action = (isset($_REQUEST['action'])) ? $_REQUEST['action'] : '';

	function _indexesHeadExtra() {
		return '
		<script src="indexes.js" type="text/javascript"></script>
		<style type="text/css">
			.ppg-panel { background: var(--bg-surface, #fff); border: 1px solid var(--border-subtle, #e2e8f0); border-radius: var(--radius-md, 10px); padding: 12px 14px; margin-bottom: 12px; box-shadow: var(--shadow-sm, 0 1px 2px rgba(15,23,42,.06)); }
			.ppg-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-top: 10px; }
			.index-transfer-btns { display: flex; flex-direction: column; gap: 6px; align-items: center; justify-content: center; }
		</style>';
	}

	/**
	 * Show confirmation of cluster index and perform actual cluster
	 */
	function doClusterIndex($confirm) {
		global $data, $misc, $lang;

		if ($confirm) {
			$_REQUEST['analyze'] = true;

			$misc->printTrail('index');
			$misc->printTitle($lang['strclusterindex'], 'pg.index.cluster');

			echo "<div class=\"ppg-panel\">\n<p>", sprintf($lang['strconfcluster'], $misc->printVal($_REQUEST['index'])), "</p>\n";

			echo "<form action=\"indexes.php\" method=\"post\">\n";
			echo "<p><input type=\"checkbox\" id=\"analyze\" name=\"analyze\"", (isset($_REQUEST['analyze']) ? ' checked="checked"' : ''), " /><label for=\"analyze\">{$lang['stranalyze']}</label></p>\n";
			echo "<div class=\"ppg-actions\"><input type=\"hidden\" name=\"action\" value=\"cluster_index\" />\n";
			echo "<input type=\"hidden\" name=\"table\" value=\"", htmlspecialchars($_REQUEST['table'], ENT_QUOTES, 'UTF-8'), "\" />\n";
			echo "<input type=\"hidden\" name=\"index\" value=\"", htmlspecialchars($_REQUEST['index'], ENT_QUOTES, 'UTF-8'), "\" />\n";
			echo $misc->form;
			echo "<input type=\"submit\" name=\"cluster\" value=\"{$lang['strclusterindex']}\" />\n";
			echo "<input type=\"submit\" name=\"cancel\" value=\"{$lang['strcancel']}\" /></div>\n";
			echo "</form>\n</div>\n";
		} else {
			$status = $data->clusterIndex($_POST['table'], $_POST['index']);
			if ($status == 0) {
				if (isset($_POST['analyze'])) {
					$status = $data->analyzeDB($_POST['table']);
					doDefault($status == 0 ? ($lang['strclusteredgood'] . ' ' . $lang['stranalyzegood']) : $lang['stranalyzebad']);
				} else {
					doDefault($lang['strclusteredgood']);
				}
			} else {
				doDefault($lang['strclusteredbad']);
			}
		}
	}

	function doReindex() {
		global $data, $lang;

		$status = $data->reindex('INDEX', $_REQUEST['index']);
		doDefault($status == 0 ? $lang['strreindexgood'] : $lang['strreindexbad']);
	}

	/**
	 * Displays a screen where they can enter a new index
	 */
	function doCreateIndex($msg = '') {
		global $data, $misc, $lang;

		if (!isset($_POST['formIndexName'])) $_POST['formIndexName'] = '';
		if (!isset($_POST['formIndexType'])) $_POST['formIndexType'] = null;
		if (!isset($_POST['formWhere'])) $_POST['formWhere'] = '';
		if (!isset($_POST['formSpc'])) $_POST['formSpc'] = '';

		$attrs = $data->getTableAttributes($_REQUEST['table']);
		if ($data->hasTablespaces()) $tablespaces = $data->getTablespaces();

		$misc->printTrail('table');
		$misc->printTitle($lang['strcreateindex'], 'pg.index.create');
		$misc->printMsg($msg);

		$selColumns = new XHTML_select("TableColumnList", true, 10);
		$selColumns->set_style("width: 14em;");
		if ($attrs->recordCount() > 0) {
			while (!$attrs->EOF) {
				$selColumns->add(new XHTML_Option($attrs->fields['attname']));
				$attrs->moveNext();
			}
		}

		$selIndex = new XHTML_select("IndexColumnList[]", true, 10);
		$selIndex->set_style("width: 14em;");
		$selIndex->set_attribute("id", "IndexColumnList");
		$buttonAdd = new XHTML_Button("add", ">>");
		$buttonAdd->set_attribute("onclick", "buttonPressed(this);");
		$buttonAdd->set_attribute("type", "button");
		$buttonRemove = new XHTML_Button("remove", "<<");
		$buttonRemove->set_attribute("onclick", "buttonPressed(this);");
		$buttonRemove->set_attribute("type", "button");

		echo "<div class=\"ppg-panel\">\n<form onsubmit=\"doSelectAll();\" name=\"formIndex\" action=\"indexes.php\" method=\"post\">\n";
		echo "<div class=\"table-wrap\"><table>\n";
		echo "<tr><th class=\"data required\" colspan=\"3\">{$lang['strindexname']}</th></tr>";
		echo "<tr><td class=\"data1\" colspan=\"3\"><input type=\"text\" name=\"formIndexName\" size=\"32\" maxlength=\"{$data->_maxNameLen}\" value=\"",
			htmlspecialchars($_POST['formIndexName'], ENT_QUOTES, 'UTF-8'), "\" /></td></tr>";
		echo "<tr><th class=\"data\">{$lang['strtablecolumnlist']}</th><th class=\"data\">&nbsp;</th><th class=\"data required\">{$lang['strindexcolumnlist']}</th></tr>\n";
		echo "<tr><td class=\"data1\">" . $selColumns->fetch() . "</td>\n";
		echo "<td class=\"data1\" style=\"text-align: center\"><div class=\"index-transfer-btns\">" . $buttonAdd->fetch() . $buttonRemove->fetch() . "</div></td>";
		echo "<td class=\"data1\">" . $selIndex->fetch() . "</td></tr>\n";
		echo "</table></div>\n<br />\n";

		echo "<div class=\"table-wrap\"><table>\n";
		echo "<tr><th class=\"data left required\" scope=\"row\">{$lang['strindextype']}</th><td class=\"data1\"><select name=\"formIndexType\">";
		foreach ($data->typIndexes as $v) {
			echo "<option value=\"", htmlspecialchars($v, ENT_QUOTES, 'UTF-8'), "\"", ($v == $_POST['formIndexType']) ? ' selected="selected"' : '', ">", htmlspecialchars($v, ENT_QUOTES, 'UTF-8'), "</option>\n";
		}
		echo "</select></td></tr>\n";
		echo "<tr><th class=\"data left\" scope=\"row\"><label for=\"formUnique\">{$lang['strunique']}</label></th><td class=\"data1\"><input type=\"checkbox\" id=\"formUnique\" name=\"formUnique\"", (isset($_POST['formUnique']) ? ' checked="checked"' : ''), " /></td></tr>";
		echo "<tr><th class=\"data left\" scope=\"row\">{$lang['strwhere']}</th><td class=\"data1\">(<input name=\"formWhere\" size=\"32\" maxlength=\"{$data->_maxNameLen}\" value=\"",
			htmlspecialchars($_POST['formWhere'], ENT_QUOTES, 'UTF-8'), "\" />)</td></tr>";

		if ($data->hasTablespaces() && $tablespaces->recordCount() > 0) {
			echo "\t<tr><th class=\"data left\">{$lang['strtablespace']}</th><td class=\"data1\"><select name=\"formSpc\">\n<option value=\"\"", ($_POST['formSpc'] == '') ? ' selected="selected"' : '', "></option>\n";
			while (!$tablespaces->EOF) {
				$spcname = htmlspecialchars($tablespaces->fields['spcname'], ENT_QUOTES, 'UTF-8');
				echo "\t\t\t\t<option value=\"{$spcname}\"", ($spcname == $_POST['formSpc']) ? ' selected="selected"' : '', ">{$spcname}</option>\n";
				$tablespaces->moveNext();
			}
			echo "</select></td></tr>\n";
		}

		if ($data->hasConcurrentIndexBuild()) {
			echo "<tr><th class=\"data left\" scope=\"row\"><label for=\"formConcur\">{$lang['strconcurrently']}</label></th><td class=\"data1\"><input type=\"checkbox\" id=\"formConcur\" name=\"formConcur\"", (isset($_POST['formConcur']) ? ' checked="checked"' : ''), " /></td></tr>";
		}
		echo "</table></div>\n";

		echo "<div class=\"ppg-actions\"><input type=\"hidden\" name=\"action\" value=\"save_create_index\" />\n", $misc->form;
		echo "<input type=\"hidden\" name=\"table\" value=\"", htmlspecialchars($_REQUEST['table'], ENT_QUOTES, 'UTF-8'), "\" />\n";
		echo "<input type=\"submit\" value=\"{$lang['strcreate']}\" />\n";
		echo "<input type=\"submit\" name=\"cancel\" value=\"{$lang['strcancel']}\" /></div>\n";
		echo "</form>\n</div>\n";
	}

	/**
	 * Actually creates the new index in the database
	 */
	function doSaveCreateIndex() {
		global $data, $lang;

		if (!isset($_POST['formWhere'])) $_POST['formWhere'] = '';
		if (!isset($_POST['formSpc'])) $_POST['formSpc'] = null;

		if ($_POST['formIndexName'] == '') doCreateIndex($lang['strindexneedsname']);
		elseif (!isset($_POST['IndexColumnList']) || $_POST['IndexColumnList'] == '') doCreateIndex($lang['strindexneedscols']);
		else {
			$status = $data->createIndex($_POST['formIndexName'], $_POST['table'], $_POST['IndexColumnList'],
				$_POST['formIndexType'], isset($_POST['formUnique']), $_POST['formWhere'], $_POST['formSpc'],
				isset($_POST['formConcur']));
			doDefault($status == 0 ? $lang['strindexcreated'] : $lang['strindexcreatedbad']);
		}
	}

	/**
	 * Show confirmation of drop index and perform actual drop
	 */
	function doDropIndex($confirm) {
		global $data, $misc, $lang;

		if ($confirm) {
			$misc->printTrail('index');
			$misc->printTitle($lang['strdrop'], 'pg.index.drop');

			echo "<div class=\"ppg-panel\">\n<p>", sprintf($lang['strconfdropindex'], $misc->printVal($_REQUEST['index'])), "</p>\n";
			echo "<form action=\"indexes.php\" method=\"post\">\n";
			echo "<input type=\"hidden\" name=\"action\" value=\"drop_index\" />\n";
			echo "<input type=\"hidden\" name=\"table\" value=\"", htmlspecialchars($_REQUEST['table'], ENT_QUOTES, 'UTF-8'), "\" />\n";
			echo "<input type=\"hidden\" name=\"index\" value=\"", htmlspecialchars($_REQUEST['index'], ENT_QUOTES, 'UTF-8'), "\" />\n";
			echo $misc->form;
			echo "<p><input type=\"checkbox\" id=\"cascade\" name=\"cascade\" /> <label for=\"cascade\">{$lang['strcascade']}</label></p>\n";
			echo "<div class=\"ppg-actions\"><input type=\"submit\" name=\"drop\" value=\"{$lang['strdrop']}\" />\n";
			echo "<input type=\"submit\" name=\"cancel\" value=\"{$lang['strcancel']}\" /></div>\n";
			echo "</form>\n</div>\n";
		} else {
			$status = $data->dropIndex($_POST['index'], isset($_POST['cascade']));
			doDefault($status == 0 ? $lang['strindexdropped'] : $lang['strindexdroppedbad']);
		}
	}

	function doDefault($msg = '') {
		global $data, $misc, $lang;

		function indPre(&$rowdata, $actions) {
			global $data, $lang;
			if ($data->phpBool($rowdata->fields['indisprimary'])) {
				$rowdata->fields['+constraints'] = $lang['strprimarykey'];
				$actions['drop']['disable'] = true;
			} elseif ($data->phpBool($rowdata->fields['indisunique'])) {
				$rowdata->fields['+constraints'] = $lang['struniquekey'];
				$actions['drop']['disable'] = true;
			} else {
				$rowdata->fields['+constraints'] = '';
			}
			return $actions;
		}

		$misc->printTrail('table');
		$misc->printTabs('table', 'indexes');
		$misc->printMsg($msg);

		$indexes = $data->getIndexes($_REQUEST['table']);

		$columns = array(
			'index' => array('title' => $lang['strname'], 'field' => field('indname')),
			'definition' => array('title' => $lang['strdefinition'], 'field' => field('inddef')),
			'constraints' => array('title' => $lang['strconstraints'], 'field' => field('+constraints'), 'type' => 'verbatim', 'params' => array('align' => 'center')),
			'clustered' => array('title' => $lang['strclustered'], 'field' => field('indisclustered'), 'type' => 'yesno'),
			'actions' => array('title' => $lang['stractions']),
			'comment' => array('title' => $lang['strcomment'], 'field' => field('idxcomment')),
		);

		$actions = array(
			'cluster' => array('content' => $lang['strclusterindex'], 'attr' => array('href' => array('url' => 'indexes.php', 'urlvars' => array('action' => 'confirm_cluster_index', 'table' => $_REQUEST['table'], 'index' => field('indname'))))),
			'reindex' => array('content' => $lang['strreindex'], 'attr' => array('href' => array('url' => 'indexes.php', 'urlvars' => array('action' => 'reindex', 'table' => $_REQUEST['table'], 'index' => field('indname'))))),
			'drop' => array('content' => $lang['strdrop'], 'attr' => array('href' => array('url' => 'indexes.php', 'urlvars' => array('action' => 'confirm_drop_index', 'table' => $_REQUEST['table'], 'index' => field('indname')))))
		);

		$misc->printTable($indexes, $columns, $actions, 'indexes-indexes', $lang['strnoindexes'], 'indPre');

		$misc->printNavLinks(array(
			'create' => array('attr' => array('href' => array('url' => 'indexes.php', 'urlvars' => array('action' => 'create_index', 'server' => $_REQUEST['server'], 'database' => $_REQUEST['database'], 'schema' => $_REQUEST['schema'], 'table' => $_REQUEST['table']))), 'content' => $lang['strcreateindex'])
		), 'indexes-indexes', get_defined_vars());
	}

	function doTree() {
		global $misc, $data;
		$indexes = $data->getIndexes($_REQUEST['table']);
		function getIcon($f) {
			if ($f['indisprimary'] == 't') return 'PrimaryKey';
			if ($f['indisunique'] == 't') return 'UniqueConstraint';
			return 'Index';
		}
		$attrs = array('text' => field('indname'), 'icon' => callback('getIcon'));
		$misc->printTree($indexes, $attrs, 'indexes');
		exit;
	}

	if ($action == 'tree') doTree();

	$misc->printHeader($lang['strindexes'], _indexesHeadExtra());

	if ($action == 'create_index' || $action == 'save_create_index')
		echo "<body onload=\"init();\">";
	else
		$misc->printBody();

	switch ($action) {
		case 'cluster_index': if (isset($_POST['cluster'])) doClusterIndex(false); else doDefault(); break;
		case 'confirm_cluster_index': doClusterIndex(true); break;
		case 'reindex': doReindex(); break;
		case 'save_create_index': if (isset($_POST['cancel'])) doDefault(); else doSaveCreateIndex(); break;
		case 'create_index': doCreateIndex(); break;
		case 'drop_index': if (isset($_POST['drop'])) doDropIndex(false); else doDefault(); break;
		case 'confirm_drop_index': doDropIndex(true); break;
		default: doDefault(); break;
	}

	$misc->printFooter();
?>
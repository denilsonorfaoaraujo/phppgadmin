<?php

	/**
	 * List views in a database
	 *
	 * $Id: viewproperties.php,v 1.34 2007/12/11 14:17:17 ioguix Exp $
	 */

	// Include application functions
	include_once('./libraries/lib.inc.php');

	$action = (isset($_REQUEST['action'])) ? $_REQUEST['action'] : '';

	function _viewPropsHeadExtra() {
		return '
		<style type="text/css">
			.ppg-panel { background: var(--bg-surface, #fff); border: 1px solid var(--border-subtle, #e2e8f0); border-radius: var(--radius-md, 10px); padding: 12px 14px; margin-bottom: 12px; box-shadow: var(--shadow-sm, 0 1px 2px rgba(15,23,42,.06)); }
			.ppg-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-top: 10px; }
			.sql-editor { width: 100%; font-family: var(--font-mono, monospace); font-size: 12.5px; line-height: 1.5; padding: 8px 10px; border: 1px solid var(--border-color, #cbd5e1); border-radius: var(--radius-sm, 6px); resize: vertical; }
		</style>';
	}

	function doSaveEdit() {
		global $data, $lang;
		$status = $data->setView($_POST['view'], $_POST['formDefinition'], $_POST['formComment']);
		if ($status == 0) doDefinition($lang['strviewupdated']);
		else doEdit($lang['strviewupdatedbad']);
	}

	function doEdit($msg = '') {
		global $data, $misc, $lang;

		$misc->printTrail('view');
		$misc->printTitle($lang['stredit'], 'pg.view.alter');
		$misc->printMsg($msg);

		$viewdata = $data->getView($_REQUEST['view']);
		if ($viewdata->recordCount() > 0) {
			if (!isset($_POST['formDefinition'])) {
				$_POST['formDefinition'] = $viewdata->fields['vwdefinition'];
				$_POST['formComment'] = $viewdata->fields['relcomment'];
			}

			echo "<div class=\"ppg-panel\">\n<form action=\"viewproperties.php\" method=\"post\">\n<div class=\"table-wrap\"><table style=\"width: 100%\">\n";
			echo "\t<tr><th class=\"data left required\">{$lang['strdefinition']}</th><td class=\"data1\"><textarea class=\"sql-editor\" rows=\"20\" cols=\"50\" name=\"formDefinition\">", htmlspecialchars($_POST['formDefinition'], ENT_QUOTES, 'UTF-8'), "</textarea></td></tr>\n";
			echo "\t<tr><th class=\"data left\">{$lang['strcomment']}</th><td class=\"data1\"><textarea rows=\"3\" cols=\"32\" name=\"formComment\">", htmlspecialchars($_POST['formComment'], ENT_QUOTES, 'UTF-8'), "</textarea></td></tr>\n";
			echo "</table></div>\n";
			echo "<div class=\"ppg-actions\"><input type=\"hidden\" name=\"action\" value=\"save_edit\" />\n";
			echo "<input type=\"hidden\" name=\"view\" value=\"", htmlspecialchars($_REQUEST['view'], ENT_QUOTES, 'UTF-8'), "\" />\n";
			echo $misc->form;
			echo "<input type=\"submit\" value=\"{$lang['stralter']}\" />\n";
			echo "<input type=\"submit\" name=\"cancel\" value=\"{$lang['strcancel']}\" /></div>\n";
			echo "</form>\n</div>\n";
		} else {
			echo "<p>{$lang['strnodata']}</p>\n";
		}
	}

	function doExport($msg = '') {
		global $data, $misc, $lang;

		$misc->printTrail('view');
		$misc->printTabs('view', 'export');
		$misc->printMsg($msg);

		echo "<div class=\"ppg-panel\">\n<form action=\"dataexport.php\" method=\"post\">\n<div class=\"table-wrap\"><table>\n";
		echo "<tr><th class=\"data\">{$lang['strformat']}</th><th class=\"data\" colspan=\"2\">{$lang['stroptions']}</th></tr>\n";
		echo "<tr><th class=\"data left\"><input type=\"radio\" id=\"what2\" name=\"what\" value=\"structureonly\" checked=\"checked\" /><label for=\"what2\">{$lang['strstructureonly']}</label></th><td><label for=\"s_clean\">{$lang['strdrop']}</label></td><td><input type=\"checkbox\" id=\"s_clean\" name=\"s_clean\" /></td></tr>\n";
		echo "</table></div>\n";

		echo "<h3>{$lang['stroptions']}</h3>\n";
		echo "<p><input type=\"radio\" id=\"output1\" name=\"output\" value=\"show\" checked=\"checked\" /><label for=\"output1\">{$lang['strshow']}</label>\n";
		echo "<br/><input type=\"radio\" id=\"output2\" name=\"output\" value=\"download\" /><label for=\"output2\">{$lang['strdownload']}</label></p>\n";

		echo "<div class=\"ppg-actions\"><input type=\"hidden\" name=\"action\" value=\"export\" />\n";
		echo $misc->form;
		echo "<input type=\"hidden\" name=\"subject\" value=\"view\" />\n";
		echo "<input type=\"hidden\" name=\"view\" value=\"", htmlspecialchars($_REQUEST['view'], ENT_QUOTES, 'UTF-8'), "\" />\n";
		echo "<input type=\"submit\" value=\"{$lang['strexport']}\" /></div>\n";
		echo "</form>\n</div>\n";
	}

	function doDefinition($msg = '') {
		global $data, $misc, $lang;

		$vdata = $data->getView($_REQUEST['view']);
		$misc->printTrail('view');
		$misc->printTabs('view', 'definition');
		$misc->printMsg($msg);

		if ($vdata->recordCount() > 0) {
			if ($vdata->fields['relcomment'] !== null)
				echo "<p class=\"comment\">", $misc->printVal($vdata->fields['relcomment']), "</p>\n";

			echo "<div class=\"ppg-panel\"><div class=\"table-wrap\"><table style=\"width: 100%\">\n";
			echo "<tr><th class=\"data\">{$lang['strdefinition']}</th></tr>\n";
			echo "<tr><td class=\"data1\">", $misc->printVal($vdata->fields['vwdefinition']), "</td></tr>\n";
			echo "</table></div></div>\n";
		} else {
			echo "<p>{$lang['strnodata']}</p>\n";
		}

		$misc->printNavLinks(array('alter' => array(
			'attr' => array('href' => array('url' => 'viewproperties.php', 'urlvars' => array('action' => 'edit', 'server' => $_REQUEST['server'], 'database' => $_REQUEST['database'], 'schema' => $_REQUEST['schema'], 'view' => $_REQUEST['view']))),
			'content' => $lang['stralter']
		)), 'viewproperties-definition', get_defined_vars());
	}

	function doProperties($msg = '') {
		global $data, $misc, $lang;
		if (!isset($_REQUEST['stage'])) $_REQUEST['stage'] = 1;

		switch ($_REQUEST['stage']) {
			case 1:
				$misc->printTrail('column');
				$misc->printTitle($lang['stralter'], 'pg.column.alter');
				$misc->printMsg($msg);

				echo "<div class=\"ppg-panel\">\n<form action=\"viewproperties.php\" method=\"post\">\n<div class=\"table-wrap\"><table>\n";
				echo "<tr><th class=\"data required\">{$lang['strname']}</th><th class=\"data required\">{$lang['strtype']}</th><th class=\"data\">{$lang['strdefault']}</th><th class=\"data\">{$lang['strcomment']}</th></tr>";

				$column = $data->getTableAttributes($_REQUEST['view'], $_REQUEST['column']);
				if (!isset($_REQUEST['default'])) {
					$_REQUEST['field'] = $column->fields['attname'];
					$_REQUEST['default'] = $_REQUEST['olddefault'] = $column->fields['adsrc'];
					$_REQUEST['comment'] = $column->fields['comment'];
				}

				echo "<tr><td><input name=\"field\" size=\"32\" value=\"", htmlspecialchars($_REQUEST['field'], ENT_QUOTES, 'UTF-8'), "\" /></td>";
				echo "<td>", $misc->printVal($data->formatType($column->fields['type'], $column->fields['atttypmod'])), "</td>";
				echo "<td><input name=\"default\" size=\"20\" value=\"", htmlspecialchars($_REQUEST['default'], ENT_QUOTES, 'UTF-8'), "\" /></td>";
				echo "<td><input name=\"comment\" size=\"32\" value=\"", htmlspecialchars($_REQUEST['comment'], ENT_QUOTES, 'UTF-8'), "\" /></td></tr>\n";
				echo "</table></div>\n";
				echo "<div class=\"ppg-actions\"><input type=\"hidden\" name=\"action\" value=\"properties\" /><input type=\"hidden\" name=\"stage\" value=\"2\" />\n";
				echo $misc->form;
				echo "<input type=\"hidden\" name=\"view\" value=\"", htmlspecialchars($_REQUEST['view'], ENT_QUOTES, 'UTF-8'), "\" /><input type=\"hidden\" name=\"column\" value=\"", htmlspecialchars($_REQUEST['column'], ENT_QUOTES, 'UTF-8'), "\" /><input type=\"hidden\" name=\"olddefault\" value=\"", htmlspecialchars($_REQUEST['olddefault'], ENT_QUOTES, 'UTF-8'), "\" />\n";
				echo "<input type=\"submit\" value=\"{$lang['stralter']}\" /><input type=\"submit\" name=\"cancel\" value=\"{$lang['strcancel']}\" /></div>\n</form></div>\n";
				break;

			case 2:
				if (trim($_REQUEST['field']) == '') { $_REQUEST['stage'] = 1; doProperties($lang['strcolneedsname']); return; }
				$status = $data->alterColumn($_REQUEST['view'], $_REQUEST['column'], $_REQUEST['field'], false, false, $_REQUEST['default'], $_REQUEST['olddefault'], '', '', '', '', $_REQUEST['comment']);
				if ($status == 0) doDefault($lang['strcolumnaltered']);
				else { $_REQUEST['stage'] = 1; doProperties($lang['strcolumnalteredbad']); }
				break;

			default:
				echo "<p>{$lang['strinvalidparam']}</p>\n";
		}
	}

	function doAlter($confirm = false, $msg = '') {
		global $data, $misc, $lang, $_reload_browser;
		if ($confirm) {
			$misc->printTrail('view');
			$misc->printTitle($lang['stralter'], 'pg.view.alter');
			$misc->printMsg($msg);

			$view = $data->getView($_REQUEST['view']);
			if ($view->recordCount() > 0) {
				if (!isset($_POST['name'])) $_POST['name'] = $view->fields['relname'];
				if (!isset($_POST['owner'])) $_POST['owner'] = $view->fields['relowner'];
				if (!isset($_POST['newschema'])) $_POST['newschema'] = $view->fields['nspname'];
				if (!isset($_POST['comment'])) $_POST['comment'] = $view->fields['relcomment'];

				echo "<div class=\"ppg-panel\">\n<form action=\"viewproperties.php\" method=\"post\">\n<div class=\"table-wrap\"><table>\n";
				echo "<tr><th class=\"data left required\">{$lang['strname']}</th><td class=\"data1\"><input name=\"name\" size=\"32\" maxlength=\"{$data->_maxNameLen}\" value=\"", htmlspecialchars($_POST['name'], ENT_QUOTES, 'UTF-8'), "\" /></td></tr>\n";

				if ($data->isSuperUser()) {
					$users = $data->getUsers();
					echo "<tr><th class=\"data left required\">{$lang['strowner']}</th><td class=\"data1\"><select name=\"owner\">";
					while (!$users->EOF) {
						$uname = $users->fields['usename'];
						echo "<option value=\"", htmlspecialchars($uname, ENT_QUOTES, 'UTF-8'), "\"", ($uname == $_POST['owner']) ? ' selected="selected"' : '', ">", htmlspecialchars($uname, ENT_QUOTES, 'UTF-8'), "</option>\n";
						$users->moveNext();
					}
					echo "</select></td></tr>\n";
				}

				if ($data->hasAlterTableSchema()) {
					$schemas = $data->getSchemas();
					echo "<tr><th class=\"data left required\">{$lang['strschema']}</th><td class=\"data1\"><select name=\"newschema\">";
					while (!$schemas->EOF) {
						$schema = $schemas->fields['nspname'];
						echo "<option value=\"", htmlspecialchars($schema, ENT_QUOTES, 'UTF-8'), "\"", ($schema == $_POST['newschema']) ? ' selected="selected"' : '', ">", htmlspecialchars($schema, ENT_QUOTES, 'UTF-8'), "</option>\n";
						$schemas->moveNext();
					}
					echo "</select></td></tr>\n";
				}

				echo "<tr><th class=\"data left\">{$lang['strcomment']}</th><td class=\"data1\"><textarea rows=\"3\" cols=\"32\" name=\"comment\">", htmlspecialchars($_POST['comment'], ENT_QUOTES, 'UTF-8'), "</textarea></td></tr>\n";
				echo "</table></div>\n";
				echo "<div class=\"ppg-actions\"><input type=\"hidden\" name=\"action\" value=\"alter\" /><input type=\"hidden\" name=\"view\" value=\"", htmlspecialchars($_REQUEST['view'], ENT_QUOTES, 'UTF-8'), "\" />\n";
				echo $misc->form;
				echo "<input type=\"submit\" name=\"alter\" value=\"{$lang['stralter']}\" /><input type=\"submit\" name=\"cancel\" value=\"{$lang['strcancel']}\" /></div>\n</form></div>\n";
			} else {
				echo "<p>{$lang['strnodata']}</p>\n";
			}
		} else {
			if (!isset($_POST['owner'])) $_POST['owner'] = '';
			if (!isset($_POST['newschema'])) $_POST['newschema'] = null;
			$status = $data->alterView($_POST['view'], $_POST['name'], $_POST['owner'], $_POST['newschema'], $_POST['comment']);
			if ($status == 0) {
				if ($_POST['view'] != $_POST['name']) { $_REQUEST['view'] = $_POST['name']; $_reload_browser = true; }
				if (!empty($_POST['newschema']) && ($_POST['newschema'] != $data->_schema)) { $misc->setCurrentSchema($_POST['newschema']); $_reload_browser = true; }
				doDefault($lang['strviewaltered']);
			} else {
				doAlter(true, $lang['strviewalteredbad']);
			}
		}
	}

	function doTree() {
		global $misc, $data;
		$reqvars = $misc->getRequestVars('column');
		$columns = $data->getTableAttributes($_REQUEST['view']);
		$attrs = array(
			'text' => field('attname'),
			'action' => url('colproperties.php', $reqvars, array('view' => $_REQUEST['view'], 'column' => field('attname'))),
			'icon' => 'Column',
			'iconAction' => url('display.php', $reqvars, array('view' => $_REQUEST['view'], 'column' => field('attname'), 'query' => replace('SELECT "%column%", count(*) AS "count" FROM %view% GROUP BY "%column%" ORDER BY "%column%"', array('%column%' => field('attname'), '%view%' => $_REQUEST['view'])))),
			'toolTip' => field('comment')
		);
		$misc->printTree($columns, $attrs, 'viewcolumns');
		exit;
	}

	if ($action == 'tree') doTree();

	function doDefault($msg = '') {
		global $data, $misc, $lang;
		function attPre(&$rowdata) {
			global $data;
			$rowdata->fields['+type'] = $data->formatType($rowdata->fields['type'], $rowdata->fields['atttypmod']);
		}

		$misc->printTrail('view');
		$misc->printTabs('view', 'columns');
		$misc->printMsg($msg);

		$vdata = $data->getView($_REQUEST['view']);
		$attrs = $data->getTableAttributes($_REQUEST['view']);

		if ($vdata->fields['relcomment'] !== null)
			echo "<p class=\"comment\">", $misc->printVal($vdata->fields['relcomment']), "</p>\n";

		$columns = array(
			'column' => array('title' => $lang['strcolumn'], 'field' => field('attname'), 'url' => "colproperties.php?subject=column&amp;{$misc->href}&amp;view=".urlencode($_REQUEST['view'])."&amp;", 'vars' => array('column' => 'attname')),
			'type' => array('title' => $lang['strtype'], 'field' => field('+type')),
			'default' => array('title' => $lang['strdefault'], 'field' => field('adsrc')),
			'actions' => array('title' => $lang['stractions']),
			'comment' => array('title' => $lang['strcomment'], 'field' => field('comment')),
		);
		$actions = array(
			'alter' => array('content' => $lang['stralter'], 'attr' => array('href' => array('url' => 'viewproperties.php', 'urlvars' => array('action' => 'properties', 'view' => $_REQUEST['view'], 'column' => field('attname')))))
		);
		$misc->printTable($attrs, $columns, $actions, 'viewproperties-viewproperties', null, 'attPre');

		echo "<br />\n";

		$navlinks = array(
			'browse' => array('attr' => array('href' => array('url' => 'display.php', 'urlvars' => array('server' => $_REQUEST['server'], 'database' => $_REQUEST['database'], 'schema' => $_REQUEST['schema'], 'view' => $_REQUEST['view'], 'subject' => 'view', 'return' => 'view'))), 'content' => $lang['strbrowse']),
			'select' => array('attr' => array('href' => array('url' => 'views.php', 'urlvars' => array('action' => 'confselectrows', 'server' => $_REQUEST['server'], 'database' => $_REQUEST['database'], 'schema' => $_REQUEST['schema'], 'view' => $_REQUEST['view']))), 'content' => $lang['strselect']),
			'drop' => array('attr' => array('href' => array('url' => 'views.php', 'urlvars' => array('action' => 'confirm_drop', 'server' => $_REQUEST['server'], 'database' => $_REQUEST['database'], 'schema' => $_REQUEST['schema'], 'view' => $_REQUEST['view']))), 'content' => $lang['strdrop']),
			'alter' => array('attr' => array('href' => array('url' => 'viewproperties.php', 'urlvars' => array('action' => 'confirm_alter', 'server' => $_REQUEST['server'], 'database' => $_REQUEST['database'], 'schema' => $_REQUEST['schema'], 'view' => $_REQUEST['view']))), 'content' => $lang['stralter'])
		);
		$misc->printNavLinks($navlinks, 'viewproperties-viewproperties', get_defined_vars());
	}

	$misc->printHeader($lang['strviews'] . ' - ' . $_REQUEST['view'], _viewPropsHeadExtra());
	$misc->printBody();

	switch ($action) {
		case 'save_edit': if (isset($_POST['cancel'])) doDefinition(); else doSaveEdit(); break;
		case 'edit': doEdit(); break;
		case 'export': doExport(); break;
		case 'definition': doDefinition(); break;
		case 'properties': if (isset($_POST['cancel'])) doDefault(); else doProperties(); break;
		case 'alter': if (isset($_POST['alter'])) doAlter(false); else doDefault(); break;
		case 'confirm_alter': doAlter(true); break;
		case 'drop': if (isset($_POST['drop'])) doDrop(false); else doDefault(); break;
		case 'confirm_drop': doDrop(true); break;
		default: doDefault(); break;
	}

	$misc->printFooter();
?>
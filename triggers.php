<?php

	/**
	 * List triggers on a table
	 *
	 * $Id: triggers.php,v 1.37 2007/09/19 14:42:12 ioguix Exp $
	 */

	// Include application functions
	include_once('./libraries/lib.inc.php');
	include_once('./classes/class.select.php');

	$action = (isset($_REQUEST['action'])) ? $_REQUEST['action'] : '';

	function _triggersHeadExtra() {
		return '
		<style type="text/css">
			.ppg-panel { background: var(--bg-surface, #fff); border: 1px solid var(--border-subtle, #e2e8f0); border-radius: var(--radius-md, 10px); padding: 12px 14px; margin-bottom: 12px; box-shadow: var(--shadow-sm, 0 1px 2px rgba(15,23,42,.06)); }
			.ppg-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-top: 10px; }
		</style>';
	}

	/**
	 * Function to save after altering a trigger
	 */
	function doSaveAlter() {
		global $data, $lang;

		$status = $data->alterTrigger($_POST['table'], $_POST['trigger'], $_POST['name']);
		doDefault($status == 0 ? $lang['strtriggeraltered'] : $lang['strtriggeralteredbad']);
	}

	/**
	 * Function to allow altering of a trigger
	 */
	function doAlter($msg = '') {
		global $data, $misc, $lang;

		$misc->printTrail('trigger');
		$misc->printTitle($lang['stralter'], 'pg.trigger.alter');
		$misc->printMsg($msg);

		$triggerdata = $data->getTrigger($_REQUEST['table'], $_REQUEST['trigger']);

		if ($triggerdata->recordCount() > 0) {
			if (!isset($_POST['name'])) $_POST['name'] = $triggerdata->fields['tgname'];

			echo "<div class=\"ppg-panel\">\n<form action=\"triggers.php\" method=\"post\">\n<div class=\"table-wrap\"><table>\n";
			echo "<tr><th class=\"data\">{$lang['strname']}</th>\n";
			echo "<td class=\"data1\"><input name=\"name\" size=\"32\" maxlength=\"{$data->_maxNameLen}\" value=\"",
				htmlspecialchars($_POST['name'], ENT_QUOTES, 'UTF-8'), "\" /></td></tr>\n";
			echo "</table></div>\n";
			echo "<div class=\"ppg-actions\"><input type=\"hidden\" name=\"action\" value=\"alter\" />\n";
			echo "<input type=\"hidden\" name=\"table\" value=\"", htmlspecialchars($_REQUEST['table'], ENT_QUOTES, 'UTF-8'), "\" />\n";
			echo "<input type=\"hidden\" name=\"trigger\" value=\"", htmlspecialchars($_REQUEST['trigger'], ENT_QUOTES, 'UTF-8'), "\" />\n";
			echo $misc->form;
			echo "<input type=\"submit\" name=\"alter\" value=\"{$lang['strok']}\" />\n";
			echo "<input type=\"submit\" name=\"cancel\" value=\"{$lang['strcancel']}\" /></div>\n";
			echo "</form>\n</div>\n";
		} else {
			echo "<p>{$lang['strnodata']}</p>\n";
		}
	}

	/**
	 * Show confirmation of drop and perform actual drop
	 */
	function doDrop($confirm) {
		global $data, $misc, $lang;

		if ($confirm) {
			$misc->printTrail('trigger');
			$misc->printTitle($lang['strdrop'], 'pg.trigger.drop');

			echo "<div class=\"ppg-panel\">\n<p>", sprintf($lang['strconfdroptrigger'], $misc->printVal($_REQUEST['trigger']),
				$misc->printVal($_REQUEST['table'])), "</p>\n";

			echo "<form action=\"triggers.php\" method=\"post\">\n";
			echo "<input type=\"hidden\" name=\"action\" value=\"drop\" />\n";
			echo "<input type=\"hidden\" name=\"table\" value=\"", htmlspecialchars($_REQUEST['table'], ENT_QUOTES, 'UTF-8'), "\" />\n";
			echo "<input type=\"hidden\" name=\"trigger\" value=\"", htmlspecialchars($_REQUEST['trigger'], ENT_QUOTES, 'UTF-8'), "\" />\n";
			echo $misc->form;
			echo "<p><input type=\"checkbox\" id=\"cascade\" name=\"cascade\" /> <label for=\"cascade\">{$lang['strcascade']}</label></p>\n";
			echo "<div class=\"ppg-actions\"><input type=\"submit\" name=\"yes\" value=\"{$lang['stryes']}\" />\n";
			echo "<input type=\"submit\" name=\"no\" value=\"{$lang['strno']}\" /></div>\n";
			echo "</form>\n</div>\n";
		} else {
			$status = $data->dropTrigger($_POST['trigger'], $_POST['table'], isset($_POST['cascade']));
			doDefault($status == 0 ? $lang['strtriggerdropped'] : $lang['strtriggerdroppedbad']);
		}
	}

	/**
	 * Show confirmation of enable trigger and perform enabling the trigger
	 */
	function doEnable($confirm) {
		global $data, $misc, $lang;

		if ($confirm) {
			$misc->printTrail('trigger');
			$misc->printTitle($lang['strenable'], 'pg.table.alter');

			echo "<div class=\"ppg-panel\">\n<p>", sprintf($lang['strconfenabletrigger'], $misc->printVal($_REQUEST['trigger']),
				$misc->printVal($_REQUEST['table'])), "</p>\n";

			echo "<form action=\"triggers.php\" method=\"post\">\n";
			echo "<input type=\"hidden\" name=\"action\" value=\"enable\" />\n";
			echo "<input type=\"hidden\" name=\"table\" value=\"", htmlspecialchars($_REQUEST['table'], ENT_QUOTES, 'UTF-8'), "\" />\n";
			echo "<input type=\"hidden\" name=\"trigger\" value=\"", htmlspecialchars($_REQUEST['trigger'], ENT_QUOTES, 'UTF-8'), "\" />\n";
			echo $misc->form;
			echo "<div class=\"ppg-actions\"><input type=\"submit\" name=\"yes\" value=\"{$lang['stryes']}\" />\n";
			echo "<input type=\"submit\" name=\"no\" value=\"{$lang['strno']}\" /></div>\n";
			echo "</form>\n</div>\n";
		} else {
			$status = $data->enableTrigger($_POST['trigger'], $_POST['table']);
			doDefault($status == 0 ? $lang['strtriggerenabled'] : $lang['strtriggerenabledbad']);
		}
	}

	/**
	 * Show confirmation of disable trigger and perform disabling the trigger
	 */
	function doDisable($confirm) {
		global $data, $misc, $lang;

		if ($confirm) {
			$misc->printTrail('trigger');
			$misc->printTitle($lang['strdisable'], 'pg.table.alter');

			echo "<div class=\"ppg-panel\">\n<p>", sprintf($lang['strconfdisabletrigger'], $misc->printVal($_REQUEST['trigger']),
				$misc->printVal($_REQUEST['table'])), "</p>\n";

			echo "<form action=\"triggers.php\" method=\"post\">\n";
			echo "<input type=\"hidden\" name=\"action\" value=\"disable\" />\n";
			echo "<input type=\"hidden\" name=\"table\" value=\"", htmlspecialchars($_REQUEST['table'], ENT_QUOTES, 'UTF-8'), "\" />\n";
			echo "<input type=\"hidden\" name=\"trigger\" value=\"", htmlspecialchars($_REQUEST['trigger'], ENT_QUOTES, 'UTF-8'), "\" />\n";
			echo $misc->form;
			echo "<div class=\"ppg-actions\"><input type=\"submit\" name=\"yes\" value=\"{$lang['stryes']}\" />\n";
			echo "<input type=\"submit\" name=\"no\" value=\"{$lang['strno']}\" /></div>\n";
			echo "</form>\n</div>\n";
		} else {
			$status = $data->disableTrigger($_POST['trigger'], $_POST['table']);
			doDefault($status == 0 ? $lang['strtriggerdisabled'] : $lang['strtriggerdisabledbad']);
		}
	}

	/**
	 * Let them create s.th.
	 */
	function doCreate($msg = '') {
		global $data, $misc, $lang;

		$misc->printTrail('table');
		$misc->printTitle($lang['strcreatetrigger'], 'pg.trigger.create');
		$misc->printMsg($msg);

		$funcs = $data->getTriggerFunctions();
		if ($funcs->recordCount() == 0) {
			doDefault($lang['strnofunctions']);
			return;
		}

		$sel0 = new XHTML_Select('formFunction');
		while (!$funcs->EOF) {
			$sel0->add(new XHTML_Option($funcs->fields['proname']));
			$funcs->moveNext();
		}

		$sel1 = new XHTML_Select('formExecTime');
		$sel1->set_data($data->triggerExecTimes);

		$sel2 = new XHTML_Select('formEvent');
		$sel2->set_data($data->triggerEvents);

		$sel3 = new XHTML_Select('formFrequency');
		$sel3->set_data($data->triggerFrequency);

		echo "<div class=\"ppg-panel\">\n<form action=\"triggers.php\" method=\"post\">\n<div class=\"table-wrap\"><table>\n";
		echo "<tr><th class=\"data\">{$lang['strname']}</th><th class=\"data\">{$lang['strwhen']}</th></tr>\n";
		echo "<tr><td class=\"data1\"><input type=\"text\" name=\"formTriggerName\" size=\"32\" /></td><td class=\"data1\">", $sel1->fetch(), "</td></tr>\n";
		echo "<tr><th class=\"data\">{$lang['strevent']}</th><th class=\"data\">{$lang['strforeach']}</th></tr>\n";
		echo "<tr><td class=\"data1\">", $sel2->fetch(), "</td><td class=\"data1\">", $sel3->fetch(), "</td></tr>\n";
		echo "<tr><th class=\"data\">{$lang['strfunction']}</th><th class=\"data\">{$lang['strarguments']}</th></tr>\n";
		echo "<tr><td class=\"data1\">", $sel0->fetch(), "</td><td class=\"data1\">(<input type=\"text\" name=\"formTriggerArgs\" size=\"32\" />)</td></tr>\n";
		echo "</table></div>\n";
		echo "<div class=\"ppg-actions\"><input type=\"submit\" value=\"{$lang['strcreate']}\" />\n";
		echo "<input type=\"submit\" name=\"cancel\" value=\"{$lang['strcancel']}\" /></div>\n";
		echo "<input type=\"hidden\" name=\"action\" value=\"save_create\" />\n";
		echo "<input type=\"hidden\" name=\"table\" value=\"", htmlspecialchars($_REQUEST['table'], ENT_QUOTES, 'UTF-8'), "\" />\n";
		echo $misc->form;
		echo "</form>\n</div>\n";
	}

	/**
	 * Actually creates the new trigger in the database
	 */
	function doSaveCreate() {
		global $data, $lang;

		if ($_POST['formFunction'] == '')
			doCreate($lang['strtriggerneedsfunc']);
		elseif ($_POST['formTriggerName'] == '')
			doCreate($lang['strtriggerneedsname']);
		elseif ($_POST['formEvent'] == '')
			doCreate();
		else {
			$status = $data->createTrigger($_POST['formTriggerName'], $_POST['table'],
				$_POST['formFunction'], $_POST['formExecTime'], $_POST['formEvent'],
				$_POST['formFrequency'], $_POST['formTriggerArgs']);
			doDefault($status == 0 ? $lang['strtriggercreated'] : $lang['strtriggercreatedbad']);
		}
	}

	/**
	 * List all the triggers on the table
	 */
	function doDefault($msg = '') {
		global $data, $misc, $lang;

		function tgPre(&$rowdata, $actions) {
			global $data;
			if (!$data->phpBool($rowdata->fields["tgenabled"])) {
				unset($actions['disable']);
			} else {
				unset($actions['enable']);
			}
			return $actions;
		}

		$misc->printTrail('table');
		$misc->printTabs('table', 'triggers');
		$misc->printMsg($msg);

		$triggers = $data->getTriggers($_REQUEST['table']);

		$columns = array(
			'trigger' => array('title' => $lang['strname'], 'field' => field('tgname')),
			'definition' => array('title' => $lang['strdefinition'], 'field' => field('tgdef')),
			'function' => array(
				'title' => $lang['strfunction'],
				'field' => field('proproto'),
				'url' => "functions.php?action=properties&amp;server=" . urlencode($_REQUEST['server']) . "&amp;database=" . urlencode($_REQUEST['database']) . "&amp;",
				'vars' => array('schema' => 'pronamespace', 'function' => 'proproto', 'function_oid' => 'prooid'),
			),
			'actions' => array('title' => $lang['stractions']),
		);

		$actions = array(
			'alter' => array('content' => $lang['stralter'], 'attr' => array('href' => array('url' => 'triggers.php', 'urlvars' => array('action' => 'confirm_alter', 'table' => $_REQUEST['table'], 'trigger' => field('tgname'))))),
			'drop' => array('content' => $lang['strdrop'], 'attr' => array('href' => array('url' => 'triggers.php', 'urlvars' => array('action' => 'confirm_drop', 'table' => $_REQUEST['table'], 'trigger' => field('tgname'))))),
		);
		if ($data->hasDisableTriggers()) {
			$actions['enable'] = array('content' => $lang['strenable'], 'attr' => array('href' => array('url' => 'triggers.php', 'urlvars' => array('action' => 'confirm_enable', 'table' => $_REQUEST['table'], 'trigger' => field('tgname')))));
			$actions['disable'] = array('content' => $lang['strdisable'], 'attr' => array('href' => array('url' => 'triggers.php', 'urlvars' => array('action' => 'confirm_disable', 'table' => $_REQUEST['table'], 'trigger' => field('tgname')))));
		}

		$misc->printTable($triggers, $columns, $actions, 'triggers-triggers', $lang['strnotriggers'], 'tgPre');

		$misc->printNavLinks(array('create' => array(
			'attr' => array('href' => array('url' => 'triggers.php', 'urlvars' => array('action' => 'create', 'server' => $_REQUEST['server'], 'database' => $_REQUEST['database'], 'schema' => $_REQUEST['schema'], 'table' => $_REQUEST['table']))),
			'content' => $lang['strcreatetrigger']
		)), 'triggers-triggers', get_defined_vars());
	}

	function doTree() {
		global $misc, $data;
		$triggers = $data->getTriggers($_REQUEST['table']);
		$attrs = array('text' => field('tgname'), 'icon' => 'Trigger');
		$misc->printTree($triggers, $attrs, 'triggers');
		exit;
	}

	if ($action == 'tree') doTree();

	$misc->printHeader($lang['strtables'] . ' - ' . $_REQUEST['table'] . ' - ' . $lang['strtriggers'], _triggersHeadExtra());
	$misc->printBody();

	switch ($action) {
		case 'alter': if (isset($_POST['alter'])) doSaveAlter(); else doDefault(); break;
		case 'confirm_alter': doAlter(); break;
		case 'confirm_enable': doEnable(true); break;
		case 'confirm_disable': doDisable(true); break;
		case 'save_create': if (isset($_POST['cancel'])) doDefault(); else doSaveCreate(); break;
		case 'create': doCreate(); break;
		case 'drop': if (isset($_POST['yes'])) doDrop(false); else doDefault(); break;
		case 'confirm_drop': doDrop(true); break;
		case 'enable': if (isset($_POST['yes'])) doEnable(false); else doDefault(); break;
		case 'disable': if (isset($_POST['yes'])) doDisable(false); else doDefault(); break;
		default: doDefault(); break;
	}

	$misc->printFooter();
?>
<?php

	/**
	 * Manage aggregates in a database
	 *
	 * $Id: aggregates.php,v 1.27 2008/01/19 13:46:15 ioguix Exp $
	 */

	// Include application functions
	include_once('./libraries/lib.inc.php');

	$action = (isset($_REQUEST['action'])) ? $_REQUEST['action'] : '';
	if (!isset($msg)) $msg = '';

	function _aggregatesHeadExtra() {
		return '
		<style type="text/css">
			.ppg-panel { background: var(--bg-surface, #fff); border: 1px solid var(--border-subtle, #e2e8f0); border-radius: var(--radius-md, 10px); padding: 12px 14px; margin-bottom: 12px; box-shadow: var(--shadow-sm, 0 1px 2px rgba(15,23,42,.06)); }
			.ppg-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-top: 10px; }
			.aggr-form-table { width: 100%; max-width: 720px; }
		</style>';
	}

	/**
	 * Actually creates the new aggregate in the database
	 */
	function doSaveCreate() {
		global $data, $lang, $_reload_browser;

		if (trim($_REQUEST['name']) == '') { doCreate($lang['straggrneedsname']); return; }
		elseif (trim($_REQUEST['basetype']) == '') { doCreate($lang['straggrneedsbasetype']); return; }
		elseif (trim($_REQUEST['sfunc']) == '') { doCreate($lang['straggrneedssfunc']); return; }
		elseif (trim($_REQUEST['stype']) == '') { doCreate($lang['straggrneedsstype']); return; }

		$status = $data->createAggregate($_REQUEST['name'], $_REQUEST['basetype'], $_REQUEST['sfunc'], $_REQUEST['stype'],
			$_REQUEST['ffunc'], $_REQUEST['initcond'], $_REQUEST['sortop'], $_REQUEST['aggrcomment']);

		if ($status == 0) {
			$_reload_browser = true;
			doDefault($lang['straggrcreated']);
		} else {
			doCreate($lang['straggrcreatedbad']);
		}
	}

	/**
	 * Displays a screen for create a new aggregate function
	 */
	function doCreate($msg = '') {
		global $data, $misc, $lang;

		foreach (array('name', 'basetype', 'sfunc', 'stype', 'ffunc', 'initcond', 'sortop', 'aggrcomment') as $k) {
			if (!isset($_REQUEST[$k])) $_REQUEST[$k] = '';
		}

		$misc->printTrail('schema');
		$misc->printTitle($lang['strcreateaggregate'], 'pg.aggregate.create');
		$misc->printMsg($msg);

		echo "<div class=\"ppg-panel\">\n<form action=\"aggregates.php\" method=\"post\">\n<div class=\"table-wrap\">\n<table class=\"aggr-form-table\">\n";
		echo "\t<tr><th class=\"data left required\">{$lang['strname']}</th><td class=\"data\"><input name=\"name\" size=\"32\" maxlength=\"{$data->_maxNameLen}\" value=\"", htmlspecialchars($_REQUEST['name'], ENT_QUOTES, 'UTF-8'), "\" /></td></tr>\n";
		echo "\t<tr><th class=\"data left required\">{$lang['straggrbasetype']}</th><td class=\"data\"><input name=\"basetype\" size=\"32\" maxlength=\"{$data->_maxNameLen}\" value=\"", htmlspecialchars($_REQUEST['basetype'], ENT_QUOTES, 'UTF-8'), "\" /></td></tr>\n";
		echo "\t<tr><th class=\"data left required\">{$lang['straggrsfunc']}</th><td class=\"data\"><input name=\"sfunc\" size=\"32\" maxlength=\"{$data->_maxNameLen}\" value=\"", htmlspecialchars($_REQUEST['sfunc'], ENT_QUOTES, 'UTF-8'), "\" /></td></tr>\n";
		echo "\t<tr><th class=\"data left required\">{$lang['straggrstype']}</th><td class=\"data\"><input name=\"stype\" size=\"32\" maxlength=\"{$data->_maxNameLen}\" value=\"", htmlspecialchars($_REQUEST['stype'], ENT_QUOTES, 'UTF-8'), "\" /></td></tr>\n";
		echo "\t<tr><th class=\"data left\">{$lang['straggrffunc']}</th><td class=\"data\"><input name=\"ffunc\" size=\"32\" maxlength=\"{$data->_maxNameLen}\" value=\"", htmlspecialchars($_REQUEST['ffunc'], ENT_QUOTES, 'UTF-8'), "\" /></td></tr>\n";
		echo "\t<tr><th class=\"data left\">{$lang['straggrinitcond']}</th><td class=\"data\"><input name=\"initcond\" size=\"32\" maxlength=\"{$data->_maxNameLen}\" value=\"", htmlspecialchars($_REQUEST['initcond'], ENT_QUOTES, 'UTF-8'), "\" /></td></tr>\n";
		echo "\t<tr><th class=\"data left\">{$lang['straggrsortop']}</th><td class=\"data\"><input name=\"sortop\" size=\"32\" maxlength=\"{$data->_maxNameLen}\" value=\"", htmlspecialchars($_REQUEST['sortop'], ENT_QUOTES, 'UTF-8'), "\" /></td></tr>\n";
		echo "\t<tr><th class=\"data left\">{$lang['strcomment']}</th><td><textarea name=\"aggrcomment\" rows=\"3\" cols=\"32\">", htmlspecialchars($_REQUEST['aggrcomment'], ENT_QUOTES, 'UTF-8'), "</textarea></td></tr>\n";
		echo "</table></div>\n";
		echo "<div class=\"ppg-actions\"><input type=\"hidden\" name=\"action\" value=\"save_create\" />\n", $misc->form;
		echo "<input type=\"submit\" value=\"{$lang['strcreate']}\" />\n<input type=\"submit\" name=\"cancel\" value=\"{$lang['strcancel']}\" /></div>\n</form></div>\n";
	}

	/**
	 * Function to save after altering an aggregate
	 */
	function doSaveAlter() {
		global $data, $lang;

		if (trim($_REQUEST['aggrname']) == '') { doAlter($lang['straggrneedsname']); return; }

		$status = $data->alterAggregate($_REQUEST['aggrname'], $_REQUEST['aggrtype'], $_REQUEST['aggrowner'],
			$_REQUEST['aggrschema'], $_REQUEST['aggrcomment'], $_REQUEST['newaggrname'], $_REQUEST['newaggrowner'],
			$_REQUEST['newaggrschema'], $_REQUEST['newaggrcomment']);
		if ($status == 0) doDefault($lang['straggraltered']);
		else doAlter($lang['straggralteredbad']);
	}

	/**
	 * Function to allow editing an aggregate function
	 */
	function doAlter($msg = '') {
		global $data, $misc, $lang;

		$misc->printTrail('aggregate');
		$misc->printTitle($lang['stralter'], 'pg.aggregate.alter');
		$misc->printMsg($msg);

		echo "<div class=\"ppg-panel\">\n<form action=\"aggregates.php\" method=\"post\">\n";
		$aggrdata = $data->getAggregate($_REQUEST['aggrname'], $_REQUEST['aggrtype']);
		if ($aggrdata->recordCount() > 0) {
			echo "<div class=\"table-wrap\"><table>\n";
			echo "\t<tr><th class=\"data required\">{$lang['strname']}</th><th class=\"data required\">{$lang['strowner']}</th><th class=\"data required\">{$lang['strschema']}</th></tr>\n";
			echo "\t<tr><td><input name=\"newaggrname\" size=\"32\" maxlength=\"32\" value=\"", htmlspecialchars($_REQUEST['aggrname'], ENT_QUOTES, 'UTF-8'), "\" /></td>";
			echo "<td><input name=\"newaggrowner\" size=\"32\" maxlength=\"32\" value=\"", htmlspecialchars($aggrdata->fields['usename'], ENT_QUOTES, 'UTF-8'), "\" /></td>";
			echo "<td><input name=\"newaggrschema\" size=\"32\" maxlength=\"32\" value=\"", htmlspecialchars($_REQUEST['schema'], ENT_QUOTES, 'UTF-8'), "\" /></td></tr>\n";
			echo "\t<tr><th class=\"data left\">{$lang['strcomment']}</th><td colspan=\"2\"><textarea name=\"newaggrcomment\" rows=\"3\" cols=\"32\">", htmlspecialchars($aggrdata->fields['aggrcomment'], ENT_QUOTES, 'UTF-8'), "</textarea></td></tr>\n";
			echo "</table></div>\n";
			echo "<div class=\"ppg-actions\"><input type=\"hidden\" name=\"action\" value=\"save_alter\" />\n", $misc->form;
			echo "<input type=\"hidden\" name=\"aggrname\" value=\"", htmlspecialchars($_REQUEST['aggrname'], ENT_QUOTES, 'UTF-8'), "\" />\n";
			echo "<input type=\"hidden\" name=\"aggrtype\" value=\"", htmlspecialchars($_REQUEST['aggrtype'], ENT_QUOTES, 'UTF-8'), "\" />\n";
			echo "<input type=\"hidden\" name=\"aggrowner\" value=\"", htmlspecialchars($aggrdata->fields['usename'], ENT_QUOTES, 'UTF-8'), "\" />\n";
			echo "<input type=\"hidden\" name=\"aggrschema\" value=\"", htmlspecialchars($_REQUEST['schema'], ENT_QUOTES, 'UTF-8'), "\" />\n";
			echo "<input type=\"hidden\" name=\"aggrcomment\" value=\"", htmlspecialchars($aggrdata->fields['aggrcomment'], ENT_QUOTES, 'UTF-8'), "\" />\n";
			echo "<input type=\"submit\" name=\"alter\" value=\"{$lang['stralter']}\" />\n<input type=\"submit\" name=\"cancel\" value=\"{$lang['strcancel']}\" /></div>\n";
		} else {
			echo "<p>{$lang['strnodata']}</p>\n<div class=\"ppg-actions\"><input type=\"submit\" name=\"cancel\" value=\"{$lang['strback']}\" /></div>\n";
		}
		echo "</form></div>\n";
	}

	/**
	 * Show confirmation of drop and perform actual drop of the aggregate function selected
	 */
	function doDrop($confirm) {
		global $data, $misc, $lang, $_reload_browser;

		if ($confirm) {
			$misc->printTrail('aggregate');
			$misc->printTitle($lang['strdrop'], 'pg.aggregate.drop');

			echo "<div class=\"ppg-panel\">\n<p>", sprintf($lang['strconfdropaggregate'], htmlspecialchars($_REQUEST['aggrname'], ENT_QUOTES, 'UTF-8')), "</p>\n";
			echo "<form action=\"aggregates.php\" method=\"post\">\n";
			echo "<p><input type=\"checkbox\" id=\"cascade\" name=\"cascade\" /> <label for=\"cascade\">{$lang['strcascade']}</label></p>\n";
			echo "<div class=\"ppg-actions\"><input type=\"hidden\" name=\"action\" value=\"drop\" />\n";
			echo "<input type=\"hidden\" name=\"aggrname\" value=\"", htmlspecialchars($_REQUEST['aggrname'], ENT_QUOTES, 'UTF-8'), "\" />\n";
			echo "<input type=\"hidden\" name=\"aggrtype\" value=\"", htmlspecialchars($_REQUEST['aggrtype'], ENT_QUOTES, 'UTF-8'), "\" />\n", $misc->form;
			echo "<input type=\"submit\" name=\"drop\" value=\"{$lang['strdrop']}\" />\n<input type=\"submit\" name=\"cancel\" value=\"{$lang['strcancel']}\" /></div>\n</form></div>\n";
		} else {
			$status = $data->dropAggregate($_POST['aggrname'], $_POST['aggrtype'], isset($_POST['cascade']));
			if ($status == 0) { $_reload_browser = true; doDefault($lang['straggregatedropped']); }
			else doDefault($lang['straggregatedroppedbad']);
		}
	}

	/**
	 * Show the properties of an aggregate
	 */
	function doProperties($msg = '') {
		global $data, $misc, $lang;

		$misc->printTrail('aggregate');
		$misc->printTitle($lang['strproperties'], 'pg.aggregate');
		$misc->printMsg($msg);

		$aggrdata = $data->getAggregate($_REQUEST['aggrname'], $_REQUEST['aggrtype']);

		if ($aggrdata->recordCount() > 0) {
			echo "<div class=\"ppg-panel\"><div class=\"table-wrap\">\n<table class=\"aggr-form-table\">\n";
			echo "<tr><th class=\"data left\">{$lang['strname']}</th><td class=\"data1\">", htmlspecialchars($_REQUEST['aggrname'], ENT_QUOTES, 'UTF-8'), "</td></tr>\n";
			echo "<tr><th class=\"data left\">{$lang['straggrbasetype']}</th><td class=\"data1\">", htmlspecialchars($_REQUEST['aggrtype'], ENT_QUOTES, 'UTF-8'), "</td></tr>\n";
			echo "<tr><th class=\"data left\">{$lang['straggrsfunc']}</th><td class=\"data1\">", htmlspecialchars($aggrdata->fields['aggtransfn'], ENT_QUOTES, 'UTF-8'), "</td></tr>\n";
			echo "<tr><th class=\"data left\">{$lang['straggrstype']}</th><td class=\"data1\">", htmlspecialchars($aggrdata->fields['aggstype'], ENT_QUOTES, 'UTF-8'), "</td></tr>\n";
			echo "<tr><th class=\"data left\">{$lang['straggrffunc']}</th><td class=\"data1\">", htmlspecialchars($aggrdata->fields['aggfinalfn'], ENT_QUOTES, 'UTF-8'), "</td></tr>\n";
			echo "<tr><th class=\"data left\">{$lang['straggrinitcond']}</th><td class=\"data1\">", htmlspecialchars($aggrdata->fields['agginitval'], ENT_QUOTES, 'UTF-8'), "</td></tr>\n";
			if ($data->hasAggregateSortOp()) {
				echo "<tr><th class=\"data left\">{$lang['straggrsortop']}</th><td class=\"data1\">", htmlspecialchars($aggrdata->fields['aggsortop'], ENT_QUOTES, 'UTF-8'), "</td></tr>\n";
			}
			echo "<tr><th class=\"data left\">{$lang['strowner']}</th><td class=\"data1\">", htmlspecialchars($aggrdata->fields['usename'], ENT_QUOTES, 'UTF-8'), "</td></tr>\n";
			echo "<tr><th class=\"data left\">{$lang['strcomment']}</th><td class=\"data1\">", $misc->printVal($aggrdata->fields['aggrcomment']), "</td></tr>\n";
			echo "</table></div></div>\n";
		} else {
			echo "<p>{$lang['strnodata']}</p>\n";
		}

		$navlinks = array(
			'showall' => array('attr' => array('href' => array('url' => 'aggregates.php', 'urlvars' => array('server' => $_REQUEST['server'], 'database' => $_REQUEST['database'], 'schema' => $_REQUEST['schema']))), 'content' => $lang['straggrshowall'])
		);
		if ($data->hasAlterAggregate()) {
			$navlinks['alter'] = array('attr' => array('href' => array('url' => 'aggregates.php', 'urlvars' => array('action' => 'alter', 'server' => $_REQUEST['server'], 'database' => $_REQUEST['database'], 'schema' => $_REQUEST['schema'], 'aggrname' => $_REQUEST['aggrname'], 'aggrtype' => $_REQUEST['aggrtype']))), 'content' => $lang['stralter']);
		}
		$navlinks['drop'] = array('attr' => array('href' => array('url' => 'aggregates.php', 'urlvars' => array('action' => 'confirm_drop', 'server' => $_REQUEST['server'], 'database' => $_REQUEST['database'], 'schema' => $_REQUEST['schema'], 'aggrname' => $_REQUEST['aggrname'], 'aggrtype' => $_REQUEST['aggrtype']))), 'content' => $lang['strdrop']);

		$misc->printNavLinks($navlinks, 'aggregates-properties', get_defined_vars());
	}

	/**
	 * Show default list of aggregate functions in the database
	 */
	function doDefault($msg = '') {
		global $data, $misc, $lang;

		$misc->printTrail('schema');
		$misc->printTabs('schema', 'aggregates');
		$misc->printMsg($msg);

		$aggregates = $data->getAggregates();

		$columns = array(
			'aggrname' => array('title' => $lang['strname'], 'field' => field('proname'), 'url' => "redirect.php?subject=aggregate&amp;action=properties&amp;{$misc->href}&amp;", 'vars' => array('aggrname' => 'proname', 'aggrtype' => 'proargtypes')),
			'aggrtype' => array('title' => $lang['strtype'], 'field' => field('proargtypes')),
			'aggrtransfn' => array('title' => $lang['straggrsfunc'], 'field' => field('aggtransfn')),
			'owner' => array('title' => $lang['strowner'], 'field' => field('usename')),
			'actions' => array('title' => $lang['stractions']),
			'comment' => array('title' => $lang['strcomment'], 'field' => field('aggrcomment')),
		);

		$actions = array(
			'alter' => array('content' => $lang['stralter'], 'attr' => array('href' => array('url' => 'aggregates.php', 'urlvars' => array('action' => 'alter', 'aggrname' => field('proname'), 'aggrtype' => field('proargtypes'))))),
			'drop' => array('content' => $lang['strdrop'], 'attr' => array('href' => array('url' => 'aggregates.php', 'urlvars' => array('action' => 'confirm_drop', 'aggrname' => field('proname'), 'aggrtype' => field('proargtypes')))))
		);
		if (!$data->hasAlterAggregate()) unset($actions['alter']);

		$misc->printTable($aggregates, $columns, $actions, 'aggregates-aggregates', $lang['strnoaggregates']);

		$misc->printNavLinks(array('create' => array(
			'attr' => array('href' => array('url' => 'aggregates.php', 'urlvars' => array('action' => 'create', 'server' => $_REQUEST['server'], 'database' => $_REQUEST['database'], 'schema' => $_REQUEST['schema']))),
			'content' => $lang['strcreateaggregate']
		)), 'aggregates-aggregates', get_defined_vars());
	}

	/**
	 * Generate XML for the browser tree.
	 */
	function doTree() {
		global $misc, $data;
		$aggregates = $data->getAggregates();
		$proto = concat(field('proname'), ' (', field('proargtypes'), ')');
		$reqvars = $misc->getRequestVars('aggregate');
		$attrs = array('text' => $proto, 'icon' => 'Aggregate', 'toolTip' => field('aggcomment'), 'action' => url('redirect.php', $reqvars, array('action' => 'properties', 'aggrname' => field('proname'), 'aggrtype' => field('proargtypes'))));
		$misc->printTree($aggregates, $attrs, 'aggregates');
		exit;
	}

	if ($action == 'tree') doTree();

	$misc->printHeader($lang['straggregates'], _aggregatesHeadExtra());
	$misc->printBody();

	switch ($action) {
		case 'create': doCreate(); break;
		case 'save_create': if (isset($_POST['cancel'])) doDefault(); else doSaveCreate(); break;
		case 'alter': doAlter(); break;
		case 'save_alter': if (isset($_POST['alter'])) doSaveAlter(); else doProperties(); break;
		case 'drop': if (isset($_POST['drop'])) doDrop(false); else doDefault(); break;
		case 'confirm_drop': doDrop(true); break;
		case 'properties': doProperties(); break;
		default: doDefault(); break;
	}

	$misc->printFooter();
?>
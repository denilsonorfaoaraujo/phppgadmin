<?php

	/**
	 * Manage domains in a database
	 *
	 * $Id: domains.php,v 1.34 2007/09/13 13:41:01 ioguix Exp $
	 */

	// Include application functions
	include_once('./libraries/lib.inc.php');

	$action = (isset($_REQUEST['action'])) ? $_REQUEST['action'] : '';
	if (!isset($msg)) $msg = '';

	function _domainsHeadExtra() {
		return '
		<style type="text/css">
			.ppg-panel { background: var(--bg-surface, #fff); border: 1px solid var(--border-subtle, #e2e8f0); border-radius: var(--radius-md, 10px); padding: 12px 14px; margin-bottom: 12px; box-shadow: var(--shadow-sm, 0 1px 2px rgba(15,23,42,.06)); }
			.ppg-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-top: 10px; }
			.domain-form-table { width: 100%; max-width: 640px; }
		</style>';
	}

	/**
	 * Function to save after altering a domain
	 */
	function doSaveAlter() {
		global $data, $lang;

		$status = $data->alterDomain($_POST['domain'], $_POST['domdefault'],
			isset($_POST['domnotnull']), $_POST['domowner']);
		if ($status == 0) doProperties($lang['strdomainaltered']);
		else doAlter($lang['strdomainalteredbad']);
	}

	/**
	 * Allow altering a domain
	 */
	function doAlter($msg = '') {
		global $data, $misc, $lang;

		$misc->printTrail('domain');
		$misc->printTitle($lang['stralter'], 'pg.domain.alter');
		$misc->printMsg($msg);

		$domaindata = $data->getDomain($_REQUEST['domain']);
		$users = $data->getUsers();

		if ($domaindata->recordCount() > 0) {
			if (!isset($_POST['domname'])) {
				$_POST['domtype'] = $domaindata->fields['domtype'];
				$_POST['domdefault'] = $domaindata->fields['domdef'];
				$domaindata->fields['domnotnull'] = $data->phpBool($domaindata->fields['domnotnull']);
				if ($domaindata->fields['domnotnull']) $_POST['domnotnull'] = 'on';
				$_POST['domowner'] = $domaindata->fields['domowner'];
			}

			echo "<div class=\"ppg-panel\">\n<form action=\"domains.php\" method=\"post\">\n<div class=\"table-wrap\">\n<table class=\"domain-form-table\">\n";
			echo "<tr><th class=\"data left required\" style=\"width: 120px\">{$lang['strname']}</th><td class=\"data1\">", $misc->printVal($domaindata->fields['domname']), "</td></tr>\n";
			echo "<tr><th class=\"data left required\">{$lang['strtype']}</th><td class=\"data1\">", $misc->printVal($domaindata->fields['domtype']), "</td></tr>\n";
			echo "<tr><th class=\"data left\"><label for=\"domnotnull\">{$lang['strnotnull']}</label></th><td class=\"data1\"><input type=\"checkbox\" id=\"domnotnull\" name=\"domnotnull\"", (isset($_POST['domnotnull']) ? ' checked="checked"' : ''), " /></td></tr>\n";
			echo "<tr><th class=\"data left\">{$lang['strdefault']}</th><td class=\"data1\"><input name=\"domdefault\" size=\"32\" value=\"", htmlspecialchars($_POST['domdefault'], ENT_QUOTES, 'UTF-8'), "\" /></td></tr>\n";
			echo "<tr><th class=\"data left required\">{$lang['strowner']}</th><td class=\"data1\"><select name=\"domowner\">";
			while (!$users->EOF) {
				$uname = $users->fields['usename'];
				echo "<option value=\"", htmlspecialchars($uname, ENT_QUOTES, 'UTF-8'), "\"", ($uname == $_POST['domowner']) ? ' selected="selected"' : '', ">", htmlspecialchars($uname, ENT_QUOTES, 'UTF-8'), "</option>\n";
				$users->moveNext();
			}
			echo "</select></td></tr>\n</table></div>\n";
			echo "<div class=\"ppg-actions\"><input type=\"hidden\" name=\"action\" value=\"save_alter\" /><input type=\"hidden\" name=\"domain\" value=\"", htmlspecialchars($_REQUEST['domain'], ENT_QUOTES, 'UTF-8'), "\" />\n", $misc->form;
			echo "<input type=\"submit\" name=\"alter\" value=\"{$lang['stralter']}\" />\n<input type=\"submit\" name=\"cancel\" value=\"{$lang['strcancel']}\" /></div>\n</form></div>\n";
		} else {
			echo "<p>{$lang['strnodata']}</p>\n";
		}
	}

	/**
	 * Confirm and then actually add a CHECK constraint
	 */
	function addCheck($confirm, $msg = '') {
		global $data, $misc, $lang;

		if (!isset($_POST['name'])) $_POST['name'] = '';
		if (!isset($_POST['definition'])) $_POST['definition'] = '';

		if ($confirm) {
			$misc->printTrail('domain'); $misc->printTitle($lang['straddcheck'], 'pg.constraint.check'); $misc->printMsg($msg);
			echo "<div class=\"ppg-panel\">\n<form action=\"domains.php\" method=\"post\">\n<div class=\"table-wrap\"><table>\n";
			echo "<tr><th class=\"data\">{$lang['strname']}</th><th class=\"data required\">{$lang['strdefinition']}</th></tr>\n";
			echo "<tr><td class=\"data1\"><input name=\"name\" size=\"16\" maxlength=\"{$data->_maxNameLen}\" value=\"", htmlspecialchars($_POST['name'], ENT_QUOTES, 'UTF-8'), "\" /></td>";
			echo "<td class=\"data1\">(<input name=\"definition\" size=\"32\" value=\"", htmlspecialchars($_POST['definition'], ENT_QUOTES, 'UTF-8'), "\" />)</td></tr>\n</table></div>\n";
			echo "<div class=\"ppg-actions\"><input type=\"hidden\" name=\"action\" value=\"save_add_check\" /><input type=\"hidden\" name=\"domain\" value=\"", htmlspecialchars($_REQUEST['domain'], ENT_QUOTES, 'UTF-8'), "\" />\n", $misc->form;
			echo "<input type=\"submit\" name=\"add\" value=\"{$lang['stradd']}\" />\n<input type=\"submit\" name=\"cancel\" value=\"{$lang['strcancel']}\" /></div>\n</form></div>\n";
		} else {
			if (trim($_POST['definition']) == '') addCheck(true, $lang['strcheckneedsdefinition']);
			else {
				$status = $data->addDomainCheckConstraint($_POST['domain'], $_POST['definition'], $_POST['name']);
				if ($status == 0) doProperties($lang['strcheckadded']);
				else addCheck(true, $lang['strcheckaddedbad']);
			}
		}
	}

	/**
	 * Show confirmation of drop constraint and perform actual drop
	 */
	function doDropConstraint($confirm, $msg = '') {
		global $data, $misc, $lang;

		if ($confirm) {
			$misc->printTrail('domain'); $misc->printTitle($lang['strdrop'], 'pg.constraint.drop'); $misc->printMsg($msg);
			echo "<div class=\"ppg-panel\">\n<p>", sprintf($lang['strconfdropconstraint'], $misc->printVal($_REQUEST['constraint']), $misc->printVal($_REQUEST['domain'])), "</p>\n";
			echo "<form action=\"domains.php\" method=\"post\">\n<input type=\"hidden\" name=\"action\" value=\"drop_con\" /><input type=\"hidden\" name=\"domain\" value=\"", htmlspecialchars($_REQUEST['domain'], ENT_QUOTES, 'UTF-8'), "\" /><input type=\"hidden\" name=\"constraint\" value=\"", htmlspecialchars($_REQUEST['constraint'], ENT_QUOTES, 'UTF-8'), "\" />\n", $misc->form;
			echo "<p><input type=\"checkbox\" id=\"cascade\" name=\"cascade\" /> <label for=\"cascade\">{$lang['strcascade']}</label></p>\n";
			echo "<div class=\"ppg-actions\"><input type=\"submit\" name=\"drop\" value=\"{$lang['strdrop']}\" />\n<input type=\"submit\" name=\"cancel\" value=\"{$lang['strcancel']}\" /></div>\n</form></div>\n";
		} else {
			$status = $data->dropDomainConstraint($_POST['domain'], $_POST['constraint'], isset($_POST['cascade']));
			if ($status == 0) doProperties($lang['strconstraintdropped']);
			else doDropConstraint(true, $lang['strconstraintdroppedbad']);
		}
	}

	/**
	 * Show properties for a domain. Allow manipulating constraints as well.
	 */
	function doProperties($msg = '') {
		global $data, $misc, $lang;

		$misc->printTrail('domain'); $misc->printTitle($lang['strproperties'], 'pg.domain'); $misc->printMsg($msg);
		$domaindata = $data->getDomain($_REQUEST['domain']);

		if ($domaindata->recordCount() > 0) {
			if ($domaindata->fields['domcomment'] !== null)
				echo "<p class=\"comment\">", $misc->printVal($domaindata->fields['domcomment']), "</p>\n";

			$domaindata->fields['domnotnull'] = $data->phpBool($domaindata->fields['domnotnull']);
			echo "<div class=\"ppg-panel\"><div class=\"table-wrap\">\n<table class=\"domain-form-table\">\n";
			echo "<tr><th class=\"data left\" style=\"width: 120px\">{$lang['strname']}</th><td class=\"data1\">", $misc->printVal($domaindata->fields['domname']), "</td></tr>\n";
			echo "<tr><th class=\"data left\">{$lang['strtype']}</th><td class=\"data1\">", $misc->printVal($domaindata->fields['domtype']), "</td></tr>\n";
			echo "<tr><th class=\"data left\">{$lang['strnotnull']}</th><td class=\"data1\">", ($domaindata->fields['domnotnull'] ? 'NOT NULL' : ''), "</td></tr>\n";
			echo "<tr><th class=\"data left\">{$lang['strdefault']}</th><td class=\"data1\">", $misc->printVal($domaindata->fields['domdef']), "</td></tr>\n";
			echo "<tr><th class=\"data left\">{$lang['strowner']}</th><td class=\"data1\">", $misc->printVal($domaindata->fields['domowner']), "</td></tr>\n";
			echo "</table></div></div>\n";

			echo "<h3>{$lang['strconstraints']}</h3>\n";
			if ($data->hasDomainConstraints()) {
				$domaincons = $data->getDomainConstraints($_REQUEST['domain']);
				$columns = array(
					'name' => array('title' => $lang['strname'], 'field' => field('conname')),
					'definition' => array('title' => $lang['strdefinition'], 'field' => field('consrc')),
					'actions' => array('title' => $lang['stractions']),
				);
				$actions = array('drop' => array('content' => $lang['strdrop'], 'attr' => array('href' => array('url' => 'domains.php', 'urlvars' => array('action' => 'confirm_drop_con', 'domain' => $_REQUEST['domain'], 'constraint' => field('conname'), 'type' => field('contype'))))));
				$misc->printTable($domaincons, $columns, $actions, 'domains-properties', $lang['strnodata']);
			}
		} else {
			echo "<p>{$lang['strnodata']}</p>\n";
		}

		$navlinks = array(
			'drop' => array('attr' => array('href' => array('url' => 'domains.php', 'urlvars' => array('action' => 'confirm_drop', 'server' => $_REQUEST['server'], 'database' => $_REQUEST['database'], 'schema' => $_REQUEST['schema'], 'domain' => $_REQUEST['domain']))), 'content' => $lang['strdrop'])
		);
		if ($data->hasAlterDomains()) {
			$navlinks['addcheck'] = array('attr' => array('href' => array('url' => 'domains.php', 'urlvars' => array('action' => 'add_check', 'server' => $_REQUEST['server'], 'database' => $_REQUEST['database'], 'schema' => $_REQUEST['schema'], 'domain' => $_REQUEST['domain']))), 'content' => $lang['straddcheck']);
			$navlinks['alter'] = array('attr' => array('href' => array('url' => 'domains.php', 'urlvars' => array('action' => 'alter', 'server' => $_REQUEST['server'], 'database' => $_REQUEST['database'], 'schema' => $_REQUEST['schema'], 'domain' => $_REQUEST['domain']))), 'content' => $lang['stralter']);
		}
		$misc->printNavLinks($navlinks, 'domains-properties', get_defined_vars());
	}

	/**
	 * Show confirmation of drop and perform actual drop
	 */
	function doDrop($confirm) {
		global $data, $misc, $lang;

		if ($confirm) {
			$misc->printTrail('domain'); $misc->printTitle($lang['strdrop'], 'pg.domain.drop');
			echo "<div class=\"ppg-panel\">\n<p>", sprintf($lang['strconfdropdomain'], $misc->printVal($_REQUEST['domain'])), "</p>\n";
			echo "<form action=\"domains.php\" method=\"post\">\n<p><input type=\"checkbox\" id=\"cascade\" name=\"cascade\" /><label for=\"cascade\">{$lang['strcascade']}</label></p>\n";
			echo "<div class=\"ppg-actions\"><input type=\"hidden\" name=\"action\" value=\"drop\" /><input type=\"hidden\" name=\"domain\" value=\"", htmlspecialchars($_REQUEST['domain'], ENT_QUOTES, 'UTF-8'), "\" />\n", $misc->form;
			echo "<input type=\"submit\" name=\"drop\" value=\"{$lang['strdrop']}\" />\n<input type=\"submit\" name=\"cancel\" value=\"{$lang['strcancel']}\" /></div>\n</form></div>\n";
		} else {
			$status = $data->dropDomain($_POST['domain'], isset($_POST['cascade']));
			doDefault($status == 0 ? $lang['strdomaindropped'] : $lang['strdomaindroppedbad']);
		}
	}

	/**
	 * Displays a screen where they can enter a new domain
	 */
	function doCreate($msg = '') {
		global $data, $misc, $lang;

		if (!isset($_POST['domname'])) $_POST['domname'] = '';
		if (!isset($_POST['domtype'])) $_POST['domtype'] = '';
		if (!isset($_POST['domlength'])) $_POST['domlength'] = '';
		if (!isset($_POST['domarray'])) $_POST['domarray'] = '';
		if (!isset($_POST['domdefault'])) $_POST['domdefault'] = '';
		if (!isset($_POST['domcheck'])) $_POST['domcheck'] = '';

		$types = $data->getTypes(true);

		$misc->printTrail('schema'); $misc->printTitle($lang['strcreatedomain'], 'pg.domain.create'); $misc->printMsg($msg);

		echo "<div class=\"ppg-panel\">\n<form action=\"domains.php\" method=\"post\">\n<div class=\"table-wrap\">\n<table class=\"domain-form-table\">\n";
		echo "<tr><th class=\"data left required\" style=\"width: 120px\">{$lang['strname']}</th><td class=\"data1\"><input name=\"domname\" size=\"32\" maxlength=\"{$data->_maxNameLen}\" value=\"", htmlspecialchars($_POST['domname'], ENT_QUOTES, 'UTF-8'), "\" /></td></tr>\n";
		echo "<tr><th class=\"data left required\">{$lang['strtype']}</th><td class=\"data1\"><select name=\"domtype\">\n";
		while (!$types->EOF) {
			echo "<option value=\"", htmlspecialchars($types->fields['typname'], ENT_QUOTES, 'UTF-8'), "\"", ($types->fields['typname'] == $_POST['domtype']) ? ' selected="selected"' : '', ">", $misc->printVal($types->fields['typname']), "</option>\n";
			$types->moveNext();
		}
		echo "</select>\n<input type=\"text\" size=\"4\" name=\"domlength\" value=\"", htmlspecialchars($_POST['domlength'], ENT_QUOTES, 'UTF-8'), "\" />\n";
		echo "<select name=\"domarray\"><option value=\"\"", ($_POST['domarray'] == '') ? ' selected="selected"' : '', "></option><option value=\"[]\"", ($_POST['domarray'] == '[]') ? ' selected="selected"' : '', ">[ ]</option></select></td></tr>\n";
		echo "<tr><th class=\"data left\"><label for=\"domnotnull\">{$lang['strnotnull']}</label></th><td class=\"data1\"><input type=\"checkbox\" id=\"domnotnull\" name=\"domnotnull\"", (isset($_POST['domnotnull']) ? ' checked="checked"' : ''), " /></td></tr>\n";
		echo "<tr><th class=\"data left\">{$lang['strdefault']}</th><td class=\"data1\"><input name=\"domdefault\" size=\"32\" value=\"", htmlspecialchars($_POST['domdefault'], ENT_QUOTES, 'UTF-8'), "\" /></td></tr>\n";
		if ($data->hasDomainConstraints()) {
			echo "<tr><th class=\"data left\">{$lang['strconstraints']}</th><td class=\"data1\">CHECK (<input name=\"domcheck\" size=\"32\" value=\"", htmlspecialchars($_POST['domcheck'], ENT_QUOTES, 'UTF-8'), "\" />)</td></tr>\n";
		}
		echo "</table></div>\n";
		echo "<div class=\"ppg-actions\"><input type=\"hidden\" name=\"action\" value=\"save_create\" />\n", $misc->form;
		echo "<input type=\"submit\" value=\"{$lang['strcreate']}\" />\n<input type=\"submit\" name=\"cancel\" value=\"{$lang['strcancel']}\" /></div>\n</form></div>\n";
	}

	function doSaveCreate() {
		global $data, $lang;
		if (!isset($_POST['domcheck'])) $_POST['domcheck'] = '';
		if ($_POST['domname'] == '') doCreate($lang['strdomainneedsname']);
		else {
			$status = $data->createDomain($_POST['domname'], $_POST['domtype'], $_POST['domlength'], $_POST['domarray'] != '', isset($_POST['domnotnull']), $_POST['domdefault'], $_POST['domcheck']);
			doDefault($status == 0 ? $lang['strdomaincreated'] : $lang['strdomaincreatedbad']);
		}
	}

	function doDefault($msg = '') {
		global $data, $misc, $lang;
		$misc->printTrail('schema'); $misc->printTabs('schema', 'domains'); $misc->printMsg($msg);
		$domains = $data->getDomains();

		$columns = array(
			'domain' => array('title' => $lang['strdomain'], 'field' => field('domname'), 'url' => "domains.php?action=properties&amp;{$misc->href}&amp;", 'vars' => array('domain' => 'domname')),
			'type' => array('title' => $lang['strtype'], 'field' => field('domtype')),
			'notnull' => array('title' => $lang['strnotnull'], 'field' => field('domnotnull'), 'type' => 'bool', 'params' => array('true' => 'NOT NULL', 'false' => '')),
			'default' => array('title' => $lang['strdefault'], 'field' => field('domdef')),
			'owner' => array('title' => $lang['strowner'], 'field' => field('domowner')),
			'actions' => array('title' => $lang['stractions']),
			'comment' => array('title' => $lang['strcomment'], 'field' => field('domcomment')),
		);

		$actions = array(
			'alter' => array('content' => $lang['stralter'], 'attr' => array('href' => array('url' => 'domains.php', 'urlvars' => array('action' => 'alter', 'domain' => field('domname'))))),
			'drop' => array('content' => $lang['strdrop'], 'attr' => array('href' => array('url' => 'domains.php', 'urlvars' => array('action' => 'confirm_drop', 'domain' => field('domname'))))),
		);
		if (!$data->hasAlterDomains()) unset($actions['alter']);

		$misc->printTable($domains, $columns, $actions, 'domains-domains', $lang['strnodomains']);
		$misc->printNavLinks(array('create' => array('attr' => array('href' => array('url' => 'domains.php', 'urlvars' => array('action' => 'create', 'server' => $_REQUEST['server'], 'database' => $_REQUEST['database'], 'schema' => $_REQUEST['schema']))), 'content' => $lang['strcreatedomain'])), 'domains-domains', get_defined_vars());
	}

	function doTree() {
		global $misc, $data;
		$domains = $data->getDomains();
		$reqvars = $misc->getRequestVars('domain');
		$attrs = array('text' => field('domname'), 'icon' => 'Domain', 'toolTip' => field('domcomment'), 'action' => url('domains.php', $reqvars, array('action' => 'properties', 'domain' => field('domname'))));
		$misc->printTree($domains, $attrs, 'domains');
		exit;
	}

	if ($action == 'tree') doTree();

	$misc->printHeader($lang['strdomains'], _domainsHeadExtra());
	$misc->printBody();

	switch ($action) {
		case 'add_check': addCheck(true); break;
		case 'save_add_check': if (isset($_POST['cancel'])) doProperties(); else addCheck(false); break;
		case 'drop_con': if (isset($_POST['drop'])) doDropConstraint(false); else doProperties(); break;
		case 'confirm_drop_con': doDropConstraint(true); break;
		case 'save_create': if (isset($_POST['cancel'])) doDefault(); else doSaveCreate(); break;
		case 'create': doCreate(); break;
		case 'drop': if (isset($_POST['cancel'])) doDefault(); else doDrop(false); break;
		case 'confirm_drop': doDrop(true); break;
		case 'save_alter': if (isset($_POST['alter'])) doSaveAlter(); else doProperties(); break;
		case 'alter': doAlter(); break;
		case 'properties': doProperties(); break;
		default: doDefault(); break;
	}

	$misc->printFooter();
?>
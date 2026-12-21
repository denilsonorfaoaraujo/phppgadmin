<?php

	/**
	 * Manage tablespaces in a database cluster
	 *
	 * $Id: tablespaces.php,v 1.16 2007/08/31 18:30:11 ioguix Exp $
	 */

	// Include application functions
	include_once('./libraries/lib.inc.php');

	$action = (isset($_REQUEST['action'])) ? $_REQUEST['action'] : '';
	if (!isset($msg)) $msg = '';

	function _tablespacesHeadExtra() {
		return '
		<style type="text/css">
			.ppg-panel { background: var(--bg-surface, #fff); border: 1px solid var(--border-subtle, #e2e8f0); border-radius: var(--radius-md, 10px); padding: 12px 14px; margin-bottom: 12px; box-shadow: var(--shadow-sm, 0 1px 2px rgba(15,23,42,.06)); }
			.ppg-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-top: 10px; }
		</style>';
	}

	/**
	 * Function to allow altering of a tablespace
	 */
	function doAlter($msg = '') {
		global $data, $misc, $lang;

		$misc->printTrail('tablespace');
		$misc->printTitle($lang['stralter'], 'pg.tablespace.alter');
		$misc->printMsg($msg);

		$tablespace = $data->getTablespace($_REQUEST['tablespace']);
		$users = $data->getUsers();

		if ($tablespace->recordCount() > 0) {
			if (!isset($_POST['name'])) $_POST['name'] = $tablespace->fields['spcname'];
			if (!isset($_POST['owner'])) $_POST['owner'] = $tablespace->fields['spcowner'];
			if (!isset($_POST['comment'])) {
				$_POST['comment'] = ($data->hasSharedComments()) ? $tablespace->fields['spccomment'] : '';
			}

			echo "<div class=\"ppg-panel\">\n<form action=\"tablespaces.php\" method=\"post\">\n";
			echo $misc->form;
			echo "<div class=\"table-wrap\"><table>\n";
			echo "<tr><th class=\"data left required\">{$lang['strname']}</th>\n<td class=\"data1\"><input name=\"name\" size=\"32\" maxlength=\"{$data->_maxNameLen}\" value=\"", htmlspecialchars($_POST['name'], ENT_QUOTES, 'UTF-8'), "\" /></td></tr>\n";
			echo "<tr><th class=\"data left required\">{$lang['strowner']}</th>\n<td class=\"data1\"><select name=\"owner\">";
			while (!$users->EOF) {
				$uname = $users->fields['usename'];
				echo "<option value=\"", htmlspecialchars($uname, ENT_QUOTES, 'UTF-8'), "\"", ($uname == $_POST['owner']) ? ' selected="selected"' : '', ">", htmlspecialchars($uname, ENT_QUOTES, 'UTF-8'), "</option>\n";
				$users->moveNext();
			}
			echo "</select></td></tr>\n";
			if ($data->hasSharedComments()) {
				echo "<tr><th class=\"data left\">{$lang['strcomment']}</th>\n<td class=\"data1\"><textarea rows=\"3\" cols=\"32\" name=\"comment\">", htmlspecialchars($_POST['comment'], ENT_QUOTES, 'UTF-8'), "</textarea></td></tr>\n";
			}
			echo "</table></div>\n";
			echo "<div class=\"ppg-actions\"><input type=\"hidden\" name=\"action\" value=\"save_edit\" />\n";
			echo "<input type=\"hidden\" name=\"tablespace\" value=\"", htmlspecialchars($_REQUEST['tablespace'], ENT_QUOTES, 'UTF-8'), "\" />\n";
			echo "<input type=\"submit\" name=\"alter\" value=\"{$lang['stralter']}\" />\n";
			echo "<input type=\"submit\" name=\"cancel\" value=\"{$lang['strcancel']}\" /></div>\n";
			echo "</form>\n</div>\n";
		} else {
			echo "<p>{$lang['strnodata']}</p>\n";
		}
	}

	/**
	 * Function to save after altering a tablespace
	 */
	function doSaveAlter() {
		global $data, $lang;

		if (trim($_POST['name']) == '') {
			doAlter($lang['strtablespaceneedsname']);
		} else {
			$status = $data->alterTablespace($_POST['tablespace'], $_POST['name'], $_POST['owner'], $_POST['comment']);
			if ($status == 0) {
				if ($_POST['tablespace'] != $_POST['name']) {
					$_REQUEST['tablespace'] = $_POST['name'];
				}
				doDefault($lang['strtablespacealtered']);
			} else {
				doAlter($lang['strtablespacealteredbad']);
			}
		}
	}

	/**
	 * Show confirmation of drop and perform actual drop
	 */
	function doDrop($confirm) {
		global $data, $misc, $lang;

		if ($confirm) {
			$misc->printTrail('tablespace');
			$misc->printTitle($lang['strdrop'], 'pg.tablespace.drop');

			echo "<div class=\"ppg-panel\">\n<p>", sprintf($lang['strconfdroptablespace'], $misc->printVal($_REQUEST['tablespace'])), "</p>\n";
			echo "<form action=\"tablespaces.php\" method=\"post\">\n";
			echo $misc->form;
			echo "<div class=\"ppg-actions\"><input type=\"hidden\" name=\"action\" value=\"drop\" />\n";
			echo "<input type=\"hidden\" name=\"tablespace\" value=\"", htmlspecialchars($_REQUEST['tablespace'], ENT_QUOTES, 'UTF-8'), "\" />\n";
			echo "<input type=\"submit\" name=\"drop\" value=\"{$lang['strdrop']}\" />\n";
			echo "<input type=\"submit\" name=\"cancel\" value=\"{$lang['strcancel']}\" /></div>\n";
			echo "</form>\n</div>\n";
		} else {
			$status = $data->droptablespace($_REQUEST['tablespace']);
			doDefault($status == 0 ? $lang['strtablespacedropped'] : $lang['strtablespacedroppedbad']);
		}
	}

	/**
	 * Displays a screen where they can enter a new tablespace
	 */
	function doCreate($msg = '') {
		global $data, $misc, $lang;

		$server_info = $misc->getServerInfo();

		if (!isset($_POST['formSpcname'])) $_POST['formSpcname'] = '';
		if (!isset($_POST['formOwner'])) $_POST['formOwner'] = $server_info['username'];
		if (!isset($_POST['formLoc'])) $_POST['formLoc'] = '';
		if (!isset($_POST['formComment'])) $_POST['formComment'] = '';

		$users = $data->getUsers();

		$misc->printTrail('server');
		$misc->printTitle($lang['strcreatetablespace'], 'pg.tablespace.create');
		$misc->printMsg($msg);

		echo "<div class=\"ppg-panel\">\n<form action=\"tablespaces.php\" method=\"post\">\n";
		echo $misc->form;
		echo "<div class=\"table-wrap\"><table>\n";
		echo "\t<tr><th class=\"data left required\">{$lang['strname']}</th>\n<td class=\"data1\"><input size=\"32\" name=\"formSpcname\" maxlength=\"{$data->_maxNameLen}\" value=\"", htmlspecialchars($_POST['formSpcname'], ENT_QUOTES, 'UTF-8'), "\" /></td></tr>\n";
		echo "\t<tr><th class=\"data left required\">{$lang['strowner']}</th>\n<td class=\"data1\"><select name=\"formOwner\">\n";
		while (!$users->EOF) {
			$uname = $users->fields['usename'];
			echo "\t\t\t<option value=\"", htmlspecialchars($uname, ENT_QUOTES, 'UTF-8'), "\"", ($uname == $_POST['formOwner']) ? ' selected="selected"' : '', ">", htmlspecialchars($uname, ENT_QUOTES, 'UTF-8'), "</option>\n";
			$users->moveNext();
		}
		echo "\t\t</select></td></tr>\n";
		echo "\t<tr><th class=\"data left required\">{$lang['strlocation']}</th>\n<td class=\"data1\"><input size=\"32\" name=\"formLoc\" value=\"", htmlspecialchars($_POST['formLoc'], ENT_QUOTES, 'UTF-8'), "\" /></td></tr>\n";
		if ($data->hasSharedComments()) {
			echo "\t<tr><th class=\"data left\">{$lang['strcomment']}</th>\n<td><textarea name=\"formComment\" rows=\"3\" cols=\"32\">", htmlspecialchars($_POST['formComment'], ENT_QUOTES, 'UTF-8'), "</textarea></td></tr>\n";
		}
		echo "</table></div>\n";
		echo "<div class=\"ppg-actions\"><input type=\"hidden\" name=\"action\" value=\"save_create\" />\n";
		echo "<input type=\"submit\" value=\"{$lang['strcreate']}\" />\n";
		echo "<input type=\"submit\" name=\"cancel\" value=\"{$lang['strcancel']}\" /></div>\n";
		echo "</form>\n</div>\n";
	}

	/**
	 * Actually creates the new tablespace in the cluster
	 */
	function doSaveCreate() {
		global $data, $lang;

		if (trim($_POST['formSpcname']) == '') doCreate($lang['strtablespaceneedsname']);
		elseif (trim($_POST['formLoc']) == '') doCreate($lang['strtablespaceneedsloc']);
		else {
			if (!isset($_POST['formComment'])) $_POST['formComment'] = null;
			$status = $data->createTablespace($_POST['formSpcname'], $_POST['formOwner'], $_POST['formLoc'], $_POST['formComment']);
			doDefault($status == 0 ? $lang['strtablespacecreated'] : $lang['strtablespacecreatedbad']);
		}
	}

	/**
	 * Show default list of tablespaces in the cluster
	 */
	function doDefault($msg = '') {
		global $data, $misc, $lang;

		$misc->printTrail('server');
		$misc->printTabs('server', 'tablespaces');
		$misc->printMsg($msg);

		$tablespaces = $data->getTablespaces();

		$columns = array(
			'database' => array('title' => $lang['strname'], 'field' => field('spcname')),
			'owner' => array('title' => $lang['strowner'], 'field' => field('spcowner')),
			'location' => array('title' => $lang['strlocation'], 'field' => field('spclocation')),
			'actions' => array('title' => $lang['stractions'])
		);

		if ($data->hasSharedComments()) {
			$columns['comment'] = array('title' => $lang['strcomment'], 'field' => field('spccomment'));
		}

		$actions = array(
			'alter' => array('content' => $lang['stralter'], 'attr' => array('href' => array('url' => 'tablespaces.php', 'urlvars' => array('action' => 'edit', 'tablespace' => field('spcname'))))),
			'drop' => array('content' => $lang['strdrop'], 'attr' => array('href' => array('url' => 'tablespaces.php', 'urlvars' => array('action' => 'confirm_drop', 'tablespace' => field('spcname'))))),
			'privileges' => array('content' => $lang['strprivileges'], 'attr' => array('href' => array('url' => 'privileges.php', 'urlvars' => array('subject' => 'tablespace', 'tablespace' => field('spcname')))))
		);

		$misc->printTable($tablespaces, $columns, $actions, 'tablespaces-tablespaces', $lang['strnotablespaces']);

		$misc->printNavLinks(array('create' => array(
			'attr' => array('href' => array('url' => 'tablespaces.php', 'urlvars' => array('action' => 'create', 'server' => $_REQUEST['server']))),
			'content' => $lang['strcreatetablespace']
		)), 'tablespaces-tablespaces', get_defined_vars());
	}

	$misc->printHeader($lang['strtablespaces'], _tablespacesHeadExtra());
	$misc->printBody();

	switch ($action) {
		case 'save_create': if (isset($_REQUEST['cancel'])) doDefault(); else doSaveCreate(); break;
		case 'create': doCreate(); break;
		case 'drop': if (isset($_REQUEST['cancel'])) doDefault(); else doDrop(false); break;
		case 'confirm_drop': doDrop(true); break;
		case 'save_edit': if (isset($_REQUEST['cancel'])) doDefault(); else doSaveAlter(); break;
		case 'edit': doAlter(); break;
		default: doDefault(); break;
	}

	$misc->printFooter();
?>
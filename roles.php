<?php

	/**
	 * Manage roles in a database cluster
	 *
	 * $Id: roles.php,v 1.13 2008/03/21 15:32:57 xzilla Exp $
	 */

	// Include application functions
	include_once('./libraries/lib.inc.php');

	$action = (isset($_REQUEST['action'])) ? $_REQUEST['action'] : '';
	if (!isset($msg)) $msg = '';

	function _rolesHeadExtra() {
		return '
		<style type="text/css">
			.ppg-panel { background: var(--bg-surface, #fff); border: 1px solid var(--border-subtle, #e2e8f0); border-radius: var(--radius-md, 10px); padding: 12px 14px; margin-bottom: 12px; box-shadow: var(--shadow-sm, 0 1px 2px rgba(15,23,42,.06)); }
			.ppg-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-top: 10px; }
			.role-form-table { width: 100%; max-width: 720px; }
			.role-form-table select[multiple] { width: 100%; max-width: 340px; }
		</style>';
	}

	/**
	 * Displays a screen for create a new role
	 */
	function doCreate($msg = '') {
		global $data, $misc, $lang;

		if (!isset($_POST['formRolename'])) $_POST['formRolename'] = '';
		if (!isset($_POST['formPassword'])) $_POST['formPassword'] = '';
		if (!isset($_POST['formConfirm'])) $_POST['formConfirm'] = '';
		if (!isset($_POST['formConnLimit'])) $_POST['formConnLimit'] = '';
		if (!isset($_POST['formExpires'])) $_POST['formExpires'] = '';
		if (!isset($_POST['memberof'])) $_POST['memberof'] = array();
		if (!isset($_POST['members'])) $_POST['members'] = array();
		if (!isset($_POST['adminmembers'])) $_POST['adminmembers'] = array();

		$misc->printTrail('role');
		$misc->printTitle($lang['strcreaterole'], 'pg.role.create');
		$misc->printMsg($msg);

		echo "<div class=\"ppg-panel\">\n<form action=\"roles.php\" method=\"post\">\n<div class=\"table-wrap\">\n<table class=\"role-form-table\">\n";
		echo "\t<tr><th class=\"data left required\" style=\"width: 150px\">{$lang['strname']}</th><td class=\"data1\"><input size=\"24\" maxlength=\"{$data->_maxNameLen}\" name=\"formRolename\" value=\"", htmlspecialchars($_POST['formRolename'], ENT_QUOTES, 'UTF-8'), "\" /></td></tr>\n";
		echo "\t<tr><th class=\"data left\">{$lang['strpassword']}</th><td class=\"data1\"><input size=\"24\" type=\"password\" name=\"formPassword\" value=\"", htmlspecialchars($_POST['formPassword'], ENT_QUOTES, 'UTF-8'), "\" /></td></tr>\n";
		echo "\t<tr><th class=\"data left\">{$lang['strconfirm']}</th><td class=\"data1\"><input size=\"24\" type=\"password\" name=\"formConfirm\" value=\"", htmlspecialchars($_POST['formConfirm'], ENT_QUOTES, 'UTF-8'), "\" /></td></tr>\n";
		echo "\t<tr><th class=\"data left\"><label for=\"formSuper\">{$lang['strsuper']}</label></th><td class=\"data1\"><input type=\"checkbox\" id=\"formSuper\" name=\"formSuper\"", (isset($_POST['formSuper'])) ? ' checked="checked"' : '', " /></td></tr>\n";
		echo "\t<tr><th class=\"data left\"><label for=\"formCreateDB\">{$lang['strcreatedb']}</label></th><td class=\"data1\"><input type=\"checkbox\" id=\"formCreateDB\" name=\"formCreateDB\"", (isset($_POST['formCreateDB'])) ? ' checked="checked"' : '', " /></td></tr>\n";
		echo "\t<tr><th class=\"data left\"><label for=\"formCreateRole\">{$lang['strcancreaterole']}</label></th><td class=\"data1\"><input type=\"checkbox\" id=\"formCreateRole\" name=\"formCreateRole\"", (isset($_POST['formCreateRole'])) ? ' checked="checked"' : '', " /></td></tr>\n";
		echo "\t<tr><th class=\"data left\"><label for=\"formInherits\">{$lang['strinheritsprivs']}</label></th><td class=\"data1\"><input type=\"checkbox\" id=\"formInherits\" name=\"formInherits\"", (isset($_POST['formInherits'])) ? ' checked="checked"' : '', " /></td></tr>\n";
		echo "\t<tr><th class=\"data left\"><label for=\"formCanLogin\">{$lang['strcanlogin']}</label></th><td class=\"data1\"><input type=\"checkbox\" id=\"formCanLogin\" name=\"formCanLogin\"", (isset($_POST['formCanLogin'])) ? ' checked="checked"' : '', " /></td></tr>\n";
		echo "\t<tr><th class=\"data left\">{$lang['strconnlimit']}</th><td class=\"data1\"><input size=\"8\" name=\"formConnLimit\" value=\"", htmlspecialchars($_POST['formConnLimit'], ENT_QUOTES, 'UTF-8'), "\" /></td></tr>\n";
		echo "\t<tr><th class=\"data left\">{$lang['strexpires']}</th><td class=\"data1\"><input size=\"24\" name=\"formExpires\" value=\"", htmlspecialchars($_POST['formExpires'], ENT_QUOTES, 'UTF-8'), "\" /></td></tr>\n";

		$roles = $data->getRoles();
		if ($roles->recordCount() > 0) {
			foreach (array('memberof' => $lang['strmemberof'], 'members' => $lang['strmembers'], 'adminmembers' => $lang['stradminmembers']) as $fieldName => $label) {
				$roles->moveFirst();
				echo "\t<tr><th class=\"data left\">{$label}</th><td class=\"data1\"><select name=\"{$fieldName}[]\" multiple=\"multiple\" size=\"", min(8, $roles->recordCount()), "\">\n";
				while (!$roles->EOF) {
					$rolename = $roles->fields['rolname'];
					echo "\t\t\t\t<option value=\"", htmlspecialchars($rolename, ENT_QUOTES, 'UTF-8'), "\"", (in_array($rolename, $_POST[$fieldName]) ? ' selected="selected"' : ''), ">", $misc->printVal($rolename), "</option>\n";
					$roles->moveNext();
				}
				echo "\t\t\t</select></td></tr>\n";
			}
		}

		echo "</table></div>\n";
		echo "<div class=\"ppg-actions\"><input type=\"hidden\" name=\"action\" value=\"save_create\" />\n", $misc->form;
		echo "<input type=\"submit\" name=\"create\" value=\"{$lang['strcreate']}\" />\n<input type=\"submit\" name=\"cancel\" value=\"{$lang['strcancel']}\" /></div>\n</form></div>\n";
	}

	/**
	 * Actually creates the new role in the database
	 */
	function doSaveCreate() {
		global $data, $lang;

		if (!isset($_POST['memberof'])) $_POST['memberof'] = array();
		if (!isset($_POST['members'])) $_POST['members'] = array();
		if (!isset($_POST['adminmembers'])) $_POST['adminmembers'] = array();

		if ($_POST['formRolename'] == '') doCreate($lang['strroleneedsname']);
		elseif ($_POST['formPassword'] != $_POST['formConfirm']) doCreate($lang['strpasswordconfirm']);
		else {
			$status = $data->createRole($_POST['formRolename'], $_POST['formPassword'], isset($_POST['formSuper']),
				isset($_POST['formCreateDB']), isset($_POST['formCreateRole']), isset($_POST['formInherits']),
				isset($_POST['formCanLogin']), $_POST['formConnLimit'], $_POST['formExpires'], $_POST['memberof'],
				$_POST['members'], $_POST['adminmembers']);
			doDefault($status == 0 ? $lang['strrolecreated'] : $lang['strrolecreatedbad']);
		}
	}

	/**
	 * Function to allow alter a role
	 */
	function doAlter($msg = '') {
		global $data, $misc, $lang;

		$misc->printTrail('role');
		$misc->printTitle($lang['stralter'], 'pg.role.alter');
		$misc->printMsg($msg);

		$roledata = $data->getRole($_REQUEST['rolename']);

		if ($roledata->recordCount() > 0) {
			$server_info = $misc->getServerInfo();
			$canRename = $data->hasUserRename() && ($_REQUEST['rolename'] != $server_info['username']);
			$roledata->fields['rolsuper'] = $data->phpBool($roledata->fields['rolsuper']);
			$roledata->fields['rolcreatedb'] = $data->phpBool($roledata->fields['rolcreatedb']);
			$roledata->fields['rolcreaterole'] = $data->phpBool($roledata->fields['rolcreaterole']);
			$roledata->fields['rolinherit'] = $data->phpBool($roledata->fields['rolinherit']);
			$roledata->fields['rolcanlogin'] = $data->phpBool($roledata->fields['rolcanlogin']);

			if (!isset($_POST['formExpires'])) {
				if ($canRename) $_POST['formNewRoleName'] = $roledata->fields['rolname'];
				if ($roledata->fields['rolsuper']) $_POST['formSuper'] = '';
				if ($roledata->fields['rolcreatedb']) $_POST['formCreateDB'] = '';
				if ($roledata->fields['rolcreaterole']) $_POST['formCreateRole'] = '';
				if ($roledata->fields['rolinherit']) $_POST['formInherits'] = '';
				if ($roledata->fields['rolcanlogin']) $_POST['formCanLogin'] = '';
				$_POST['formConnLimit'] = $roledata->fields['rolconnlimit'] == '-1' ? '' : $roledata->fields['rolconnlimit'];
				$_POST['formExpires'] = $roledata->fields['rolvaliduntil'] == 'infinity' ? '' : $roledata->fields['rolvaliduntil'];
				$_POST['formPassword'] = '';
			}

			echo "<div class=\"ppg-panel\">\n<form action=\"roles.php\" method=\"post\">\n<div class=\"table-wrap\">\n<table class=\"role-form-table\">\n";
			echo "\t<tr><th class=\"data left\" style=\"width: 150px\">{$lang['strname']}</th><td class=\"data1\">", ($canRename ? "<input name=\"formNewRoleName\" size=\"24\" maxlength=\"{$data->_maxNameLen}\" value=\"" . htmlspecialchars($_POST['formNewRoleName'], ENT_QUOTES, 'UTF-8') . "\" />" : $misc->printVal($roledata->fields['rolname'])), "</td></tr>\n";
			echo "\t<tr><th class=\"data left\">{$lang['strpassword']}</th><td class=\"data1\"><input type=\"password\" size=\"24\" name=\"formPassword\" value=\"", htmlspecialchars($_POST['formPassword'], ENT_QUOTES, 'UTF-8'), "\" /></td></tr>\n";
			echo "\t<tr><th class=\"data left\">{$lang['strconfirm']}</th><td class=\"data1\"><input type=\"password\" size=\"24\" name=\"formConfirm\" value=\"\" /></td></tr>\n";
			echo "\t<tr><th class=\"data left\"><label for=\"formSuper\">{$lang['strsuper']}</label></th><td class=\"data1\"><input type=\"checkbox\" id=\"formSuper\" name=\"formSuper\"", (isset($_POST['formSuper'])) ? ' checked="checked"' : '', " /></td></tr>\n";
			echo "\t<tr><th class=\"data left\"><label for=\"formCreateDB\">{$lang['strcreatedb']}</label></th><td class=\"data1\"><input type=\"checkbox\" id=\"formCreateDB\" name=\"formCreateDB\"", (isset($_POST['formCreateDB'])) ? ' checked="checked"' : '', " /></td></tr>\n";
			echo "\t<tr><th class=\"data left\"><label for=\"formCreateRole\">{$lang['strcancreaterole']}</label></th><td class=\"data1\"><input type=\"checkbox\" id=\"formCreateRole\" name=\"formCreateRole\"", (isset($_POST['formCreateRole'])) ? ' checked="checked"' : '', " /></td></tr>\n";
			echo "\t<tr><th class=\"data left\"><label for=\"formInherits\">{$lang['strinheritsprivs']}</label></th><td class=\"data1\"><input type=\"checkbox\" id=\"formInherits\" name=\"formInherits\"", (isset($_POST['formInherits'])) ? ' checked="checked"' : '', " /></td></tr>\n";
			echo "\t<tr><th class=\"data left\"><label for=\"formCanLogin\">{$lang['strcanlogin']}</label></th><td class=\"data1\"><input type=\"checkbox\" id=\"formCanLogin\" name=\"formCanLogin\"", (isset($_POST['formCanLogin'])) ? ' checked="checked"' : '', " /></td></tr>\n";
			echo "\t<tr><th class=\"data left\">{$lang['strconnlimit']}</th><td class=\"data1\"><input size=\"8\" name=\"formConnLimit\" value=\"", htmlspecialchars($_POST['formConnLimit'], ENT_QUOTES, 'UTF-8'), "\" /></td></tr>\n";
			echo "\t<tr><th class=\"data left\">{$lang['strexpires']}</th><td class=\"data1\"><input size=\"24\" name=\"formExpires\" value=\"", htmlspecialchars($_POST['formExpires'], ENT_QUOTES, 'UTF-8'), "\" /></td></tr>\n";

			if (!isset($_POST['memberof'])) {
				$memberof = $data->getMemberOf($_REQUEST['rolename']);
				$_POST['memberof'] = array();
				while (!$memberof->EOF) { $_POST['memberof'][] = $memberof->fields['rolname']; $memberof->moveNext(); }
				$memberofold = implode(',', $_POST['memberof']);
			}
			if (!isset($_POST['members'])) {
				$members = $data->getMembers($_REQUEST['rolename']);
				$_POST['members'] = array();
				while (!$members->EOF) { $_POST['members'][] = $members->fields['rolname']; $members->moveNext(); }
				$membersold = implode(',', $_POST['members']);
			}
			if (!isset($_POST['adminmembers'])) {
				$adminmembers = $data->getMembers($_REQUEST['rolename'], 't');
				$_POST['adminmembers'] = array();
				while (!$adminmembers->EOF) { $_POST['adminmembers'][] = $adminmembers->fields['rolname']; $adminmembers->moveNext(); }
				$adminmembersold = implode(',', $_POST['adminmembers']);
			}

			$roles = $data->getRoles($_REQUEST['rolename']);
			if ($roles->recordCount() > 0) {
				foreach (array('memberof' => $lang['strmemberof'], 'members' => $lang['strmembers'], 'adminmembers' => $lang['stradminmembers']) as $fieldName => $label) {
					$roles->moveFirst();
					echo "\t<tr><th class=\"data left\">{$label}</th><td class=\"data1\"><select name=\"{$fieldName}[]\" multiple=\"multiple\" size=\"", min(8, $roles->recordCount()), "\">\n";
					while (!$roles->EOF) {
						$rolename = $roles->fields['rolname'];
						echo "\t\t\t\t<option value=\"", htmlspecialchars($rolename, ENT_QUOTES, 'UTF-8'), "\"", (in_array($rolename, $_POST[$fieldName]) ? ' selected="selected"' : ''), ">", $misc->printVal($rolename), "</option>\n";
						$roles->moveNext();
					}
					echo "\t\t\t</select></td></tr>\n";
				}
			}

			echo "</table></div>\n";
			echo "<div class=\"ppg-actions\"><input type=\"hidden\" name=\"action\" value=\"save_alter\" />\n";
			echo "<input type=\"hidden\" name=\"rolename\" value=\"", htmlspecialchars($_REQUEST['rolename'], ENT_QUOTES, 'UTF-8'), "\" />\n";
			echo "<input type=\"hidden\" name=\"memberofold\" value=\"", htmlspecialchars(isset($_POST['memberofold']) ? $_POST['memberofold'] : $memberofold, ENT_QUOTES, 'UTF-8'), "\" />\n";
			echo "<input type=\"hidden\" name=\"membersold\" value=\"", htmlspecialchars(isset($_POST['membersold']) ? $_POST['membersold'] : $membersold, ENT_QUOTES, 'UTF-8'), "\" />\n";
			echo "<input type=\"hidden\" name=\"adminmembersold\" value=\"", htmlspecialchars(isset($_POST['adminmembersold']) ? $_POST['adminmembersold'] : $adminmembersold, ENT_QUOTES, 'UTF-8'), "\" />\n";
			echo $misc->form;
			echo "<input type=\"submit\" name=\"alter\" value=\"{$lang['stralter']}\" />\n<input type=\"submit\" name=\"cancel\" value=\"{$lang['strcancel']}\" /></div>\n</form></div>\n";
		} else {
			echo "<p>{$lang['strnodata']}</p>\n";
		}
	}

	function doSaveAlter() {
		global $data, $lang;
		if (!isset($_POST['memberof'])) $_POST['memberof'] = array();
		if (!isset($_POST['members'])) $_POST['members'] = array();
		if (!isset($_POST['adminmembers'])) $_POST['adminmembers'] = array();

		if (isset($_POST['formNewRoleName']) && $_POST['formNewRoleName'] == '') doAlter($lang['strroleneedsname']);
		elseif ($_POST['formPassword'] != $_POST['formConfirm']) doAlter($lang['strpasswordconfirm']);
		else {
			$status = isset($_POST['formNewRoleName'])
				? $data->setRenameRole($_POST['rolename'], $_POST['formPassword'], isset($_POST['formSuper']), isset($_POST['formCreateDB']), isset($_POST['formCreateRole']), isset($_POST['formInherits']), isset($_POST['formCanLogin']), $_POST['formConnLimit'], $_POST['formExpires'], $_POST['memberof'], $_POST['members'], $_POST['adminmembers'], $_POST['memberofold'], $_POST['membersold'], $_POST['adminmembersold'], $_POST['formNewRoleName'])
				: $data->setRole($_POST['rolename'], $_POST['formPassword'], isset($_POST['formSuper']), isset($_POST['formCreateDB']), isset($_POST['formCreateRole']), isset($_POST['formInherits']), isset($_POST['formCanLogin']), $_POST['formConnLimit'], $_POST['formExpires'], $_POST['memberof'], $_POST['members'], $_POST['adminmembers'], $_POST['memberofold'], $_POST['membersold'], $_POST['adminmembersold']);
			doDefault($status == 0 ? $lang['strrolealtered'] : $lang['strrolealteredbad']);
		}
	}

	function doDrop($confirm) {
		global $data, $misc, $lang;
		if ($confirm) {
			$misc->printTrail('role'); $misc->printTitle($lang['strdroprole'], 'pg.role.drop');
			echo "<div class=\"ppg-panel\">\n<p>", sprintf($lang['strconfdroprole'], $misc->printVal($_REQUEST['rolename'])), "</p>\n";
			echo "<form action=\"roles.php\" method=\"post\">\n<div class=\"ppg-actions\"><input type=\"hidden\" name=\"action\" value=\"drop\" /><input type=\"hidden\" name=\"rolename\" value=\"", htmlspecialchars($_REQUEST['rolename'], ENT_QUOTES, 'UTF-8'), "\" />\n", $misc->form;
			echo "<input type=\"submit\" name=\"drop\" value=\"{$lang['strdrop']}\" />\n<input type=\"submit\" name=\"cancel\" value=\"{$lang['strcancel']}\" /></div>\n</form></div>\n";
		} else {
			$status = $data->dropRole($_REQUEST['rolename']);
			doDefault($status == 0 ? $lang['strroledropped'] : $lang['strroledroppedbad']);
		}
	}

	function doProperties($msg = '') {
		global $data, $misc, $lang;
		$misc->printTrail('role'); $misc->printTitle($lang['strproperties'], 'pg.role'); $misc->printMsg($msg);
		$roledata = $data->getRole($_REQUEST['rolename']);

		if ($roledata->recordCount() > 0) {
			$roledata->fields['rolsuper'] = $data->phpBool($roledata->fields['rolsuper']);
			$roledata->fields['rolcreatedb'] = $data->phpBool($roledata->fields['rolcreatedb']);
			$roledata->fields['rolcreaterole'] = $data->phpBool($roledata->fields['rolcreaterole']);
			$roledata->fields['rolinherit'] = $data->phpBool($roledata->fields['rolinherit']);
			$roledata->fields['rolcanlogin'] = $data->phpBool($roledata->fields['rolcanlogin']);

			echo "<div class=\"ppg-panel\"><div class=\"table-wrap\"><table>\n";
			echo "\t<tr><th class=\"data\" style=\"width: 180px\">Description</th><th class=\"data\">Value</th></tr>\n";
			echo "\t<tr><td class=\"data1\">{$lang['strname']}</td><td class=\"data1\">", htmlspecialchars($_REQUEST['rolename'], ENT_QUOTES, 'UTF-8'), "</td></tr>\n";
			echo "\t<tr><td class=\"data2\">{$lang['strsuper']}</td><td class=\"data2\">", ($roledata->fields['rolsuper'] ? $lang['stryes'] : $lang['strno']), "</td></tr>\n";
			echo "\t<tr><td class=\"data1\">{$lang['strcreatedb']}</td><td class=\"data1\">", ($roledata->fields['rolcreatedb'] ? $lang['stryes'] : $lang['strno']), "</td></tr>\n";
			echo "\t<tr><td class=\"data2\">{$lang['strcancreaterole']}</td><td class=\"data2\">", ($roledata->fields['rolcreaterole'] ? $lang['stryes'] : $lang['strno']), "</td></tr>\n";
			echo "\t<tr><td class=\"data1\">{$lang['strinheritsprivs']}</td><td class=\"data1\">", ($roledata->fields['rolinherit'] ? $lang['stryes'] : $lang['strno']), "</td></tr>\n";
			echo "\t<tr><td class=\"data2\">{$lang['strcanlogin']}</td><td class=\"data2\">", ($roledata->fields['rolcanlogin'] ? $lang['stryes'] : $lang['strno']), "</td></tr>\n";
			echo "\t<tr><td class=\"data1\">{$lang['strconnlimit']}</td><td class=\"data1\">", ($roledata->fields['rolconnlimit'] == '-1' ? $lang['strnolimit'] : $misc->printVal($roledata->fields['rolconnlimit'])), "</td></tr>\n";
			echo "\t<tr><td class=\"data2\">{$lang['strexpires']}</td><td class=\"data2\">", ($roledata->fields['rolvaliduntil'] == 'infinity' || is_null($roledata->fields['rolvaliduntil']) ? $lang['strnever'] : $misc->printVal($roledata->fields['rolvaliduntil'])), "</td></tr>\n";
			echo "\t<tr><td class=\"data1\">{$lang['strsessiondefaults']}</td><td class=\"data1\">", $misc->printVal($roledata->fields['rolconfig']), "</td></tr>\n";

			foreach (array('getMemberOf' => $lang['strmemberof'], 'getMembers' => $lang['strmembers']) as $method => $label) {
				$rs = $data->$method($_REQUEST['rolename']);
				echo "\t<tr><td class=\"data2\">{$label}</td><td class=\"data2\">";
				while (!$rs->EOF) { echo $misc->printVal($rs->fields['rolname']), "<br />\n"; $rs->moveNext(); }
				echo "</td></tr>\n";
			}
			$adminmembers = $data->getMembers($_REQUEST['rolename'], 't');
			echo "\t<tr><td class=\"data1\">{$lang['stradminmembers']}</td><td class=\"data1\">";
			while (!$adminmembers->EOF) { echo $misc->printVal($adminmembers->fields['rolname']), "<br />\n"; $adminmembers->moveNext(); }
			echo "</td></tr>\n</table></div></div>\n";
		} else {
			echo "<p>{$lang['strnodata']}</p>\n";
		}

		$navlinks = array(
			'showall' => array('attr' => array('href' => array('url' => 'roles.php', 'urlvars' => array('server' => $_REQUEST['server']))), 'content' => $lang['strshowallroles']),
			'alter' => array('attr' => array('href' => array('url' => 'roles.php', 'urlvars' => array('action' => 'alter', 'server' => $_REQUEST['server'], 'rolename' => $_REQUEST['rolename']))), 'content' => $lang['stralter']),
			'drop' => array('attr' => array('href' => array('url' => 'roles.php', 'urlvars' => array('action' => 'confirm_drop', 'server' => $_REQUEST['server'], 'rolename' => $_REQUEST['rolename']))), 'content' => $lang['strdrop'])
		);
		$misc->printNavLinks($navlinks, 'roles-properties', get_defined_vars());
	}

	function doAccount($msg = '') {
		global $data, $misc, $lang;
		$server_info = $misc->getServerInfo();
		$roledata = $data->getRole($server_info['username']);
		$_REQUEST['rolename'] = $server_info['username'];

		$misc->printTrail('role'); $misc->printTabs('server', 'account'); $misc->printMsg($msg);

		if ($roledata->recordCount() > 0) {
			$roledata->fields['rolsuper'] = $data->phpBool($roledata->fields['rolsuper']);
			$roledata->fields['rolcreatedb'] = $data->phpBool($roledata->fields['rolcreatedb']);
			$roledata->fields['rolcreaterole'] = $data->phpBool($roledata->fields['rolcreaterole']);
			$roledata->fields['rolinherit'] = $data->phpBool($roledata->fields['rolinherit']);
			echo "<div class=\"ppg-panel\"><div class=\"table-wrap\"><table>\n";
			echo "\t<tr><th class=\"data\">{$lang['strname']}</th><th class=\"data\">{$lang['strsuper']}</th><th class=\"data\">{$lang['strcreatedb']}</th><th class=\"data\">{$lang['strcancreaterole']}</th><th class=\"data\">{$lang['strinheritsprivs']}</th><th class=\"data\">{$lang['strconnlimit']}</th><th class=\"data\">{$lang['strexpires']}</th><th class=\"data\">{$lang['strsessiondefaults']}</th></tr>\n";
			echo "\t<tr><td class=\"data1\">", $misc->printVal($roledata->fields['rolname']), "</td><td class=\"data1\">", $misc->printVal($roledata->fields['rolsuper'], 'yesno'), "</td><td class=\"data1\">", $misc->printVal($roledata->fields['rolcreatedb'], 'yesno'), "</td><td class=\"data1\">", $misc->printVal($roledata->fields['rolcreaterole'], 'yesno'), "</td><td class=\"data1\">", $misc->printVal($roledata->fields['rolinherit'], 'yesno'), "</td><td class=\"data1\">", ($roledata->fields['rolconnlimit'] == '-1' ? $lang['strnolimit'] : $misc->printVal($roledata->fields['rolconnlimit'])), "</td><td class=\"data1\">", ($roledata->fields['rolvaliduntil'] == 'infinity' || is_null($roledata->fields['rolvaliduntil']) ? $lang['strnever'] : $misc->printVal($roledata->fields['rolvaliduntil'])), "</td><td class=\"data1\">", $misc->printVal($roledata->fields['rolconfig']), "</td></tr>\n</table></div></div>\n";
		} else {
			echo "<p>{$lang['strnodata']}</p>\n";
		}

		$misc->printNavLinks(array('changepassword' => array('attr' => array('href' => array('url' => 'roles.php', 'urlvars' => array('action' => 'confchangepassword', 'server' => $_REQUEST['server']))), 'content' => $lang['strchangepassword'])), 'roles-account', get_defined_vars());
	}

	function doChangePassword($confirm, $msg = '') {
		global $data, $misc, $lang, $conf;
		$server_info = $misc->getServerInfo();

		if ($confirm) {
			$_REQUEST['rolename'] = $server_info['username'];
			$misc->printTrail('role'); $misc->printTitle($lang['strchangepassword'], 'pg.role.alter'); $misc->printMsg($msg);
			if (!isset($_POST['password'])) $_POST['password'] = '';

			echo "<div class=\"ppg-panel\">\n<form action=\"roles.php\" method=\"post\">\n<div class=\"table-wrap\"><table>\n";
			echo "\t<tr><th class=\"data left required\">{$lang['strpassword']}</th><td><input type=\"password\" name=\"password\" size=\"32\" value=\"", htmlspecialchars($_POST['password'], ENT_QUOTES, 'UTF-8'), "\" /></td></tr>\n";
			echo "\t<tr><th class=\"data left required\">{$lang['strconfirm']}</th><td><input type=\"password\" name=\"confirm\" size=\"32\" value=\"\" /></td></tr>\n";
			echo "</table></div>\n";
			echo "<div class=\"ppg-actions\"><input type=\"hidden\" name=\"action\" value=\"changepassword\" />\n", $misc->form;
			echo "<input type=\"submit\" name=\"ok\" value=\"{$lang['strok']}\" />\n<input type=\"submit\" name=\"cancel\" value=\"{$lang['strcancel']}\" /></div>\n</form></div>\n";
		} else {
			if (strlen($_POST['password']) < $conf['min_password_length']) doChangePassword(true, $lang['strpasswordshort']);
			elseif ($_POST['password'] != $_POST['confirm']) doChangePassword(true, $lang['strpasswordconfirm']);
			else {
				$status = $data->changePassword($server_info['username'], $_POST['password']);
				doAccount($status == 0 ? $lang['strpasswordchanged'] : $lang['strpasswordchangedbad']);
			}
		}
	}

	function doDefault($msg = '') {
		global $data, $misc, $lang;

		function renderRoleConnLimit($val) { global $lang; return $val == '-1' ? $lang['strnolimit'] : htmlspecialchars($val, ENT_QUOTES, 'UTF-8'); }
		function renderRoleExpires($val) { global $lang; return $val == 'infinity' ? $lang['strnever'] : htmlspecialchars($val, ENT_QUOTES, 'UTF-8'); }

		$misc->printTrail('server'); $misc->printTabs('server', 'roles'); $misc->printMsg($msg);
		$roles = $data->getRoles();

		$columns = array(
			'role' => array('title' => $lang['strrole'], 'field' => field('rolname'), 'url' => "redirect.php?subject=role&amp;action=properties&amp;{$misc->href}&amp;", 'vars' => array('rolename' => 'rolname')),
			'superuser' => array('title' => $lang['strsuper'], 'field' => field('rolsuper'), 'type' => 'yesno'),
			'createdb' => array('title' => $lang['strcreatedb'], 'field' => field('rolcreatedb'), 'type' => 'yesno'),
			'createrole' => array('title' => $lang['strcancreaterole'], 'field' => field('rolcreaterole'), 'type' => 'yesno'),
			'inherits' => array('title' => $lang['strinheritsprivs'], 'field' => field('rolinherit'), 'type' => 'yesno'),
			'canloging' => array('title' => $lang['strcanlogin'], 'field' => field('rolcanlogin'), 'type' => 'yesno'),
			'connlimit' => array('title' => $lang['strconnlimit'], 'field' => field('rolconnlimit'), 'type' => 'callback', 'params' => array('function' => 'renderRoleConnLimit')),
			'expires' => array('title' => $lang['strexpires'], 'field' => field('rolvaliduntil'), 'type' => 'callback', 'params' => array('function' => 'renderRoleExpires', 'null' => $lang['strnever'])),
			'actions' => array('title' => $lang['stractions']),
		);

		$actions = array(
			'alter' => array('content' => $lang['stralter'], 'attr' => array('href' => array('url' => 'roles.php', 'urlvars' => array('action' => 'alter', 'rolename' => field('rolname'))))),
			'drop' => array('content' => $lang['strdrop'], 'attr' => array('href' => array('url' => 'roles.php', 'urlvars' => array('action' => 'confirm_drop', 'rolename' => field('rolname'))))),
		);

		$misc->printTable($roles, $columns, $actions, 'roles-roles', $lang['strnoroles']);
		$misc->printNavLinks(array('create' => array('attr' => array('href' => array('url' => 'roles.php', 'urlvars' => array('action' => 'create', 'server' => $_REQUEST['server']))), 'content' => $lang['strcreaterole'])), 'roles-roles', get_defined_vars());
	}

	$misc->printHeader($lang['strroles'], _rolesHeadExtra());
	$misc->printBody();

	switch ($action) {
		case 'create': doCreate(); break;
		case 'save_create': if (isset($_POST['create'])) doSaveCreate(); else doDefault(); break;
		case 'alter': doAlter(); break;
		case 'save_alter': if (isset($_POST['alter'])) doSaveAlter(); else doDefault(); break;
		case 'confirm_drop': doDrop(true); break;
		case 'drop': if (isset($_POST['drop'])) doDrop(false); else doDefault(); break;
		case 'properties': doProperties(); break;
		case 'confchangepassword': doChangePassword(true); break;
		case 'changepassword': if (isset($_REQUEST['ok'])) doChangePassword(false); else doAccount(); break;
		case 'account': doAccount(); break;
		default: doDefault();
	}

	$misc->printFooter();
?>
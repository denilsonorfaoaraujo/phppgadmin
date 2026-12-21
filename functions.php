<?php

	/**
	 * Manage functions in a database
	 *
	 * $Id: functions.php,v 1.78 2008/01/08 22:50:29 xzilla Exp $
	 */

	// Include application functions
	include_once('./libraries/lib.inc.php');

	$action = (isset($_REQUEST['action'])) ? $_REQUEST['action'] : '';
	if (!isset($msg)) $msg = '';

	function _functionsHeadExtra() {
		return '
		<style type="text/css">
			.ppg-panel { background: var(--bg-surface, #fff); border: 1px solid var(--border-subtle, #e2e8f0); border-radius: var(--radius-md, 10px); padding: 12px 14px; margin-bottom: 12px; box-shadow: var(--shadow-sm, 0 1px 2px rgba(15,23,42,.06)); }
			.ppg-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-top: 10px; }
			.sql-editor { width: 100%; font-family: var(--font-mono, monospace); font-size: 12.5px; line-height: 1.5; padding: 8px 10px; border: 1px solid var(--border-color, #cbd5e1); border-radius: var(--radius-sm, 6px); resize: vertical; }
		</style>';
	}

	/**
	 * Function to save after editing a function
	 */
	function doSaveEdit() {
		global $data, $lang, $misc, $_reload_browser;

		$fnlang = strtolower($_POST['original_lang']);

		if ($fnlang == 'c') {
			$def = array($_POST['formObjectFile'], $_POST['formLinkSymbol']);
		} elseif ($fnlang == 'internal') {
			$def = $_POST['formLinkSymbol'];
		} else {
			$def = $_POST['formDefinition'];
		}
		if (!$data->hasFunctionAlterSchema()) $_POST['formFuncSchema'] = '';

		$status = $data->setFunction($_POST['function_oid'], $_POST['original_function'], $_POST['formFunction'],
			$_POST['original_arguments'], $_POST['original_returns'], $def,
			$_POST['original_lang'], $_POST['formProperties'], isset($_POST['original_setof']),
			$_POST['original_owner'], $_POST['formFuncOwn'], $_POST['original_schema'],
			$_POST['formFuncSchema'], isset($_POST['formCost']) ? $_POST['formCost'] : null,
			isset($_POST['formRows']) ? $_POST['formRows'] : 0, $_POST['formComment']);

		if ($status == 0) {
			if (!empty($_POST['formFuncSchema']) && ($_POST['formFuncSchema'] != $_POST['original_schema'])) {
				$misc->setCurrentSchema($_POST['formFuncSchema']);
				$_reload_browser = true;
			}
			doProperties($lang['strfunctionupdated']);
		} else {
			doEdit($lang['strfunctionupdatedbad']);
		}
	}

	/**
	 * Function to allow editing of a Function
	 */
	function doEdit($msg = '') {
		global $data, $misc, $lang;
		$misc->printTrail('function');
		$misc->printTitle($lang['stralter'], 'pg.function.alter');
		$misc->printMsg($msg);

		$fndata = $data->getFunction($_REQUEST['function_oid']);

		if ($fndata->recordCount() > 0) {
			$fndata->fields['proretset'] = $data->phpBool($fndata->fields['proretset']);

			if (!isset($_POST['formDefinition'])) $_POST['formDefinition'] = $fndata->fields['prosrc'];
			if (!isset($_POST['formProperties'])) $_POST['formProperties'] = $data->getFunctionProperties($fndata->fields);
			if (!isset($_POST['formFunction'])) $_POST['formFunction'] = $fndata->fields['proname'];
			if (!isset($_POST['formComment'])) $_POST['formComment'] = $fndata->fields['procomment'];
			if (!isset($_POST['formObjectFile'])) $_POST['formObjectFile'] = $fndata->fields['probin'];
			if (!isset($_POST['formLinkSymbol'])) $_POST['formLinkSymbol'] = $fndata->fields['prosrc'];
			if (!isset($_POST['formFuncOwn'])) $_POST['formFuncOwn'] = $fndata->fields['proowner'];
			if (!isset($_POST['formFuncSchema'])) $_POST['formFuncSchema'] = $fndata->fields['proschema'];

			if ($data->hasFunctionCosting()) {
				if (!isset($_POST['formCost'])) $_POST['formCost'] = $fndata->fields['procost'];
				if (!isset($_POST['formRows'])) $_POST['formRows'] = $fndata->fields['prorows'];
			}

			if ($data->hasNamedParams()) {
				$args_arr = isset($fndata->fields['proallarguments'])
					? $data->phpArray($fndata->fields['proallarguments'])
					: explode(', ', $fndata->fields['proarguments']);
				$names_arr = $data->phpArray($fndata->fields['proargnames']);
				$modes_arr = $data->phpArray($fndata->fields['proargmodes']);
				$args = '';
				for ($i = 0; $i < sizeof($args_arr); $i++) {
					if ($i != 0) $args .= ', ';
					if (isset($modes_arr[$i])) {
						switch ($modes_arr[$i]) {
							case 'i': $args .= " IN "; break;
							case 'o': $args .= " OUT "; break;
							case 'b': $args .= " INOUT "; break;
							case 'v': $args .= " VARIADIC "; break;
							case 't': $args .= " TABLE "; break;
						}
					}
					if (isset($names_arr[$i]) && $names_arr[$i] != '') {
						$data->fieldClean($names_arr[$i]);
						$args .= '"' . $names_arr[$i] . '" ';
					}
					$args .= $args_arr[$i];
				}
			} else {
				$args = $fndata->fields['proarguments'];
			}

			echo "<div class=\"ppg-panel\">\n<form action=\"functions.php\" method=\"post\">\n<div class=\"table-wrap\">\n<table style=\"width: 100%\">\n";
			echo "<tr><th class=\"data required\">{$lang['strschema']}</th><th class=\"data required\">{$lang['strfunction']}</th><th class=\"data\">{$lang['strarguments']}</th><th class=\"data required\">{$lang['strreturns']}</th><th class=\"data required\">{$lang['strproglanguage']}</th></tr>\n";

			echo "<tr><td class=\"data1\"><input type=\"hidden\" name=\"original_schema\" value=\"", htmlspecialchars($fndata->fields['proschema'], ENT_QUOTES, 'UTF-8'), "\" />\n";
			if ($data->hasFunctionAlterSchema()) {
				$schemas = $data->getSchemas();
				echo "<select name=\"formFuncSchema\">";
				while (!$schemas->EOF) {
					$schema = $schemas->fields['nspname'];
					echo "<option value=\"", htmlspecialchars($schema, ENT_QUOTES, 'UTF-8'), "\"", ($schema == $_POST['formFuncSchema']) ? ' selected="selected"' : '', ">", htmlspecialchars($schema, ENT_QUOTES, 'UTF-8'), "</option>\n";
					$schemas->moveNext();
				}
				echo "</select>\n";
			} else {
				echo htmlspecialchars($fndata->fields['proschema'], ENT_QUOTES, 'UTF-8');
			}
			echo "</td>\n";

			echo "<td class=\"data1\"><input type=\"hidden\" name=\"original_function\" value=\"", htmlspecialchars($fndata->fields['proname'], ENT_QUOTES, 'UTF-8'), "\" />\n<input name=\"formFunction\" style=\"width: 100%\" maxlength=\"{$data->_maxNameLen}\" value=\"", htmlspecialchars($_POST['formFunction'], ENT_QUOTES, 'UTF-8'), "\" /></td>\n";
			echo "<td class=\"data1\">", $misc->printVal($args), "\n<input type=\"hidden\" name=\"original_arguments\" value=\"", htmlspecialchars($args, ENT_QUOTES, 'UTF-8'), "\" /></td>\n";

			echo "<td class=\"data1\">", ($fndata->fields['proretset'] ? "setof " : ""), $misc->printVal($fndata->fields['proresult']), "\n<input type=\"hidden\" name=\"original_returns\" value=\"", htmlspecialchars($fndata->fields['proresult'], ENT_QUOTES, 'UTF-8'), "\" />\n";
			if ($fndata->fields['proretset']) echo "<input type=\"hidden\" name=\"original_setof\" value=\"yes\" />\n";
			echo "</td>\n";

			echo "<td class=\"data1\">", $misc->printVal($fndata->fields['prolanguage']), "\n<input type=\"hidden\" name=\"original_lang\" value=\"", htmlspecialchars($fndata->fields['prolanguage'], ENT_QUOTES, 'UTF-8'), "\" /></td></tr>\n";

			$fnlang = strtolower($fndata->fields['prolanguage']);
			if ($fnlang == 'c') {
				echo "<tr><th class=\"data required\" colspan=\"2\">{$lang['strobjectfile']}</th><th class=\"data\" colspan=\"3\">{$lang['strlinksymbol']}</th></tr>\n";
				echo "<tr><td class=\"data1\" colspan=\"2\"><input type=\"text\" name=\"formObjectFile\" style=\"width:100%\" value=\"", htmlspecialchars($_POST['formObjectFile'], ENT_QUOTES, 'UTF-8'), "\" /></td><td class=\"data1\" colspan=\"3\"><input type=\"text\" name=\"formLinkSymbol\" style=\"width:100%\" value=\"", htmlspecialchars($_POST['formLinkSymbol'], ENT_QUOTES, 'UTF-8'), "\" /></td></tr>\n";
			} elseif ($fnlang == 'internal') {
				echo "<tr><th class=\"data\" colspan=\"5\">{$lang['strlinksymbol']}</th></tr>\n";
				echo "<tr><td class=\"data1\" colspan=\"5\"><input type=\"text\" name=\"formLinkSymbol\" style=\"width:100%\" value=\"", htmlspecialchars($_POST['formLinkSymbol'], ENT_QUOTES, 'UTF-8'), "\" /></td></tr>\n";
			} else {
				echo "<tr><th class=\"data required\" colspan=\"5\">{$lang['strdefinition']}</th></tr>\n";
				echo "<tr><td class=\"data1\" colspan=\"5\"><textarea class=\"sql-editor\" rows=\"20\" cols=\"50\" name=\"formDefinition\">", htmlspecialchars($_POST['formDefinition'], ENT_QUOTES, 'UTF-8'), "</textarea></td></tr>\n";
			}

			echo "<tr><th class=\"data\" colspan=\"5\">{$lang['strcomment']}</th></tr>\n";
			echo "<tr><td class=\"data1\" colspan=\"5\"><textarea class=\"sql-editor\" name=\"formComment\" rows=\"3\" cols=\"50\">", htmlspecialchars($_POST['formComment'], ENT_QUOTES, 'UTF-8'), "</textarea></td></tr>\n";

			if ($data->hasFunctionCosting()) {
				echo "<tr><th class=\"data required\" colspan=\"5\">{$lang['strfunctioncosting']}</th></tr>\n";
				echo "<tr><td class=\"data1\" colspan=\"2\">{$lang['strexecutioncost']}: <input name=\"formCost\" size=\"16\" value=\"", htmlspecialchars($_POST['formCost'], ENT_QUOTES, 'UTF-8'), "\" /></td>";
				echo "<td class=\"data1\" colspan=\"3\">{$lang['strresultrows']}: <input name=\"formRows\" size=\"16\" value=\"", htmlspecialchars($_POST['formRows'], ENT_QUOTES, 'UTF-8'), "\"", (!$fndata->fields['proretset']) ? ' disabled="disabled"' : '', " /></td></tr>\n";
			}

			if (is_array($data->funcprops) && sizeof($data->funcprops) > 0) {
				echo "<tr><th class=\"data\" colspan=\"5\">{$lang['strproperties']}</th></tr>\n";
				echo "<tr><td class=\"data1\" colspan=\"5\">\n";
				$i = 0;
				foreach ($data->funcprops as $v) {
					echo "<select name=\"formProperties[{$i}]\">\n";
					foreach ($v as $p) {
						echo "<option value=\"", htmlspecialchars($p, ENT_QUOTES, 'UTF-8'), "\"", ($p == $_POST['formProperties'][$i]) ? ' selected="selected"' : '', ">", $misc->printVal($p), "</option>\n";
					}
					echo "</select><br />\n";
					$i++;
				}
				echo "</td></tr>\n";
			}

			if ($data->hasFunctionAlterOwner()) {
				$users = $data->getUsers();
				echo "<tr><td class=\"data1\" colspan=\"5\">{$lang['strowner']}: <select name=\"formFuncOwn\">";
				while (!$users->EOF) {
					$uname = $users->fields['usename'];
					echo "<option value=\"", htmlspecialchars($uname, ENT_QUOTES, 'UTF-8'), "\"", ($uname == $_POST['formFuncOwn']) ? ' selected="selected"' : '', ">", htmlspecialchars($uname, ENT_QUOTES, 'UTF-8'), "</option>\n";
					$users->moveNext();
				}
				echo "</select>\n<input type=\"hidden\" name=\"original_owner\" value=\"", htmlspecialchars($fndata->fields['proowner'], ENT_QUOTES, 'UTF-8'), "\" /></td></tr>\n";
			}

			echo "</table></div>\n";
			echo "<div class=\"ppg-actions\"><input type=\"hidden\" name=\"action\" value=\"save_edit\" />\n";
			echo "<input type=\"hidden\" name=\"function\" value=\"", htmlspecialchars($_REQUEST['function'], ENT_QUOTES, 'UTF-8'), "\" />\n";
			echo "<input type=\"hidden\" name=\"function_oid\" value=\"", htmlspecialchars($_REQUEST['function_oid'], ENT_QUOTES, 'UTF-8'), "\" />\n";
			echo $misc->form;
			echo "<input type=\"submit\" value=\"{$lang['stralter']}\" />\n<input type=\"submit\" name=\"cancel\" value=\"{$lang['strcancel']}\" /></div>\n</form></div>\n";
		} else {
			echo "<p>{$lang['strnodata']}</p>\n";
		}
	}

	/**
	 * Show read only properties of a function
	 */
	function doProperties($msg = '') {
		global $data, $misc, $lang;

		$misc->printTrail('function');
		$misc->printTitle($lang['strproperties'], 'pg.function');
		$misc->printMsg($msg);

		$funcdata = $data->getFunction($_REQUEST['function_oid']);

		if ($funcdata->recordCount() > 0) {
			if ($data->hasNamedParams()) {
				$args_arr = isset($funcdata->fields['proallarguments'])
					? $data->phpArray($funcdata->fields['proallarguments'])
					: explode(', ', $funcdata->fields['proarguments']);
				$names_arr = $data->phpArray($funcdata->fields['proargnames']);
				$modes_arr = $data->phpArray($funcdata->fields['proargmodes']);
				$args = '';
				for ($i = 0; $i < sizeof($args_arr); $i++) {
					if ($i != 0) $args .= ', ';
					if (isset($modes_arr[$i])) {
						switch ($modes_arr[$i]) {
							case 'i': $args .= " IN "; break;
							case 'o': $args .= " OUT "; break;
							case 'b': $args .= " INOUT "; break;
							case 'v': $args .= " VARIADIC "; break;
							case 't': $args .= " TABLE "; break;
						}
					}
					if (isset($names_arr[$i]) && $names_arr[$i] != '') {
						$data->fieldClean($names_arr[$i]);
						$args .= '"' . $names_arr[$i] . '" ';
					}
					$args .= $args_arr[$i];
				}
			} else {
				$args = $funcdata->fields['proarguments'];
			}

			if ($funcdata->fields['procomment'] !== null)
				echo "<p class=\"comment\">", $misc->printVal($funcdata->fields['procomment']), "</p>\n";

			$funcdata->fields['proretset'] = $data->phpBool($funcdata->fields['proretset']);
			$func_full = $funcdata->fields['proname'] . "(" . $funcdata->fields['proarguments'] . ")";

			echo "<div class=\"ppg-panel\"><div class=\"table-wrap\"><table style=\"width: 100%\">\n";
			echo "<tr><th class=\"data\">{$lang['strfunction']}</th><th class=\"data\">{$lang['strarguments']}</th><th class=\"data\">{$lang['strreturns']}</th><th class=\"data\">{$lang['strproglanguage']}</th></tr>\n";
			echo "<tr><td class=\"data1\">", $misc->printVal($funcdata->fields['proname']), "</td><td class=\"data1\">", $misc->printVal($args), "</td><td class=\"data1\">", ($funcdata->fields['proretset'] ? "setof " : ""), $misc->printVal($funcdata->fields['proresult']), "</td><td class=\"data1\">", $misc->printVal($funcdata->fields['prolanguage']), "</td></tr>\n";

			$fnlang = strtolower($funcdata->fields['prolanguage']);
			if ($fnlang == 'c') {
				echo "<tr><th class=\"data\" colspan=\"2\">{$lang['strobjectfile']}</th><th class=\"data\" colspan=\"2\">{$lang['strlinksymbol']}</th></tr>\n";
				echo "<tr><td class=\"data1\" colspan=\"2\">", $misc->printVal($funcdata->fields['probin']), "</td><td class=\"data1\" colspan=\"2\">", $misc->printVal($funcdata->fields['prosrc']), "</td></tr>\n";
			} elseif ($fnlang == 'internal') {
				echo "<tr><th class=\"data\" colspan=\"4\">{$lang['strlinksymbol']}</th></tr>\n";
				echo "<tr><td class=\"data1\" colspan=\"4\">", $misc->printVal($funcdata->fields['prosrc']), "</td></tr>\n";
			} else {
				include_once('./libraries/highlight.php');
				echo "<tr><th class=\"data\" colspan=\"4\">{$lang['strdefinition']}</th></tr>\n";
				if (isset($data->langmap[$funcdata->fields['prolanguage']])) {
					$temp = syntax_highlight(htmlspecialchars($funcdata->fields['prosrc'], ENT_QUOTES, 'UTF-8'), $data->langmap[$funcdata->fields['prolanguage']]);
					$tag = 'prenoescape';
				} else {
					$temp = $funcdata->fields['prosrc'];
					$tag = 'pre';
				}
				echo "<tr><td class=\"data1\" colspan=\"4\">", $misc->printVal($temp, $tag, array('lineno' => true, 'class' => 'data1')), "</td></tr>\n";
			}

			if ($data->hasFunctionCosting()) {
				echo "<tr><th class=\"data required\" colspan=\"4\">{$lang['strfunctioncosting']}</th></tr>\n";
				echo "<tr><td class=\"data1\" colspan=\"2\">{$lang['strexecutioncost']}: ", $misc->printVal($funcdata->fields['procost']), "</td><td class=\"data1\" colspan=\"2\">{$lang['strresultrows']}: ", $misc->printVal($funcdata->fields['prorows']), "</td></tr>\n";
			}

			if (is_array($data->funcprops) && sizeof($data->funcprops) > 0) {
				$funcprops = $data->getFunctionProperties($funcdata->fields);
				echo "<tr><th class=\"data\" colspan=\"4\">{$lang['strproperties']}</th></tr>\n";
				echo "<tr><td class=\"data1\" colspan=\"4\">\n";
				foreach ($funcprops as $v) echo $misc->printVal($v), "<br />\n";
				echo "</td></tr>\n";
			}

			echo "<tr><td class=\"data1\" colspan=\"4\">{$lang['strowner']}: ", htmlspecialchars($funcdata->fields['proowner'], ENT_QUOTES, 'UTF-8'), "</td></tr>\n";
			echo "</table></div></div>\n";
		} else {
			echo "<p>{$lang['strnodata']}</p>\n";
		}

		$navlinks = array(
			'showall' => array('attr' => array('href' => array('url' => 'functions.php', 'urlvars' => array('server' => $_REQUEST['server'], 'database' => $_REQUEST['database'], 'schema' => $_REQUEST['schema']))), 'content' => $lang['strshowallfunctions']),
			'alter' => array('attr' => array('href' => array('url' => 'functions.php', 'urlvars' => array('action' => 'edit', 'server' => $_REQUEST['server'], 'database' => $_REQUEST['database'], 'schema' => $_REQUEST['schema'], 'function' => $_REQUEST['function'], 'function_oid' => $_REQUEST['function_oid']))), 'content' => $lang['stralter']),
			'drop' => array('attr' => array('href' => array('url' => 'functions.php', 'urlvars' => array('action' => 'confirm_drop', 'server' => $_REQUEST['server'], 'database' => $_REQUEST['database'], 'schema' => $_REQUEST['schema'], 'function' => $func_full, 'function_oid' => $_REQUEST['function_oid']))), 'content' => $lang['strdrop'])
		);
		$misc->printNavLinks($navlinks, 'functions-properties', get_defined_vars());
	}

	/**
	 * Show confirmation of drop and perform actual drop
	 */
	function doDrop($confirm) {
		global $data, $misc, $lang, $_reload_browser;

		if (empty($_REQUEST['function']) && empty($_REQUEST['ma'])) {
			doDefault($lang['strspecifyfunctiontodrop']);
			exit();
		}

		if ($confirm) {
			$misc->printTrail('schema');
			$misc->printTitle($lang['strdrop'], 'pg.function.drop');

			echo "<div class=\"ppg-panel\">\n<form action=\"functions.php\" method=\"post\">\n";
			if (isset($_REQUEST['ma'])) {
				foreach ($_REQUEST['ma'] as $v) {
					$a = unserialize(htmlspecialchars_decode($v, ENT_QUOTES));
					echo "<p>", sprintf($lang['strconfdropfunction'], $misc->printVal($a['function'])), "</p>\n";
					echo '<input type="hidden" name="function[]" value="', htmlspecialchars($a['function'], ENT_QUOTES, 'UTF-8'), "\" />\n";
					echo "<input type=\"hidden\" name=\"function_oid[]\" value=\"", htmlspecialchars($a['function_oid'], ENT_QUOTES, 'UTF-8'), "\" />\n";
				}
			} else {
				echo "<p>", sprintf($lang['strconfdropfunction'], $misc->printVal($_REQUEST['function'])), "</p>\n";
				echo "<input type=\"hidden\" name=\"function\" value=\"", htmlspecialchars($_REQUEST['function'], ENT_QUOTES, 'UTF-8'), "\" />\n";
				echo "<input type=\"hidden\" name=\"function_oid\" value=\"", htmlspecialchars($_REQUEST['function_oid'], ENT_QUOTES, 'UTF-8'), "\" />\n";
			}

			echo "<input type=\"hidden\" name=\"action\" value=\"drop\" />\n", $misc->form;
			echo "<p><input type=\"checkbox\" id=\"cascade\" name=\"cascade\" /><label for=\"cascade\">{$lang['strcascade']}</label></p>\n";
			echo "<div class=\"ppg-actions\"><input type=\"submit\" name=\"drop\" value=\"{$lang['strdrop']}\" />\n<input type=\"submit\" name=\"cancel\" value=\"{$lang['strcancel']}\" /></div>\n</form></div>\n";
		} else {
			if (is_array($_POST['function_oid'])) {
				$msg = '';
				if ($data->beginTransaction() == 0) {
					foreach ($_POST['function_oid'] as $k => $s) {
						$status = $data->dropFunction($s, isset($_POST['cascade']));
						if ($status == 0) $msg .= sprintf('%s: %s<br />', htmlentities($_POST['function'][$k], ENT_QUOTES, 'UTF-8'), $lang['strfunctiondropped']);
						else { $data->endTransaction(); doDefault(sprintf('%s%s: %s<br />', $msg, htmlentities($_POST['function'][$k], ENT_QUOTES, 'UTF-8'), $lang['strfunctiondroppedbad'])); return; }
					}
				}
				if ($data->endTransaction() == 0) { $_reload_browser = true; doDefault($msg); }
				else doDefault($lang['strfunctiondroppedbad']);
			} else {
				$status = $data->dropFunction($_POST['function_oid'], isset($_POST['cascade']));
				if ($status == 0) { $_reload_browser = true; doDefault($lang['strfunctiondropped']); }
				else doDefault($lang['strfunctiondroppedbad']);
			}
		}
	}

	/**
	 * Displays a screen where they can enter a new function
	 */
	function doCreate($msg = '', $szJS = "") {
		global $data, $misc, $lang, $conf;

		$misc->printTrail('schema');
		if (!isset($_POST['formFunction'])) $_POST['formFunction'] = '';
		if (!isset($_POST['formArguments'])) $_POST['formArguments'] = '';
		if (!isset($_POST['formReturns'])) $_POST['formReturns'] = '';
		if (!isset($_POST['formLanguage'])) $_POST['formLanguage'] = isset($_REQUEST['language']) ? $_REQUEST['language'] : 'sql';
		if (!isset($_POST['formDefinition'])) $_POST['formDefinition'] = '';
		if (!isset($_POST['formObjectFile'])) $_POST['formObjectFile'] = '';
		if (!isset($_POST['formLinkSymbol'])) $_POST['formLinkSymbol'] = '';
		if (!isset($_POST['formProperties'])) $_POST['formProperties'] = $data->defaultprops;
		if (!isset($_POST['formSetOf'])) $_POST['formSetOf'] = '';
		if (!isset($_POST['formArray'])) $_POST['formArray'] = '';
		if (!isset($_POST['formCost'])) $_POST['formCost'] = '';
		if (!isset($_POST['formRows'])) $_POST['formRows'] = '';
		if (!isset($_POST['formComment'])) $_POST['formComment'] = '';

		$types = $data->getTypes(true, true, true);
		$langs = $data->getLanguages(true);
		$fnlang = strtolower($_POST['formLanguage']);

		switch ($fnlang) {
			case 'c': $misc->printTitle($lang['strcreatecfunction'], 'pg.function.create.c'); break;
			case 'internal': $misc->printTitle($lang['strcreateinternalfunction'], 'pg.function.create.internal'); break;
			default: $misc->printTitle($lang['strcreateplfunction'], 'pg.function.create.pl'); break;
		}
		$misc->printMsg($msg);

		$szTypes = "";
		while (!$types->EOF) {
			$szSelected = ($types->fields['typname'] == $_POST['formReturns']) ? ' selected="selected"' : '';
			$szTypes .= "<option value=\"" . htmlspecialchars($types->fields['typname'], ENT_QUOTES, 'UTF-8') . "\"{$szSelected}>" . htmlspecialchars($types->fields['typname'], ENT_QUOTES, 'UTF-8') . "</option>";
			$types->moveNext();
		}

		$szFunctionName = "<td class=\"data1\"><input name=\"formFunction\" size=\"16\" maxlength=\"{$data->_maxNameLen}\" value=\"" . htmlspecialchars($_POST['formFunction'], ENT_QUOTES, 'UTF-8') . "\" /></td>";
		$szReturns = "<td class=\"data1\" colspan=\"2\"><select name=\"formSetOf\"><option value=\"\"" . ($_POST['formSetOf'] == '' ? ' selected="selected"' : '') . "></option><option value=\"SETOF\"" . ($_POST['formSetOf'] == 'SETOF' ? ' selected="selected"' : '') . ">SETOF</option></select><select name=\"formReturns\">{$szTypes}</select><select name=\"formArray\"><option value=\"\"" . ($_POST['formArray'] == '' ? ' selected="selected"' : '') . "></option><option value=\"[]\"" . ($_POST['formArray'] == '[]' ? ' selected="selected"' : '') . ">[ ]</option></select></td>";

		$szLanguage = "<td class=\"data1\">";
		if ($fnlang == 'c' || $fnlang == 'internal') {
			$szLanguage .= htmlspecialchars($_POST['formLanguage'], ENT_QUOTES, 'UTF-8') . "\n<input type=\"hidden\" name=\"formLanguage\" value=\"" . htmlspecialchars($_POST['formLanguage'], ENT_QUOTES, 'UTF-8') . "\" />\n";
		} else {
			$szLanguage .= "<select name=\"formLanguage\">\n";
			while (!$langs->EOF) {
				$szSelected = ($langs->fields['lanname'] == $_POST['formLanguage']) ? ' selected="selected"' : '';
				if (strtolower($langs->fields['lanname']) != 'c' && strtolower($langs->fields['lanname']) != 'internal')
					$szLanguage .= "<option value=\"" . htmlspecialchars($langs->fields['lanname'], ENT_QUOTES, 'UTF-8') . "\"{$szSelected}>\n" . $misc->printVal($langs->fields['lanname']) . "</option>";
				$langs->moveNext();
			}
			$szLanguage .= "</select>\n";
		}
		$szLanguage .= "</td>";

		$szModes = "<select name=\"formArgModes[]\" style=\"width:100%;\"><option value=\"IN\">IN</option><option value=\"OUT\">OUT</option><option value=\"INOUT\">INOUT</option></select>";
		$szArgReturns = "<select name=\"formArgArray[]\"><option value=\"\"></option><option value=\"[]\">[]</option></select>";
		$szImgPath = !empty($conf['theme']) ? "images/themes/{$conf['theme']}" : "images/themes/default";
		$szJSTRArg = empty($msg) ? "<script type=\"text/javascript\">addArg();</script>\n" : "";
		$szJSAddTR = "<tr id=\"parent_add_tr\" onclick=\"addArg();\" onmouseover=\"this.style.cursor='pointer'\">\n<td style=\"text-align: right\" colspan=\"6\" class=\"data3\"><table><tr><td class=\"data3\"><img src=\"{$szImgPath}/AddArguments.png\" alt=\"Add Argument\" /></td><td class=\"data3\"><span style=\"font-size: 8pt\">{$lang['strargadd']}</span></td></tr></table></td>\n</tr>\n";

		echo "<script src=\"functions.js\" type=\"text/javascript\"></script>\n<script type=\"text/javascript\">//<![CDATA[\nvar g_types_select = '<select name=\"formArgType[]\">{$szTypes}</select>{$szArgReturns}';\nvar g_modes_select = '{$szModes}';\nvar g_name = '';\nvar g_lang_strargremove = '", htmlspecialchars($lang["strargremove"], ENT_QUOTES, 'UTF-8'), "';\nvar g_lang_strargnoargs = '", htmlspecialchars($lang["strargnoargs"], ENT_QUOTES, 'UTF-8'), "';\nvar g_lang_strargenableargs = '", htmlspecialchars($lang["strargenableargs"], ENT_QUOTES, 'UTF-8'), "';\nvar g_lang_strargnorowabove = '", htmlspecialchars($lang["strargnorowabove"], ENT_QUOTES, 'UTF-8'), "';\nvar g_lang_strargnorowbelow = '", htmlspecialchars($lang["strargnorowbelow"], ENT_QUOTES, 'UTF-8'), "';\nvar g_lang_strargremoveconfirm = '", htmlspecialchars($lang["strargremoveconfirm"], ENT_QUOTES, 'UTF-8'), "';\nvar g_lang_strargraise = '", htmlspecialchars($lang["strargraise"], ENT_QUOTES, 'UTF-8'), "';\nvar g_lang_strarglower = '", htmlspecialchars($lang["strarglower"], ENT_QUOTES, 'UTF-8'), "';\n//]]></script>\n";

		echo "<div class=\"ppg-panel\">\n<form action=\"functions.php\" method=\"post\">\n<div class=\"table-wrap\">\n<table><tbody id=\"args_table\">\n";
		echo "<tr><th class=\"data required\">{$lang['strname']}</th><th class=\"data required\" colspan=\"2\">{$lang['strreturns']}</th><th class=\"data required\">{$lang['strproglanguage']}</th></tr>\n";
		echo "<tr>{$szFunctionName}\n{$szReturns}\n{$szLanguage}</tr>\n";
		echo "<tr><th class=\"data\" colspan=\"7\">{$lang['strarguments']}</th></tr>\n";
		echo "<tr><th class=\"data required\">{$lang['strargmode']}</th><th class=\"data required\">{$lang['strname']}</th><th class=\"data required\" colspan=\"2\">{$lang['strargtype']}</th></tr>\n";
		echo "{$szJSAddTR}\n";

		if ($fnlang == 'c') {
			echo "<tr><th class=\"data required\" colspan=\"2\">{$lang['strobjectfile']}</th><th class=\"data\" colspan=\"2\">{$lang['strlinksymbol']}</th></tr>\n";
			echo "<tr><td class=\"data1\" colspan=\"2\"><input type=\"text\" name=\"formObjectFile\" style=\"width:100%\" value=\"", htmlspecialchars($_POST['formObjectFile'], ENT_QUOTES, 'UTF-8'), "\" /></td><td class=\"data1\" colspan=\"2\"><input type=\"text\" name=\"formLinkSymbol\" style=\"width:100%\" value=\"", htmlspecialchars($_POST['formLinkSymbol'], ENT_QUOTES, 'UTF-8'), "\" /></td></tr>\n";
		} elseif ($fnlang == 'internal') {
			echo "<tr><th class=\"data\" colspan=\"4\">{$lang['strlinksymbol']}</th></tr>\n";
			echo "<tr><td class=\"data1\" colspan=\"4\"><input type=\"text\" name=\"formLinkSymbol\" style=\"width:100%\" value=\"", htmlspecialchars($_POST['formLinkSymbol'], ENT_QUOTES, 'UTF-8'), "\" /></td></tr>\n";
		} else {
			echo "<tr><th class=\"data required\" colspan=\"4\">{$lang['strdefinition']}</th></tr>\n";
			echo "<tr><td class=\"data1\" colspan=\"4\"><textarea class=\"sql-editor\" rows=\"20\" cols=\"50\" name=\"formDefinition\">", htmlspecialchars($_POST['formDefinition'], ENT_QUOTES, 'UTF-8'), "</textarea></td></tr>\n";
		}

		echo "<tr><th class=\"data\" colspan=\"4\">{$lang['strcomment']}</th></tr>\n";
		echo "<tr><td class=\"data1\" colspan=\"4\"><textarea class=\"sql-editor\" name=\"formComment\" rows=\"3\" cols=\"50\">", htmlspecialchars($_POST['formComment'], ENT_QUOTES, 'UTF-8'), "</textarea></td></tr>\n";

		if ($data->hasFunctionCosting()) {
			echo "<tr><th class=\"data required\" colspan=\"4\">{$lang['strfunctioncosting']}</th></tr>\n";
			echo "<tr><td class=\"data1\" colspan=\"2\">{$lang['strexecutioncost']}: <input name=\"formCost\" size=\"16\" value=\"", htmlspecialchars($_POST['formCost'], ENT_QUOTES, 'UTF-8'), "\" /></td><td class=\"data1\" colspan=\"2\">{$lang['strresultrows']}: <input name=\"formRows\" size=\"16\" value=\"", htmlspecialchars($_POST['formRows'], ENT_QUOTES, 'UTF-8'), "\" /></td></tr>\n";
		}

		if (is_array($data->funcprops) && sizeof($data->funcprops) > 0) {
			echo "<tr><th class=\"data required\" colspan=\"4\">{$lang['strproperties']}</th></tr>\n";
			echo "<tr><td class=\"data1\" colspan=\"4\">\n";
			$i = 0;
			foreach ($data->funcprops as $v) {
				echo "<select name=\"formProperties[{$i}]\">\n";
				foreach ($v as $p) echo "<option value=\"", htmlspecialchars($p, ENT_QUOTES, 'UTF-8'), "\"", ($p == $_POST['formProperties'][$i]) ? ' selected="selected"' : '', ">", $misc->printVal($p), "</option>\n";
				echo "</select><br />\n";
				$i++;
			}
			echo "</td></tr>\n";
		}
		echo "</tbody></table></div>\n";
		echo $szJSTRArg;
		echo "<div class=\"ppg-actions\"><input type=\"hidden\" name=\"action\" value=\"save_create\" />\n", $misc->form;
		echo "<input type=\"submit\" value=\"{$lang['strcreate']}\" />\n<input type=\"submit\" name=\"cancel\" value=\"{$lang['strcancel']}\" /></div>\n</form></div>\n";
		echo $szJS;
	}

	function doSaveCreate() {
		global $data, $lang;
		$fnlang = strtolower($_POST['formLanguage']);
		if ($fnlang == 'c') $def = array($_POST['formObjectFile'], $_POST['formLinkSymbol']);
		elseif ($fnlang == 'internal') $def = $_POST['formLinkSymbol'];
		else $def = $_POST['formDefinition'];

		echo "<script src=\"functions.js\" type=\"text/javascript\"></script><script type=\"text/javascript\">" . buildJSData() . "</script>";
		$szJS = !empty($_POST['formArgName'])
			? buildJSRows(buildFunctionArguments($_POST))
			: "<script type=\"text/javascript\" src=\"functions.js\">noArgsRebuild(addArg());</script>";

		$cost = (isset($_POST['formCost']) && is_numeric($_POST['formCost']) && $_POST['formCost'] == (int)$_POST['formCost'] && $_POST['formCost'] >= 0) ? $_POST['formCost'] : null;
		$rows = (isset($_POST['formRows']) && is_numeric($_POST['formRows']) && $_POST['formRows'] == (int)$_POST['formRows']) ? $_POST['formRows'] : null;

		if ($_POST['formFunction'] == '') doCreate($lang['strfunctionneedsname'], $szJS);
		elseif ($fnlang != 'internal' && !$def) doCreate($lang['strfunctionneedsdef'], $szJS);
		else {
			$status = $data->createFunction($_POST['formFunction'], empty($_POST['nojs']) ? buildFunctionArguments($_POST) : $_POST['formArguments'],
				$_POST['formReturns'] . $_POST['formArray'], $def, $_POST['formLanguage'],
				$_POST['formProperties'], $_POST['formSetOf'] == 'SETOF', $cost, $rows, $_POST['formComment'], false);
			if ($status == 0) doDefault($lang['strfunctioncreated']);
			else doCreate($lang['strfunctioncreatedbad'], $szJS);
		}
	}

	function buildFunctionArguments($arrayVars) {
		if (isset($_POST['formArgName'])) {
			$arrayArgs = array();
			foreach ($arrayVars['formArgName'] as $pK => $pV) {
				$arrayArgs[] = $arrayVars['formArgModes'][$pK] . ' ' . trim($pV) . ' ' . trim($arrayVars['formArgType'][$pK]) . $arrayVars['formArgArray'][$pK];
			}
			return implode(",", $arrayArgs);
		}
		return '';
	}

	function buildJSRows($szArgs) {
		$arrayModes = array('IN', 'OUT', 'INOUT');
		$szReturn = '';
		foreach (explode(',', $szArgs) as $pV) {
			$arrayWords = explode(' ', $pV);
			$szMode = in_array($arrayWords[0], $arrayModes) ? array_shift($arrayWords) : '';
			$szArgName = array_shift($arrayWords);
			$joined = implode(' ', $arrayWords);
			if (strpos($joined, '[]') === false) { $szArgType = $joined; $bArgIsArray = "false"; }
			else { $szArgType = str_replace('[]', '', $joined); $bArgIsArray = "true"; }
			$szReturn .= "<script type=\"text/javascript\">RebuildArgTR('{$szMode}','{$szArgName}','{$szArgType}',new Boolean({$bArgIsArray}));</script>";
		}
		return $szReturn;
	}

	function buildJSData() {
		global $data;
		$arrayTypes = $data->getTypes(true, true, true);
		$arrayPTypes = array();
		while (!$arrayTypes->EOF) { $arrayPTypes[] = "'" . $arrayTypes->fields['typname'] . "'"; $arrayTypes->moveNext(); }
		return 'g_main_types = new Array(' . implode(',', $arrayPTypes) . ');g_main_modes = new Array(\'IN\',\'OUT\',\'INOUT\');';
	}

	function doDefault($msg = '') {
		global $data, $misc, $lang;
		$misc->printTrail('schema'); $misc->printTabs('schema', 'functions'); $misc->printMsg($msg);
		$funcs = $data->getFunctions();

		$columns = array(
			'function' => array('title' => $lang['strfunction'], 'field' => field('proproto'), 'url' => "redirect.php?subject=function&amp;action=properties&amp;{$misc->href}&amp;", 'vars' => array('function' => 'proproto', 'function_oid' => 'prooid')),
			'returns' => array('title' => $lang['strreturns'], 'field' => field('proreturns')),
			'owner' => array('title' => $lang['strowner'], 'field' => field('proowner')),
			'proglanguage' => array('title' => $lang['strproglanguage'], 'field' => field('prolanguage')),
			'actions' => array('title' => $lang['stractions']),
			'comment' => array('title' => $lang['strcomment'], 'field' => field('procomment')),
		);

		$actions = array(
			'multiactions' => array('keycols' => array('function' => 'proproto', 'function_oid' => 'prooid'), 'url' => 'functions.php'),
			'alter' => array('content' => $lang['stralter'], 'attr' => array('href' => array('url' => 'functions.php', 'urlvars' => array('action' => 'edit', 'function' => field('proproto'), 'function_oid' => field('prooid'))))),
			'drop' => array('multiaction' => 'confirm_drop', 'content' => $lang['strdrop'], 'attr' => array('href' => array('url' => 'functions.php', 'urlvars' => array('action' => 'confirm_drop', 'function' => field('proproto'), 'function_oid' => field('prooid'))))),
			'privileges' => array('content' => $lang['strprivileges'], 'attr' => array('href' => array('url' => 'privileges.php', 'urlvars' => array('subject' => 'function', 'function' => field('proproto'), 'function_oid' => field('prooid'))))),
		);

		$misc->printTable($funcs, $columns, $actions, 'functions-functions', $lang['strnofunctions']);

		$navlinks = array(
			'createpl' => array('attr' => array('href' => array('url' => 'functions.php', 'urlvars' => array('action' => 'create', 'server' => $_REQUEST['server'], 'database' => $_REQUEST['database'], 'schema' => $_REQUEST['schema']))), 'content' => $lang['strcreateplfunction']),
			'createinternal' => array('attr' => array('href' => array('url' => 'functions.php', 'urlvars' => array('action' => 'create', 'language' => 'internal', 'server' => $_REQUEST['server'], 'database' => $_REQUEST['database'], 'schema' => $_REQUEST['schema']))), 'content' => $lang['strcreateinternalfunction']),
			'createc' => array('attr' => array('href' => array('url' => 'functions.php', 'urlvars' => array('action' => 'create', 'language' => 'C', 'server' => $_REQUEST['server'], 'database' => $_REQUEST['database'], 'schema' => $_REQUEST['schema']))), 'content' => $lang['strcreatecfunction'])
		);
		$misc->printNavLinks($navlinks, 'functions-functions', get_defined_vars());
	}

	function doTree() {
		global $misc, $data;
		$funcs = $data->getFunctions();
		$proto = concat(field('proname'), ' (', field('proarguments'), ')');
		$reqvars = $misc->getRequestVars('function');
		$attrs = array('text' => $proto, 'icon' => 'Function', 'toolTip' => field('procomment'), 'action' => url('redirect.php', $reqvars, array('action' => 'properties', 'function' => $proto, 'function_oid' => field('prooid'))));
		$misc->printTree($funcs, $attrs, 'functions');
		exit;
	}

	if ($action == 'tree') doTree();

	$misc->printHeader($lang['strfunctions'], _functionsHeadExtra());
	$misc->printBody();

	switch ($action) {
		case 'save_create': if (isset($_POST['cancel'])) doDefault(); else doSaveCreate(); break;
		case 'create': doCreate(); break;
		case 'drop': if (isset($_POST['drop'])) doDrop(false); else doDefault(); break;
		case 'confirm_drop': doDrop(true); break;
		case 'save_edit': if (isset($_POST['cancel'])) doDefault(); else doSaveEdit(); break;
		case 'edit': doEdit(); break;
		case 'properties': doProperties(); break;
		default: doDefault(); break;
	}

	$misc->printFooter();
?>
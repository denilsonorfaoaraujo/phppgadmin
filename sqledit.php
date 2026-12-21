<?php

	/**
	 * Alternative SQL editing window
	 *
	 * $Id: sqledit.php,v 1.40 2008/01/10 19:37:07 xzilla Exp $
	 */

	// Include application functions
	include_once('./libraries/lib.inc.php');

	$action = (isset($_REQUEST['action'])) ? $_REQUEST['action'] : '';
	if (!isset($msg)) $msg = '';

	function _sqlPopupHeadExtra() {
		return '
		<style type="text/css">
			.sql-panel { background: var(--bg-surface, #fff); border: 1px solid var(--border-subtle, #e2e8f0); border-radius: var(--radius-md, 10px); padding: 14px; box-shadow: var(--shadow-sm, 0 1px 2px rgba(15,23,42,.06)); }
			.sql-row { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin: 10px 0; }
			.sql-editor { width: 100%; min-height: 190px; font-family: var(--font-mono, monospace); font-size: 13px; line-height: 1.5; padding: 10px 12px; border: 1px solid var(--border-color, #cbd5e1); border-radius: var(--radius-sm, 6px); resize: vertical; }
			.sql-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-top: 12px; }
		</style>';
	}

	function _printConnection() {
		global $data, $action, $misc;

		$onchange = "onchange=\"location.href='sqledit.php?action=" .
				urlencode($action) . "&amp;server=' + encodeURI(server.options[server.selectedIndex].value) + '&amp;database=' + encodeURI(database.options[database.selectedIndex].value) + ";

		if ($action == 'find') {
			$onchange .= "'&amp;term=' + encodeURI(term.value) + '&amp;filter=' + encodeURI(filter.value) + '&amp;'\"";
		} else {
			$onchange .= "'&amp;query=' + encodeURI(query.value) + '&amp;search_path=' + encodeURI(search_path.value) + (paginate.checked ? '&amp;paginate=on' : '')  + '&amp;'\"";
		}

		$misc->printConnection($onchange);
	}

	function doFind() {
		global $data, $misc, $lang, $conf;

		if (!isset($_REQUEST['term'])) $_REQUEST['term'] = '';
		if (!isset($_REQUEST['filter'])) $_REQUEST['filter'] = '';

		$misc->printHeader($lang['strfind'], _sqlPopupHeadExtra());

		echo "<body onload=\"window.focus();\">\n";

		$misc->printTabs($misc->getNavTabs('popup'), 'find');

		echo "<div class=\"sql-panel\">\n";
		echo "<form action=\"database.php\" method=\"post\" target=\"detail\">\n";
		_printConnection();
		echo "<div class=\"sql-row\"><input name=\"term\" value=\"", htmlspecialchars($_REQUEST['term'], ENT_QUOTES, 'UTF-8'),
			"\" size=\"32\" maxlength=\"{$data->_maxNameLen}\" placeholder=\"Buscar objeto...\" />\n";

		echo "<select name=\"filter\">\n";
		echo "\t<option value=\"\"", ($_REQUEST['filter'] == '') ? ' selected="selected"' : '', ">{$lang['strallobjects']}</option>\n";
		echo "\t<option value=\"SCHEMA\"", ($_REQUEST['filter'] == 'SCHEMA') ? ' selected="selected"' : '', ">{$lang['strschemas']}</option>\n";
		echo "\t<option value=\"TABLE\"", ($_REQUEST['filter'] == 'TABLE') ? ' selected="selected"' : '', ">{$lang['strtables']}</option>\n";
		echo "\t<option value=\"VIEW\"", ($_REQUEST['filter'] == 'VIEW') ? ' selected="selected"' : '', ">{$lang['strviews']}</option>\n";
		echo "\t<option value=\"SEQUENCE\"", ($_REQUEST['filter'] == 'SEQUENCE') ? ' selected="selected"' : '', ">{$lang['strsequences']}</option>\n";
		echo "\t<option value=\"COLUMN\"", ($_REQUEST['filter'] == 'COLUMN') ? ' selected="selected"' : '', ">{$lang['strcolumns']}</option>\n";
		echo "\t<option value=\"RULE\"", ($_REQUEST['filter'] == 'RULE') ? ' selected="selected"' : '', ">{$lang['strrules']}</option>\n";
		echo "\t<option value=\"INDEX\"", ($_REQUEST['filter'] == 'INDEX') ? ' selected="selected"' : '', ">{$lang['strindexes']}</option>\n";
		echo "\t<option value=\"TRIGGER\"", ($_REQUEST['filter'] == 'TRIGGER') ? ' selected="selected"' : '', ">{$lang['strtriggers']}</option>\n";
		echo "\t<option value=\"CONSTRAINT\"", ($_REQUEST['filter'] == 'CONSTRAINT') ? ' selected="selected"' : '', ">{$lang['strconstraints']}</option>\n";
		echo "\t<option value=\"FUNCTION\"", ($_REQUEST['filter'] == 'FUNCTION') ? ' selected="selected"' : '', ">{$lang['strfunctions']}</option>\n";
		echo "\t<option value=\"DOMAIN\"", ($_REQUEST['filter'] == 'DOMAIN') ? ' selected="selected"' : '', ">{$lang['strdomains']}</option>\n";
		if ($conf['show_advanced']) {
			echo "\t<option value=\"AGGREGATE\"", ($_REQUEST['filter'] == 'AGGREGATE') ? ' selected="selected"' : '', ">{$lang['straggregates']}</option>\n";
			echo "\t<option value=\"TYPE\"", ($_REQUEST['filter'] == 'TYPE') ? ' selected="selected"' : '', ">{$lang['strtypes']}</option>\n";
			echo "\t<option value=\"OPERATOR\"", ($_REQUEST['filter'] == 'OPERATOR') ? ' selected="selected"' : '', ">{$lang['stroperators']}</option>\n";
			echo "\t<option value=\"OPCLASS\"", ($_REQUEST['filter'] == 'OPCLASS') ? ' selected="selected"' : '', ">{$lang['stropclasses']}</option>\n";
			echo "\t<option value=\"CONVERSION\"", ($_REQUEST['filter'] == 'CONVERSION') ? ' selected="selected"' : '', ">{$lang['strconversions']}</option>\n";
			echo "\t<option value=\"LANGUAGE\"", ($_REQUEST['filter'] == 'LANGUAGE') ? ' selected="selected"' : '', ">{$lang['strlanguages']}</option>\n";
		}
		echo "</select>\n";

		echo "<input type=\"submit\" value=\"", htmlspecialchars($lang['strfind'], ENT_QUOTES, 'UTF-8'), "\" />\n";
		echo "<input type=\"hidden\" name=\"action\" value=\"find\" /></div>\n";
		echo "</form></div>\n";

		$misc->setFocus('forms[0].term');
	}

	function doDefault() {
		global $data, $misc, $lang;

		if (!isset($_SESSION['sqlquery'])) $_SESSION['sqlquery'] = '';

		$misc->printHeader($lang['strsql'], _sqlPopupHeadExtra());

		echo "<body onload=\"window.focus();\">\n";

		$misc->printTabs($misc->getNavTabs('popup'), 'sql');

		echo "<div class=\"sql-panel\">\n";
		echo "<form action=\"sql.php\" method=\"post\" enctype=\"multipart/form-data\" target=\"detail\">\n";
		_printConnection();
		echo "\n";
		if (!isset($_REQUEST['search_path']))
			$_REQUEST['search_path'] = implode(',', $data->getSearchPath());

		echo "<div class=\"sql-row\"><label>";
		$misc->printHelp($lang['strsearchpath'], 'pg.schema.search_path');
		echo ": <input type=\"text\" name=\"search_path\" size=\"50\" value=\"",
			htmlspecialchars($_REQUEST['search_path'], ENT_QUOTES, 'UTF-8'), "\" /></label></div>\n";

		echo "<textarea class=\"sql-editor\" rows=\"10\" cols=\"50\" name=\"query\" spellcheck=\"false\">",
			htmlspecialchars($_SESSION['sqlquery'], ENT_QUOTES, 'UTF-8'), "</textarea>\n";

		if (ini_get('file_uploads')) {
			$max_size = $misc->inisizeToBytes(ini_get('upload_max_filesize'));
			if (is_double($max_size) && $max_size > 0) {
				echo "<div class=\"sql-row\"><input type=\"hidden\" name=\"MAX_FILE_SIZE\" value=\"{$max_size}\" />\n";
				echo "<label for=\"script\">{$lang['struploadscript']}</label> <input id=\"script\" name=\"script\" type=\"file\" /></div>\n";
			}
		}

		echo "<div class=\"sql-row\"><label for=\"paginate\"><input type=\"checkbox\" id=\"paginate\" name=\"paginate\"", (isset($_REQUEST['paginate']) ? ' checked="checked"' : ''), " />&nbsp;{$lang['strpaginate']}</label></div>\n";

		echo "<div class=\"sql-actions\"><input type=\"submit\" name=\"execute\" accesskey=\"r\" value=\"", htmlspecialchars($lang['strexecute'], ENT_QUOTES, 'UTF-8'), "\" />\n";
		echo "<input type=\"reset\" accesskey=\"q\" value=\"", htmlspecialchars($lang['strreset'], ENT_QUOTES, 'UTF-8'), "\" /></div>\n";
		echo "</form></div>\n";

		$misc->setFocus('forms[0].query');
	}

	switch ($action) {
		case 'find':
			doFind();
			break;
		case 'sql':
		default:
			doDefault();
			break;
	}

	$misc->setWindowName('sqledit');
	$misc->printFooter();
?>
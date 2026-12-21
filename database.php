<?php

	/**
	 * Manage schemas within a database
	 *
	 * $Id: database.php,v 1.104 2007/11/30 06:04:43 xzilla Exp $
	 */

	// Include application functions
	include_once('./libraries/lib.inc.php');

	$action = (isset($_REQUEST['action'])) ? $_REQUEST['action'] : '';
	if (!isset($msg)) $msg = '';
	$scripts = '';

	function _highlight($string, $term) {
		return str_replace($term, "<b>{$term}</b>", $string);
	}

	/**
	 * Sends a signal to a process
	 */
	function doSignal() {
		global $data, $lang;

		$status = $data->sendSignal($_REQUEST['pid'] ?? 0, $_REQUEST['signal'] ?? '');
		if ($status == 0)
			doProcesses($lang['strsignalsent']);
		else
			doProcesses($lang['strsignalsentbad']);
	}

	/**
	 * Searches for a named database object
	 */
	function doFind($confirm = true, $msg = '') {
		global $data, $misc, $lang, $conf;

		if (!isset($_REQUEST['term'])) $_REQUEST['term'] = '';
		if (!isset($_REQUEST['filter'])) $_REQUEST['filter'] = '';

		$misc->printTrail('database');
		$misc->printTabs('database', 'find');
		$misc->printMsg($msg);

		echo "<div class=\"ppg-panel\">\n<form action=\"database.php\" method=\"post\">\n<div class=\"ppg-actions\">\n";
		echo "<input name=\"term\" value=\"", htmlspecialchars($_REQUEST['term'], ENT_QUOTES, 'UTF-8'),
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
		echo "<input type=\"submit\" value=\"{$lang['strfind']}\" />\n";
		echo $misc->form;
		echo "<input type=\"hidden\" name=\"action\" value=\"find\" />\n</div>\n</form>\n</div>\n";

		$misc->setFocus('forms[0].term');

		if ($_REQUEST['term'] != '') {
			$rs = $data->findObject($_REQUEST['term'], $_REQUEST['filter']);
			if ($rs->recordCount() > 0) {
				$curr = '';
				$opened = false;
				while (!$rs->EOF) {
					if ($rs->fields['type'] != $curr) {
						$sameGroup =
							($rs->fields['type'] == 'RULEVIEW' && $curr == 'RULETABLE') ||
							($rs->fields['type'] == 'COLUMNVIEW' && $curr == 'COLUMNTABLE') ||
							($rs->fields['type'] == 'CONSTRAINTTABLE' && $curr == 'CONSTRAINTDOMAIN');

						if (!$sameGroup) {
							if ($opened) echo "</ul></div>\n";
							$curr = $rs->fields['type'];
							$title = '';
							switch ($curr) {
								case 'SCHEMA': $title = $lang['strschemas']; break;
								case 'TABLE': $title = $lang['strtables']; break;
								case 'VIEW': $title = $lang['strviews']; break;
								case 'SEQUENCE': $title = $lang['strsequences']; break;
								case 'COLUMNTABLE':
								case 'COLUMNVIEW': $title = $lang['strcolumns']; break;
								case 'INDEX': $title = $lang['strindexes']; break;
								case 'CONSTRAINTTABLE':
								case 'CONSTRAINTDOMAIN': $title = $lang['strconstraints']; break;
								case 'TRIGGER': $title = $lang['strtriggers']; break;
								case 'RULETABLE':
								case 'RULEVIEW': $title = $lang['strrules']; break;
								case 'FUNCTION': $title = $lang['strfunctions']; break;
								case 'TYPE': $title = $lang['strtypes']; break;
								case 'DOMAIN': $title = $lang['strdomains']; break;
								case 'OPERATOR': $title = $lang['stroperators']; break;
								case 'CONVERSION': $title = $lang['strconversions']; break;
								case 'LANGUAGE': $title = $lang['strlanguages']; break;
								case 'AGGREGATE': $title = $lang['straggregates']; break;
								case 'OPCLASS': $title = $lang['stropclasses']; break;
							}
							echo "<div class=\"ppg-panel\"><h3>{$title}</h3><ul class=\"search-results\">\n";
							$opened = true;
						}
					}

					switch ($curr) {
						case 'SCHEMA':
							echo "<li><a href=\"redirect.php?subject=schema&amp;{$misc->href}&amp;schema=", urlencode($rs->fields['name']), "\">", _highlight($misc->printVal($rs->fields['name']), $_REQUEST['term']), "</a></li>\n";
							break;
						case 'TABLE':
							echo "<li><a href=\"tables.php?subject=schema&amp;{$misc->href}&amp;schema=", urlencode($rs->fields['schemaname']), "\">", $misc->printVal($rs->fields['schemaname']), "</a>.<a href=\"redirect.php?subject=table&amp;{$misc->href}&amp;schema=", urlencode($rs->fields['schemaname']), "&amp;table=", urlencode($rs->fields['name']), "\">", _highlight($misc->printVal($rs->fields['name']), $_REQUEST['term']), "</a></li>\n";
							break;
						case 'VIEW':
							echo "<li><a href=\"views.php?subject=schema&amp;{$misc->href}&amp;schema=", urlencode($rs->fields['schemaname']), "\">", $misc->printVal($rs->fields['schemaname']), "</a>.<a href=\"redirect.php?subject=view&amp;{$misc->href}&amp;schema=", urlencode($rs->fields['schemaname']), "&amp;view=", urlencode($rs->fields['name']), "\">", _highlight($misc->printVal($rs->fields['name']), $_REQUEST['term']), "</a></li>\n";
							break;
						case 'SEQUENCE':
							echo "<li><a href=\"sequences.php?subject=schema&amp;{$misc->href}&amp;schema=", urlencode($rs->fields['schemaname']), "\">", $misc->printVal($rs->fields['schemaname']), "</a>.<a href=\"sequences.php?subject=sequence&amp;action=properties&amp;{$misc->href}&amp;schema=", urlencode($rs->fields['schemaname']), "&amp;sequence=", urlencode($rs->fields['name']), "\">", _highlight($misc->printVal($rs->fields['name']), $_REQUEST['term']), "</a></li>\n";
							break;
						case 'COLUMNTABLE':
							echo "<li><a href=\"redirect.php?subject=schema&amp;{$misc->href}&amp;schema=", urlencode($rs->fields['schemaname']), "\">", $misc->printVal($rs->fields['schemaname']), "</a>.<a href=\"tblproperties.php?subject=table&amp;{$misc->href}&amp;table=", urlencode($rs->fields['relname']), "&amp;schema=", urlencode($rs->fields['schemaname']), "\">", $misc->printVal($rs->fields['relname']), "</a>.<a href=\"colproperties.php?{$misc->href}&amp;schema=", urlencode($rs->fields['schemaname']), "&amp;table=", urlencode($rs->fields['relname']), "&amp;column=", urlencode($rs->fields['name']), "\">", _highlight($misc->printVal($rs->fields['name']), $_REQUEST['term']), "</a></li>\n";
							break;
						case 'COLUMNVIEW':
							echo "<li><a href=\"redirect.php?subject=schema&amp;{$misc->href}&amp;schema=", urlencode($rs->fields['schemaname']), "\">", $misc->printVal($rs->fields['schemaname']), "</a>.<a href=\"viewproperties.php?subject=view&amp;{$misc->href}&amp;view=", urlencode($rs->fields['relname']), "&amp;schema=", urlencode($rs->fields['schemaname']), "\">", $misc->printVal($rs->fields['relname']), "</a>.<a href=\"colproperties.php?{$misc->href}&amp;schema=", urlencode($rs->fields['schemaname']), "&amp;view=", urlencode($rs->fields['relname']), "&amp;column=", urlencode($rs->fields['name']), "\">", _highlight($misc->printVal($rs->fields['name']), $_REQUEST['term']), "</a></li>\n";
							break;
						case 'INDEX':
							echo "<li><a href=\"redirect.php?subject=schema&amp;{$misc->href}&amp;schema=", urlencode($rs->fields['schemaname']), "\">", $misc->printVal($rs->fields['schemaname']), "</a>.<a href=\"redirect.php?subject=table&amp;{$misc->href}&amp;table=", urlencode($rs->fields['relname']), "&amp;schema=", urlencode($rs->fields['schemaname']), "\">", $misc->printVal($rs->fields['relname']), "</a>.<a href=\"indexes.php?{$misc->href}&amp;schema=", urlencode($rs->fields['schemaname']), "&amp;table=", urlencode($rs->fields['relname']), "\">", _highlight($misc->printVal($rs->fields['name']), $_REQUEST['term']), "</a></li>\n";
							break;
						case 'CONSTRAINTTABLE':
							echo "<li><a href=\"redirect.php?subject=schema&amp;{$misc->href}&amp;schema=", urlencode($rs->fields['schemaname']), "\">", $misc->printVal($rs->fields['schemaname']), "</a>.<a href=\"redirect.php?subject=table&amp;{$misc->href}&amp;table=", urlencode($rs->fields['relname']), "&amp;schema=", urlencode($rs->fields['schemaname']), "\">", $misc->printVal($rs->fields['relname']), "</a>.<a href=\"constraints.php?{$misc->href}&amp;schema=", urlencode($rs->fields['schemaname']), "&amp;table=", urlencode($rs->fields['relname']), "\">", _highlight($misc->printVal($rs->fields['name']), $_REQUEST['term']), "</a></li>\n";
							break;
						case 'CONSTRAINTDOMAIN':
							echo "<li><a href=\"domains.php?subject=schema&amp;{$misc->href}&amp;schema=", urlencode($rs->fields['schemaname']), "\">", $misc->printVal($rs->fields['schemaname']), "</a>.<a href=\"domains.php?action=properties&amp;{$misc->href}&amp;schema=", urlencode($rs->fields['schemaname']), "&amp;domain=", urlencode($rs->fields['relname']), "\">", $misc->printVal($rs->fields['relname']), '.', _highlight($misc->printVal($rs->fields['name']), $_REQUEST['term']), "</a></li>\n";
							break;
						case 'TRIGGER':
							echo "<li><a href=\"redirect.php?subject=schema&amp;{$misc->href}&amp;schema=", urlencode($rs->fields['schemaname']), "\">", $misc->printVal($rs->fields['schemaname']), "</a>.<a href=\"redirect.php?subject=table&amp;{$misc->href}&amp;table=", urlencode($rs->fields['relname']), "&amp;schema=", urlencode($rs->fields['schemaname']), "\">", $misc->printVal($rs->fields['relname']), "</a>.<a href=\"triggers.php?{$misc->href}&amp;schema=", urlencode($rs->fields['schemaname']), "&amp;table=", urlencode($rs->fields['relname']), "\">", _highlight($misc->printVal($rs->fields['name']), $_REQUEST['term']), "</a></li>\n";
							break;
						case 'RULETABLE':
							echo "<li><a href=\"redirect.php?subject=schema&amp;{$misc->href}&amp;schema=", urlencode($rs->fields['schemaname']), "\">", $misc->printVal($rs->fields['schemaname']), "</a>.<a href=\"redirect.php?subject=table&amp;{$misc->href}&amp;table=", urlencode($rs->fields['relname']), "&amp;schema=", urlencode($rs->fields['schemaname']), "\">", $misc->printVal($rs->fields['relname']), "</a>.<a href=\"rules.php?subject=table&amp;{$misc->href}&amp;schema=", urlencode($rs->fields['schemaname']), "&amp;reltype=table&amp;table=", urlencode($rs->fields['relname']), "\">", _highlight($misc->printVal($rs->fields['name']), $_REQUEST['term']), "</a></li>\n";
							break;
						case 'RULEVIEW':
							echo "<li><a href=\"redirect.php?subject=schema&amp;{$misc->href}&amp;schema=", urlencode($rs->fields['schemaname']), "\">", $misc->printVal($rs->fields['schemaname']), "</a>.<a href=\"redirect.php?subject=view&amp;{$misc->href}&amp;view=", urlencode($rs->fields['relname']), "&amp;schema=", urlencode($rs->fields['schemaname']), "\">", $misc->printVal($rs->fields['relname']), "</a>.<a href=\"rules.php?subject=view&amp;{$misc->href}&amp;schema=", urlencode($rs->fields['schemaname']), "&amp;reltype=view&amp;view=", urlencode($rs->fields['relname']), "\">", _highlight($misc->printVal($rs->fields['name']), $_REQUEST['term']), "</a></li>\n";
							break;
						case 'FUNCTION':
							echo "<li><a href=\"functions.php?subject=schema&amp;{$misc->href}&amp;schema=", urlencode($rs->fields['schemaname']), "\">", $misc->printVal($rs->fields['schemaname']), "</a>.<a href=\"functions.php?action=properties&amp;{$misc->href}&amp;schema=", urlencode($rs->fields['schemaname']), "&amp;function=", urlencode($rs->fields['name']), "&amp;function_oid=", urlencode($rs->fields['oid']), "\">", _highlight($misc->printVal($rs->fields['name']), $_REQUEST['term']), "</a></li>\n";
							break;
						case 'TYPE':
							echo "<li><a href=\"types.php?subject=schema&amp;{$misc->href}&amp;schema=", urlencode($rs->fields['schemaname']), "\">", $misc->printVal($rs->fields['schemaname']), "</a>.<a href=\"types.php?action=properties&amp;{$misc->href}&amp;schema=", urlencode($rs->fields['schemaname']), "&amp;type=", urlencode($rs->fields['name']), "\">", _highlight($misc->printVal($rs->fields['name']), $_REQUEST['term']), "</a></li>\n";
							break;
						case 'DOMAIN':
							echo "<li><a href=\"domains.php?subject=schema&amp;{$misc->href}&amp;schema=", urlencode($rs->fields['schemaname']), "\">", $misc->printVal($rs->fields['schemaname']), "</a>.<a href=\"domains.php?action=properties&amp;{$misc->href}&amp;schema=", urlencode($rs->fields['schemaname']), "&amp;domain=", urlencode($rs->fields['name']), "\">", _highlight($misc->printVal($rs->fields['name']), $_REQUEST['term']), "</a></li>\n";
							break;
						case 'OPERATOR':
							echo "<li><a href=\"operators.php?subject=schema&amp;{$misc->href}&amp;schema=", urlencode($rs->fields['schemaname']), "\">", $misc->printVal($rs->fields['schemaname']), "</a>.<a href=\"operators.php?action=properties&amp;{$misc->href}&amp;schema=", urlencode($rs->fields['schemaname']), "&amp;operator=", urlencode($rs->fields['name']), "&amp;operator_oid=", urlencode($rs->fields['oid']), "\">", _highlight($misc->printVal($rs->fields['name']), $_REQUEST['term']), "</a></li>\n";
							break;
						case 'CONVERSION':
							echo "<li><a href=\"conversions.php?subject=schema&amp;{$misc->href}&amp;schema=", urlencode($rs->fields['schemaname']), "\">", $misc->printVal($rs->fields['schemaname']), "</a>.<a href=\"conversions.php?{$misc->href}&amp;schema=", urlencode($rs->fields['schemaname']), "\">", _highlight($misc->printVal($rs->fields['name']), $_REQUEST['term']), "</a></li>\n";
							break;
						case 'LANGUAGE':
							echo "<li><a href=\"languages.php?{$misc->href}\">", _highlight($misc->printVal($rs->fields['name']), $_REQUEST['term']), "</a></li>\n";
							break;
						case 'AGGREGATE':
							echo "<li><a href=\"aggregates.php?subject=schema&amp;{$misc->href}&amp;schema=", urlencode($rs->fields['schemaname']), "\">", $misc->printVal($rs->fields['schemaname']), "</a>.<a href=\"aggregates.php?{$misc->href}&amp;schema=", urlencode($rs->fields['schemaname']), "\">", _highlight($misc->printVal($rs->fields['name']), $_REQUEST['term']), "</a></li>\n";
							break;
						case 'OPCLASS':
							echo "<li><a href=\"redirect.php?subject=schema&amp;{$misc->href}&amp;schema=", urlencode($rs->fields['schemaname']), "\">", $misc->printVal($rs->fields['schemaname']), "</a>.<a href=\"opclasses.php?{$misc->href}&amp;schema=", urlencode($rs->fields['schemaname']), "\">", _highlight($misc->printVal($rs->fields['name']), $_REQUEST['term']), "</a></li>\n";
							break;
					}
					$rs->moveNext();
				}
				if ($opened) echo "</ul></div>\n";
				echo "<p class=\"sql-meta\">", $rs->recordCount(), " ", $lang['strobjects'], "</p>\n";
			} else {
				echo "<p>{$lang['strnoobjects']}</p>\n";
			}
		}
	}

	/**
	 * Displays options for database download
	 */
	function doExport($msg = '') {
		global $data, $misc, $lang;

		$misc->printTrail('database');
		$misc->printTabs('database', 'export');
		$misc->printMsg($msg);

		echo "<div class=\"ppg-panel\">\n<form action=\"dbexport.php\" method=\"post\">\n<div class=\"table-wrap\"><table>\n";
		echo "<tr><th class=\"data\">{$lang['strformat']}</th><th class=\"data\" colspan=\"2\">{$lang['stroptions']}</th></tr>\n";
		echo "<tr><th class=\"data left\" rowspan=\"". ($data->hasServerOids() ? 2 : 1) ."\"><input type=\"radio\" id=\"what1\" name=\"what\" value=\"dataonly\" checked=\"checked\" /><label for=\"what1\">{$lang['strdataonly']}</label></th><td>{$lang['strformat']}</td><td><select name=\"d_format\"><option value=\"copy\">COPY</option><option value=\"sql\">SQL</option></select></td></tr>\n";
		if ($data->hasServerOids()) echo "<tr><td><label for=\"d_oids\">{$lang['stroids']}</label></td><td><input type=\"checkbox\" id=\"d_oids\" name=\"d_oids\" /></td></tr>\n";
		echo "<tr><th class=\"data left\"><input type=\"radio\" id=\"what2\" name=\"what\" value=\"structureonly\" /><label for=\"what2\">{$lang['strstructureonly']}</label></th><td><label for=\"s_clean\">{$lang['strdrop']}</label></td><td><input type=\"checkbox\" id=\"s_clean\" name=\"s_clean\" /></td></tr>\n";
		echo "<tr><th class=\"data left\" rowspan=\"". ($data->hasServerOids() ? 3 : 2) ."\"><input type=\"radio\" id=\"what3\" name=\"what\" value=\"structureanddata\" /><label for=\"what3\">{$lang['strstructureanddata']}</label></th><td>{$lang['strformat']}</td><td><select name=\"sd_format\"><option value=\"copy\">COPY</option><option value=\"sql\">SQL</option></select></td></tr>\n";
		echo "<tr><td><label for=\"sd_clean\">{$lang['strdrop']}</label></td><td><input type=\"checkbox\" id=\"sd_clean\" name=\"sd_clean\" /></td></tr>\n";
		if ($data->hasServerOids()) echo "<tr><td><label for=\"sd_oids\">{$lang['stroids']}</label></td><td><input type=\"checkbox\" id=\"sd_oids\" name=\"sd_oids\" /></td></tr>\n";
		echo "</table></div>\n";

		echo "<h3>{$lang['stroptions']}</h3>\n";
		echo "<p><input type=\"radio\" id=\"output1\" name=\"output\" value=\"show\" checked=\"checked\" /><label for=\"output1\">{$lang['strshow']}</label>\n";
		echo "<br/><input type=\"radio\" id=\"output2\" name=\"output\" value=\"download\" /><label for=\"output2\">{$lang['strdownload']}</label>\n";
		if (!(strstr($_SERVER['HTTP_USER_AGENT'], 'MSIE') && isset($_SERVER['HTTPS']))) {
			echo "<br /><input type=\"radio\" id=\"output3\" name=\"output\" value=\"gzipped\" /><label for=\"output3\">{$lang['strdownloadgzipped']}</label>\n";
		}
		echo "</p>\n";
		echo "<div class=\"ppg-actions\"><input type=\"hidden\" name=\"action\" value=\"export\" /><input type=\"hidden\" name=\"subject\" value=\"database\" />\n", $misc->form, "<input type=\"submit\" value=\"{$lang['strexport']}\" /></div>\n</form></div>\n";
	}

	/**
	 * Show the current status of all database variables
	 */
	function doVariables() {
		global $data, $misc, $lang;

		$variables = $data->getVariables();
		$misc->printTrail('database');
		$misc->printTabs('database', 'variables');

		$columns = array(
			'variable' => array('title' => $lang['strname'], 'field' => field('name')),
			'value' => array('title' => $lang['strsetting'], 'field' => field('setting')),
		);
		$actions = array();
		$misc->printTable($variables, $columns, $actions, 'database-variables', $lang['strnodata']);
	}

	/**
	 * Show all current database connections and any queries they are running.
	 */
	function doProcesses($msg = '') {
		global $misc, $lang;

		$misc->printTrail('database');
		$misc->printTabs('database', 'processes');
		$misc->printMsg($msg);

		if (strlen($msg) === 0) {
			echo "<div class=\"ppg-actions\"><a id=\"control\" href=\"\"><img src=\"" . htmlspecialchars($misc->icon('Refresh'), ENT_QUOTES, 'UTF-8') . "\" alt=\"{$lang['strrefresh']}\" title=\"{$lang['strrefresh']}\" />&nbsp;{$lang['strrefresh']}</a></div>\n";
		}

		echo "<div id=\"data_block\">";
		currentProcesses();
		echo "</div>";
	}

	function currentProcesses($isAjax = false) {
		global $data, $misc, $lang;

		$dbName = $_REQUEST['database'] ?? ($_SESSION['ppgLastContext']['database'] ?? '');

		if ($data->hasPreparedXacts()) {
			echo "<h3>{$lang['strpreparedxacts']}</h3>\n";
			$prep_xacts = $data->getPreparedXacts($dbName);
			$columns = array(
				'transaction' => array('title' => $lang['strxactid'], 'field' => field('transaction')),
				'gid' => array('title' => $lang['strgid'], 'field' => field('gid')),
				'prepared' => array('title' => $lang['strstarttime'], 'field' => field('prepared')),
				'owner' => array('title' => $lang['strowner'], 'field' => field('owner')),
			);
			$actions = array();
			$misc->printTable($prep_xacts, $columns, $actions, 'database-processes-preparedxacts', $lang['strnodata']);
		}

		echo "<h3>{$lang['strprocesses']}</h3>\n";
		$processes = $data->getProcesses($dbName);
		$columns = array(
			'user' => array('title' => $lang['strusername'], 'field' => field('usename')),
			'process' => array('title' => $lang['strprocess'], 'field' => field('pid')),
			'blocked' => array('title' => $lang['strblocked'], 'field' => field('waiting')),
			'query' => array('title' => $lang['strsql'], 'field' => field('query')),
			'start_time' => array('title' => $lang['strstarttime'], 'field' => field('query_start')),
			'actions' => array('title' => $lang['stractions']),
		);

		$actions = array();
		if ($data->hasUserSignals() || $data->isSuperUser()) {
			$actions = array(
				'cancel' => array('content' => $lang['strcancel'], 'attr' => array('href' => array('url' => 'database.php', 'urlvars' => array('action' => 'signal', 'signal' => 'CANCEL', 'pid' => field('pid'))))),
				'kill' => array('content' => $lang['strkill'], 'attr' => array('href' => array('url' => 'database.php', 'urlvars' => array('action' => 'signal', 'signal' => 'KILL', 'pid' => field('pid')))))
			);
			if (!$data->hasQueryKill()) unset($actions['kill']);
			if (!$data->hasQueryCancel()) unset($actions['cancel']);
		}
		if (count($actions) == 0) unset($columns['actions']);

		$misc->printTable($processes, $columns, $actions, 'database-processes', $lang['strnodata']);
		if ($isAjax) exit;
	}

	function currentLocks($isAjax = false) {
		global $data, $misc, $lang;

		$variables = $data->getLocks();
		$columns = array(
			'namespace' => array('title' => $lang['strschema'], 'field' => field('nspname')),
			'tablename' => array('title' => $lang['strtablename'], 'field' => field('tablename')),
			'vxid' => array('title' => $lang['strvirtualtransaction'], 'field' => field('virtualtransaction')),
			'transactionid' => array('title' => $lang['strtransaction'], 'field' => field('transaction')),
			'processid' => array('title' => $lang['strprocessid'], 'field' => field('pid')),
			'mode' => array('title' => $lang['strmode'], 'field' => field('mode')),
			'granted' => array('title' => $lang['strislockheld'], 'field' => field('granted'), 'type' => 'yesno'),
		);
		if (!$data->hasVirtualTransactionId()) unset($columns['vxid']);
		$actions = array();
		$misc->printTable($variables, $columns, $actions, 'database-locks', $lang['strnodata']);
		if ($isAjax) exit;
	}

	/**
	 * Show the existing table locks in the current database
	 */
	function doLocks() {
		global $misc, $lang;

		$misc->printTrail('database');
		$misc->printTabs('database', 'locks');

		echo "<div class=\"ppg-actions\"><a id=\"control\" href=\"\"><img src=\"" . htmlspecialchars($misc->icon('Refresh'), ENT_QUOTES, 'UTF-8') . "\" alt=\"{$lang['strrefresh']}\" title=\"{$lang['strrefresh']}\" />&nbsp;{$lang['strrefresh']}</a></div>\n";
		echo "<div id=\"data_block\">";
		currentLocks();
		echo "</div>";
	}

	/**
	 * Allow execution of arbitrary SQL statements on a database
	 */
	function doSQL() {
		global $misc, $lang;

		if ((!isset($_SESSION['sqlquery'])) || isset($_REQUEST['new'])) {
			$_SESSION['sqlquery'] = '';
			$_REQUEST['paginate'] = 'on';
		}

		$misc->printTrail('database');
		$misc->printTabs('database', 'sql');
		echo "<div class=\"ppg-panel\">\n<p>{$lang['strentersql']}</p>\n<form action=\"sql.php\" method=\"post\" enctype=\"multipart/form-data\">\n";
		echo "<p><label for=\"sqlQuery\">{$lang['strsql']}</label><br />\n<textarea id=\"sqlQuery\" class=\"sql-editor\" rows=\"18\" cols=\"50\" name=\"query\" spellcheck=\"false\">",
			htmlspecialchars($_SESSION['sqlquery'], ENT_QUOTES, 'UTF-8'), "</textarea></p>\n";

		if (ini_get('file_uploads')) {
			$max_size = $misc->inisizeToBytes(ini_get('upload_max_filesize'));
			if (is_double($max_size) && $max_size > 0) {
				echo "<p><input type=\"hidden\" name=\"MAX_FILE_SIZE\" value=\"{$max_size}\" />\n<label for=\"script\">{$lang['struploadscript']}</label> <input id=\"script\" name=\"script\" type=\"file\" /></p>\n";
			}
		}

		echo "<p><input type=\"checkbox\" id=\"paginate\" name=\"paginate\"", (isset($_REQUEST['paginate']) ? ' checked="checked"' : ''), " /><label for=\"paginate\">{$lang['strpaginate']}</label></p>\n";
		echo "<div class=\"ppg-actions\"><input type=\"submit\" name=\"execute\" accesskey=\"r\" value=\"{$lang['strexecute']}\" />\n", $misc->form, "<input type=\"reset\" accesskey=\"q\" value=\"{$lang['strreset']}\" /></div>\n</form>\n</div>\n";

		$misc->setFocus('forms[0].query');
	}

	function doTree() {
		global $misc;

		$reqvars = $misc->getRequestVars('database');
		$tabs = $misc->getNavTabs('database');
		$items = $misc->adjustTabsForTree($tabs);

		$attrs = array(
			'text' => field('title'),
			'icon' => field('icon'),
			'action' => url(field('url'), $reqvars, field('urlvars', array())),
			'branch' => url(field('url'), $reqvars, field('urlvars'), array('action' => 'tree')),
		);
		$misc->printTree($items, $attrs, 'database');
		exit;
	}

	require('./admin.php');

	if ($action == 'tree') doTree();
	if ($action == 'refresh_locks') currentLocks(true);
	if ($action == 'refresh_processes') currentProcesses(true);

	$scripts .= "<style type=\"text/css\">
		.ppg-panel { background: var(--bg-surface, #fff); border: 1px solid var(--border-subtle, #e2e8f0); border-radius: var(--radius-md, 10px); padding: 12px 14px; margin-bottom: 12px; box-shadow: var(--shadow-sm, 0 1px 2px rgba(15,23,42,.06)); }
		.ppg-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-top: 10px; }
		.sql-editor { width: 100%; font-family: var(--font-mono, monospace); font-size: 13px; line-height: 1.5; padding: 10px 12px; border: 1px solid var(--border-color, #cbd5e1); border-radius: var(--radius-sm, 6px); resize: vertical; }
		.search-results { margin: 8px 0 0; padding-left: 18px; line-height: 1.7; }
		.sql-meta { display: inline-block; margin: 8px 0; padding: 5px 10px; background: var(--bg-surface, #fff); border: 1px solid var(--border-subtle, #e2e8f0); border-radius: var(--radius-sm, 6px); font-size: 12.5px; }
	</style>";

	if ($action == 'locks' or $action == 'processes') {
		$scripts .= "<script src=\"js/database.js\" type=\"text/javascript\"></script>";
		$refreshTime = $conf['ajax_refresh'] * 1000;
		$scripts .= "<script type=\"text/javascript\">\nvar Database = {\najax_time_refresh: {$refreshTime},\nstr_start: {text:'{$lang['strstart']}',icon: '". $misc->icon('Execute') ."'},\nstr_stop: {text:'{$lang['strstop']}',icon: '". $misc->icon('Stop') ."'},\nload_icon: '". $misc->icon('Loading') ."',\nserver:'". htmlspecialchars((string)($_REQUEST['server'] ?? ''), ENT_QUOTES, 'UTF-8') ."',\ndbname:'". htmlspecialchars((string)($_REQUEST['database'] ?? ''), ENT_QUOTES, 'UTF-8') ."',\naction:'refresh_{$action}',\nerrmsg: '". str_replace("'", "\'", $lang['strconnectionfail']) ."'\n};\n</script>\n";
	}

	$misc->printHeader($lang['strdatabase'], $scripts);
	$misc->printBody();

	switch ($action) {
		case 'find':
			if (isset($_REQUEST['term'])) doFind(false);
			else doFind(true);
			break;
		case 'sql': doSQL(); break;
		case 'variables': doVariables(); break;
		case 'processes': doProcesses(); break;
		case 'locks': doLocks(); break;
		case 'export': doExport(); break;
		case 'signal': doSignal(); break;
		default: if (adminActions($action, 'database') === false) doSQL(); break;
	}

	$misc->printFooter();
?>
<?php

	/**
	 * Common relation browsing function that can be used for views,
	 * tables, reports, arbitrary queries, etc. to avoid code duplication.
	 * @param $query The SQL SELECT string to execute
	 * @param $count The same SQL query, but only retrieves the count of the rows (AS total)
	 * @param $return The return section
	 * @param $page The current page
	 *
	 * $Id: display.php,v 1.68 2008/04/14 12:44:27 ioguix Exp $
	 */

	// Prevent timeouts on large exports (non-safe mode only)
	if (!ini_get('safe_mode')) set_time_limit(0);

	// Include application functions
	include_once('./libraries/lib.inc.php');

	global $conf, $lang;

	$action = $_REQUEST['action'] ?? '';

	/**
	 * Safely decode row identifier key across PHP 7/8 requests
	 */
	function ppgDecodeRowKey($rawKey) {
		if (is_array($rawKey)) {
			return $rawKey;
		}
		if (!is_string($rawKey) || $rawKey === '') {
			return array();
		}

		$candidates = array($rawKey);
		$current = $rawKey;
		for ($i = 0; $i < 3; $i++) {
			$decoded = urldecode($current);
			if ($decoded === $current) {
				break;
			}
			$candidates[] = $decoded;
			$current = $decoded;
		}

		foreach ($candidates as $candidate) {
			if (PHP_VERSION_ID >= 70000) {
				$parsed = @unserialize($candidate, array('allowed_classes' => false));
			} else {
				$parsed = @unserialize($candidate);
			}
			if (is_array($parsed)) {
				return $parsed;
			}
		}

		foreach ($candidates as $candidate) {
			$json = json_decode($candidate, true);
			if (is_array($json)) {
				return $json;
			}
		}

		return array();
	}

	/**
	 * Build PRG redirect URL preserving connection and query context.
	 */
	function ppgBuildDisplayRedirectUrl() {
		$server   = $_REQUEST['server'] ?? ($_POST['server'] ?? ($_SESSION['ppgLastContext']['server'] ?? ''));
		$database = $_REQUEST['database'] ?? ($_POST['database'] ?? ($_SESSION['ppgLastContext']['database'] ?? ''));
		$schema   = $_REQUEST['schema'] ?? ($_POST['schema'] ?? ($_SESSION['ppgLastContext']['schema'] ?? ''));

		$params = array();
		if ($server !== '')   $params['server'] = $server;
		if ($database !== '') $params['database'] = $database;
		if ($schema !== '')   $params['schema'] = $schema;

		foreach (array('subject', 'table', 'view', 'return', 'search_path', 'sortkey', 'sortdir', 'strings', 'nohistory', 'count') as $k) {
			if (isset($_REQUEST[$k]) && $_REQUEST[$k] !== '') {
				$params[$k] = $_REQUEST[$k];
			}
		}

		$page = $_REQUEST['page'] ?? 1;
		$params['page'] = (is_numeric($page) && (int)$page > 0) ? (int)$page : 1;

		if (isset($_REQUEST['paginate']) && $_REQUEST['paginate'] !== 'f') {
			$params['paginate'] = $_REQUEST['paginate'];
		}

		return 'display.php' . (!empty($params) ? '?' . http_build_query($params, '', '&') : '');
	}

	$isDirectDisplay = (strtolower(basename($_SERVER['SCRIPT_FILENAME'] ?? '')) === 'display.php');
	$hasUploadedScript = (
		isset($_FILES['script'])
		&& is_array($_FILES['script'])
		&& ($_FILES['script']['size'] ?? 0) > 0
		&& !empty($_FILES['script']['tmp_name'])
		&& is_uploaded_file($_FILES['script']['tmp_name'])
	);

	// PRG (303) only on direct POST to display.php (never when included by sql.php)
	if (
		$isDirectDisplay
		&& ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'
		&& $action === ''
		&& (isset($_POST['query']) || $hasUploadedScript)
		&& !isset($_POST['save'])
		&& !isset($_POST['yes'])
		&& !headers_sent()
	) {
		if ($hasUploadedScript) {
			$scriptContent = @file_get_contents($_FILES['script']['tmp_name']);
			if ($scriptContent !== false && trim($scriptContent) !== '') {
				$_SESSION['sqlquery'] = $scriptContent;
			} elseif (isset($_POST['query'])) {
				$_SESSION['sqlquery'] = (string)$_POST['query'];
			}
		} else {
			$_SESSION['sqlquery'] = (string)$_POST['query'];
		}

		if (isset($_POST['paginate']) && $_POST['paginate'] !== 'f') {
			$_SESSION['ppg_sql_paginate'] = 'on';
		} else {
			unset($_SESSION['ppg_sql_paginate']);
		}

		$redirectUrl = ppgBuildDisplayRedirectUrl();
		if ($redirectUrl !== '') {
			header('Location: ' . $redirectUrl, true, 303);
			exit;
		}
	}

	/**
	 * Show confirmation of edit and perform actual update
	 */
	function doEditRow($confirm, $msg = '') {
		global $data, $misc, $conf;
		global $lang;

		$key = isset($_REQUEST['key']) ? ppgDecodeRowKey($_REQUEST['key']) : array();
		$subject = $_REQUEST['subject'] ?? 'table';
		$table = $_REQUEST['table'] ?? '';

		if ($confirm) {
			$misc->printTrail($subject);
			$misc->printTitle($lang['streditrow']);
			$misc->printMsg($msg);

			$attrs = $data->getTableAttributes($table);
			$rs = $data->browseRow($table, $key);

			if (($conf['autocomplete'] != 'disable')) {
				$fksprops = $misc->getAutocompleteFKProperties($table);
				if ($fksprops !== false)
					echo $fksprops['code'];
			} else {
				$fksprops = false;
			}

			echo "<div class=\"ppg-panel\">\n<form action=\"display.php\" method=\"post\" id=\"ac_form\">\n";
			$elements = 0;
			$error = true;
			if ($rs->recordCount() == 1 && $attrs->recordCount() > 0) {
				echo "<div class=\"table-wrap\"><table>\n";

				echo "<tr><th class=\"data\">{$lang['strcolumn']}</th><th class=\"data\">{$lang['strtype']}</th>";
				echo "<th class=\"data\">{$lang['strformat']}</th>\n";
				echo "<th class=\"data\">{$lang['strnull']}</th><th class=\"data\">{$lang['strvalue']}</th></tr>";

				$i = 0;
				while (!$attrs->EOF) {
					$attrs->fields['attnotnull'] = $data->phpBool($attrs->fields['attnotnull']);
					$id = (($i % 2) == 0 ? '1' : '2');

					if (!isset($_REQUEST['format'][$attrs->fields['attname']]))
						$_REQUEST['format'][$attrs->fields['attname']] = 'VALUE';

					echo "<tr class=\"data{$id}\">\n";
					echo "<td style=\"white-space:nowrap;\">", $misc->printVal($attrs->fields['attname']), "</td>";
					echo "<td style=\"white-space:nowrap;\">\n";
					echo $misc->printVal($data->formatType($attrs->fields['type'], $attrs->fields['atttypmod']));
					echo "<input type=\"hidden\" name=\"types[", htmlspecialchars($attrs->fields['attname'], ENT_QUOTES, 'UTF-8'), "]\" value=\"",
						htmlspecialchars($attrs->fields['type'], ENT_QUOTES, 'UTF-8'), "\" /></td>";
					$elements++;
					echo "<td style=\"white-space:nowrap;\">\n";
					echo "<select name=\"format[", htmlspecialchars($attrs->fields['attname'], ENT_QUOTES, 'UTF-8'), "]\">\n";
					echo "<option value=\"VALUE\"", (($_REQUEST['format'][$attrs->fields['attname']] ?? '') == 'VALUE') ? ' selected="selected"' : '', ">{$lang['strvalue']}</option>\n";
					echo "<option value=\"EXPRESSION\"", (($_REQUEST['format'][$attrs->fields['attname']] ?? '') == 'EXPRESSION') ? ' selected="selected"' : '', ">{$lang['strexpression']}</option>\n";
					echo "</select>\n</td>\n";
					$elements++;
					echo "<td style=\"white-space:nowrap;\">";
					if (!$attrs->fields['attnotnull']) {
						if (($_REQUEST['action'] ?? '') == 'confeditrow' && $rs->fields[$attrs->fields['attname']] === null) {
							$_REQUEST['nulls'][$attrs->fields['attname']] = 'on';
						}
						echo "<label><span><input type=\"checkbox\" name=\"nulls[{$attrs->fields['attname']}]\"",
							isset($_REQUEST['nulls'][$attrs->fields['attname']]) ? ' checked="checked"' : '', " /></span></label></td>\n";
						$elements++;
					} else {
						echo "&nbsp;</td>";
					}

					echo "<td id=\"row_att_{$attrs->fields['attnum']}\" style=\"white-space:nowrap;\">";

					$extras = array();
					if (!$attrs->fields['attnotnull']) {
						$extras['onChange'] = 'elements[' . ($elements - 1) . '].checked = false;';
					}
					if (($fksprops !== false) && isset($fksprops['byfield'][$attrs->fields['attnum']])) {
						$extras['id'] = "attr_{$attrs->fields['attnum']}";
						$extras['autocomplete'] = 'off';
					}

					echo $data->printField("values[{$attrs->fields['attname']}]", $rs->fields[$attrs->fields['attname']], $attrs->fields['type'], $extras);

					echo "</td>";
					$elements++;
					echo "</tr>\n";
					$i++;
					$attrs->moveNext();
				}
				echo "</table></div>\n";

				$error = false;
			} elseif ($rs->recordCount() != 1) {
				echo "<p>{$lang['strrownotunique']}</p>\n";
			} else {
				echo "<p>{$lang['strinvalidparam']}</p>\n";
			}

			echo "<input type=\"hidden\" name=\"action\" value=\"editrow\" />\n";
			echo $misc->form;
			if (isset($_REQUEST['table']))
				echo "<input type=\"hidden\" name=\"table\" value=\"", htmlspecialchars($_REQUEST['table'], ENT_QUOTES, 'UTF-8'), "\" />\n";
			if (isset($_REQUEST['subject']))
				echo "<input type=\"hidden\" name=\"subject\" value=\"", htmlspecialchars($_REQUEST['subject'], ENT_QUOTES, 'UTF-8'), "\" />\n";
			if (isset($_REQUEST['query']))
				echo "<input type=\"hidden\" name=\"query\" value=\"", htmlspecialchars($_REQUEST['query'], ENT_QUOTES, 'UTF-8'), "\" />\n";
			if (isset($_REQUEST['count']))
				echo "<input type=\"hidden\" name=\"count\" value=\"", htmlspecialchars($_REQUEST['count'], ENT_QUOTES, 'UTF-8'), "\" />\n";
			if (isset($_REQUEST['return']))
				echo "<input type=\"hidden\" name=\"return\" value=\"", htmlspecialchars($_REQUEST['return'], ENT_QUOTES, 'UTF-8'), "\" />\n";
			echo "<input type=\"hidden\" name=\"page\" value=\"", htmlspecialchars((string)($_REQUEST['page'] ?? '1'), ENT_QUOTES, 'UTF-8'), "\" />\n";
			echo "<input type=\"hidden\" name=\"sortkey\" value=\"", htmlspecialchars((string)($_REQUEST['sortkey'] ?? ''), ENT_QUOTES, 'UTF-8'), "\" />\n";
			echo "<input type=\"hidden\" name=\"sortdir\" value=\"", htmlspecialchars((string)($_REQUEST['sortdir'] ?? ''), ENT_QUOTES, 'UTF-8'), "\" />\n";
			echo "<input type=\"hidden\" name=\"strings\" value=\"", htmlspecialchars((string)($_REQUEST['strings'] ?? 'collapsed'), ENT_QUOTES, 'UTF-8'), "\" />\n";
			echo "<input type=\"hidden\" name=\"key\" value=\"", htmlspecialchars(urlencode(serialize($key)), ENT_QUOTES, 'UTF-8'), "\" />\n";
			echo "<div class=\"ppg-actions\">";
			if (!$error) echo "<input type=\"submit\" name=\"save\" accesskey=\"r\" value=\"{$lang['strsave']}\" />\n";
			echo "<input type=\"submit\" name=\"cancel\" value=\"{$lang['strcancel']}\" />\n";

			if ($fksprops !== false) {
				if ($conf['autocomplete'] != 'default off')
					echo "<input type=\"checkbox\" id=\"no_ac\" value=\"1\" checked=\"checked\" /><label for=\"no_ac\">{$lang['strac']}</label>\n";
				else
					echo "<input type=\"checkbox\" id=\"no_ac\" value=\"0\" /><label for=\"no_ac\">{$lang['strac']}</label>\n";
			}

			echo "</div>\n";
			echo "</form>\n</div>\n";
		} else {
			if (empty($key)) {
				doEditRow(true, $lang['strrownotunique']);
				return;
			}
			if (!isset($_POST['values'])) $_POST['values'] = array();
			if (!isset($_POST['nulls'])) $_POST['nulls'] = array();

			$status = $data->editRow($_POST['table'] ?? $table, $_POST['values'], $_POST['nulls'],
				$_POST['format'] ?? array(), $_POST['types'] ?? array(), $key);
			if ($status == 0)
				doBrowse($lang['strrowupdated']);
			elseif ($status == -2)
				doEditRow(true, $lang['strrownotunique']);
			else
				doEditRow(true, $lang['strrowupdatedbad']);
		}
	}

	/**
	 * Show confirmation of drop and perform actual drop
	 */
	function doDelRow($confirm) {
		global $data, $misc;
		global $lang;

		$rawKey = $_POST['key'] ?? ($_REQUEST['key'] ?? '');
		$key = ppgDecodeRowKey($rawKey);
		if (empty($key) && is_string($rawKey) && $rawKey !== '') {
			$jsonKey = json_decode($rawKey, true);
			if (is_array($jsonKey)) {
				$key = $jsonKey;
			}
		}

		$subject = $_REQUEST['subject'] ?? 'table';
		$table = $_REQUEST['table'] ?? '';

		if ($confirm) {
			$misc->printTrail($subject);
			$misc->printTitle($lang['strdeleterow']);

			$rs = $data->browseRow($table, $key);

			echo "<div class=\"ppg-panel\">\n<form action=\"display.php\" method=\"post\">\n";
			echo $misc->form;

			if (is_object($rs) && $rs->recordCount() == 1) {
				echo "<p>{$lang['strconfdeleterow']}</p>\n";

				$fkinfo = array();
				echo "<div class=\"table-wrap\"><table><tr>";
				printTableHeaderCells($rs, false, true);
				echo "</tr>";
				echo "<tr class=\"data1\">\n";
				printTableRowCells($rs, $fkinfo, true);
				echo "</tr>\n";
				echo "</table></div>\n<br />\n";

				echo "<div class=\"ppg-actions\"><input type=\"hidden\" name=\"action\" value=\"delrow\" />\n";
				echo "<input type=\"submit\" name=\"yes\" value=\"{$lang['stryes']}\" />\n";
				echo "<input type=\"submit\" name=\"no\" value=\"{$lang['strno']}\" /></div>\n";
			} elseif (is_object($rs) && $rs->recordCount() != 1) {
				echo "<p>{$lang['strrownotunique']}</p>\n";
				echo "<input type=\"submit\" name=\"cancel\" value=\"{$lang['strcancel']}\" />\n";
			} else {
				echo "<p>{$lang['strinvalidparam']}</p>\n";
				echo "<input type=\"submit\" name=\"cancel\" value=\"{$lang['strcancel']}\" />\n";
			}
			if (isset($_REQUEST['table']))
				echo "<input type=\"hidden\" name=\"table\" value=\"", htmlspecialchars($_REQUEST['table'], ENT_QUOTES, 'UTF-8'), "\" />\n";
			if (isset($_REQUEST['subject']))
				echo "<input type=\"hidden\" name=\"subject\" value=\"", htmlspecialchars($_REQUEST['subject'], ENT_QUOTES, 'UTF-8'), "\" />\n";
			if (isset($_REQUEST['query']))
				echo "<input type=\"hidden\" name=\"query\" value=\"", htmlspecialchars($_REQUEST['query'], ENT_QUOTES, 'UTF-8'), "\" />\n";
			if (isset($_REQUEST['count']))
				echo "<input type=\"hidden\" name=\"count\" value=\"", htmlspecialchars($_REQUEST['count'], ENT_QUOTES, 'UTF-8'), "\" />\n";
			if (isset($_REQUEST['return']))
				echo "<input type=\"hidden\" name=\"return\" value=\"", htmlspecialchars($_REQUEST['return'], ENT_QUOTES, 'UTF-8'), "\" />\n";
			echo "<input type=\"hidden\" name=\"page\" value=\"", htmlspecialchars((string)($_REQUEST['page'] ?? '1'), ENT_QUOTES, 'UTF-8'), "\" />\n";
			echo "<input type=\"hidden\" name=\"sortkey\" value=\"", htmlspecialchars((string)($_REQUEST['sortkey'] ?? ''), ENT_QUOTES, 'UTF-8'), "\" />\n";
			echo "<input type=\"hidden\" name=\"sortdir\" value=\"", htmlspecialchars((string)($_REQUEST['sortdir'] ?? ''), ENT_QUOTES, 'UTF-8'), "\" />\n";
			echo "<input type=\"hidden\" name=\"strings\" value=\"", htmlspecialchars((string)($_REQUEST['strings'] ?? 'collapsed'), ENT_QUOTES, 'UTF-8'), "\" />\n";
			echo "<input type=\"hidden\" name=\"key\" value=\"", htmlspecialchars(serialize($key), ENT_QUOTES, 'UTF-8'), "\" />\n";
			echo "</form>\n</div>\n";
		} else {
			if (empty($key)) {
				doBrowse($lang['strrownotunique']);
				return;
			}
			$tableName = $_POST['table'] ?? $table;
			$status = $data->deleteRow($tableName, $key);
			if ($status == 0)
				doBrowse($lang['strrowdeleted']);
			elseif ($status == -2)
				doBrowse($lang['strrownotunique']);
			else
				doBrowse($lang['strrowdeletedbad']);
		}
	}

	/* build & return the FK information data structure */
	function &getFKInfo() {
		global $data, $misc;

		$fkey_information = array('byconstr' => array(), 'byfield' => array());

		if (isset($_REQUEST['table'])) {
			$constraints = $data->getConstraintsWithFields($_REQUEST['table']);
			if ($constraints->recordCount() > 0) {
				$fkey_information['common_url'] = $misc->getHREF('schema') .'&amp;subject=table';

				while (!$constraints->EOF) {
					$constr =& $constraints->fields;
					if ($constr['contype'] == 'f') {
						if (!isset($fkey_information['byconstr'][$constr['conid']])) {
							$fkey_information['byconstr'][$constr['conid']] = array(
								'url_data' => 'table='. urlencode($constr['f_table']) .'&amp;schema='. urlencode($constr['f_schema']),
								'fkeys' => array(),
								'consrc' => $constr['consrc']
							);
						}

						$fkey_information['byconstr'][$constr['conid']]['fkeys'][$constr['p_field']] = $constr['f_field'];

						if (!isset($fkey_information['byfield'][$constr['p_field']]))
							$fkey_information['byfield'][$constr['p_field']] = array();

						$fkey_information['byfield'][$constr['p_field']][] = $constr['conid'];
					} elseif ($constr['contype'] == 'p') {
						$fkey_information['pkey'] = $constr['p_field'];
					}
					$constraints->moveNext();
				}
			}
		}

		return $fkey_information;
	}

	/* Print table header cells */
	function printTableHeaderCells(&$rs, $args, $withOid) {
		global $misc, $data, $conf;
		$j = 0;

		foreach ($rs->fields as $k => $v) {
			if (($k === $data->id) && (!($withOid && $conf['show_oids']))) {
				$j++;
				continue;
			}
			$finfo = $rs->fetchField($j);

			if ($args === false) {
				echo "<th class=\"data\">", $misc->printVal($finfo->name), "</th>\n";
			} else {
				$args['page'] = $_REQUEST['page'] ?? 1;
				$args['sortkey'] = $j + 1;
				$args['sortdir'] = (
					($_REQUEST['sortdir'] ?? '') == 'asc'
					and ($_REQUEST['sortkey'] ?? '') == ($j + 1)
				) ? 'desc' : 'asc';

				$sortLink = http_build_query($args);

				echo "<th class=\"data\"><a href=\"display.php?{$sortLink}\">"
					, $misc->printVal($finfo->name);
				if (($_REQUEST['sortkey'] ?? '') == ($j + 1)) {
					if (($_REQUEST['sortdir'] ?? '') == 'asc')
						echo '<img src="'. $misc->icon('RaiseArgument') .'" alt="asc">';
					else
						echo '<img src="'. $misc->icon('LowerArgument') .'" alt="desc">';
				}
				echo "</a></th>\n";
			}
			$j++;
		}

		reset($rs->fields);
	}

	/* Print data-row cells */
	function printTableRowCells(&$rs, &$fkey_information, $withOid) {
		global $data, $misc, $conf;
		$j = 0;

		if (!isset($_REQUEST['strings'])) $_REQUEST['strings'] = 'collapsed';

		foreach ($rs->fields as $k => $v) {
			$finfo = $rs->fetchField($j++);

			if (($k === $data->id) && (!($withOid && $conf['show_oids']))) continue;
			elseif ($v !== null && $v == '') echo "<td>&nbsp;</td>";
			else {
				echo "<td style=\"white-space:nowrap;\">";

				if (($v !== null) && isset($fkey_information['byfield'][$k])) {
					foreach ($fkey_information['byfield'][$k] as $conid) {
						$query_params = $fkey_information['byconstr'][$conid]['url_data'];
						foreach ($fkey_information['byconstr'][$conid]['fkeys'] as $p_field => $f_field) {
							$query_params .= '&amp;'. urlencode("fkey[{$f_field}]") .'='. urlencode($rs->fields[$p_field]);
						}
						$query_params .= '&amp;'. $fkey_information['common_url'];
						echo "<div style=\"display:inline-block;\">";
						echo "<a class=\"fk fk_". htmlentities($conid, ENT_QUOTES, 'UTF-8') ."\" href=\"display.php?{$query_params}\">";
						echo "<img src=\"".$misc->icon('ForeignKey')."\" style=\"vertical-align:middle;\" alt=\"[fk]\" title=\""
							. htmlentities($fkey_information['byconstr'][$conid]['consrc'], ENT_QUOTES, 'UTF-8')
							."\" />";
						echo "</a>";
						echo "</div>";
					}
					echo $misc->printVal($v, $finfo->type, array('null' => true, 'clip' => ($_REQUEST['strings']=='collapsed'), 'class' => 'fk_value'));
				} else {
					echo $misc->printVal($v, $finfo->type, array('null' => true, 'clip' => ($_REQUEST['strings']=='collapsed')));
				}
				echo "</td>";
			}
		}
	}

	/* Print the FK row, used in ajax requests */
	function doBrowseFK() {
		global $data, $misc, $lang;

		$ops = array();
		foreach ($_REQUEST['fkey'] as $x => $y) {
			$ops[$x] = '=';
		}
		$query = $data->getSelectSQL($_REQUEST['table'], array(), $_REQUEST['fkey'], $ops);
		$_REQUEST['query'] = $query;

		$fkinfo =& getFKInfo();

		$max_pages = 1;
		$rs = $data->browseQuery('SELECT', $_REQUEST['table'], $_REQUEST['query'],
			null, null, 1, 1, $max_pages);

		echo "<a href=\"\" style=\"display:table-cell;\" class=\"fk_delete\"><img alt=\"[delete]\" src=\"". $misc->icon('Delete') ."\" /></a>\n";
		echo "<div style=\"display:table-cell;\">";

		if (is_object($rs) && $rs->recordCount() > 0) {
			echo "<div class=\"table-wrap\"><table><tr>";
			printTableHeaderCells($rs, false, true);
			echo "</tr>";
			echo "<tr class=\"data1\">\n";
			printTableRowCells($rs, $fkinfo, true);
			echo "</tr>\n";
			echo "</table></div>\n";
		} else {
			echo $lang['strnodata'];
		}

		echo "</div>";
		exit;
	}

	/**
	 * Displays requested data
	 */
	/**
	 * Displays requested data
	 */
	function doBrowse($msg = '') {
		global $data, $conf, $misc, $lang, $plugin_manager;

		$save_history = false;
		if (!isset($_REQUEST['page'])) $_REQUEST['page'] = 1;
		if (!isset($_REQUEST['nohistory'])) $save_history = true;

		$server   = $_REQUEST['server'] ?? ($_POST['server'] ?? ($_SESSION['ppgLastContext']['server'] ?? ''));
		$database = $_REQUEST['database'] ?? ($_POST['database'] ?? ($_SESSION['ppgLastContext']['database'] ?? ''));
		$schema   = $_REQUEST['schema'] ?? ($_POST['schema'] ?? ($_SESSION['ppgLastContext']['schema'] ?? ''));
		if ($server !== '')   $_REQUEST['server'] = $server;
		if ($database !== '') $_REQUEST['database'] = $database;
		if ($schema !== '')   $_REQUEST['schema'] = $schema;

		$object = null;
		if (isset($_REQUEST['subject']) && $_REQUEST['subject'] !== '') {
			$subject = $_REQUEST['subject'];
			if (isset($_REQUEST[$subject]) && $_REQUEST[$subject] !== '') {
				$object = $_REQUEST[$subject];
			}
		} else {
			$subject = '';
		}

		$misc->printTrail(($subject !== '') ? $subject : 'database');
		$misc->printTabs($subject, 'browse');

		if (isset($_REQUEST['fkey']) && is_array($_REQUEST['fkey']) && isset($_REQUEST['table'])) {
			$ops = array();
			foreach ($_REQUEST['fkey'] as $x => $y) {
				$ops[$x] = '=';
			}
			$query = $data->getSelectSQL($_REQUEST['table'], array(), $_REQUEST['fkey'], $ops);
			$_REQUEST['query'] = $query;
		}

		if ($object !== null) {
			if (isset($_REQUEST['query']) && $_REQUEST['query'] !== '') {
				$_SESSION['sqlquery'] = $_REQUEST['query'];
				$misc->printTitle($lang['strselect']);
				$type = 'SELECT';
			} else {
				$type = 'TABLE';
			}
		} else {
			$misc->printTitle($lang['strqueryresults']);
			if (isset($_POST['query'])) {
				$_SESSION['sqlquery'] = $_POST['query'];
			}
			$type = 'QUERY';
		}

		$misc->printMsg($msg);

		if (!isset($_REQUEST['sortkey'])) $_REQUEST['sortkey'] = '';
		if (!isset($_REQUEST['sortdir'])) $_REQUEST['sortdir'] = '';
		if (!isset($_REQUEST['strings'])) $_REQUEST['strings'] = 'collapsed';

		$key = array();
		if ($object !== null && method_exists($data, 'getRowIdentifier')) {
			try {
				$tmpKey = $data->getRowIdentifier($object);
				if (is_array($tmpKey)) {
					$key = $tmpKey;
				}
			} catch (Throwable $e) {
				echo '<div class="ppg-panel"><p class="message">getRowIdentifier: ', htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'), '</p></div>';
			}
		}

		if (isset($_REQUEST['search_path']) && $_REQUEST['search_path'] !== '') {
			if ($data->setSearchPath(array_map('trim', explode(',', $_REQUEST['search_path']))) != 0) {
				return;
			}
		}

		try {
			$fkey_information =& getFKInfo();
		} catch (Throwable $e) {
			$fkey_information = array('byconstr' => array(), 'byfield' => array());
			echo '<div class="ppg-panel"><p class="message">getFKInfo: ', htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'), '</p></div>';
		}

		$max_pages = null;
		$queryForBrowse = ($type === 'TABLE') ? null : ($_SESSION['sqlquery'] ?? null);
		$pageNum = (isset($_REQUEST['page']) && is_numeric($_REQUEST['page']) && (int)$_REQUEST['page'] > 0) ? (int)$_REQUEST['page'] : 1;
		$_REQUEST['page'] = $pageNum;

		$pkeyParam = $fkey_information['pkey'] ?? null;
		$canPassPkey = false;
		if ($pkeyParam !== null && method_exists($data, 'browseQuery')) {
			$refBrowse = new ReflectionMethod($data, 'browseQuery');
			$canPassPkey = ($refBrowse->getNumberOfParameters() >= 9);
		}

		$callBrowse = function ($pageArg) use ($data, $type, $object, $queryForBrowse, &$max_pages, $conf, $canPassPkey, $pkeyParam) {
			if ($canPassPkey) {
				return $data->browseQuery(
					$type,
					$object,
					$queryForBrowse,
					$_REQUEST['sortkey'],
					$_REQUEST['sortdir'],
					$pageArg,
					$conf['max_rows'],
					$max_pages,
					$pkeyParam
				);
			}
			return $data->browseQuery(
				$type,
				$object,
				$queryForBrowse,
				$_REQUEST['sortkey'],
				$_REQUEST['sortdir'],
				$pageArg,
				$conf['max_rows'],
				$max_pages
			);
		};

		try {
			$rs = $callBrowse($pageNum);
			if ($rs === -3 && is_numeric($max_pages) && $max_pages >= 1 && $pageNum > (int)$max_pages) {
				$pageNum = (int)$max_pages;
				$_REQUEST['page'] = $pageNum;
				$rs = $callBrowse($pageNum);
			}
		} catch (Throwable $e) {
			$rs = null;
			echo '<div class="ppg-panel"><p class="message">', htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'), '</p></div>';
		}

		if (!is_object($rs) && is_int($rs) && $rs < 0) {
			$errMsg = ($rs === -2)
				? ($lang['strbadpgversion'] ?? 'Versão do PostgreSQL não suportada.')
				: ($lang['strnodata'] ?? 'Sem dados.');
			echo '<p class="sql-meta">browseQuery(' . $rs . '): ', htmlspecialchars((string)$errMsg, ENT_QUOTES, 'UTF-8'), "</p>\n";
		}

		$_gets = array(
			'server' => $server,
			'database' => $database
		);

		if ($schema !== '') $_gets['schema'] = $schema;
		if ($object !== null && $subject !== '') $_gets[$subject] = $object;
		if ($subject !== '') $_gets['subject'] = $subject;
		if ($type !== 'TABLE' && isset($_REQUEST['query']) && $_REQUEST['query'] !== '') $_gets['query'] = $_REQUEST['query'];
		if (isset($_REQUEST['count']) && $_REQUEST['count'] !== '') $_gets['count'] = $_REQUEST['count'];
		if (isset($_REQUEST['return']) && $_REQUEST['return'] !== '') $_gets['return'] = $_REQUEST['return'];
		if (isset($_REQUEST['search_path']) && $_REQUEST['search_path'] !== '') $_gets['search_path'] = $_REQUEST['search_path'];
		if (isset($_REQUEST['table']) && $_REQUEST['table'] !== '') $_gets['table'] = $_REQUEST['table'];
		if ($_REQUEST['sortkey'] !== '') $_gets['sortkey'] = $_REQUEST['sortkey'];
		if ($_REQUEST['sortdir'] !== '') $_gets['sortdir'] = $_REQUEST['sortdir'];
		if (isset($_REQUEST['nohistory'])) $_gets['nohistory'] = $_REQUEST['nohistory'];
		$_gets['strings'] = $_REQUEST['strings'];

		if ($save_history && is_object($rs) && ($type == 'QUERY') && isset($_SESSION['sqlquery'])) {
			$misc->saveScriptHistory($_SESSION['sqlquery']);
		}

		$quoteIdent = function ($ident) use ($data) {
			$ident = (string)$ident;
			if (method_exists($data, 'escapeIdentifier')) {
				return $data->escapeIdentifier($ident);
			}
			$conn = null;
			if (isset($data->conn) && is_object($data->conn)) {
				$conn = $data->conn->_connectionID ?? ($data->conn->connection ?? null);
			}
			if (is_resource($conn) || (class_exists('PgSql\Connection') && $conn instanceof \PgSql\Connection)) {
				$escaped = @pg_escape_identifier($conn, $ident);
				if ($escaped !== false) {
					return $escaped;
				}
			}
			return '"' . str_replace('"', '""', $ident) . '"';
		};

		if ($type === 'QUERY' && isset($_SESSION['sqlquery'])) {
			$query = $_SESSION['sqlquery'];
		} elseif ($type === 'SELECT' && isset($_REQUEST['query'])) {
			$query = $_REQUEST['query'];
		} else {
			$query = 'SELECT * FROM ' . $quoteIdent($schema);
			if ($subject === 'view' && isset($_REQUEST['view']) && $_REQUEST['view'] !== '') {
				$query .= '.' . $quoteIdent($_REQUEST['view']) . ';';
			} elseif (isset($_REQUEST['table']) && $_REQUEST['table'] !== '') {
				$query .= '.' . $quoteIdent($_REQUEST['table']) . ';';
			} else {
				$query .= ';';
			}
		}

		$paginateChecked = (
			(isset($_REQUEST['paginate']) && $_REQUEST['paginate'] !== 'f')
			|| ($type === 'QUERY' && isset($_SESSION['ppg_sql_paginate']))
		);

		echo '<div class="ppg-panel sql-query-box"><form method="POST" action="display.php" enctype="multipart/form-data">';
		foreach ($_gets as $_k => $_v) {
			if ($_k == 'query') continue;
			echo "<input type=\"hidden\" name=\"", htmlspecialchars((string)$_k, ENT_QUOTES, 'UTF-8'), "\" value=\"", htmlspecialchars((string)$_v, ENT_QUOTES, 'UTF-8'), "\" />\n";
		}
		echo "<input type=\"hidden\" name=\"page\" value=\"", htmlspecialchars((string)$pageNum, ENT_QUOTES, 'UTF-8'), "\" />\n";
		echo '<textarea class="sql-editor" name="query" rows="5" cols="100" spellcheck="false">';
		echo htmlspecialchars((string)$query, ENT_QUOTES, 'UTF-8');
		echo "</textarea>\n";

		if (ini_get('file_uploads')) {
			$max_size = $misc->inisizeToBytes(ini_get('upload_max_filesize'));
			if (is_double($max_size) && $max_size > 0) {
				echo '<div class="ppg-actions">';
				echo "<input type=\"hidden\" name=\"MAX_FILE_SIZE\" value=\"{$max_size}\" />\n";
				echo "<label for=\"script\">", htmlspecialchars($lang['struploadscript'], ENT_QUOTES, 'UTF-8'), "</label> <input id=\"script\" name=\"script\" type=\"file\" accept=\".sql,.txt\" />\n";
				echo "</div>\n";
			}
		}

		echo '<div class="ppg-actions">';
		echo '<label for="displayPaginate"><input type="checkbox" id="displayPaginate" name="paginate" value="on"', ($paginateChecked ? ' checked="checked"' : ''), ' /> ', htmlspecialchars($lang['strpaginate'], ENT_QUOTES, 'UTF-8'), "</label>\n";
		echo '<input type="submit" value="', htmlspecialchars($lang['strexecute'], ENT_QUOTES, 'UTF-8'), '" />';
		echo "</div>\n</form></div>\n";

		if (is_object($rs) && $rs->recordCount() > 0) {
			$misc->printPages($pageNum, $max_pages, $_gets);

			echo "<div class=\"table-wrap\"><table id=\"data\">\n<tr>";

			$rsFields = is_array($rs->fields) ? array_keys($rs->fields) : array();
			foreach ($key as $v) {
				if (!in_array($v, $rsFields, true)) {
					$key = array();
					break;
				}
			}

			$buttons = array(
				'edit' => array(
					'content' => $lang['stredit'],
					'attr' => array(
						'href' => array(
							'url' => 'display.php',
							'urlvars' => array_merge(array(
								'action' => 'confeditrow',
								'strings' => $_REQUEST['strings'],
								'page' => $pageNum,
							), $_gets)
						)
					)
				),
				'delete' => array(
					'content' => $lang['strdelete'],
					'attr' => array(
						'href' => array(
							'url' => 'display.php',
							'urlvars' => array_merge(array(
								'action' => 'confdelrow',
								'strings' => $_REQUEST['strings'],
								'page' => $pageNum,
							), $_gets)
						)
					)
				),
			);
			$actions = array(
				'actionbuttons' => &$buttons,
				'place' => 'display-browse'
			);
			$plugin_manager->do_hook('actionbuttons', $actions);

			foreach (array_keys($actions['actionbuttons']) as $act) {
				$actions['actionbuttons'][$act]['attr']['href']['urlvars'] = array_merge(
					$actions['actionbuttons'][$act]['attr']['href']['urlvars'],
					$_gets
				);
			}

			$edit_params = isset($actions['actionbuttons']['edit']) ? $actions['actionbuttons']['edit'] : array();
			$delete_params = isset($actions['actionbuttons']['delete']) ? $actions['actionbuttons']['delete'] : array();

			$colspan = count($buttons);
			if ($colspan > 0 and count($key) > 0)
				echo "<th colspan=\"{$colspan}\" class=\"data\">{$lang['stractions']}</th>\n";

			printTableHeaderCells($rs, $_gets, $object !== null);

			echo "</tr>\n";

			$i = 0;
			reset($rs->fields);
			while (!$rs->EOF) {
				$id = (($i % 2) == 0 ? '1' : '2');
				echo "<tr class=\"data{$id}\">\n";
				if ($colspan > 0 and count($key) > 0) {
					$keys_array = array();
					$has_nulls = false;
					$finfo = $rs->fieldTypesArray();
					foreach ($key as $v) {
						if (!array_key_exists($v, $rs->fields) || $rs->fields[$v] === null) {
							$has_nulls = true;
							break;
						}
						$encoded = $rs->fields[$v];
						foreach ($finfo as $field) {
							if ($field->name === $v && $field->type === 'bytea') {
								$encoded = $data->conn->BlobEncode($rs->fields[$v]);
								break;
							}
						}
						$keys_array["key[{$v}]"] = $encoded;
					}
					if ($has_nulls) {
						echo "<td colspan=\"{$colspan}\">&nbsp;</td>\n";
					} else {
						if (isset($actions['actionbuttons']['edit'])) {
							$actions['actionbuttons']['edit'] = $edit_params;
							$actions['actionbuttons']['edit']['attr']['href']['urlvars'] = array_merge(
								$actions['actionbuttons']['edit']['attr']['href']['urlvars'],
								$keys_array
							);
						}

						if (isset($actions['actionbuttons']['delete'])) {
							$actions['actionbuttons']['delete'] = $delete_params;
							$actions['actionbuttons']['delete']['attr']['href']['urlvars'] = array_merge(
								$actions['actionbuttons']['delete']['attr']['href']['urlvars'],
								$keys_array
							);
						}

						foreach ($actions['actionbuttons'] as $act) {
							echo "<td class=\"opbutton{$id}\">";
							$misc->printLink($act);
							echo "</td>\n";
						}
					}
				}

				printTableRowCells($rs, $fkey_information, $object !== null);

				echo "</tr>\n";
				$rs->moveNext();
				$i++;
			}
			echo "</table></div>\n";

			echo "<p class=\"sql-meta\">", $rs->recordCount(), " {$lang['strrows']}</p>\n";
			$misc->printPages($pageNum, $max_pages, $_gets);
		} else {
			$debugInfo = '';
			if (isset($rs) && is_object($rs)) {
				$debugInfo = ' (0 linhas)';
			} elseif (isset($rs)) {
				$debugInfo = ' (retorno: ' . var_export($rs, true) . ')';
			}
			echo '<p class="sql-meta">', htmlspecialchars((string)($lang['strnodata'] ?? 'Sem dados.') . $debugInfo, ENT_QUOTES, 'UTF-8'), "</p>\n";
		}

		$navlinks = array();
		$fields = array(
			'server' => $server,
			'database' => $database,
		);

		if ($schema !== '')
			$fields['schema'] = $schema;

		if (isset($_REQUEST['return'])) {
			$urlvars = $misc->getSubjectParams($_REQUEST['return']);
			if (is_array($urlvars)) {
				$navlinks['back'] = array(
					'attr' => array(
						'href' => array(
							'url' => $urlvars['url'],
							'urlvars' => $urlvars['params']
						)
					),
					'content' => $lang['strback']
				);
			}
		}

		if ($type == 'QUERY')
			$navlinks['edit'] = array(
				'attr' => array(
					'href' => array(
						'url' => 'database.php',
						'urlvars' => array_merge($fields, array(
							'action' => 'sql',
							'paginate' => 'on',
						))
					)
				),
				'content' => $lang['streditsql']
			);

		if ($_REQUEST['strings'] == 'expanded')
			$navlinks['collapse'] = array(
				'attr' => array(
					'href' => array(
						'url' => 'display.php',
						'urlvars' => array_merge(
							$_gets,
							array(
								'strings' => 'collapsed',
								'page' => $pageNum
							))
					)
				),
				'content' => $lang['strcollapse']
			);
		else
			$navlinks['collapse'] = array(
				'attr' => array(
					'href' => array(
						'url' => 'display.php',
						'urlvars' => array_merge(
							$_gets,
							array(
								'strings' => 'expanded',
								'page' => $pageNum
							))
					)
				),
				'content' => $lang['strexpand']
			);

		if ($type !== 'TABLE' && isset($_SESSION['sqlquery']) && is_object($rs) && $rs->recordCount() > 0) {
			if ($schema !== '') {
				$navlinks['createview'] = array(
					'attr' => array(
						'href' => array(
							'url' => 'views.php',
							'urlvars' => array_merge($fields, array(
								'action' => 'create',
								'formDefinition' => $_SESSION['sqlquery']
							))
						)
					),
					'content' => $lang['strcreateview']
				);
			}

			$urlvars = array();
			if (isset($_REQUEST['search_path']))
				$urlvars['search_path'] = $_REQUEST['search_path'];

			$navlinks['download'] = array(
				'attr' => array(
					'href' => array(
						'url' => 'dataexport.php',
						'urlvars' => array_merge($fields, $urlvars)
					)
				),
				'content' => $lang['strdownload']
			);
		}

		if ($object !== null && ($subject == 'table'))
			$navlinks['insert'] = array(
				'attr' => array(
					'href' => array(
						'url' => 'tables.php',
						'urlvars' => array_merge($fields, array(
							'action' => 'confinsertrow',
							'table' => $object
						))
					)
				),
				'content' => $lang['strinsert']
			);

		$navlinks['refresh'] = array(
			'attr' => array(
				'href' => array(
					'url' => 'display.php',
					'urlvars' => array_merge(
						$_gets,
						array(
							'strings' => $_REQUEST['strings'],
							'page' => $pageNum
						))
				)
			),
			'content' => $lang['strrefresh']
		);

		$misc->printNavLinks($navlinks, 'display-browse', get_defined_vars());
	}

	/* shortcuts: this function exit the script for ajax purpose */
	if ($action == 'dobrowsefk') {
		doBrowseFK();
	}

	$scripts = "<script src=\"js/display.js\" type=\"text/javascript\"></script>\n";
	$scripts .= "<script type=\"text/javascript\">\n";
	$scripts .= "var Display = {\n";
	$scripts .= "errmsg: '". str_replace("'", "\'", $lang['strconnectionfail']) ."'\n";
	$scripts .= "};\n";
	$scripts .= "</script>\n";
	$scripts .= "<style type=\"text/css\">
		.ppg-panel { background: var(--bg-surface, #fff); border: 1px solid var(--border-subtle, #e2e8f0); border-radius: var(--radius-md, 10px); padding: 12px 14px; margin-bottom: 12px; box-shadow: var(--shadow-sm, 0 1px 2px rgba(15,23,42,.06)); }
		.sql-editor { width: 100%; min-height: 110px; font-family: var(--font-mono, monospace); font-size: 12.5px; padding: 8px 10px; border: 1px solid var(--border-color, #cbd5e1); border-radius: var(--radius-sm, 6px); resize: vertical; }
		.ppg-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-top: 10px; }
		.sql-meta { display: inline-block; margin: 8px 0; padding: 5px 10px; background: var(--bg-surface, #fff); border: 1px solid var(--border-subtle, #e2e8f0); border-radius: var(--radius-sm, 6px); font-size: 12.5px; }
	</style>";

	if (isset($_REQUEST['subject']) && isset($_REQUEST[$_REQUEST['subject']])) {
		if ($_REQUEST['subject'] == 'table') {
			$misc->printHeader($lang['strtables'].': '.$_REQUEST[$_REQUEST['subject']], $scripts);
		} else if ($_REQUEST['subject'] == 'view') {
			$misc->printHeader($lang['strviews'].': '.$_REQUEST[$_REQUEST['subject']], $scripts);
		} else if ($_REQUEST['subject'] == 'column') {
			$misc->printHeader($lang['strcolumn'].': '.$_REQUEST[$_REQUEST['subject']], $scripts);
		} else {
			$misc->printHeader($lang['strqueryresults'], $scripts);
		}
	} else {
		$misc->printHeader($lang['strqueryresults'], $scripts);
	}

	$misc->printBody();

	switch ($action) {
		case 'editrow':
			if (isset($_POST['save'])) doEditRow(false);
			else doBrowse();
			break;
		case 'confeditrow':
			doEditRow(true);
			break;
		case 'delrow':
			if (isset($_POST['yes'])) doDelRow(false);
			else doBrowse();
			break;
		case 'confdelrow':
			doDelRow(true);
			break;
		default:
			doBrowse();
			break;
	}

	$misc->printFooter();
?>
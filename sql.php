<?php

	/**
	 * Process an arbitrary SQL query
	 *
	 * $Id: sql.php,v 1.43 2008/01/10 20:19:27 xzilla Exp $
	 */

	global $lang;

	if (!ini_get('safe_mode')) set_time_limit(0);

	include_once('./libraries/lib.inc.php');

	function sqlCallback($query, $rs, $lineno) {
		global $data, $misc, $lang, $_connection;
		if ($rs === false) {
			$scriptName = $_FILES['script']['name'] ?? 'script';
			$lastError = (is_object($_connection) && method_exists($_connection, 'getLastError'))
				? $_connection->getLastError()
				: '';
			echo "<div class=\"table-wrap\"><p class=\"message\">", htmlspecialchars($scriptName, ENT_QUOTES, 'UTF-8'), ':', $lineno, ': ', nl2br(htmlspecialchars($lastError, ENT_QUOTES, 'UTF-8')), "</p></div>\n";
		} else {
			switch (pg_result_status($rs)) {
				case PGSQL_TUPLES_OK:
					$num_fields = pg_numfields($rs);
					echo "<div class=\"table-wrap\"><table>\n<tr>";
					for ($k = 0; $k < $num_fields; $k++) {
						echo "<th class=\"data\">", $misc->printVal(pg_fieldname($rs, $k)), "</th>";
					}
					echo "</tr>\n";

					$i = 0;
					$row = pg_fetch_row($rs);
					while ($row !== false) {
						$id = (($i % 2) == 0 ? '1' : '2');
						echo "<tr class=\"data{$id}\">\n";
						foreach ($row as $k => $v) {
							echo "<td style=\"white-space:nowrap;\">", $misc->printVal($v, pg_fieldtype($rs, $k), array('null' => true)), "</td>";
						}
						echo "</tr>\n";
						$row = pg_fetch_row($rs);
						$i++;
					}
					echo "</table></div>\n";
					echo "<p class=\"sql-meta\">", $i, " {$lang['strrows']}</p>\n";
					break;
				case PGSQL_COMMAND_OK:
					if (version_compare(phpversion(), '4.3', '>=')) {
						echo "<p class=\"sql-meta\">", htmlspecialchars(pg_result_status($rs, PGSQL_STATUS_STRING), ENT_QUOTES, 'UTF-8'), "</p>\n";
					} elseif ($data->conn->Affected_Rows() > 0) {
						echo "<p class=\"sql-meta\">", $data->conn->Affected_Rows(), " {$lang['strrowsaff']}</p>\n";
					}
					break;
				case PGSQL_EMPTY_QUERY:
					break;
				default:
					break;
			}
		}
	}

	$server   = $_REQUEST['server'] ?? ($_POST['server'] ?? ($_SESSION['ppgLastContext']['server'] ?? ''));
	$database = $_REQUEST['database'] ?? ($_POST['database'] ?? ($_SESSION['ppgLastContext']['database'] ?? ''));
	$schema   = $_REQUEST['schema'] ?? ($_POST['schema'] ?? ($_SESSION['ppgLastContext']['schema'] ?? ''));

	if ($server !== '')   $_REQUEST['server'] = $server;
	if ($database !== '') $_REQUEST['database'] = $database;
	if ($schema !== '')   $_REQUEST['schema'] = $schema;

	$hasScriptUpload = (
		isset($_FILES['script'])
		&& is_array($_FILES['script'])
		&& ($_FILES['script']['size'] ?? 0) > 0
		&& !empty($_FILES['script']['tmp_name'])
		&& is_uploaded_file($_FILES['script']['tmp_name'])
	);

	if (isset($_REQUEST['subject']) && $_REQUEST['subject'] == 'history') {
		$queryId = $_GET['queryid'] ?? '';
		$_SESSION['sqlquery'] = $_SESSION['history'][$server][$database][$queryId]['query'] ?? '';
	} elseif ($hasScriptUpload) {
		$uploadedSql = @file_get_contents($_FILES['script']['tmp_name']);
		if ($uploadedSql !== false && trim($uploadedSql) !== '') {
			$_SESSION['sqlquery'] = $uploadedSql;
		} elseif (isset($_POST['query'])) {
			$_SESSION['sqlquery'] = $_POST['query'];
		}
	} elseif (isset($_POST['query'])) {
		$_SESSION['sqlquery'] = $_POST['query'];
	} elseif (!isset($_SESSION['sqlquery'])) {
		echo "could not find the query!!";
	}

	if (isset($_REQUEST['paginate']) && $_REQUEST['paginate'] == 'f') {
		unset($_REQUEST['paginate']);
		unset($_POST['paginate']);
		unset($_GET['paginate']);
		unset($_SESSION['ppg_sql_paginate']);
	} elseif (isset($_REQUEST['paginate'])) {
		$_SESSION['ppg_sql_paginate'] = 'on';
	}

	if (isset($_REQUEST['paginate']) && !$hasScriptUpload
			&& (preg_match('/^\s*explain/i', (string)($_SESSION['sqlquery'] ?? '')) == 0)) {
		if (!headers_sent()) {
			$redirectParams = array();
			if ($server !== '')   $redirectParams['server'] = $server;
			if ($database !== '') $redirectParams['database'] = $database;
			if ($schema !== '')   $redirectParams['schema'] = $schema;
			if (isset($_REQUEST['search_path']) && $_REQUEST['search_path'] !== '') {
				$redirectParams['search_path'] = $_REQUEST['search_path'];
			}
			if (isset($_REQUEST['return']) && $_REQUEST['return'] !== '') {
				$redirectParams['return'] = $_REQUEST['return'];
			}
			if (isset($_REQUEST['nohistory'])) {
				$redirectParams['nohistory'] = $_REQUEST['nohistory'];
			}
			$redirectParams['paginate'] = 'on';
			$redirectParams['page'] = 1;

			header('Location: display.php?' . http_build_query($redirectParams, '', '&'), true, 303);
			exit;
		}

		include('./display.php');
		exit;
	}

	$subject = $_REQUEST['subject'] ?? '';
	$misc->printHeader($lang['strqueryresults'], '
		<style type="text/css">
			.sql-meta { display: inline-block; margin: 8px 8px 8px 0; padding: 5px 10px; background: var(--bg-surface, #fff); border: 1px solid var(--border-subtle, #e2e8f0); border-radius: var(--radius-sm, 6px); font-size: 12.5px; }
		</style>');
	$misc->printBody();
	$misc->printTrail('database');
	$misc->printTitle($lang['strqueryresults']);

	if (isset($_REQUEST['search_path'])) {
		if ($data->setSearchPath(array_map('trim', explode(',', $_REQUEST['search_path']))) != 0) {
			$misc->printFooter();
			exit;
		}
	}

	if (function_exists('microtime')) {
		list($usec, $sec) = explode(' ', microtime());
		$start_time = ((float)$usec + (float)$sec);
	} else {
		$start_time = null;
	}

	$rs = null;
	if ($hasScriptUpload) {
		$data->executeScript('script', 'sqlCallback');
	} else {
		$data->conn->setFetchMode(ADODB_FETCH_NUM);
		$rs = $data->conn->Execute($_SESSION['sqlquery'] ?? '');

		if (is_object($rs)) {
			if (!isset($_REQUEST['nohistory']))
				$misc->saveScriptHistory($_SESSION['sqlquery'] ?? '');

			if ($rs->recordCount() > 0) {
				echo "<div class=\"table-wrap\"><table>\n<tr>";
				foreach ($rs->fields as $k => $v) {
					$finfo = $rs->fetchField($k);
					echo "<th class=\"data\">", $misc->printVal($finfo->name), "</th>";
				}
				echo "</tr>\n";
				$i = 0;
				while (!$rs->EOF) {
					$id = (($i % 2) == 0 ? '1' : '2');
					echo "<tr class=\"data{$id}\">\n";
					foreach ($rs->fields as $k => $v) {
						$finfo = $rs->fetchField($k);
						echo "<td style=\"white-space:nowrap;\">", $misc->printVal($v, $finfo->type, array('null' => true)), "</td>";
					}
					echo "</tr>\n";
					$rs->moveNext();
					$i++;
				}
				echo "</table></div>\n";
				echo "<p class=\"sql-meta\">", $rs->recordCount(), " {$lang['strrows']}</p>\n";
			} elseif ($data->conn->Affected_Rows() > 0) {
				echo "<p class=\"sql-meta\">", $data->conn->Affected_Rows(), " {$lang['strrowsaff']}</p>\n";
			} else {
				echo '<p class="sql-meta">', $lang['strnodata'], "</p>\n";
			}
		}
	}

	if ($start_time !== null) {
		list($usec, $sec) = explode(' ', microtime());
		$end_time = ((float)$usec + (float)$sec);
		$duration = number_format(($end_time - $start_time) * 1000, 3);
	} else {
		$duration = null;
	}

	$_reload_browser = true;

	if ($duration !== null) {
		echo "<p class=\"sql-meta\">", sprintf($lang['strruntime'], $duration), "</p>\n";
	}

	echo "<p class=\"sql-meta\">{$lang['strsqlexecuted']}</p>\n";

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
				'attr' => array('href' => array('url' => $urlvars['url'], 'urlvars' => $urlvars['params'])),
				'content' => $lang['strback']
			);
		}
	}

	$navlinks['alter'] = array(
		'attr' => array('href' => array('url' => 'database.php', 'urlvars' => array_merge($fields, array('action' => 'sql')))),
		'content' => $lang['streditsql']
	);

	if (isset($_SESSION['sqlquery']) && is_object($rs) && $rs->recordCount() > 0) {
		if ($schema !== '') {
			$navlinks['createview'] = array(
				'attr' => array('href' => array('url' => 'views.php', 'urlvars' => array_merge($fields, array('action' => 'create')))),
				'content' => $lang['strcreateview']
			);
		}
		if (isset($_REQUEST['search_path']))
			$fields['search_path'] = $_REQUEST['search_path'];

		$navlinks['download'] = array(
			'attr' => array('href' => array('url' => 'dataexport.php', 'urlvars' => $fields)),
			'content' => $lang['strdownload']
		);
	}

	$misc->printNavLinks($navlinks, 'sql-form', get_defined_vars());
	$misc->printFooter();
?>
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
			echo "<div class=\"table-wrap\"><p class=\"message\">", htmlspecialchars($_FILES['script']['name'], ENT_QUOTES, 'UTF-8'), ':', $lineno, ': ', nl2br(htmlspecialchars($_connection->getLastError(), ENT_QUOTES, 'UTF-8')), "</p></div>\n";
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

	if (isset($_REQUEST['subject']) && $_REQUEST['subject'] == 'history') {
		$_SESSION['sqlquery'] = $_SESSION['history'][$_REQUEST['server']][$_REQUEST['database']][$_GET['queryid']]['query'];
	} elseif (isset($_POST['query'])) {
		$_SESSION['sqlquery'] = $_POST['query'];
	} else {
		echo "could not find the query!!";
	}

	if (isset($_REQUEST['paginate']) && $_REQUEST['paginate'] == 'f') {
		unset($_REQUEST['paginate']);
		unset($_POST['paginate']);
		unset($_GET['paginate']);
	}

	if (isset($_REQUEST['paginate']) && !(isset($_FILES['script']) && $_FILES['script']['size'] > 0)
			&& (preg_match('/^\s*explain/i', $_SESSION['sqlquery']) == 0)) {
		include('./display.php');
		exit;
	}

	$subject = isset($_REQUEST['subject']) ? $_REQUEST['subject'] : '';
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

	if (isset($_FILES['script']) && $_FILES['script']['size'] > 0) {
		$data->executeScript('script', 'sqlCallback');
	} else {
		$data->conn->setFetchMode(ADODB_FETCH_NUM);
		$rs = $data->conn->Execute($_SESSION['sqlquery']);

		if (is_object($rs)) {
			if (!isset($_REQUEST['nohistory']))
				$misc->saveScriptHistory($_SESSION['sqlquery']);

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
		'server' => $_REQUEST['server'],
		'database' => $_REQUEST['database'],
	);

	if (isset($_REQUEST['schema']))
		$fields['schema'] = $_REQUEST['schema'];

	if (isset($_REQUEST['return'])) {
		$urlvars = $misc->getSubjectParams($_REQUEST['return']);
		$navlinks['back'] = array(
			'attr' => array('href' => array('url' => $urlvars['url'], 'urlvars' => $urlvars['params'])),
			'content' => $lang['strback']
		);
	}

	$navlinks['alter'] = array(
		'attr' => array('href' => array('url' => 'database.php', 'urlvars' => array_merge($fields, array('action' => 'sql')))),
		'content' => $lang['streditsql']
	);

	if (isset($_SESSION['sqlquery']) && isset($rs) && is_object($rs) && $rs->recordCount() > 0) {
		if (isset($_REQUEST['schema'])) {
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
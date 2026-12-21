<?php

	/**
	 * Does an export to the screen or as a download. This checks to
	 * see if they have pg_dump set up, and will use it if possible.
	 *
	 * $Id: dataexport.php,v 1.26 2007/07/12 19:26:22 xzilla Exp $
	 */

	$extensions = array(
		'sql'  => 'sql',
		'copy' => 'sql',
		'csv'  => 'csv',
		'tab'  => 'txt',
		'html' => 'html',
		'xml'  => 'xml'
	);

	// Prevent timeouts on large exports (non-safe mode only)
	if (!ini_get('safe_mode')) set_time_limit(0);

	function _dataexportHeadExtra() {
		return '
		<style type="text/css">
			.ppg-panel { background: var(--bg-surface, #fff); border: 1px solid var(--border-subtle, #e2e8f0); border-radius: var(--radius-md, 10px); padding: 12px 14px; margin-bottom: 12px; box-shadow: var(--shadow-sm, 0 1px 2px rgba(15,23,42,.06)); }
			.ppg-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-top: 10px; }
			.export-form-table { width: 100%; max-width: 520px; }
		</style>';
	}

	// If format is set, then perform the export
	if (isset($_REQUEST['what'])) {

		$_no_output = true;
		include_once('./libraries/lib.inc.php');

		$format = 'sql';
		$clean = false;
		$oids = false;

		switch ($_REQUEST['what']) {
			case 'dataonly':
				if ($misc->isDumpEnabled() && ($_REQUEST['d_format'] == 'copy' || $_REQUEST['d_format'] == 'sql')) {
					include('./dbexport.php');
					exit;
				}
				$format = $_REQUEST['d_format'];
				$oids = isset($_REQUEST['d_oids']);
				break;

			case 'structureonly':
				if ($misc->isDumpEnabled()) {
					include('./dbexport.php');
					exit;
				}
				$clean = isset($_REQUEST['s_clean']);
				break;

			case 'structureanddata':
				if ($misc->isDumpEnabled()) {
					include('./dbexport.php');
					exit;
				}
				$format = $_REQUEST['sd_format'];
				$clean = isset($_REQUEST['sd_clean']);
				$oids = isset($_REQUEST['sd_oids']);
				break;
		}

		$output = isset($_REQUEST['output']) ? $_REQUEST['output'] : 'show';
		if ($output == 'download') {
			if (strstr($_SERVER['HTTP_USER_AGENT'], 'MSIE') && isset($_SERVER['HTTPS'])) {
				header('Content-Type: text/plain; charset=utf-8');
			} else {
				header('Content-Type: application/download');
				$ext = isset($extensions[$format]) ? $extensions[$format] : 'txt';
				header('Content-Disposition: attachment; filename=dump.' . $ext);
			}
		} else {
			header('Content-Type: text/plain; charset=utf-8');
		}

		if (isset($_REQUEST['query'])) $_REQUEST['query'] = trim(urldecode($_REQUEST['query']));

		if (isset($_REQUEST['search_path'])) {
			$data->setSearchPath(array_map('trim', explode(',', $_REQUEST['search_path'])));
		}

		$data->beginDump();

		if ($_REQUEST['what'] != 'dataonly') {
			echo $data->getTableDefPrefix($_REQUEST['table'], $clean);
		}

		if ($_REQUEST['what'] != 'structureonly') {
			$data->conn->setFetchMode(ADODB_FETCH_NUM);

			if (isset($_REQUEST['table'])) {
				$rs = $data->dumpRelation($_REQUEST['table'], $oids);
			} else {
				$rs = $data->conn->Execute($_REQUEST['query']);
			}

			if ($format == 'copy') {
				$tableCleaned = $_REQUEST['table'];
				$data->fieldClean($tableCleaned);
				echo "COPY \"{$tableCleaned}\"";
				if ($oids) echo " WITH OIDS";
				echo " FROM stdin;\n";
				while (!$rs->EOF) {
					$first = true;
					foreach ($rs->fields as $v) {
						$v = $data->escapeBytea($v);
						$v = preg_replace('/\\\\([0-7]{3})/', '\\\\\1', $v);
						if (!$first) echo "\t";
						echo is_null($v) ? '\\N' : $v;
						$first = false;
					}
					echo "\n";
					$rs->moveNext();
				}
				echo "\\.\n";
			} elseif ($format == 'html') {
				echo "<!DOCTYPE html PUBLIC \"-//W3C//DTD XHTML 1.0 Transitional//EN\" \"http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd\">\r\n";
				echo "<html xmlns=\"http://www.w3.org/1999/xhtml\">\r\n<head>\r\n\t<title></title>\r\n\t<meta http-equiv=\"Content-Type\" content=\"text/html; charset=utf-8\" />\r\n</head>\r\n<body>\r\n<table class=\"phppgadmin\">\r\n\t<tr>\r\n";
				if (!$rs->EOF) {
					$j = 0;
					foreach ($rs->fields as $v) {
						$finfo = $rs->fetchField($j++);
						if ($finfo->name == $data->id && !$oids) continue;
						echo "\t\t<th>", $misc->printVal($finfo->name, true), "</th>\r\n";
					}
				}
				echo "\t</tr>\r\n";
				while (!$rs->EOF) {
					echo "\t<tr>\r\n";
					$j = 0;
					foreach ($rs->fields as $v) {
						$finfo = $rs->fetchField($j++);
						if ($finfo->name == $data->id && !$oids) continue;
						echo "\t\t<td>", $misc->printVal($v, true, $finfo->type), "</td>\r\n";
					}
					echo "\t</tr>\r\n";
					$rs->moveNext();
				}
				echo "</table>\r\n</body>\r\n</html>\r\n";
			} elseif ($format == 'xml') {
				echo "<?xml version=\"1.0\" encoding=\"utf-8\" ?>\n<data>\n";
				if (!$rs->EOF) {
					$j = 0;
					echo "\t<header>\n";
					foreach ($rs->fields as $v) {
						$finfo = $rs->fetchField($j++);
						echo "\t\t<column name=\"", htmlspecialchars($finfo->name, ENT_QUOTES, 'UTF-8'), "\" type=\"", htmlspecialchars($finfo->type, ENT_QUOTES, 'UTF-8'), "\" />\n";
					}
					echo "\t</header>\n";
				}
				echo "\t<records>\n";
				while (!$rs->EOF) {
					$j = 0;
					echo "\t\t<row>\n";
					foreach ($rs->fields as $v) {
						$finfo = $rs->fetchField($j++);
						$name = htmlspecialchars($finfo->name, ENT_QUOTES, 'UTF-8');
						$val = is_null($v) ? '' : htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
						echo "\t\t\t<column name=\"{$name}\"", (is_null($v) ? ' null="null"' : ''), ">{$val}</column>\n";
					}
					echo "\t\t</row>\n";
					$rs->moveNext();
				}
				echo "\t</records>\n</data>\n";
			} elseif ($format == 'sql') {
				$tableCleaned = $_REQUEST['table'];
				$data->fieldClean($tableCleaned);
				while (!$rs->EOF) {
					echo "INSERT INTO \"{$tableCleaned}\" (";
					$first = true;
					$j = 0;
					$values = '';
					foreach ($rs->fields as $v) {
						$finfo = $rs->fetchField($j++);
						$col = $finfo->name;
						$data->fieldClean($col);
						if (!$first) { echo ", "; $values .= ", "; }
						echo "\"{$col}\"";
						if (!is_null($v)) {
							$v = addCSlashes($v, "\0..\37\177..\377");
							$v = preg_replace('/\\\\([0-7]{3})/', '\\\1', $v);
							$v = str_replace("'", "''", $v);
							$values .= "'{$v}'";
						} else {
							$values .= 'NULL';
						}
						$first = false;
					}
					echo ") VALUES ({$values});\n";
					$rs->moveNext();
				}
			} else {
				$sep = ($format == 'tab') ? "\t" : ',';
				if (!$rs->EOF) {
					$first = true;
					foreach ($rs->fields as $k => $v) {
						$finfo = $rs->fetchField($k);
						$col = str_replace('"', '""', $finfo->name);
						if (!$first) echo $sep;
						echo "\"{$col}\"";
						$first = false;
					}
					echo "\r\n";
				}
				while (!$rs->EOF) {
					$first = true;
					foreach ($rs->fields as $v) {
						if (!$first) echo $sep;
						if (is_null($v)) {
							echo "\"\\N\"";
						} else {
							$v = str_replace('"', '""', $v);
							echo "\"{$v}\"";
						}
						$first = false;
					}
					echo "\r\n";
					$rs->moveNext();
				}
			}
		}

		if ($_REQUEST['what'] != 'dataonly') {
			$data->conn->setFetchMode(ADODB_FETCH_ASSOC);
			echo $data->getTableDefSuffix($_REQUEST['table']);
		}

		$data->endDump();
	} else {
		include_once('./libraries/lib.inc.php');

		if (!isset($_REQUEST['query']) || empty($_REQUEST['query'])) {
			$_REQUEST['query'] = isset($_SESSION['sqlquery']) ? $_SESSION['sqlquery'] : '';
		}

		$misc->printHeader($lang['strexport'], _dataexportHeadExtra());
		$misc->printBody();
		$misc->printTrail(isset($_REQUEST['subject']) ? $_REQUEST['subject'] : 'database');
		$misc->printTitle($lang['strexport']);
		if (isset($msg)) $misc->printMsg($msg);

		echo "<div class=\"ppg-panel\">\n<form action=\"dataexport.php\" method=\"post\">\n<div class=\"table-wrap\">\n<table class=\"export-form-table\">\n";
		echo "<tr><th class=\"data left\">{$lang['strformat']}:</th><td class=\"data1\"><select name=\"d_format\">\n";
		if (isset($_REQUEST['table'])) {
			echo "<option value=\"copy\">COPY</option>\n<option value=\"sql\">SQL</option>\n";
		}
		echo "<option value=\"csv\">CSV</option>\n<option value=\"tab\">{$lang['strtabbed']}</option>\n<option value=\"html\">XHTML</option>\n<option value=\"xml\">XML</option>\n</select></td></tr>\n";
		echo "</table></div>\n";

		echo "<h3>{$lang['stroptions']}</h3>\n";
		echo "<p><label for=\"output1\"><input type=\"radio\" id=\"output1\" name=\"output\" value=\"show\" checked=\"checked\" /> {$lang['strshow']}</label><br />\n";
		echo "<label for=\"output2\"><input type=\"radio\" id=\"output2\" name=\"output\" value=\"download\" /> {$lang['strdownload']}</label></p>\n";

		echo "<div class=\"ppg-actions\"><input type=\"hidden\" name=\"action\" value=\"export\" /><input type=\"hidden\" name=\"what\" value=\"dataonly\" />\n";
		if (isset($_REQUEST['table'])) {
			echo "<input type=\"hidden\" name=\"table\" value=\"", htmlspecialchars($_REQUEST['table'], ENT_QUOTES, 'UTF-8'), "\" />\n";
		}
		echo "<input type=\"hidden\" name=\"query\" value=\"", htmlspecialchars(urlencode($_REQUEST['query']), ENT_QUOTES, 'UTF-8'), "\" />\n";
		if (isset($_REQUEST['search_path'])) {
			echo "<input type=\"hidden\" name=\"search_path\" value=\"", htmlspecialchars($_REQUEST['search_path'], ENT_QUOTES, 'UTF-8'), "\" />\n";
		}
		echo $misc->form, "<input type=\"submit\" value=\"{$lang['strexport']}\" /></div>\n</form></div>\n";

		$misc->printFooter();
	}
?>
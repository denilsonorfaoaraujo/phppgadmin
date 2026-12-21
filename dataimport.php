<?php

	/**
	 * Does an import to a particular table from a text file
	 *
	 * $Id: dataimport.php,v 1.11 2007/01/22 16:33:01 soranzo Exp $
	 */

	if (!ini_get('safe_mode')) set_time_limit(0);

	include_once('./libraries/lib.inc.php');

	$state = 'XML';
	$curr_col_name = null;
	$curr_col_val = null;
	$curr_col_null = false;
	$curr_row = array();

	function _startElement($parser, $name, $attrs) {
		global $data, $misc, $lang;
		global $state, $curr_row, $curr_col_name, $curr_col_null;

		switch ($name) {
			case 'DATA':
				if ($state != 'XML') { $data->rollbackTransaction(); $misc->printMsg($lang['strimporterror']); exit; }
				$state = 'DATA';
				break;
			case 'HEADER':
				if ($state != 'DATA') { $data->rollbackTransaction(); $misc->printMsg($lang['strimporterror']); exit; }
				$state = 'HEADER';
				break;
			case 'RECORDS':
				if ($state != 'READ_HEADER') { $data->rollbackTransaction(); $misc->printMsg($lang['strimporterror']); exit; }
				$state = 'RECORDS';
				break;
			case 'ROW':
				if ($state != 'RECORDS') { $data->rollbackTransaction(); $misc->printMsg($lang['strimporterror']); exit; }
				$state = 'ROW';
				$curr_row = array();
				break;
			case 'COLUMN':
				if ($state == 'ROW') {
					$state = 'COLUMN';
					$curr_col_name = $attrs['NAME'];
					$curr_col_null = isset($attrs['NULL']);
				} elseif ($state != 'HEADER') {
					$data->rollbackTransaction();
					$misc->printMsg($lang['strimporterror']);
					exit;
				}
				break;
			default:
				$data->rollbackTransaction();
				$misc->printMsg($lang['strimporterror']);
				exit;
		}
	}

	function _endElement($parser, $name) {
		global $data, $misc, $lang;
		global $state, $curr_row, $curr_col_name, $curr_col_val, $curr_col_null;

		switch ($name) {
			case 'DATA': $state = 'READ_DATA'; break;
			case 'HEADER': $state = 'READ_HEADER'; break;
			case 'RECORDS': $state = 'READ_RECORDS'; break;
			case 'ROW':
				$fields = $vars = $nulls = $format = $types = array();
				$i = 0;
				foreach ($curr_row as $k => $v) {
					$fields[$i] = $k;
					if ($v === null) $nulls[$i] = 'on';
					$vars[$i] = $v;
					$format[$i] = 'VALUE';
					$types[$i] = 'text';
					$i++;
				}
				if ($data->insertRow($_REQUEST['table'], $fields, $vars, $nulls, $format, $types) != 0) {
					$data->rollbackTransaction();
					$misc->printMsg($lang['strimporterror']);
					exit;
				}
				$curr_row = array();
				$state = 'RECORDS';
				break;
			case 'COLUMN':
				$curr_row[$curr_col_name] = ($curr_col_null ? null : $curr_col_val);
				$curr_col_name = null;
				$curr_col_val = null;
				$curr_col_null = false;
				$state = 'ROW';
				break;
			default:
				$data->rollbackTransaction();
				$misc->printMsg($lang['strimporterror']);
				exit;
		}
	}

	function _charHandler($parser, $cdata) {
		global $state, $curr_col_val;
		if ($state == 'COLUMN') $curr_col_val .= $cdata;
	}

	function loadNULLArray() {
		$array = array();
		if (isset($_POST['allowednulls'])) {
			foreach ($_POST['allowednulls'] as $null_char) $array[] = $null_char;
		}
		return $array;
	}

	function determineNull($field, $null_array) {
		return in_array($field, $null_array);
	}

	$misc->printHeader($lang['strimport'], '
		<style type="text/css">
			.ppg-panel { background: var(--bg-surface, #fff); border: 1px solid var(--border-subtle, #e2e8f0); border-radius: var(--radius-md, 10px); padding: 12px 14px; margin-bottom: 12px; box-shadow: var(--shadow-sm, 0 1px 2px rgba(15,23,42,.06)); }
		</style>');
	$misc->printBody();
	$misc->printTrail('table');
	$misc->printTabs('table', 'import');

	echo "<div class=\"ppg-panel\">\n";
	if (isset($_FILES['source']) && is_uploaded_file($_FILES['source']['tmp_name']) && is_readable($_FILES['source']['tmp_name'])) {
		$fd = fopen($_FILES['source']['tmp_name'], 'r');
		if ($fd !== false) {
			$null_array = loadNULLArray();
			if ($data->beginTransaction() != 0) {
				$misc->printMsg($lang['strimporterror']);
				echo "</div>\n";
				$misc->printFooter();
				exit;
			}

			if ($_REQUEST['format'] == 'auto') {
				$extension = substr(strrchr($_FILES['source']['name'], '.'), 1);
				switch ($extension) {
					case 'csv': $_REQUEST['format'] = 'csv'; break;
					case 'txt': $_REQUEST['format'] = 'tab'; break;
					case 'xml': $_REQUEST['format'] = 'xml'; break;
					default:
						$data->rollbackTransaction();
						$misc->printMsg($lang['strimporterror-fileformat']);
						echo "</div>\n";
						$misc->printFooter();
						exit;
				}
			}

			switch ($_REQUEST['format']) {
				case 'csv':
				case 'tab':
					$csv_max_line = 100000;
					$csv_delimiter = ($_REQUEST['format'] == 'csv') ? ',' : "\t";
					$fields = fgetcsv($fd, $csv_max_line, $csv_delimiter);
					$row = 2;
					while ($line = fgetcsv($fd, $csv_max_line, $csv_delimiter)) {
						$t_fields = $vars = $nulls = $format = $types = array();
						$i = 0;
						foreach ($fields as $f) {
							if (!isset($line[$i])) {
								$data->rollbackTransaction();
								$misc->printMsg(sprintf($lang['strimporterrorline-badcolumnnum'], $row));
								echo "</div>\n";
								$misc->printFooter();
								exit;
							}
							$t_fields[$i] = $f;
							if (determineNull($line[$i], $null_array)) $nulls[$i] = 'on';
							$vars[$i] = $line[$i];
							$format[$i] = 'VALUE';
							$types[$i] = 'text';
							$i++;
						}
						if ($data->insertRow($_REQUEST['table'], $t_fields, $vars, $nulls, $format, $types) != 0) {
							$data->rollbackTransaction();
							$misc->printMsg(sprintf($lang['strimporterrorline'], $row));
							echo "</div>\n";
							$misc->printFooter();
							exit;
						}
						$row++;
					}
					break;

				case 'xml':
					$parser = xml_parser_create();
					xml_set_element_handler($parser, '_startElement', '_endElement');
					xml_set_character_data_handler($parser, '_charHandler');
					while (!feof($fd)) {
						$line = fgets($fd, 4096);
						xml_parse($parser, $line);
					}
					xml_parser_free($parser);
					break;

				default:
					$data->rollbackTransaction();
					$misc->printMsg($lang['strinvalidparam']);
					echo "</div>\n";
					$misc->printFooter();
					exit;
			}

			if ($data->endTransaction() != 0) {
				$misc->printMsg($lang['strimporterror']);
				echo "</div>\n";
				$misc->printFooter();
				exit;
			}
			fclose($fd);
			$misc->printMsg($lang['strfileimported']);
		} else {
			$misc->printMsg($lang['strimporterror']);
		}
	} else {
		$misc->printMsg($lang['strimporterror-uploadedfile']);
	}
	echo "</div>\n";

	$misc->printFooter();
?>
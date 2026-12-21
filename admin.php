<?php

	$script = ''; // init global value script

	function _adminStylesOnce() {
		static $printed = false;
		if ($printed) return;
		$printed = true;
		echo "<style type=\"text/css\">
			.ppg-panel { background: var(--bg-surface, #fff); border: 1px solid var(--border-subtle, #e2e8f0); border-radius: var(--radius-md, 10px); padding: 12px 14px; margin-bottom: 12px; box-shadow: var(--shadow-sm, 0 1px 2px rgba(15,23,42,.06)); }
			.ppg-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-top: 10px; }
			.admin-grid-table { width: 100%; max-width: 780px; }
			.admin-form-table { width: 100%; max-width: 680px; }
			.admin-inline-forms { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin-top: 10px; }
		</style>\n";
	}

	/**
	 * Show confirmation of cluster and perform cluster
	 */
	function doCluster($type, $confirm = false) {
		global $script, $data, $misc, $lang;

		if (($type == 'table') && empty($_REQUEST['table']) && empty($_REQUEST['ma'])) {
			doDefault($lang['strspecifytabletocluster']);
			return;
		}

		if ($confirm) {
			_adminStylesOnce();
			if (isset($_REQUEST['ma'])) {
				$misc->printTrail('schema');
				$misc->printTitle($lang['strclusterindex'], 'pg.index.cluster');

				echo "<div class=\"ppg-panel\">\n<form action=\"", htmlspecialchars($script, ENT_QUOTES, 'UTF-8'), "\" method=\"post\">\n";
				foreach ($_REQUEST['ma'] as $v) {
					$a = unserialize(htmlspecialchars_decode($v, ENT_QUOTES));
					echo "<p>", sprintf($lang['strconfclustertable'], $misc->printVal($a['table'])), "</p>\n";
					echo "<input type=\"hidden\" name=\"table[]\" value=\"", htmlspecialchars($a['table'], ENT_QUOTES, 'UTF-8'), "\" />\n";
				}
			} else {
				$misc->printTrail($type);
				$misc->printTitle($lang['strclusterindex'], 'pg.index.cluster');

				echo "<div class=\"ppg-panel\">\n<form action=\"", htmlspecialchars($script, ENT_QUOTES, 'UTF-8'), "\" method=\"post\">\n";
				if ($type == 'table') {
					echo "<p>", sprintf($lang['strconfclustertable'], $misc->printVal($_REQUEST['object'])), "</p>\n";
					echo "<input type=\"hidden\" name=\"table\" value=\"", htmlspecialchars($_REQUEST['object'], ENT_QUOTES, 'UTF-8'), "\" />\n";
				} else {
					echo "<p>", sprintf($lang['strconfclusterdatabase'], $misc->printVal($_REQUEST['object'])), "</p>\n";
					echo "<input type=\"hidden\" name=\"table\" value=\"\" />\n";
				}
			}
			echo "<div class=\"ppg-actions\"><input type=\"hidden\" name=\"action\" value=\"cluster\" />\n", $misc->form;
			echo "<input type=\"submit\" name=\"cluster\" value=\"{$lang['strcluster']}\" />\n";
			echo "<input type=\"submit\" name=\"cancel\" value=\"{$lang['strcancel']}\" /></div>\n</form></div>\n";
		} else {
			if ($type == 'table') {
				if (is_array($_REQUEST['table'])) {
					$msg = '';
					foreach ($_REQUEST['table'] as $o) {
						$status = $data->clusterIndex($o);
						if ($status == 0) {
							$msg .= sprintf('%s: %s<br />', htmlentities($o, ENT_QUOTES, 'UTF-8'), $lang['strclusteredgood']);
						} else {
							doDefault($type, sprintf('%s%s: %s<br />', $msg, htmlentities($o, ENT_QUOTES, 'UTF-8'), $lang['strclusteredbad']));
							return;
						}
					}
					doDefault($msg);
				} else {
					$status = $data->clusterIndex($_REQUEST['object']);
					doAdmin($type, $status == 0 ? $lang['strclusteredgood'] : $lang['strclusteredbad']);
				}
			} else {
				$status = $data->clusterIndex();
				doAdmin($type, $status == 0 ? $lang['strclusteredgood'] : $lang['strclusteredbad']);
			}
		}
	}

	/**
	 * Show confirmation of reindex and perform reindex
	 */
	function doReindex($type, $confirm = false) {
		global $script, $data, $misc, $lang, $_reload_browser;

		if (($type == 'table') && empty($_REQUEST['table']) && empty($_REQUEST['ma'])) {
			doDefault($lang['strspecifytabletoreindex']);
			return;
		}

		if ($confirm) {
			_adminStylesOnce();
			if (isset($_REQUEST['ma'])) {
				$misc->printTrail('schema');
				$misc->printTitle($lang['strreindex'], 'pg.reindex');

				echo "<div class=\"ppg-panel\">\n<form action=\"", htmlspecialchars($script, ENT_QUOTES, 'UTF-8'), "\" method=\"post\">\n";
				foreach ($_REQUEST['ma'] as $v) {
					$a = unserialize(htmlspecialchars_decode($v, ENT_QUOTES));
					echo "<p>", sprintf($lang['strconfreindextable'], $misc->printVal($a['table'])), "</p>\n";
					echo "<input type=\"hidden\" name=\"table[]\" value=\"", htmlspecialchars($a['table'], ENT_QUOTES, 'UTF-8'), "\" />\n";
				}
			} else {
				$misc->printTrail($type);
				$misc->printTitle($lang['strreindex'], 'pg.reindex');

				echo "<div class=\"ppg-panel\">\n<form action=\"", htmlspecialchars($script, ENT_QUOTES, 'UTF-8'), "\" method=\"post\">\n";
				if ($type == 'table') {
					echo "<p>", sprintf($lang['strconfreindextable'], $misc->printVal($_REQUEST['object'])), "</p>\n";
					echo "<input type=\"hidden\" name=\"table\" value=\"", htmlspecialchars($_REQUEST['object'], ENT_QUOTES, 'UTF-8'), "\" />\n";
				} else {
					echo "<p>", sprintf($lang['strconfreindexdatabase'], $misc->printVal($_REQUEST['object'])), "</p>\n";
					echo "<input type=\"hidden\" name=\"table\" value=\"\" />\n";
				}
			}
			echo "<input type=\"hidden\" name=\"action\" value=\"reindex\" />\n";
			if ($data->hasForceReindex()) {
				echo "<p><label for=\"reindex_force\"><input type=\"checkbox\" id=\"reindex_force\" name=\"reindex_force\" /> {$lang['strforce']}</label></p>\n";
			}
			echo "<div class=\"ppg-actions\">", $misc->form;
			echo "<input type=\"submit\" name=\"reindex\" value=\"{$lang['strreindex']}\" />\n";
			echo "<input type=\"submit\" name=\"cancel\" value=\"{$lang['strcancel']}\" /></div>\n</form></div>\n";
		} else {
			if (($type == 'table') && is_array($_REQUEST['table'])) {
				$msg = '';
				foreach ($_REQUEST['table'] as $o) {
					$status = $data->reindex(strtoupper($type), $o, isset($_REQUEST['reindex_force']));
					if ($status == 0) {
						$msg .= sprintf('%s: %s<br />', htmlentities($o, ENT_QUOTES, 'UTF-8'), $lang['strreindexgood']);
					} else {
						doDefault($type, sprintf('%s%s: %s<br />', $msg, htmlentities($o, ENT_QUOTES, 'UTF-8'), $lang['strreindexbad']));
						return;
					}
				}
				$_reload_browser = true;
				doDefault($msg);
			} else {
				$status = $data->reindex(strtoupper($type), $_REQUEST['object'], isset($_REQUEST['reindex_force']));
				if ($status == 0) $_reload_browser = true;
				doAdmin($type, $status == 0 ? $lang['strreindexgood'] : $lang['strreindexbad']);
			}
		}
	}

	/**
	 * Show confirmation of analyze and perform analyze
	 */
	function doAnalyze($type, $confirm = false) {
		global $script, $data, $misc, $lang, $_reload_browser;

		if (($type == 'table') && empty($_REQUEST['table']) && empty($_REQUEST['ma'])) {
			doDefault($lang['strspecifytabletoanalyze']);
			return;
		}

		if ($confirm) {
			_adminStylesOnce();
			if (isset($_REQUEST['ma'])) {
				$misc->printTrail('schema');
				$misc->printTitle($lang['stranalyze'], 'pg.analyze');

				echo "<div class=\"ppg-panel\">\n<form action=\"", htmlspecialchars($script, ENT_QUOTES, 'UTF-8'), "\" method=\"post\">\n";
				foreach ($_REQUEST['ma'] as $v) {
					$a = unserialize(htmlspecialchars_decode($v, ENT_QUOTES));
					echo "<p>", sprintf($lang['strconfanalyzetable'], $misc->printVal($a['table'])), "</p>\n";
					echo "<input type=\"hidden\" name=\"table[]\" value=\"", htmlspecialchars($a['table'], ENT_QUOTES, 'UTF-8'), "\" />\n";
				}
			} else {
				$misc->printTrail($type);
				$misc->printTitle($lang['stranalyze'], 'pg.analyze');

				echo "<div class=\"ppg-panel\">\n<form action=\"", htmlspecialchars($script, ENT_QUOTES, 'UTF-8'), "\" method=\"post\">\n";
				if ($type == 'table') {
					echo "<p>", sprintf($lang['strconfanalyzetable'], $misc->printVal($_REQUEST['object'])), "</p>\n";
					echo "<input type=\"hidden\" name=\"table\" value=\"", htmlspecialchars($_REQUEST['object'], ENT_QUOTES, 'UTF-8'), "\" />\n";
				} else {
					echo "<p>", sprintf($lang['strconfanalyzedatabase'], $misc->printVal($_REQUEST['object'])), "</p>\n";
					echo "<input type=\"hidden\" name=\"table\" value=\"\" />\n";
				}
			}
			echo "<div class=\"ppg-actions\"><input type=\"hidden\" name=\"action\" value=\"analyze\" />\n", $misc->form;
			echo "<input type=\"submit\" name=\"analyze\" value=\"{$lang['stranalyze']}\" />\n";
			echo "<input type=\"submit\" name=\"cancel\" value=\"{$lang['strcancel']}\" /></div>\n</form></div>\n";
		} else {
			if (($type == 'table') && is_array($_REQUEST['table'])) {
				$msg = '';
				foreach ($_REQUEST['table'] as $o) {
					$status = $data->analyzeDB($o);
					if ($status == 0) {
						$msg .= sprintf('%s: %s<br />', htmlentities($o, ENT_QUOTES, 'UTF-8'), $lang['stranalyzegood']);
					} else {
						doDefault($type, sprintf('%s%s: %s<br />', $msg, htmlentities($o, ENT_QUOTES, 'UTF-8'), $lang['stranalyzebad']));
						return;
					}
				}
				$_reload_browser = true;
				doDefault($msg);
			} else {
				$status = $data->analyzeDB($_REQUEST['table']);
				if ($status == 0) $_reload_browser = true;
				doAdmin($type, $status == 0 ? $lang['stranalyzegood'] : $lang['stranalyzebad']);
			}
		}
	}

	/**
	 * Show confirmation of vacuum and perform actual vacuum
	 */
	function doVacuum($type, $confirm = false) {
		global $script, $data, $misc, $lang, $_reload_browser;

		if (($type == 'table') && empty($_REQUEST['table']) && empty($_REQUEST['ma'])) {
			doDefault($lang['strspecifytabletovacuum']);
			return;
		}

		if ($confirm) {
			_adminStylesOnce();
			if (isset($_REQUEST['ma'])) {
				$misc->printTrail('schema');
				$misc->printTitle($lang['strvacuum'], 'pg.vacuum');

				echo "<div class=\"ppg-panel\">\n<form action=\"", htmlspecialchars($script, ENT_QUOTES, 'UTF-8'), "\" method=\"post\">\n";
				foreach ($_REQUEST['ma'] as $v) {
					$a = unserialize(htmlspecialchars_decode($v, ENT_QUOTES));
					echo "<p>", sprintf($lang['strconfvacuumtable'], $misc->printVal($a['table'])), "</p>\n";
					echo "<input type=\"hidden\" name=\"table[]\" value=\"", htmlspecialchars($a['table'], ENT_QUOTES, 'UTF-8'), "\" />\n";
				}
			} else {
				$misc->printTrail($type);
				$misc->printTitle($lang['strvacuum'], 'pg.vacuum');

				echo "<div class=\"ppg-panel\">\n<form action=\"", htmlspecialchars($script, ENT_QUOTES, 'UTF-8'), "\" method=\"post\">\n";
				if ($type == 'table') {
					echo "<p>", sprintf($lang['strconfvacuumtable'], $misc->printVal($_REQUEST['object'])), "</p>\n";
					echo "<input type=\"hidden\" name=\"table\" value=\"", htmlspecialchars($_REQUEST['object'], ENT_QUOTES, 'UTF-8'), "\" />\n";
				} else {
					echo "<p>", sprintf($lang['strconfvacuumdatabase'], $misc->printVal($_REQUEST['object'])), "</p>\n";
					echo "<input type=\"hidden\" name=\"table\" value=\"\" />\n";
				}
			}
			echo "<input type=\"hidden\" name=\"action\" value=\"vacuum\" />\n", $misc->form;
			echo "<p><label for=\"vacuum_full\"><input type=\"checkbox\" id=\"vacuum_full\" name=\"vacuum_full\" /> {$lang['strfull']}</label><br />\n";
			echo "<label for=\"vacuum_analyze\"><input type=\"checkbox\" id=\"vacuum_analyze\" name=\"vacuum_analyze\" /> {$lang['stranalyze']}</label><br />\n";
			echo "<label for=\"vacuum_freeze\"><input type=\"checkbox\" id=\"vacuum_freeze\" name=\"vacuum_freeze\" /> {$lang['strfreeze']}</label></p>\n";
			echo "<div class=\"ppg-actions\"><input type=\"submit\" name=\"vacuum\" value=\"{$lang['strvacuum']}\" />\n";
			echo "<input type=\"submit\" name=\"cancel\" value=\"{$lang['strcancel']}\" /></div>\n</form></div>\n";
		} else {
			if (is_array($_REQUEST['table'])) {
				$msg = '';
				foreach ($_REQUEST['table'] as $t) {
					$status = $data->vacuumDB($t, isset($_REQUEST['vacuum_analyze']), isset($_REQUEST['vacuum_full']), isset($_REQUEST['vacuum_freeze']));
					if ($status == 0) {
						$msg .= sprintf('%s: %s<br />', htmlentities($t, ENT_QUOTES, 'UTF-8'), $lang['strvacuumgood']);
					} else {
						doDefault($type, sprintf('%s%s: %s<br />', $msg, htmlentities($t, ENT_QUOTES, 'UTF-8'), $lang['strvacuumbad']));
						return;
					}
				}
				$_reload_browser = true;
				doDefault($msg);
			} else {
				$status = $data->vacuumDB($_REQUEST['table'], isset($_REQUEST['vacuum_analyze']), isset($_REQUEST['vacuum_full']), isset($_REQUEST['vacuum_freeze']));
				if ($status == 0) $_reload_browser = true;
				doAdmin($type, $status == 0 ? $lang['strvacuumgood'] : $lang['strvacuumbad']);
			}
		}
	}

	/**
	 * Add or Edit autovacuum params and save them
	 */
	function doEditAutovacuum($type, $confirm, $msg = '') {
		global $script, $data, $misc, $lang;

		if (empty($_REQUEST['table'])) {
			doAdmin($type, '', $lang['strspecifyeditvacuumtable']);
			return;
		}

		$script = ($type == 'database') ? 'database.php' : 'tables.php';

		if ($confirm) {
			_adminStylesOnce();
			$misc->printTrail($type);
			$misc->printTitle(sprintf($lang['streditvacuumtable'], $misc->printVal($_REQUEST['table'])));
			$misc->printMsg(sprintf($msg, $misc->printVal($_REQUEST['table'])));

			$old_val  = $data->getTableAutovacuum($_REQUEST['table'])->fields;
			$defaults = $data->getAutovacuum();

			$disabled = (isset($old_val['autovacuum_enabled']) && $old_val['autovacuum_enabled'] == 'off') ? ' checked="checked"' : '';
			$enabled  = ($disabled === '') ? ' checked="checked"' : '';

			foreach (array(
				'autovacuum_vacuum_threshold',
				'autovacuum_vacuum_scale_factor',
				'autovacuum_analyze_threshold',
				'autovacuum_analyze_scale_factor',
				'autovacuum_vacuum_cost_delay',
				'autovacuum_vacuum_cost_limit'
			) as $k) {
				if (!isset($old_val[$k])) $old_val[$k] = '';
			}

			echo "<div class=\"ppg-panel\">\n<form action=\"", htmlspecialchars($script, ENT_QUOTES, 'UTF-8'), "\" method=\"post\">\n";
			echo $misc->form;
			echo "<input type=\"hidden\" name=\"action\" value=\"editautovac\" />\n";
			echo "<input type=\"hidden\" name=\"table\" value=\"", htmlspecialchars($_REQUEST['table'], ENT_QUOTES, 'UTF-8'), "\" />\n";
			echo "<div class=\"table-wrap\"><table class=\"admin-form-table\">\n";
			echo "\t<tr><td>&nbsp;</td><th class=\"data\">{$lang['strnewvalues']}</th><th class=\"data\">{$lang['strdefaultvalues']}</th></tr>\n";
			echo "\t<tr><th class=\"data left\">{$lang['strenable']}</th><td class=\"data1\"><label for=\"on\">on</label><input type=\"radio\" name=\"autovacuum_enabled\" id=\"on\" value=\"on\"{$enabled} /> <label for=\"off\">off</label><input type=\"radio\" name=\"autovacuum_enabled\" id=\"off\" value=\"off\"{$disabled} /></td><th class=\"data left\">", htmlspecialchars($defaults['autovacuum'], ENT_QUOTES, 'UTF-8'), "</th></tr>\n";

			$rows = array(
				array('autovacuum_vacuum_threshold', $lang['strvacuumbasethreshold']),
				array('autovacuum_vacuum_scale_factor', $lang['strvacuumscalefactor']),
				array('autovacuum_analyze_threshold', $lang['stranalybasethreshold']),
				array('autovacuum_analyze_scale_factor', $lang['stranalyzescalefactor']),
				array('autovacuum_vacuum_cost_delay', $lang['strvacuumcostdelay']),
				array('autovacuum_vacuum_cost_limit', $lang['strvacuumcostlimit']),
			);
			foreach ($rows as $r) {
				list($fieldKey, $label) = $r;
				echo "\t<tr><th class=\"data left\">{$label}</th><td class=\"data1\"><input type=\"text\" name=\"{$fieldKey}\" value=\"", htmlspecialchars($old_val[$fieldKey], ENT_QUOTES, 'UTF-8'), "\" /></td><th class=\"data left\">", htmlspecialchars($defaults[$fieldKey], ENT_QUOTES, 'UTF-8'), "</th></tr>\n";
			}
			echo "</table></div>\n";
			echo "<div class=\"ppg-actions\"><input type=\"submit\" name=\"save\" value=\"{$lang['strsave']}\" />\n<input type=\"submit\" name=\"cancel\" value=\"{$lang['strcancel']}\" /></div>\n</form></div>\n";
		} else {
			$status = $data->saveAutovacuum(
				$_REQUEST['table'],
				$_POST['autovacuum_enabled'],
				$_POST['autovacuum_vacuum_threshold'],
				$_POST['autovacuum_vacuum_scale_factor'],
				$_POST['autovacuum_analyze_threshold'],
				$_POST['autovacuum_analyze_scale_factor'],
				$_POST['autovacuum_vacuum_cost_delay'],
				$_POST['autovacuum_vacuum_cost_limit']
			);
			if ($status == 0) doAdmin($type, '', sprintf($lang['strsetvacuumtablesaved'], $_REQUEST['table']));
			else doEditAutovacuum($type, true, $lang['strsetvacuumtablefail']);
		}
	}

	/**
	 * confirm drop autovacuum params for a table and drop it
	 */
	function doDropAutovacuum($type, $confirm) {
		global $script, $data, $misc, $lang;

		if (empty($_REQUEST['table'])) {
			doAdmin($type, '', $lang['strspecifydelvacuumtable']);
			return;
		}

		if ($confirm) {
			_adminStylesOnce();
			$misc->printTrail($type);
			$misc->printTabs($type, 'admin');
			$script = ($type == 'database') ? 'database.php' : 'tables.php';

			echo "<div class=\"ppg-panel\">\n<p>", sprintf($lang['strdelvacuumtable'], $misc->printVal("\"{$_GET['schema']}\".\"{$_GET['table']}\"")), "</p>\n";
			echo "<div class=\"admin-inline-forms\">\n";
			echo "<form action=\"", htmlspecialchars($script, ENT_QUOTES, 'UTF-8'), "\" method=\"post\">\n<input type=\"hidden\" name=\"action\" value=\"delautovac\" />\n", $misc->form;
			echo "<input type=\"hidden\" name=\"table\" value=\"", htmlspecialchars($_REQUEST['table'], ENT_QUOTES, 'UTF-8'), "\" />\n";
			echo "<input type=\"hidden\" name=\"rel\" value=\"", htmlspecialchars(serialize(array($_REQUEST['schema'], $_REQUEST['table'])), ENT_QUOTES, 'UTF-8'), "\" />\n";
			echo "<input type=\"submit\" name=\"yes\" value=\"{$lang['stryes']}\" />\n</form>\n";

			echo "<form action=\"", htmlspecialchars($script, ENT_QUOTES, 'UTF-8'), "\" method=\"post\">\n<input type=\"hidden\" name=\"action\" value=\"admin\" />\n", $misc->form;
			echo "<input type=\"hidden\" name=\"table\" value=\"", htmlspecialchars($_REQUEST['table'], ENT_QUOTES, 'UTF-8'), "\" />\n";
			echo "<input type=\"submit\" name=\"no\" value=\"{$lang['strno']}\" />\n</form>\n</div></div>\n";
		} else {
			$status = $data->dropAutovacuum($_POST['table']);
			if ($status == 0) doAdmin($type, '', sprintf($lang['strvacuumtablereset'], $misc->printVal($_POST['table'])));
			else doAdmin($type, '', sprintf($lang['strdelvacuumtablefail'], $misc->printVal($_POST['table'])));
		}
	}

	/**
	 * database/table administration and tuning tasks
	 */
	function doAdmin($type, $msg = '') {
		global $script, $data, $misc, $lang;

		_adminStylesOnce();
		$misc->printTrail($type);
		$misc->printTabs($type, 'admin');
		$misc->printMsg($msg);

		echo "<div class=\"ppg-panel\">\n<p>";
		if ($type == 'database') printf($lang['stradminondatabase'], $misc->printVal($_REQUEST['object']));
		else printf($lang['stradminontable'], $misc->printVal($_REQUEST['object']));
		echo "</p>\n<div class=\"table-wrap\"><table class=\"admin-grid-table\">\n<tr>\n";
		echo "<th class=\"data\">"; $misc->printHelp($lang['strvacuum'], 'pg.admin.vacuum'); echo "</th>\n";
		echo "<th class=\"data\">"; $misc->printHelp($lang['stranalyze'], 'pg.admin.analyze'); echo "</th>\n";
		if ($data->hasRecluster()) {
			echo "<th class=\"data\">"; $misc->printHelp($lang['strclusterindex'], 'pg.index.cluster'); echo "</th>\n";
		}
		echo "<th class=\"data\">"; $misc->printHelp($lang['strreindex'], 'pg.index.reindex'); echo "</th>\n</tr>\n<tr class=\"row1\">\n";

		$ops = array(
			array('confirm_vacuum', $lang['strvacuum'], false),
			array('confirm_analyze', $lang['stranalyze'], false),
		);
		foreach ($ops as $op) {
			echo "<td style=\"text-align: center; vertical-align: bottom\">\n<form action=\"", htmlspecialchars($script, ENT_QUOTES, 'UTF-8'), "\" method=\"post\">\n<p><input type=\"hidden\" name=\"action\" value=\"{$op[0]}\" />\n", $misc->form;
			if ($type == 'table') {
				echo "<input type=\"hidden\" name=\"table\" value=\"", htmlspecialchars($_REQUEST['object'], ENT_QUOTES, 'UTF-8'), "\" />\n<input type=\"hidden\" name=\"subject\" value=\"table\" />\n";
			}
			echo "<input type=\"submit\" value=\"{$op[1]}\" /></p>\n</form>\n</td>\n";
		}

		if ($data->hasRecluster()) {
			$disabled = '';
			echo "<td style=\"text-align: center; vertical-align: bottom\">\n<form action=\"", htmlspecialchars($script, ENT_QUOTES, 'UTF-8'), "\" method=\"post\">\n", $misc->form;
			if ($type == 'table') {
				echo "<input type=\"hidden\" name=\"table\" value=\"", htmlspecialchars($_REQUEST['object'], ENT_QUOTES, 'UTF-8'), "\" />\n<input type=\"hidden\" name=\"subject\" value=\"table\" />\n";
				if (!$data->alreadyClustered($_REQUEST['object'])) {
					$disabled = ' disabled="disabled"';
					echo "{$lang['strnoclusteravailable']}<br />";
				}
			}
			echo "<p><input type=\"hidden\" name=\"action\" value=\"confirm_cluster\" />\n<input type=\"submit\" value=\"{$lang['strclusterindex']}\"{$disabled} /></p>\n</form>\n</td>\n";
		}

		echo "<td style=\"text-align: center; vertical-align: bottom\">\n<form action=\"", htmlspecialchars($script, ENT_QUOTES, 'UTF-8'), "\" method=\"post\">\n<p><input type=\"hidden\" name=\"action\" value=\"confirm_reindex\" />\n", $misc->form;
		if ($type == 'table') {
			echo "<input type=\"hidden\" name=\"table\" value=\"", htmlspecialchars($_REQUEST['object'], ENT_QUOTES, 'UTF-8'), "\" />\n<input type=\"hidden\" name=\"subject\" value=\"table\" />\n";
		}
		echo "<input type=\"submit\" value=\"{$lang['strreindex']}\" /></p>\n</form>\n</td>\n</tr>\n</table></div></div>\n";

		if ($data->hasAutovacuum()) {
			$defaults = $data->getAutovacuum();
			$autovac  = ($type == 'table') ? $data->getTableAutovacuum($_REQUEST['table']) : $data->getTableAutovacuum();

			echo "<div class=\"ppg-panel\">\n<h2>{$lang['strvacuumpertable']}</h2>\n";
			echo '<p>' . (($defaults['autovacuum'] == 'on') ? $lang['strturnedon'] : $lang['strturnedoff']) . "</p>\n";
			echo "<p class=\"message\">{$lang['strnotdefaultinred']}</p>\n";

			function enlight($f, $p) {
				$val = isset($f[$p[0]]) ? $f[$p[0]] : $p[1];
				$safe = htmlspecialchars($val, ENT_QUOTES, 'UTF-8');
				if (isset($f[$p[0]]) && ($f[$p[0]] != $p[1])) {
					return "<span style=\"color:#dc2626;font-weight:bold\">{$safe}</span>";
				}
				return $safe;
			}

			$columns = array(
				'namespace' => array('title' => $lang['strschema'], 'field' => field('nspname'), 'url' => "redirect.php?subject=schema&amp;{$misc->href}&amp;", 'vars' => array('schema' => 'nspname')),
				'relname' => array('title' => $lang['strtable'], 'field' => field('relname'), 'url' => "redirect.php?subject=table&amp;{$misc->href}&amp;", 'vars' => array('table' => 'relname', 'schema' => 'nspname')),
				'autovacuum_enabled' => array('title' => $lang['strenabled'], 'field' => callback('enlight', array('autovacuum_enabled', $defaults['autovacuum'])), 'type' => 'verbatim'),
				'autovacuum_vacuum_threshold' => array('title' => $lang['strvacuumbasethreshold'], 'field' => callback('enlight', array('autovacuum_vacuum_threshold', $defaults['autovacuum_vacuum_threshold'])), 'type' => 'verbatim'),
				'autovacuum_vacuum_scale_factor' => array('title' => $lang['strvacuumscalefactor'], 'field' => callback('enlight', array('autovacuum_vacuum_scale_factor', $defaults['autovacuum_vacuum_scale_factor'])), 'type' => 'verbatim'),
				'autovacuum_analyze_threshold' => array('title' => $lang['stranalybasethreshold'], 'field' => callback('enlight', array('autovacuum_analyze_threshold', $defaults['autovacuum_analyze_threshold'])), 'type' => 'verbatim'),
				'autovacuum_analyze_scale_factor' => array('title' => $lang['stranalyzescalefactor'], 'field' => callback('enlight', array('autovacuum_analyze_scale_factor', $defaults['autovacuum_analyze_scale_factor'])), 'type' => 'verbatim'),
				'autovacuum_vacuum_cost_delay' => array('title' => $lang['strvacuumcostdelay'], 'field' => concat(callback('enlight', array('autovacuum_vacuum_cost_delay', $defaults['autovacuum_vacuum_cost_delay'])), 'ms'), 'type' => 'verbatim'),
				'autovacuum_vacuum_cost_limit' => array('title' => $lang['strvacuumcostlimit'], 'field' => callback('enlight', array('autovacuum_vacuum_cost_limit', $defaults['autovacuum_vacuum_cost_limit'])), 'type' => 'verbatim'),
				'actions' => array('title' => $lang['stractions']),
			);

			$actions = array(
				'edit' => array('content' => $lang['stredit'], 'attr' => array('href' => array('url' => $script, 'urlvars' => array('subject' => $type, 'action' => 'confeditautovac', 'schema' => field('nspname'), 'table' => field('relname'))))),
				'delete' => array('content' => $lang['strdelete'], 'attr' => array('href' => array('url' => $script, 'urlvars' => array('subject' => $type, 'action' => 'confdelautovac', 'schema' => field('nspname'), 'table' => field('relname'))))),
			);

			if ($type == 'table') {
				unset($actions['edit']['vars']['schema'], $actions['delete']['vars']['schema'], $columns['namespace'], $columns['relname']);
			}

			$misc->printTable($autovac, $columns, $actions, 'admin-admin', $lang['strnovacuumconf']);

			if (($type == 'table') && ($autovac->recordCount() == 0)) {
				echo "<div class=\"ppg-actions\"><a href=\"tables.php?action=confeditautovac&amp;{$misc->href}&amp;table=", htmlspecialchars($_REQUEST['table'], ENT_QUOTES, 'UTF-8'), "\">{$lang['straddvacuumtable']}</a></div>\n";
			}
			echo "</div>\n";
		}
	}

	function adminActions($action, $type) {
		global $script;

		if ($type == 'database') {
			$_REQUEST['object'] = $_REQUEST['database'];
			$script = 'database.php';
		} else {
			$_REQUEST['object'] = isset($_REQUEST['table']) ? $_REQUEST['table'] : '';
			$script = 'tables.php';
		}

		switch ($action) {
			case 'confirm_cluster': doCluster($type, true); break;
			case 'confirm_reindex': doReindex($type, true); break;
			case 'confirm_analyze': doAnalyze($type, true); break;
			case 'confirm_vacuum': doVacuum($type, true); break;
			case 'cluster':
				if (isset($_POST['cluster'])) doCluster($type);
				elseif (($type == 'table') && is_array($_REQUEST['object'])) doDefault();
				else doAdmin($type);
				break;
			case 'reindex':
				if (isset($_POST['reindex'])) doReindex($type);
				elseif (($type == 'table') && is_array($_REQUEST['object'])) doDefault();
				else doAdmin($type);
				break;
			case 'analyze':
				if (isset($_POST['analyze'])) doAnalyze($type);
				elseif (($type == 'table') && is_array($_REQUEST['object'])) doDefault();
				else doAdmin($type);
				break;
			case 'vacuum':
				if (isset($_POST['vacuum'])) doVacuum($type);
				elseif (($type == 'table') && is_array($_REQUEST['object'])) doDefault();
				else doAdmin($type);
				break;
			case 'admin': doAdmin($type); break;
			case 'confeditautovac': doEditAutovacuum($type, true); break;
			case 'confdelautovac': doDropAutovacuum($type, true); break;
			case 'confaddautovac': doAddAutovacuum(true); break;
			case 'editautovac':
				if (isset($_POST['save'])) doEditAutovacuum($type, false);
				else doAdmin($type);
				break;
			case 'delautovac': doDropAutovacuum($type, false); break;
			default: return false;
		}
		return true;
	}
?>
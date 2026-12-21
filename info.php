<?php

	/**
	 * List extra information on a table
	 *
	 * $Id: info.php,v 1.14 2007/05/28 17:30:32 ioguix Exp $
	 */

	// Include application functions
	include_once('./libraries/lib.inc.php');

	$action = (isset($_REQUEST['action'])) ? $_REQUEST['action'] : '';

	function _infoHeadExtra() {
		return '
		<style type="text/css">
			.ppg-panel { background: var(--bg-surface, #fff); border: 1px solid var(--border-subtle, #e2e8f0); border-radius: var(--radius-md, 10px); padding: 12px 14px; margin-bottom: 12px; box-shadow: var(--shadow-sm, 0 1px 2px rgba(15,23,42,.06)); }
			.info-section-title { margin: 14px 0 6px; }
		</style>';
	}

	/**
	 * List all the information on the table
	 */
	function doDefault($msg = '') {
		global $data, $misc, $lang;

		$misc->printTrail('table');
		$misc->printTabs('table', 'info');
		$misc->printMsg($msg);

		$shownull = array('null' => true);

		$referrers      = $data->getReferrers($_REQUEST['table']);
		$parents        = $data->getTableParents($_REQUEST['table']);
		$children       = $data->getTableChildren($_REQUEST['table']);
		$tablestatstups = $data->getStatsTableTuples($_REQUEST['table']);
		$tablestatsio   = $data->getStatsTableIO($_REQUEST['table']);
		$indexstatstups = $data->getStatsIndexTuples($_REQUEST['table']);
		$indexstatsio   = $data->getStatsIndexIO($_REQUEST['table']);

		$noRef = ($referrers === -99 || ($referrers !== -99 && $referrers->recordCount() == 0));
		if ($noRef
			&& $parents->recordCount() == 0
			&& $children->recordCount() == 0
			&& $tablestatstups->recordCount() == 0
			&& $tablestatsio->recordCount() == 0
			&& $indexstatstups->recordCount() == 0
			&& $indexstatsio->recordCount() == 0) {
			$misc->printMsg($lang['strnoinfo']);
			return;
		}

		// Referring foreign tables
		if ($referrers !== -99 && $referrers->recordCount() > 0) {
			echo "<div class=\"ppg-panel\">\n<h3 class=\"info-section-title\">{$lang['strreferringtables']}</h3>\n";
			$columns = array(
				'schema'     => array('title' => $lang['strschema'], 'field' => field('nspname')),
				'table'      => array('title' => $lang['strtable'], 'field' => field('relname')),
				'name'       => array('title' => $lang['strname'], 'field' => field('conname')),
				'definition' => array('title' => $lang['strdefinition'], 'field' => field('consrc')),
				'actions'    => array('title' => $lang['stractions']),
			);
			$actions = array(
				'properties' => array(
					'content' => $lang['strproperties'],
					'attr' => array('href' => array('url' => 'constraints.php', 'urlvars' => array('schema' => field('nspname'), 'table' => field('relname')))),
				),
			);
			$misc->printTable($referrers, $columns, $actions, 'info-referrers', $lang['strnodata']);
			echo "</div>\n";
		}

		// Parent tables
		if ($parents->recordCount() > 0) {
			echo "<div class=\"ppg-panel\">\n<h3 class=\"info-section-title\">{$lang['strparenttables']}</h3>\n";
			$columns = array(
				'schema'  => array('title' => $lang['strschema'], 'field' => field('nspname')),
				'table'   => array('title' => $lang['strtable'], 'field' => field('relname')),
				'actions' => array('title' => $lang['stractions']),
			);
			$actions = array(
				'properties' => array(
					'content' => $lang['strproperties'],
					'attr' => array('href' => array('url' => 'tblproperties.php', 'urlvars' => array('schema' => field('nspname'), 'table' => field('relname')))),
				),
			);
			$misc->printTable($parents, $columns, $actions, 'info-parents', $lang['strnodata']);
			echo "</div>\n";
		}

		// Child tables
		if ($children->recordCount() > 0) {
			echo "<div class=\"ppg-panel\">\n<h3 class=\"info-section-title\">{$lang['strchildtables']}</h3>\n";
			$columns = array(
				'schema'  => array('title' => $lang['strschema'], 'field' => field('nspname')),
				'table'   => array('title' => $lang['strtable'], 'field' => field('relname')),
				'actions' => array('title' => $lang['stractions']),
			);
			$actions = array(
				'properties' => array(
					'content' => $lang['strproperties'],
					'attr' => array('href' => array('url' => 'tblproperties.php', 'urlvars' => array('schema' => field('nspname'), 'table' => field('relname')))),
				),
			);
			$misc->printTable($children, $columns, $actions, 'info-children', $lang['strnodata']);
			echo "</div>\n";
		}

		// Row performance
		if ($tablestatstups->recordCount() > 0) {
			echo "<div class=\"ppg-panel\">\n<h3 class=\"info-section-title\">{$lang['strrowperf']}</h3>\n<div class=\"table-wrap\"><table>\n";
			echo "\t<tr><th class=\"data\" colspan=\"2\">{$lang['strsequential']}</th><th class=\"data\" colspan=\"2\">{$lang['strindex']}</th><th class=\"data\" colspan=\"3\">{$lang['strrows2']}</th></tr>\n";
			echo "\t<tr><th class=\"data\">{$lang['strscan']}</th><th class=\"data\">{$lang['strread']}</th><th class=\"data\">{$lang['strscan']}</th><th class=\"data\">{$lang['strfetch']}</th><th class=\"data\">{$lang['strinsert']}</th><th class=\"data\">{$lang['strupdate']}</th><th class=\"data\">{$lang['strdelete']}</th></tr>\n";
			$i = 0;
			while (!$tablestatstups->EOF) {
				$id = (($i % 2) == 0 ? '1' : '2');
				echo "\t<tr class=\"data{$id}\">\n";
				foreach (array('seq_scan', 'seq_tup_read', 'idx_scan', 'idx_tup_fetch', 'n_tup_ins', 'n_tup_upd', 'n_tup_del') as $col) {
					echo "\t\t<td>", $misc->printVal($tablestatstups->fields[$col], 'int4', $shownull), "</td>\n";
				}
				echo "\t</tr>\n";
				$tablestatstups->moveNext();
				$i++;
			}
			echo "</table></div></div>\n";
		}

		// I/O performance
		if ($tablestatsio->recordCount() > 0) {
			echo "<div class=\"ppg-panel\">\n<h3 class=\"info-section-title\">{$lang['strioperf']}</h3>\n<div class=\"table-wrap\"><table>\n";
			echo "\t<tr><th class=\"data\" colspan=\"3\">{$lang['strheap']}</th><th class=\"data\" colspan=\"3\">{$lang['strindex']}</th><th class=\"data\" colspan=\"3\">{$lang['strtoast']}</th><th class=\"data\" colspan=\"3\">{$lang['strtoastindex']}</th></tr>\n";
			echo "\t<tr><th class=\"data\">{$lang['strdisk']}</th><th class=\"data\">{$lang['strcache']}</th><th class=\"data\">{$lang['strpercent']}</th><th class=\"data\">{$lang['strdisk']}</th><th class=\"data\">{$lang['strcache']}</th><th class=\"data\">{$lang['strpercent']}</th><th class=\"data\">{$lang['strdisk']}</th><th class=\"data\">{$lang['strcache']}</th><th class=\"data\">{$lang['strpercent']}</th><th class=\"data\">{$lang['strdisk']}</th><th class=\"data\">{$lang['strcache']}</th><th class=\"data\">{$lang['strpercent']}</th></tr>\n";
			$i = 0;
			while (!$tablestatsio->EOF) {
				$id = (($i % 2) == 0 ? '1' : '2');
				echo "\t<tr class=\"data{$id}\">\n";
				foreach (array('heap', 'idx', 'toast', 'tidx') as $prefix) {
					$read  = $tablestatsio->fields[$prefix . '_blks_read'];
					$hit   = $tablestatsio->fields[$prefix . '_blks_hit'];
					$total = $hit + $read;
					$pct   = ($total > 0) ? round(($hit / $total) * 100) : 0;
					echo "\t\t<td>", $misc->printVal($read, 'int4', $shownull), "</td>\n";
					echo "\t\t<td>", $misc->printVal($hit, 'int4', $shownull), "</td>\n";
					echo "\t\t<td>({$pct}{$lang['strpercent']})</td>\n";
				}
				echo "\t</tr>\n";
				$tablestatsio->moveNext();
				$i++;
			}
			echo "</table></div></div>\n";
		}

		// Index row performance
		if ($indexstatstups->recordCount() > 0) {
			echo "<div class=\"ppg-panel\">\n<h3 class=\"info-section-title\">{$lang['stridxrowperf']}</h3>\n<div class=\"table-wrap\"><table>\n";
			echo "\t<tr><th class=\"data\">{$lang['strindex']}</th><th class=\"data\">{$lang['strscan']}</th><th class=\"data\">{$lang['strread']}</th><th class=\"data\">{$lang['strfetch']}</th></tr>\n";
			$i = 0;
			while (!$indexstatstups->EOF) {
				$id = (($i % 2) == 0 ? '1' : '2');
				echo "\t<tr class=\"data{$id}\">\n";
				echo "\t\t<td>", $misc->printVal($indexstatstups->fields['indexrelname']), "</td>\n";
				echo "\t\t<td>", $misc->printVal($indexstatstups->fields['idx_scan'], 'int4', $shownull), "</td>\n";
				echo "\t\t<td>", $misc->printVal($indexstatstups->fields['idx_tup_read'], 'int4', $shownull), "</td>\n";
				echo "\t\t<td>", $misc->printVal($indexstatstups->fields['idx_tup_fetch'], 'int4', $shownull), "</td>\n";
				echo "\t</tr>\n";
				$indexstatstups->moveNext();
				$i++;
			}
			echo "</table></div></div>\n";
		}

		// Index I/O performance
		if ($indexstatsio->recordCount() > 0) {
			echo "<div class=\"ppg-panel\">\n<h3 class=\"info-section-title\">{$lang['stridxioperf']}</h3>\n<div class=\"table-wrap\"><table>\n";
			echo "\t<tr><th class=\"data\">{$lang['strindex']}</th><th class=\"data\">{$lang['strdisk']}</th><th class=\"data\">{$lang['strcache']}</th><th class=\"data\">{$lang['strpercent']}</th></tr>\n";
			$i = 0;
			while (!$indexstatsio->EOF) {
				$id = (($i % 2) == 0 ? '1' : '2');
				$read  = $indexstatsio->fields['idx_blks_read'];
				$hit   = $indexstatsio->fields['idx_blks_hit'];
				$total = $hit + $read;
				$pct   = ($total > 0) ? round(($hit / $total) * 100) : 0;
				echo "\t<tr class=\"data{$id}\">\n";
				echo "\t\t<td>", $misc->printVal($indexstatsio->fields['indexrelname']), "</td>\n";
				echo "\t\t<td>", $misc->printVal($read, 'int4', $shownull), "</td>\n";
				echo "\t\t<td>", $misc->printVal($hit, 'int4', $shownull), "</td>\n";
				echo "\t\t<td>({$pct}{$lang['strpercent']})</td>\n";
				echo "\t</tr>\n";
				$indexstatsio->moveNext();
				$i++;
			}
			echo "</table></div></div>\n";
		}
	}

	$misc->printHeader($lang['strtables'] . ' - ' . $_REQUEST['table'] . ' - ' . $lang['strinfo'], _infoHeadExtra());
	$misc->printBody();

	switch ($action) {
		default:
			doDefault();
			break;
	}

	$misc->printFooter();
?>
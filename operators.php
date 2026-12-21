<?php

	/**
	 * Manage operators in a database
	 *
	 * $Id: operators.php,v 1.29 2007/08/31 18:30:11 ioguix Exp $
	 */

	// Include application functions
	include_once('./libraries/lib.inc.php');

	$action = (isset($_REQUEST['action'])) ? $_REQUEST['action'] : '';
	if (!isset($msg)) $msg = '';

	function _operatorsHeadExtra() {
		return '
		<style type="text/css">
			.ppg-panel { background: var(--bg-surface, #fff); border: 1px solid var(--border-subtle, #e2e8f0); border-radius: var(--radius-md, 10px); padding: 12px 14px; margin-bottom: 12px; box-shadow: var(--shadow-sm, 0 1px 2px rgba(15,23,42,.06)); }
			.ppg-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-top: 10px; }
			.op-props-table { width: 100%; max-width: 680px; }
		</style>';
	}

	/**
	 * Show read only properties for an operator
	 */
	function doProperties($msg = '') {
		global $data, $misc, $lang;

		$misc->printTrail('operator');
		$misc->printTitle($lang['strproperties'], 'pg.operator');
		$misc->printMsg($msg);

		$oprdata = $data->getOperator($_REQUEST['operator_oid']);
		$oprdata->fields['oprcanhash'] = $data->phpBool($oprdata->fields['oprcanhash']);

		if ($oprdata->recordCount() > 0) {
			echo "<div class=\"ppg-panel\"><div class=\"table-wrap\">\n<table class=\"op-props-table\">\n";
			echo "<tr><th class=\"data left\" style=\"width: 180px\">{$lang['strname']}</th><td class=\"data1\">", $misc->printVal($oprdata->fields['oprname']), "</td></tr>\n";
			echo "<tr><th class=\"data left\">{$lang['strleftarg']}</th><td class=\"data1\">", $misc->printVal($oprdata->fields['oprleftname']), "</td></tr>\n";
			echo "<tr><th class=\"data left\">{$lang['strrightarg']}</th><td class=\"data1\">", $misc->printVal($oprdata->fields['oprrightname']), "</td></tr>\n";
			echo "<tr><th class=\"data left\">{$lang['strcommutator']}</th><td class=\"data1\">", $misc->printVal($oprdata->fields['oprcom']), "</td></tr>\n";
			echo "<tr><th class=\"data left\">{$lang['strnegator']}</th><td class=\"data1\">", $misc->printVal($oprdata->fields['oprnegate']), "</td></tr>\n";
			echo "<tr><th class=\"data left\">{$lang['strjoin']}</th><td class=\"data1\">", $misc->printVal($oprdata->fields['oprjoin']), "</td></tr>\n";
			echo "<tr><th class=\"data left\">{$lang['strhashes']}</th><td class=\"data1\">", ($oprdata->fields['oprcanhash'] ? $lang['stryes'] : $lang['strno']), "</td></tr>\n";

			if (isset($oprdata->fields['oprlsortop'])) {
				echo "<tr><th class=\"data left\">{$lang['strmerges']}</th><td class=\"data1\">", ($oprdata->fields['oprlsortop'] !== '0' && $oprdata->fields['oprrsortop'] !== '0') ? $lang['stryes'] : $lang['strno'], "</td></tr>\n";
				echo "<tr><th class=\"data left\">{$lang['strrestrict']}</th><td class=\"data1\">", $misc->printVal($oprdata->fields['oprrest']), "</td></tr>\n";
				echo "<tr><th class=\"data left\">{$lang['strleftsort']}</th><td class=\"data1\">", $misc->printVal($oprdata->fields['oprlsortop']), "</td></tr>\n";
				echo "<tr><th class=\"data left\">{$lang['strrightsort']}</th><td class=\"data1\">", $misc->printVal($oprdata->fields['oprrsortop']), "</td></tr>\n";
				echo "<tr><th class=\"data left\">{$lang['strlessthan']}</th><td class=\"data1\">", $misc->printVal($oprdata->fields['oprltcmpop']), "</td></tr>\n";
				echo "<tr><th class=\"data left\">{$lang['strgreaterthan']}</th><td class=\"data1\">", $misc->printVal($oprdata->fields['oprgtcmpop']), "</td></tr>\n";
			} else {
				echo "<tr><th class=\"data left\">{$lang['strmerges']}</th><td class=\"data1\">", ($data->phpBool($oprdata->fields['oprcanmerge']) ? $lang['stryes'] : $lang['strno']), "</td></tr>\n";
			}
			echo "</table></div></div>\n";

			$misc->printNavLinks(array(
				'showall' => array(
					'attr' => array('href' => array('url' => 'operators.php', 'urlvars' => array('server' => $_REQUEST['server'], 'database' => $_REQUEST['database'], 'schema' => $_REQUEST['schema']))),
					'content' => $lang['strshowalloperators']
				)
			), 'operators-properties', get_defined_vars());
		} else {
			doDefault($lang['strinvalidparam']);
		}
	}

	/**
	 * Show confirmation of drop and perform actual drop
	 */
	function doDrop($confirm) {
		global $data, $misc, $lang;

		if ($confirm) {
			$misc->printTrail('operator');
			$misc->printTitle($lang['strdrop'], 'pg.operator.drop');

			echo "<div class=\"ppg-panel\">\n<p>", sprintf($lang['strconfdropoperator'], $misc->printVal($_REQUEST['operator'])), "</p>\n";

			echo "<form action=\"operators.php\" method=\"post\">\n";
			echo "<p><input type=\"checkbox\" id=\"cascade\" name=\"cascade\" /> <label for=\"cascade\">{$lang['strcascade']}</label></p>\n";
			echo "<div class=\"ppg-actions\"><input type=\"hidden\" name=\"action\" value=\"drop\" />\n";
			echo "<input type=\"hidden\" name=\"operator\" value=\"", htmlspecialchars($_REQUEST['operator'], ENT_QUOTES, 'UTF-8'), "\" />\n";
			echo "<input type=\"hidden\" name=\"operator_oid\" value=\"", htmlspecialchars($_REQUEST['operator_oid'], ENT_QUOTES, 'UTF-8'), "\" />\n", $misc->form;
			echo "<input type=\"submit\" name=\"drop\" value=\"{$lang['strdrop']}\" />\n<input type=\"submit\" name=\"cancel\" value=\"{$lang['strcancel']}\" /></div>\n</form></div>\n";
		} else {
			$status = $data->dropOperator($_POST['operator_oid'], isset($_POST['cascade']));
			doDefault($status == 0 ? $lang['stroperatordropped'] : $lang['stroperatordroppedbad']);
		}
	}

	/**
	 * Show default list of operators in the database
	 */
	function doDefault($msg = '') {
		global $data, $misc, $lang;

		$misc->printTrail('schema');
		$misc->printTabs('schema', 'operators');
		$misc->printMsg($msg);

		$operators = $data->getOperators();

		$columns = array(
			'operator' => array('title' => $lang['stroperator'], 'field' => field('oprname'), 'url' => "operators.php?action=properties&amp;{$misc->href}&amp;", 'vars' => array('operator' => 'oprname', 'operator_oid' => 'oid')),
			'leftarg' => array('title' => $lang['strleftarg'], 'field' => field('oprleftname')),
			'rightarg' => array('title' => $lang['strrightarg'], 'field' => field('oprrightname')),
			'returns' => array('title' => $lang['strreturns'], 'field' => field('resultname')),
			'actions' => array('title' => $lang['stractions']),
			'comment' => array('title' => $lang['strcomment'], 'field' => field('oprcomment')),
		);

		$actions = array(
			'drop' => array(
				'content' => $lang['strdrop'],
				'attr' => array(
					'href' => array(
						'url' => 'operators.php',
						'urlvars' => array('action' => 'confirm_drop', 'operator' => field('oprname'), 'operator_oid' => field('oid'))
					)
				)
			)
		);

		$misc->printTable($operators, $columns, $actions, 'operators-operators', $lang['strnooperators']);
	}

	/**
	 * Generate XML for the browser tree.
	 */
	function doTree() {
		global $misc, $data;
		$operators = $data->getOperators();
		$proto = concat(field('oprleftname'), ' ', field('oprname'), ' ', field('oprrightname'));
		$reqvars = $misc->getRequestVars('operator');
		$attrs = array(
			'text' => $proto,
			'icon' => 'Operator',
			'toolTip' => field('oprcomment'),
			'action' => url('operators.php', $reqvars, array('action' => 'properties', 'operator' => $proto, 'operator_oid' => field('oid')))
		);
		$misc->printTree($operators, $attrs, 'operators');
		exit;
	}

	if ($action == 'tree') doTree();

	$misc->printHeader($lang['stroperators'], _operatorsHeadExtra());
	$misc->printBody();

	switch ($action) {
		case 'save_create': if (isset($_POST['cancel'])) doDefault(); else doSaveCreate(); break;
		case 'create': doCreate(); break;
		case 'drop': if (isset($_POST['cancel'])) doDefault(); else doDrop(false); break;
		case 'confirm_drop': doDrop(true); break;
		case 'properties': doProperties(); break;
		default: doDefault(); break;
	}

	$misc->printFooter();
?>
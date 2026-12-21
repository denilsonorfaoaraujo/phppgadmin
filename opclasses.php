<?php

	/**
	 * Manage opclasses in a database
	 *
	 * $Id: opclasses.php,v 1.10 2007/08/31 18:30:11 ioguix Exp $
	 */

	// Include application functions
	include_once('./libraries/lib.inc.php');

	$action = (isset($_REQUEST['action'])) ? $_REQUEST['action'] : '';
	if (!isset($msg)) $msg = '';

	/**
	 * Show default list of opclasses in the database
	 */
	function doDefault($msg = '') {
		global $data, $misc, $lang;

		$misc->printTrail('schema');
		$misc->printTabs('schema', 'opclasses');
		$misc->printMsg($msg);

		$opclasses = $data->getOpClasses();

		$columns = array(
			'accessmethod' => array('title' => $lang['straccessmethod'], 'field' => field('amname')),
			'opclass' => array('title' => $lang['strname'], 'field' => field('opcname')),
			'type' => array('title' => $lang['strtype'], 'field' => field('opcintype')),
			'default' => array('title' => $lang['strdefault'], 'field' => field('opcdefault'), 'type' => 'yesno'),
			'comment' => array('title' => $lang['strcomment'], 'field' => field('opccomment')),
		);

		$actions = array();
		$misc->printTable($opclasses, $columns, $actions, 'opclasses-opclasses', $lang['strnoopclasses']);
	}

	/**
	 * Generate XML for the browser tree.
	 */
	function doTree() {
		global $misc, $data;
		$opclasses = $data->getOpClasses();
		$proto = concat(field('opcname'), '/', field('amname'));
		$attrs = array('text' => $proto, 'icon' => 'OperatorClass', 'toolTip' => field('opccomment'));
		$misc->printTree($opclasses, $attrs, 'opclasses');
		exit;
	}

	if ($action == 'tree') doTree();

	$misc->printHeader($lang['stropclasses'], '
		<style type="text/css">
			.ppg-panel { background: var(--bg-surface, #fff); border: 1px solid var(--border-subtle, #e2e8f0); border-radius: var(--radius-md, 10px); padding: 12px 14px; margin-bottom: 12px; box-shadow: var(--shadow-sm, 0 1px 2px rgba(15,23,42,.06)); }
		</style>');
	$misc->printBody();

	switch ($action) {
		default:
			doDefault();
			break;
	}

	$misc->printFooter();
?>
<?php

	/**
	 * Manage fulltext configurations, dictionaries and mappings
	 *
	 * $Id: fulltext.php,v 1.6 2008/03/17 21:35:48 ioguix Exp $
	 */

	// Include application functions
	include_once('./libraries/lib.inc.php');

	$action = (isset($_REQUEST['action'])) ? $_REQUEST['action'] : '';
	if (!isset($msg)) $msg = '';

	function _fulltextHeadExtra() {
		return '
		<style type="text/css">
			.ppg-panel { background: var(--bg-surface, #fff); border: 1px solid var(--border-subtle, #e2e8f0); border-radius: var(--radius-md, 10px); padding: 12px 14px; margin-bottom: 12px; box-shadow: var(--shadow-sm, 0 1px 2px rgba(15,23,42,.06)); }
			.ppg-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-top: 10px; }
			.fts-form-table { width: 100%; max-width: 720px; }
		</style>';
	}

	function doDefault($msg = '') {
		global $data, $misc, $lang;

		$misc->printTrail('schema');
		$misc->printTabs('schema', 'fulltext');
		$misc->printTabs('fulltext', 'ftsconfigs');
		$misc->printMsg($msg);

		$cfgs = $data->getFtsConfigurations(false);

		$columns = array(
			'configuration' => array('title' => $lang['strftsconfig'], 'field' => field('name'), 'url' => "fulltext.php?action=viewconfig&amp;{$misc->href}&amp;", 'vars' => array('ftscfg' => 'name')),
			'schema' => array('title' => $lang['strschema'], 'field' => field('schema')),
			'actions' => array('title' => $lang['stractions']),
			'comment' => array('title' => $lang['strcomment'], 'field' => field('comment')),
		);

		$actions = array(
			'drop' => array('content' => $lang['strdrop'], 'attr' => array('href' => array('url' => 'fulltext.php', 'urlvars' => array('action' => 'dropconfig', 'ftscfg' => field('name'))))),
			'alter' => array('content' => $lang['stralter'], 'attr' => array('href' => array('url' => 'fulltext.php', 'urlvars' => array('action' => 'alterconfig', 'ftscfg' => field('name'))))),
		);

		$misc->printTable($cfgs, $columns, $actions, 'fulltext-fulltext', $lang['strftsnoconfigs']);

		$navlinks = array(
			'createconf' => array('attr' => array('href' => array('url' => 'fulltext.php', 'urlvars' => array('action' => 'createconfig', 'server' => $_REQUEST['server'], 'database' => $_REQUEST['database'], 'schema' => $_REQUEST['schema']))), 'content' => $lang['strftscreateconfig'])
		);
		$misc->printNavLinks($navlinks, 'fulltext-fulltext', get_defined_vars());
	}

	function doDropConfig($confirm) {
		global $data, $misc, $lang, $_reload_browser;

		if ($confirm) {
			$misc->printTrail('ftscfg'); $misc->printTitle($lang['strdrop'], 'pg.ftscfg.drop');
			echo "<div class=\"ppg-panel\">\n<p>", sprintf($lang['strconfdropftsconfig'], $misc->printVal($_REQUEST['ftscfg'])), "</p>\n";
			echo "<form action=\"fulltext.php\" method=\"post\">\n<p><input type=\"checkbox\" id=\"cascade\" name=\"cascade\" /> <label for=\"cascade\">{$lang['strcascade']}</label></p>\n";
			echo "<div class=\"ppg-actions\"><input type=\"hidden\" name=\"action\" value=\"dropconfig\" /><input type=\"hidden\" name=\"database\" value=\"", htmlspecialchars($_REQUEST['database'], ENT_QUOTES, 'UTF-8'), "\" /><input type=\"hidden\" name=\"ftscfg\" value=\"", htmlspecialchars($_REQUEST['ftscfg'], ENT_QUOTES, 'UTF-8'), "\" />\n", $misc->form;
			echo "<input type=\"submit\" name=\"drop\" value=\"{$lang['strdrop']}\" />\n<input type=\"submit\" name=\"cancel\" value=\"{$lang['strcancel']}\" /></div>\n</form></div>\n";
		} else {
			$status = $data->dropFtsConfiguration($_POST['ftscfg'], isset($_POST['cascade']));
			if ($status == 0) { $_reload_browser = true; doDefault($lang['strftsconfigdropped']); }
			else doDefault($lang['strftsconfigdroppedbad']);
		}
	}

	function doDropDict($confirm) {
		global $data, $misc, $lang, $_reload_browser;

		if ($confirm) {
			$misc->printTrail('ftscfg'); $misc->printTitle($lang['strdrop'], 'pg.ftsdict.drop');
			echo "<div class=\"ppg-panel\">\n<p>", sprintf($lang['strconfdropftsdict'], $misc->printVal($_REQUEST['ftsdict'])), "</p>\n";
			echo "<form action=\"fulltext.php\" method=\"post\">\n<p><input type=\"checkbox\" id=\"cascade\" name=\"cascade\" /> <label for=\"cascade\">{$lang['strcascade']}</label></p>\n";
			echo "<div class=\"ppg-actions\"><input type=\"hidden\" name=\"action\" value=\"dropdict\" /><input type=\"hidden\" name=\"database\" value=\"", htmlspecialchars($_REQUEST['database'], ENT_QUOTES, 'UTF-8'), "\" /><input type=\"hidden\" name=\"ftsdict\" value=\"", htmlspecialchars($_REQUEST['ftsdict'], ENT_QUOTES, 'UTF-8'), "\" /><input type=\"hidden\" name=\"prev_action\" value=\"viewdicts\" />\n", $misc->form;
			echo "<input type=\"submit\" name=\"drop\" value=\"{$lang['strdrop']}\" />\n<input type=\"submit\" name=\"cancel\" value=\"{$lang['strcancel']}\" /></div>\n</form></div>\n";
		} else {
			$status = $data->dropFtsDictionary($_POST['ftsdict'], isset($_POST['cascade']));
			if ($status == 0) { $_reload_browser = true; doViewDicts($lang['strftsdictdropped']); }
			else doViewDicts($lang['strftsdictdroppedbad']);
		}
	}

	function doCreateConfig($msg = '') {
		global $data, $misc, $lang;
		include_once('./classes/Gui.php');

		foreach (array('formName', 'formParser', 'formTemplate', 'formComment') as $k) {
			if (!isset($_POST[$k])) $_POST[$k] = '';
		}

		$ftscfgs = $data->getFtsConfigurations();
		$ftsparsers = $data->getFtsParsers();

		$misc->printTrail('schema'); $misc->printTitle($lang['strftscreateconfig'], 'pg.ftscfg.create'); $misc->printMsg($msg);

		echo "<div class=\"ppg-panel\">\n<form action=\"fulltext.php\" method=\"post\">\n<div class=\"table-wrap\">\n<table class=\"fts-form-table\">\n";
		echo "\t<tr><th class=\"data left required\">{$lang['strname']}</th><td class=\"data1\"><input name=\"formName\" size=\"32\" maxlength=\"{$data->_maxNameLen}\" value=\"", htmlspecialchars($_POST['formName'], ENT_QUOTES, 'UTF-8'), "\" /></td></tr>\n";

		$tpls = array(); $tplsel = '';
		while (!$ftscfgs->EOF) {
			$data->fieldClean($ftscfgs->fields['schema']); $data->fieldClean($ftscfgs->fields['name']);
			$tplname = $ftscfgs->fields['schema'] . '.' . $ftscfgs->fields['name'];
			$tpls[$tplname] = serialize(array('name' => $ftscfgs->fields['name'], 'schema' => $ftscfgs->fields['schema']));
			if ($_POST['formTemplate'] == $tpls[$tplname]) $tplsel = htmlspecialchars($tpls[$tplname], ENT_QUOTES, 'UTF-8');
			$ftscfgs->moveNext();
		}
		echo "\t<tr><th class=\"data left\">{$lang['strftstemplate']}</th><td class=\"data1\">", GUI::printCombo($tpls, 'formTemplate', true, $tplsel, false), "</td></tr>\n";

		$ftsparsers_ = array(); $ftsparsel = '';
		while (!$ftsparsers->EOF) {
			$data->fieldClean($ftsparsers->fields['schema']); $data->fieldClean($ftsparsers->fields['name']);
			$parsername = $ftsparsers->fields['schema'] . '.' . $ftsparsers->fields['name'];
			$ftsparsers_[$parsername] = serialize(array('parser' => $ftsparsers->fields['name'], 'schema' => $ftsparsers->fields['schema']));
			if ($_POST['formParser'] == $ftsparsers_[$parsername]) $ftsparsel = htmlspecialchars($ftsparsers_[$parsername], ENT_QUOTES, 'UTF-8');
			$ftsparsers->moveNext();
		}
		echo "\t<tr><th class=\"data left\">{$lang['strftsparser']}</th><td class=\"data1\">", GUI::printCombo($ftsparsers_, 'formParser', true, $ftsparsel, false), "</td></tr>\n";
		echo "\t<tr><th class=\"data left\">{$lang['strcomment']}</th><td class=\"data1\"><textarea name=\"formComment\" rows=\"3\" cols=\"32\">", htmlspecialchars($_POST['formComment'], ENT_QUOTES, 'UTF-8'), "</textarea></td></tr>\n";
		echo "</table></div>\n";
		echo "<div class=\"ppg-actions\"><input type=\"hidden\" name=\"action\" value=\"createconfig\" /><input type=\"hidden\" name=\"database\" value=\"", htmlspecialchars($_REQUEST['database'], ENT_QUOTES, 'UTF-8'), "\" />\n", $misc->form;
		echo "<input type=\"submit\" name=\"create\" value=\"{$lang['strcreate']}\" />\n<input type=\"submit\" name=\"cancel\" value=\"{$lang['strcancel']}\" /></div>\n</form></div>\n";
	}

	function doSaveCreateConfig() {
		global $data, $lang, $_reload_browser;
		$err = '';
		if ($_POST['formName'] == '') $err .= "{$lang['strftsconfigneedsname']}<br />";
		if (($_POST['formParser'] != '') && ($_POST['formTemplate'] != '')) $err .= "{$lang['strftscantparsercopy']}<br />";
		if ($err != '') return doCreateConfig($err);

		$formParser = $_POST['formParser'] != '' ? unserialize($_POST['formParser']) : '';
		$formTemplate = $_POST['formTemplate'] != '' ? unserialize($_POST['formTemplate']) : '';
		$status = $data->createFtsConfiguration($_POST['formName'], $formParser, $formTemplate, $_POST['formComment']);
		if ($status == 0) { $_reload_browser = true; doDefault($lang['strftsconfigcreated']); }
		else doCreateConfig($lang['strftsconfigcreatedbad']);
	}

	function doAlterConfig($msg = '') {
		global $data, $misc, $lang;
		$misc->printTrail('ftscfg'); $misc->printTitle($lang['stralter'], 'pg.ftscfg.alter'); $misc->printMsg($msg);
		$ftscfg = $data->getFtsConfigurationByName($_REQUEST['ftscfg']);

		if ($ftscfg->recordCount() > 0) {
			if (!isset($_POST['formComment'])) $_POST['formComment'] = $ftscfg->fields['comment'];
			if (!isset($_POST['ftscfg'])) $_POST['ftscfg'] = $_REQUEST['ftscfg'];
			if (!isset($_POST['formName'])) $_POST['formName'] = $_REQUEST['ftscfg'];

			echo "<div class=\"ppg-panel\">\n<form action=\"fulltext.php\" method=\"post\">\n<div class=\"table-wrap\">\n<table class=\"fts-form-table\">\n";
			echo "\t<tr><th class=\"data left required\">{$lang['strname']}</th><td class=\"data1\"><input name=\"formName\" size=\"32\" maxlength=\"{$data->_maxNameLen}\" value=\"", htmlspecialchars($_POST['formName'], ENT_QUOTES, 'UTF-8'), "\" /></td></tr>\n";
			echo "\t<tr><th class=\"data left\">{$lang['strcomment']}</th><td class=\"data1\"><textarea cols=\"32\" rows=\"3\" name=\"formComment\">", htmlspecialchars($_POST['formComment'], ENT_QUOTES, 'UTF-8'), "</textarea></td></tr>\n";
			echo "</table></div>\n";
			echo "<div class=\"ppg-actions\"><input type=\"hidden\" name=\"action\" value=\"alterconfig\" /><input type=\"hidden\" name=\"ftscfg\" value=\"", htmlspecialchars($_POST['ftscfg'], ENT_QUOTES, 'UTF-8'), "\" />\n", $misc->form;
			echo "<input type=\"submit\" name=\"alter\" value=\"{$lang['stralter']}\" />\n<input type=\"submit\" name=\"cancel\" value=\"{$lang['strcancel']}\" /></div>\n</form></div>\n";
		} else {
			echo "<p>{$lang['strnodata']}</p>\n";
		}
	}

	function doSaveAlterConfig() {
		global $data, $lang;
		$status = $data->updateFtsConfiguration($_POST['ftscfg'], $_POST['formComment'], $_POST['formName']);
		doDefault($status == 0 ? $lang['strftsconfigaltered'] : $lang['strftsconfigalteredbad']);
	}

	function doViewParsers($msg = '') {
		global $data, $misc, $lang;
		$misc->printTrail('schema'); $misc->printTabs('schema', 'fulltext'); $misc->printTabs('fulltext', 'ftsparsers'); $misc->printMsg($msg);
		$parsers = $data->getFtsParsers(false);
		$columns = array(
			'schema' => array('title' => $lang['strschema'], 'field' => field('schema')),
			'name' => array('title' => $lang['strname'], 'field' => field('name')),
			'comment' => array('title' => $lang['strcomment'], 'field' => field('comment')),
		);
		$actions = array();
		$misc->printTable($parsers, $columns, $actions, 'fulltext-viewparsers', $lang['strftsnoparsers']);
	}

	function doViewDicts($msg = '') {
		global $data, $misc, $lang;
		$misc->printTrail('schema'); $misc->printTabs('schema', 'fulltext'); $misc->printTabs('fulltext', 'ftsdicts'); $misc->printMsg($msg);
		$dicts = $data->getFtsDictionaries(false);

		$columns = array(
			'schema' => array('title' => $lang['strschema'], 'field' => field('schema')),
			'name' => array('title' => $lang['strname'], 'field' => field('name')),
			'actions' => array('title' => $lang['stractions']),
			'comment' => array('title' => $lang['strcomment'], 'field' => field('comment')),
		);

		$actions = array(
			'drop' => array('content' => $lang['strdrop'], 'attr' => array('href' => array('url' => 'fulltext.php', 'urlvars' => array('action' => 'dropdict', 'ftsdict' => field('name'))))),
			'alter' => array('content' => $lang['stralter'], 'attr' => array('href' => array('url' => 'fulltext.php', 'urlvars' => array('action' => 'alterdict', 'ftsdict' => field('name'))))),
		);

		$misc->printTable($dicts, $columns, $actions, 'fulltext-viewdicts', $lang['strftsnodicts']);

		$navlinks = array(
			'createdict' => array('attr' => array('href' => array('url' => 'fulltext.php', 'urlvars' => array('action' => 'createdict', 'server' => $_REQUEST['server'], 'database' => $_REQUEST['database'], 'schema' => $_REQUEST['schema']))), 'content' => $lang['strftscreatedict'])
		);
		$misc->printNavLinks($navlinks, 'fulltext-viewdicts', get_defined_vars());
	}

	function doViewConfig($ftscfg, $msg = '') {
		global $data, $misc, $lang;
		$misc->printTrail('ftscfg'); $misc->printTabs('schema', 'fulltext'); $misc->printTabs('fulltext', 'ftsconfigs'); $misc->printMsg($msg);
		echo "<h3>{$lang['strftsconfigmap']}</h3>\n";
		$map = $data->getFtsConfigurationMap($ftscfg);

		$columns = array(
			'name' => array('title' => $lang['strftsmapping'], 'field' => field('name')),
			'dictionaries' => array('title' => $lang['strftsdicts'], 'field' => field('dictionaries')),
			'actions' => array('title' => $lang['stractions']),
			'comment' => array('title' => $lang['strcomment'], 'field' => field('description')),
		);

		$actions = array(
			'drop' => array('multiaction' => 'dropmapping', 'content' => $lang['strdrop'], 'attr' => array('href' => array('url' => 'fulltext.php', 'urlvars' => array('action' => 'dropmapping', 'mapping' => field('name'), 'ftscfg' => field('cfgname'))))),
			'alter' => array('content' => $lang['stralter'], 'attr' => array('href' => array('url' => 'fulltext.php', 'urlvars' => array('action' => 'altermapping', 'mapping' => field('name'), 'ftscfg' => field('cfgname'))))),
			'multiactions' => array('keycols' => array('mapping' => 'name'), 'url' => 'fulltext.php', 'default' => null, 'vars' => array('ftscfg' => $ftscfg)),
		);

		$misc->printTable($map, $columns, $actions, 'fulltext-viewconfig', $lang['strftsemptymap']);

		$navlinks = array(
			'addmapping' => array('attr' => array('href' => array('url' => 'fulltext.php', 'urlvars' => array('action' => 'addmapping', 'server' => $_REQUEST['server'], 'database' => $_REQUEST['database'], 'schema' => $_REQUEST['schema'], 'ftscfg' => $ftscfg))), 'content' => $lang['strftsaddmapping'])
		);
		$misc->printNavLinks($navlinks, 'fulltext-viewconfig', get_defined_vars());
	}

	function doCreateDict($msg = '') {
		global $data, $misc, $lang;
		include_once('./classes/Gui.php');

		foreach (array('formName', 'formTemplate', 'formLexize', 'formInit', 'formOption', 'formComment') as $k) {
			if (!isset($_POST[$k])) $_POST[$k] = '';
		}
		if (!isset($_POST['formIsTemplate'])) $_POST['formIsTemplate'] = false;

		$ftstpls = $data->getFtsDictionaryTemplates();
		$misc->printTrail('schema'); $misc->printTitle($lang['strftscreatedict'], 'pg.ftsdict.create'); $misc->printMsg($msg);

		echo "<div class=\"ppg-panel\">\n<form action=\"fulltext.php\" method=\"post\">\n<div class=\"table-wrap\">\n<table class=\"fts-form-table\">\n";
		echo "\t<tr><th class=\"data left required\">{$lang['strname']}</th><td class=\"data1\"><input name=\"formName\" size=\"32\" maxlength=\"{$data->_maxNameLen}\" value=\"", htmlspecialchars($_POST['formName'], ENT_QUOTES, 'UTF-8'), "\" />&nbsp;<label for=\"formIsTemplate\"><input type=\"checkbox\" name=\"formIsTemplate\" id=\"formIsTemplate\"", $_POST['formIsTemplate'] ? ' checked="checked"' : '', " /> {$lang['strftscreatedicttemplate']}</label></td></tr>\n";

		$tpls = array(); $tplsel = '';
		while (!$ftstpls->EOF) {
			$data->fieldClean($ftstpls->fields['schema']); $data->fieldClean($ftstpls->fields['name']);
			$tplname = $ftstpls->fields['schema'] . '.' . $ftstpls->fields['name'];
			$tpls[$tplname] = serialize(array('name' => $ftstpls->fields['name'], 'schema' => $ftstpls->fields['schema']));
			if ($_POST['formTemplate'] == $tpls[$tplname]) $tplsel = htmlspecialchars($tpls[$tplname], ENT_QUOTES, 'UTF-8');
			$ftstpls->moveNext();
		}
		echo "\t<tr><th class=\"data left\">{$lang['strftstemplate']}</th><td class=\"data1\">", GUI::printCombo($tpls, 'formTemplate', true, $tplsel, false), "</td></tr>\n";
		echo "\t<tr><th class=\"data left\">{$lang['strftslexize']}</th><td class=\"data1\"><input name=\"formLexize\" size=\"32\" maxlength=\"1000\" value=\"", htmlspecialchars($_POST['formLexize'], ENT_QUOTES, 'UTF-8'), "\"", isset($_POST['formIsTemplate']) ? '' : ' disabled="disabled"', " /></td></tr>\n";
		echo "\t<tr><th class=\"data left\">{$lang['strftsinit']}</th><td class=\"data1\"><input name=\"formInit\" size=\"32\" maxlength=\"1000\" value=\"", htmlspecialchars($_POST['formInit'], ENT_QUOTES, 'UTF-8'), "\"", @$_POST['formIsTemplate'] ? '' : ' disabled="disabled"', " /></td></tr>\n";
		echo "\t<tr><th class=\"data left\">{$lang['strftsoptionsvalues']}</th><td class=\"data1\"><input name=\"formOption\" size=\"32\" maxlength=\"1000\" value=\"", htmlspecialchars($_POST['formOption'], ENT_QUOTES, 'UTF-8'), "\" /></td></tr>\n";
		echo "\t<tr><th class=\"data left\">{$lang['strcomment']}</th><td class=\"data1\"><textarea name=\"formComment\" rows=\"3\" cols=\"32\">", htmlspecialchars($_POST['formComment'], ENT_QUOTES, 'UTF-8'), "</textarea></td></tr>\n";
		echo "</table></div>\n";
		echo "<div class=\"ppg-actions\"><input type=\"hidden\" name=\"action\" value=\"createdict\" /><input type=\"hidden\" name=\"database\" value=\"", htmlspecialchars($_REQUEST['database'], ENT_QUOTES, 'UTF-8'), "\" />\n", $misc->form;
		echo "<input type=\"submit\" name=\"create\" value=\"{$lang['strcreate']}\" />\n<input type=\"submit\" name=\"cancel\" value=\"{$lang['strcancel']}\" /></div>\n</form></div>\n";
		echo "<script type=\"text/javascript\">function templateOpts(){ var isTpl = document.getElementsByName('formIsTemplate')[0].checked; document.getElementsByName('formTemplate')[0].disabled = isTpl; document.getElementsByName('formOption')[0].disabled = isTpl; document.getElementsByName('formLexize')[0].disabled = !isTpl; document.getElementsByName('formInit')[0].disabled = !isTpl; } document.getElementsByName('formIsTemplate')[0].onchange = templateOpts; templateOpts();</script>\n";
	}

	function doSaveCreateDict() {
		global $data, $lang, $_reload_browser;
		if ($_POST['formName'] == '') { doCreateDict($lang['strftsdictneedsname']); return; }
		$formTemplate = isset($_POST['formTemplate']) ? unserialize($_POST['formTemplate']) : '';
		$status = $data->createFtsDictionary($_POST['formName'], isset($_POST['formIsTemplate']), $formTemplate,
			isset($_POST['formLexize']) ? $_POST['formLexize'] : '', isset($_POST['formInit']) ? $_POST['formInit'] : '',
			isset($_POST['formOption']) ? $_POST['formOption'] : '', $_POST['formComment']);
		if ($status == 0) { $_reload_browser = true; doViewDicts($lang['strftsdictcreated']); }
		else doCreateDict($lang['strftsdictcreatedbad']);
	}

	function doAlterDict($msg = '') {
		global $data, $misc, $lang;
		$misc->printTrail('ftscfg'); $misc->printTitle($lang['stralter'], 'pg.ftsdict.alter'); $misc->printMsg($msg);
		$ftsdict = $data->getFtsDictionaryByName($_REQUEST['ftsdict']);

		if ($ftsdict->recordCount() > 0) {
			if (!isset($_POST['formComment'])) $_POST['formComment'] = $ftsdict->fields['comment'];
			if (!isset($_POST['ftsdict'])) $_POST['ftsdict'] = $_REQUEST['ftsdict'];
			if (!isset($_POST['formName'])) $_POST['formName'] = $_REQUEST['ftsdict'];

			echo "<div class=\"ppg-panel\">\n<form action=\"fulltext.php\" method=\"post\">\n<div class=\"table-wrap\">\n<table class=\"fts-form-table\">\n";
			echo "\t<tr><th class=\"data left required\">{$lang['strname']}</th><td class=\"data1\"><input name=\"formName\" size=\"32\" maxlength=\"{$data->_maxNameLen}\" value=\"", htmlspecialchars($_POST['formName'], ENT_QUOTES, 'UTF-8'), "\" /></td></tr>\n";
			echo "\t<tr><th class=\"data left\">{$lang['strcomment']}</th><td class=\"data1\"><textarea cols=\"32\" rows=\"3\" name=\"formComment\">", htmlspecialchars($_POST['formComment'], ENT_QUOTES, 'UTF-8'), "</textarea></td></tr>\n";
			echo "</table></div>\n";
			echo "<div class=\"ppg-actions\"><input type=\"hidden\" name=\"action\" value=\"alterdict\" /><input type=\"hidden\" name=\"ftsdict\" value=\"", htmlspecialchars($_POST['ftsdict'], ENT_QUOTES, 'UTF-8'), "\" /><input type=\"hidden\" name=\"prev_action\" value=\"viewdicts\" />\n", $misc->form;
			echo "<input type=\"submit\" name=\"alter\" value=\"{$lang['stralter']}\" />\n<input type=\"submit\" name=\"cancel\" value=\"{$lang['strcancel']}\" /></div>\n</form></div>\n";
		} else {
			echo "<p>{$lang['strnodata']}</p>\n";
		}
	}

	function doSaveAlterDict() {
		global $data, $lang;
		$status = $data->updateFtsDictionary($_POST['ftsdict'], $_POST['formComment'], $_POST['formName']);
		doViewDicts($status == 0 ? $lang['strftsdictaltered'] : $lang['strftsdictalteredbad']);
	}

	function doDropMapping($confirm) {
		global $data, $misc, $lang;
		if (empty($_REQUEST['mapping']) && empty($_REQUEST['ma'])) { doDefault($lang['strftsspecifymappingtodrop']); return; }
		if (empty($_REQUEST['ftscfg'])) { doDefault($lang['strftsspecifyconfigtoalter']); return; }

		if ($confirm) {
			$misc->printTrail('ftscfg'); $misc->printTitle($lang['strdrop'], 'pg.ftscfg.alter');
			echo "<div class=\"ppg-panel\">\n<form action=\"fulltext.php\" method=\"post\">\n";
			if (isset($_REQUEST['ma'])) {
				foreach ($_REQUEST['ma'] as $v) {
					$a = unserialize(htmlspecialchars_decode($v, ENT_QUOTES));
					echo "<p>", sprintf($lang['strconfdropftsmapping'], $misc->printVal($a['mapping']), $misc->printVal($_REQUEST['ftscfg'])), "</p>\n";
					printf('<input type="hidden" name="mapping[]" value="%s" />', htmlspecialchars($a['mapping'], ENT_QUOTES, 'UTF-8'));
				}
			} else {
				echo "<p>", sprintf($lang['strconfdropftsmapping'], $misc->printVal($_REQUEST['mapping']), $misc->printVal($_REQUEST['ftscfg'])), "</p>\n";
				echo "<input type=\"hidden\" name=\"mapping\" value=\"", htmlspecialchars($_REQUEST['mapping'], ENT_QUOTES, 'UTF-8'), "\" />\n";
			}
			echo "<div class=\"ppg-actions\"><input type=\"hidden\" name=\"ftscfg\" value=\"", htmlspecialchars($_REQUEST['ftscfg'], ENT_QUOTES, 'UTF-8'), "\" /><input type=\"hidden\" name=\"action\" value=\"dropmapping\" /><input type=\"hidden\" name=\"prev_action\" value=\"viewconfig\" />\n", $misc->form;
			echo "<input type=\"submit\" name=\"drop\" value=\"{$lang['strdrop']}\" />\n<input type=\"submit\" name=\"cancel\" value=\"{$lang['strcancel']}\" /></div>\n</form></div>\n";
		} else {
			$mappingArray = is_array($_REQUEST['mapping']) ? $_REQUEST['mapping'] : array($_REQUEST['mapping']);
			$status = $data->changeFtsMapping($_REQUEST['ftscfg'], $mappingArray, 'drop');
			doViewConfig($_REQUEST['ftscfg'], $status == 0 ? $lang['strftsmappingdropped'] : $lang['strftsmappingdroppedbad']);
		}
	}

	function doAlterMapping($msg = '') {
		global $data, $misc, $lang;
		$misc->printTrail('ftscfg'); $misc->printTitle($lang['stralter'], 'pg.ftscfg.alter'); $misc->printMsg($msg);
		$ftsdicts = $data->getFtsDictionaries();

		if ($ftsdicts->recordCount() > 0) {
			if (!isset($_POST['formMapping'])) $_POST['formMapping'] = @$_REQUEST['mapping'];
			if (!isset($_POST['formDictionary'])) $_POST['formDictionary'] = '';
			if (!isset($_POST['ftscfg'])) $_POST['ftscfg'] = $_REQUEST['ftscfg'];

			echo "<div class=\"ppg-panel\">\n<form action=\"fulltext.php\" method=\"post\">\n<div class=\"table-wrap\">\n<table class=\"fts-form-table\">\n";
			echo "\t<tr><th class=\"data left required\">{$lang['strftsmapping']}</th><td class=\"data1\">";
			if (isset($_REQUEST['ma'])) {
				$ma_mappings = array(); $ma_mappings_names = array();
				foreach ($_REQUEST['ma'] as $v) {
					$a = unserialize(htmlspecialchars_decode($v, ENT_QUOTES));
					printf('<input type="hidden" name="formMapping[]" value="%s" />', htmlspecialchars($a['mapping'], ENT_QUOTES, 'UTF-8'));
					$ma_mappings[] = $data->getFtsMappingByName($_POST['ftscfg'], $a['mapping']);
					$ma_mappings_names[] = htmlspecialchars($a['mapping'], ENT_QUOTES, 'UTF-8');
				}
				echo implode(", ", $ma_mappings_names);
			} else {
				$mapping = $data->getFtsMappingByName($_POST['ftscfg'], $_POST['formMapping']);
				echo htmlspecialchars($mapping->fields['name'], ENT_QUOTES, 'UTF-8');
				echo "<input type=\"hidden\" name=\"formMapping\" value=\"", htmlspecialchars($_POST['formMapping'], ENT_QUOTES, 'UTF-8'), "\" />\n";
			}
			echo "</td></tr>\n";

			echo "\t<tr><th class=\"data left required\">{$lang['strftsdict']}</th><td class=\"data1\"><select name=\"formDictionary\">\n";
			while (!$ftsdicts->EOF) {
				$ftsdict = htmlspecialchars($ftsdicts->fields['name'], ENT_QUOTES, 'UTF-8');
				echo "\t\t\t\t<option value=\"{$ftsdict}\"", ($ftsdict == $_POST['formDictionary'] || $ftsdict == @$mapping->fields['dictionaries'] || $ftsdict == @$ma_mappings[0]->fields['dictionaries']) ? ' selected="selected"' : '', ">{$ftsdict}</option>\n";
				$ftsdicts->moveNext();
			}
			echo "</select></td></tr>\n</table></div>\n";
			echo "<div class=\"ppg-actions\"><input type=\"hidden\" name=\"action\" value=\"altermapping\" /><input type=\"hidden\" name=\"ftscfg\" value=\"", htmlspecialchars($_POST['ftscfg'], ENT_QUOTES, 'UTF-8'), "\" /><input type=\"hidden\" name=\"prev_action\" value=\"viewconfig\" />\n", $misc->form;
			echo "<input type=\"submit\" name=\"alter\" value=\"{$lang['stralter']}\" />\n<input type=\"submit\" name=\"cancel\" value=\"{$lang['strcancel']}\" /></div>\n</form></div>\n";
		} else {
			echo "<p>{$lang['strftsnodictionaries']}</p>\n";
		}
	}

	function doSaveAlterMapping() {
		global $data, $lang;
		$mappingArray = is_array($_POST['formMapping']) ? $_POST['formMapping'] : array($_POST['formMapping']);
		$status = $data->changeFtsMapping($_POST['ftscfg'], $mappingArray, 'alter', $_POST['formDictionary']);
		doViewConfig($_POST['ftscfg'], $status == 0 ? $lang['strftsmappingaltered'] : $lang['strftsmappingalteredbad']);
	}

	function doAddMapping($msg = '') {
		global $data, $misc, $lang;
		$misc->printTrail('ftscfg'); $misc->printTitle($lang['stralter'], 'pg.ftscfg.alter'); $misc->printMsg($msg);
		$ftsdicts = $data->getFtsDictionaries();

		if ($ftsdicts->recordCount() > 0) {
			if (!isset($_POST['formMapping'])) $_POST['formMapping'] = '';
			if (!isset($_POST['formDictionary'])) $_POST['formDictionary'] = '';
			if (!isset($_POST['ftscfg'])) $_POST['ftscfg'] = $_REQUEST['ftscfg'];
			$mappings = $data->getFtsMappings($_POST['ftscfg']);

			echo "<div class=\"ppg-panel\">\n<form action=\"fulltext.php\" method=\"post\">\n<div class=\"table-wrap\">\n<table class=\"fts-form-table\">\n";
			echo "\t<tr><th class=\"data left required\">{$lang['strftsmapping']}</th><td class=\"data1\"><select name=\"formMapping\">\n";
			while (!$mappings->EOF) {
				$mapping = htmlspecialchars($mappings->fields['name'], ENT_QUOTES, 'UTF-8');
				$mapping_desc = htmlspecialchars($mappings->fields['description'], ENT_QUOTES, 'UTF-8');
				echo "\t\t\t\t<option value=\"{$mapping}\"", $mapping == $_POST['formMapping'] ? ' selected="selected"' : '', ">{$mapping}", $mapping_desc ? " - {$mapping_desc}" : "", "</option>\n";
				$mappings->moveNext();
			}
			echo "</select></td></tr>\n";

			echo "\t<tr><th class=\"data left required\">{$lang['strftsdict']}</th><td class=\"data1\"><select name=\"formDictionary\">\n";
			while (!$ftsdicts->EOF) {
				$ftsdict = htmlspecialchars($ftsdicts->fields['name'], ENT_QUOTES, 'UTF-8');
				echo "\t\t\t\t<option value=\"{$ftsdict}\"", $ftsdict == $_POST['formDictionary'] ? ' selected="selected"' : '', ">{$ftsdict}</option>\n";
				$ftsdicts->moveNext();
			}
			echo "</select></td></tr>\n</table></div>\n";
			echo "<div class=\"ppg-actions\"><input type=\"hidden\" name=\"action\" value=\"addmapping\" /><input type=\"hidden\" name=\"ftscfg\" value=\"", htmlspecialchars($_POST['ftscfg'], ENT_QUOTES, 'UTF-8'), "\" /><input type=\"hidden\" name=\"prev_action\" value=\"viewconfig\" />\n", $misc->form;
			echo "<input type=\"submit\" name=\"add\" value=\"{$lang['stradd']}\" />\n<input type=\"submit\" name=\"cancel\" value=\"{$lang['strcancel']}\" /></div>\n</form></div>\n";
		} else {
			echo "<p>{$lang['strftsnodictionaries']}</p>\n";
		}
	}

	function doSaveAddMapping() {
		global $data, $lang;
		$mappingArray = is_array($_POST['formMapping']) ? $_POST['formMapping'] : array($_POST['formMapping']);
		$status = $data->changeFtsMapping($_POST['ftscfg'], $mappingArray, 'add', $_POST['formDictionary']);
		doViewConfig($_POST['ftscfg'], $status == 0 ? $lang['strftsmappingadded'] : $lang['strftsmappingaddedbad']);
	}

	function doTree() {
		global $misc;
		$tabs = $misc->getNavTabs('fulltext');
		$items = $misc->adjustTabsForTree($tabs);
		$reqvars = $misc->getRequestVars('ftscfg');
		$attrs = array(
			'text' => field('title'),
			'icon' => field('icon'),
			'action' => url('fulltext.php', $reqvars, field('urlvars')),
			'branch' => url('fulltext.php', $reqvars, array('action' => 'subtree', 'what' => field('icon'))),
		);
		$misc->printTree($items, $attrs, 'fts');
		exit;
	}

	function doSubTree($what) {
		global $misc, $data;
		switch ($what) {
			case 'FtsCfg': $items = $data->getFtsConfigurations(false); $urlvars = array('action' => 'viewconfig', 'ftscfg' => field('name')); break;
			case 'FtsDict': $items = $data->getFtsDictionaries(false); $urlvars = array('action' => 'viewdicts'); break;
			case 'FtsParser': $items = $data->getFtsParsers(false); $urlvars = array('action' => 'viewparsers'); break;
			default: exit;
		}
		$reqvars = $misc->getRequestVars('ftscfg');
		$attrs = array(
			'text' => field('name'),
			'icon' => $what,
			'toolTip' => field('comment'),
			'action' => url('fulltext.php', $reqvars, $urlvars),
			'branch' => ifempty(field('branch'), '', url('fulltext.php', $reqvars, array('action' => 'subtree', 'ftscfg' => field('name')))),
		);
		$misc->printTree($items, $attrs, strtolower($what));
		exit;
	}

	if ($action == 'tree') doTree();
	if ($action == 'subtree') doSubTree($_REQUEST['what']);

	$misc->printHeader($lang['strschemas'], _fulltextHeadExtra());
	$misc->printBody();

	if (isset($_POST['cancel'])) {
		$action = isset($_POST['prev_action']) ? $_POST['prev_action'] : '';
	}

	switch ($action) {
		case 'createconfig': if (isset($_POST['create'])) doSaveCreateConfig(); else doCreateConfig(); break;
		case 'alterconfig': if (isset($_POST['alter'])) doSaveAlterConfig(); else doAlterConfig(); break;
		case 'dropconfig': if (isset($_POST['drop'])) doDropConfig(false); else doDropConfig(true); break;
		case 'viewconfig': doViewConfig($_REQUEST['ftscfg']); break;
		case 'viewparsers': doViewParsers(); break;
		case 'viewdicts': doViewDicts(); break;
		case 'createdict': if (isset($_POST['create'])) doSaveCreateDict(); else doCreateDict(); break;
		case 'alterdict': if (isset($_POST['alter'])) doSaveAlterDict(); else doAlterDict(); break;
		case 'dropdict': if (isset($_POST['drop'])) doDropDict(false); else doDropDict(true); break;
		case 'dropmapping': if (isset($_POST['drop'])) doDropMapping(false); else doDropMapping(true); break;
		case 'altermapping': if (isset($_POST['alter'])) doSaveAlterMapping(); else doAlterMapping(); break;
		case 'addmapping': if (isset($_POST['add'])) doSaveAddMapping(); else doAddMapping(); break;
		default: doDefault(); break;
	}

	$misc->printFooter();
?>
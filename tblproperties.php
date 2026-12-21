<?php

	/**
	 * List tables in a database
	 *
	 * $Id: tblproperties.php,v 1.92 2008/01/19 13:46:15 ioguix Exp $
	 */

	// Include application functions
	include_once('./libraries/lib.inc.php');

	$action = (isset($_REQUEST['action'])) ? $_REQUEST['action'] : '';

	function _tblPropsHeadExtra() {
		return '
		<style type="text/css">
			.ppg-panel { background: var(--bg-surface, #fff); border: 1px solid var(--border-subtle, #e2e8f0); border-radius: var(--radius-md, 10px); padding: 12px 14px; margin-bottom: 12px; box-shadow: var(--shadow-sm, 0 1px 2px rgba(15,23,42,.06)); }
			.ppg-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-top: 10px; }
		</style>';
	}

	function doSaveAlter() {
		global $data, $lang, $_reload_browser, $misc;

		if (!isset($_POST['owner'])) $_POST['owner'] = '';
		if (!isset($_POST['tablespace'])) $_POST['tablespace'] = null;
		if (!isset($_POST['newschema'])) $_POST['newschema'] = null;

		$status = $data->alterTable($_POST['table'], $_POST['name'], $_POST['owner'], $_POST['newschema'], $_POST['comment'], $_POST['tablespace']);
		if ($status == 0) {
			if ($_POST['table'] != $_POST['name']) {
				$_REQUEST['table'] = $_POST['name'];
				$_reload_browser = true;
			}
			if (!empty($_POST['newschema']) && ($_POST['newschema'] != $data->_schema)) {
				$misc->setCurrentSchema($_POST['newschema']);
				$_reload_browser = true;
			}
			doDefault($lang['strtablealtered']);
		} else {
			doAlter($lang['strtablealteredbad']);
		}
	}

	function doAlter($msg = '') {
		global $data, $misc, $lang;

		$misc->printTrail('table');
		$misc->printTitle($lang['stralter'], 'pg.table.alter');
		$misc->printMsg($msg);

		$table = $data->getTable($_REQUEST['table']);
		$users = $data->getUsers();
		if ($data->hasTablespaces()) $tablespaces = $data->getTablespaces(true);

		if ($table->recordCount() > 0) {
			if (!isset($_POST['name'])) $_POST['name'] = $table->fields['relname'];
			if (!isset($_POST['owner'])) $_POST['owner'] = $table->fields['relowner'];
			if (!isset($_POST['newschema'])) $_POST['newschema'] = $table->fields['nspname'];
			if (!isset($_POST['comment'])) $_POST['comment'] = $table->fields['relcomment'];
			if ($data->hasTablespaces() && !isset($_POST['tablespace'])) $_POST['tablespace'] = $table->fields['tablespace'];

			echo "<div class=\"ppg-panel\">\n<form action=\"tblproperties.php\" method=\"post\">\n<div class=\"table-wrap\"><table>\n";
			echo "<tr><th class=\"data left required\">{$lang['strname']}</th><td class=\"data1\"><input name=\"name\" size=\"32\" maxlength=\"{$data->_maxNameLen}\" value=\"", htmlspecialchars($_POST['name'], ENT_QUOTES, 'UTF-8'), "\" /></td></tr>\n";

			if ($data->isSuperUser()) {
				echo "<tr><th class=\"data left required\">{$lang['strowner']}</th><td class=\"data1\"><select name=\"owner\">";
				while (!$users->EOF) {
					$uname = $users->fields['usename'];
					echo "<option value=\"", htmlspecialchars($uname, ENT_QUOTES, 'UTF-8'), "\"", ($uname == $_POST['owner']) ? ' selected="selected"' : '', ">", htmlspecialchars($uname, ENT_QUOTES, 'UTF-8'), "</option>\n";
					$users->moveNext();
				}
				echo "</select></td></tr>\n";
			}

			if ($data->hasAlterTableSchema()) {
				$schemas = $data->getSchemas();
				echo "<tr><th class=\"data left required\">{$lang['strschema']}</th><td class=\"data1\"><select name=\"newschema\">";
				while (!$schemas->EOF) {
					$schema = $schemas->fields['nspname'];
					echo "<option value=\"", htmlspecialchars($schema, ENT_QUOTES, 'UTF-8'), "\"", ($schema == $_POST['newschema']) ? ' selected="selected"' : '', ">", htmlspecialchars($schema, ENT_QUOTES, 'UTF-8'), "</option>\n";
					$schemas->moveNext();
				}
				echo "</select></td></tr>\n";
			}

			if ($data->hasTablespaces() && $tablespaces->recordCount() > 0) {
				echo "\t<tr><th class=\"data left\">{$lang['strtablespace']}</th><td class=\"data1\"><select name=\"tablespace\">\n<option value=\"\"", ($_POST['tablespace'] == '') ? ' selected="selected"' : '', "></option>\n";
				while (!$tablespaces->EOF) {
					$spcname = htmlspecialchars($tablespaces->fields['spcname'], ENT_QUOTES, 'UTF-8');
					echo "<option value=\"{$spcname}\"", ($spcname == $_POST['tablespace']) ? ' selected="selected"' : '', ">{$spcname}</option>\n";
					$tablespaces->moveNext();
				}
				echo "</select></td></tr>\n";
			}

			echo "<tr><th class=\"data left\">{$lang['strcomment']}</th><td class=\"data1\"><textarea rows=\"3\" cols=\"32\" name=\"comment\">", htmlspecialchars($_POST['comment'], ENT_QUOTES, 'UTF-8'), "</textarea></td></tr>\n";
			echo "</table></div>\n";
			echo "<div class=\"ppg-actions\"><input type=\"hidden\" name=\"action\" value=\"alter\" /><input type=\"hidden\" name=\"table\" value=\"", htmlspecialchars($_REQUEST['table'], ENT_QUOTES, 'UTF-8'), "\" />\n";
			echo $misc->form;
			echo "<input type=\"submit\" name=\"alter\" value=\"{$lang['stralter']}\" /><input type=\"submit\" name=\"cancel\" value=\"{$lang['strcancel']}\" /></div>\n</form></div>\n";
		} else {
			echo "<p>{$lang['strnodata']}</p>\n";
		}
	}

	function doExport($msg = '') {
		global $data, $misc, $lang;

		$hasID = $data->hasObjectID($_REQUEST['table']);
		$misc->printTrail('table');
		$misc->printTabs('table', 'export');
		$misc->printMsg($msg);

		echo "<div class=\"ppg-panel\">\n<form action=\"dataexport.php\" method=\"post\">\n<div class=\"table-wrap\"><table>\n";
		echo "<tr><th class=\"data\">{$lang['strformat']}</th><th class=\"data\" colspan=\"2\">{$lang['stroptions']}</th></tr>\n";
		echo "<tr><th class=\"data left\" rowspan=\"", ($hasID) ? 2 : 1, "\"><input type=\"radio\" id=\"what1\" name=\"what\" value=\"dataonly\" checked=\"checked\" /><label for=\"what1\">{$lang['strdataonly']}</label></th><td>{$lang['strformat']}</td><td><select name=\"d_format\"><option value=\"copy\">COPY</option><option value=\"sql\">SQL</option><option value=\"csv\">CSV</option><option value=\"tab\">{$lang['strtabbed']}</option><option value=\"html\">XHTML</option><option value=\"xml\">XML</option></select></td></tr>\n";
		if ($hasID) echo "<tr><td><label for=\"d_oids\">{$lang['stroids']}</label></td><td><input type=\"checkbox\" id=\"d_oids\" name=\"d_oids\" /></td></tr>\n";
		echo "<tr><th class=\"data left\"><input type=\"radio\" id=\"what2\" name=\"what\" value=\"structureonly\" /><label for=\"what2\">{$lang['strstructureonly']}</label></th><td><label for=\"s_clean\">{$lang['strdrop']}</label></td><td><input type=\"checkbox\" id=\"s_clean\" name=\"s_clean\" /></td></tr>\n";
		echo "<tr><th class=\"data left\" rowspan=\"", ($hasID) ? 3 : 2, "\"><input type=\"radio\" id=\"what3\" name=\"what\" value=\"structureanddata\" /><label for=\"what3\">{$lang['strstructureanddata']}</label></th><td>{$lang['strformat']}</td><td><select name=\"sd_format\"><option value=\"copy\">COPY</option><option value=\"sql\">SQL</option></select></td></tr>\n";
		echo "<tr><td><label for=\"sd_clean\">{$lang['strdrop']}</label></td><td><input type=\"checkbox\" id=\"sd_clean\" name=\"sd_clean\" /></td></tr>\n";
		if ($hasID) echo "<tr><td><label for=\"sd_oids\">{$lang['stroids']}</label></td><td><input type=\"checkbox\" id=\"sd_oids\" name=\"sd_oids\" /></td></tr>\n";
		echo "</table></div>\n";

		echo "<h3>{$lang['stroptions']}</h3>\n";
		echo "<p><input type=\"radio\" id=\"output1\" name=\"output\" value=\"show\" checked=\"checked\" /><label for=\"output1\">{$lang['strshow']}</label><br /><input type=\"radio\" id=\"output2\" name=\"output\" value=\"download\" /><label for=\"output2\">{$lang['strdownload']}</label></p>\n";

		echo "<div class=\"ppg-actions\"><input type=\"hidden\" name=\"action\" value=\"export\" />\n";
		echo $misc->form;
		echo "<input type=\"hidden\" name=\"subject\" value=\"table\" /><input type=\"hidden\" name=\"table\" value=\"", htmlspecialchars($_REQUEST['table'], ENT_QUOTES, 'UTF-8'), "\" />\n";
		echo "<input type=\"submit\" value=\"{$lang['strexport']}\" /></div>\n</form></div>\n";
	}

	function doImport($msg = '') {
		global $data, $misc, $lang;

		$misc->printTrail('table');
		$misc->printTabs('table', 'import');
		$misc->printMsg($msg);

		if (ini_get('file_uploads')) {
			$max_size = $misc->inisizeToBytes(ini_get('upload_max_filesize'));
			if (is_double($max_size) && $max_size > 0) {
				echo "<div class=\"ppg-panel\">\n<form action=\"dataimport.php\" method=\"post\" enctype=\"multipart/form-data\">\n<div class=\"table-wrap\"><table>\n";
				echo "\t<tr><th class=\"data left required\">{$lang['strformat']}</th><td><select name=\"format\"><option value=\"auto\">{$lang['strauto']}</option><option value=\"csv\">CSV</option><option value=\"tab\">{$lang['strtabbed']}</option>";
				if (function_exists('xml_parser_create')) echo "<option value=\"xml\">XML</option>";
				echo "</select></td></tr>\n";
				echo "\t<tr><th class=\"data left required\">{$lang['strallowednulls']}</th><td><label><input type=\"checkbox\" name=\"allowednulls[0]\" value=\"\\N\" checked=\"checked\" />{$lang['strbackslashn']}</label><br /><label><input type=\"checkbox\" name=\"allowednulls[1]\" value=\"NULL\" />NULL</label><br /><label><input type=\"checkbox\" name=\"allowednulls[2]\" value=\"\" />{$lang['stremptystring']}</label></td></tr>\n";
				echo "\t<tr><th class=\"data left required\">{$lang['strfile']}</th><td><input type=\"hidden\" name=\"MAX_FILE_SIZE\" value=\"{$max_size}\" /><input type=\"file\" name=\"source\" /></td></tr>\n";
				echo "</table></div>\n";
				echo "<div class=\"ppg-actions\"><input type=\"hidden\" name=\"action\" value=\"import\" />\n";
				echo $misc->form;
				echo "<input type=\"hidden\" name=\"table\" value=\"", htmlspecialchars($_REQUEST['table'], ENT_QUOTES, 'UTF-8'), "\" />\n";
				echo "<input type=\"submit\" value=\"{$lang['strimport']}\" /></div>\n</form></div>\n";
			}
		} else {
			echo "<p>{$lang['strnouploads']}</p>\n";
		}
	}

	function doAddColumn($msg = '') {
		global $data, $misc, $_reload_browser, $lang;

		if (!isset($_REQUEST['stage'])) $_REQUEST['stage'] = 1;

		switch ($_REQUEST['stage']) {
			case 1:
				if (!isset($_POST['field'])) $_POST['field'] = '';
				if (!isset($_POST['type'])) $_POST['type'] = '';
				if (!isset($_POST['array'])) $_POST['array'] = '';
				if (!isset($_POST['length'])) $_POST['length'] = '';
				if (!isset($_POST['default'])) $_POST['default'] = '';
				if (!isset($_POST['comment'])) $_POST['comment'] = '';

				$types = $data->getTypes(true, false, true);
				$types_for_js = array();

				$misc->printTrail('table');
				$misc->printTitle($lang['straddcolumn'], 'pg.column.add');
				$misc->printMsg($msg);

				echo "<script src=\"tables.js\" type=\"text/javascript\"></script>\n<div class=\"ppg-panel\">\n<form action=\"tblproperties.php\" method=\"post\">\n<div class=\"table-wrap\"><table>\n";
				echo "<tr><th class=\"data required\">{$lang['strname']}</th><th colspan=\"2\" class=\"data required\">{$lang['strtype']}</th><th class=\"data\">{$lang['strlength']}</th>";
				if ($data->hasCreateFieldWithConstraints()) echo "<th class=\"data\">{$lang['strnotnull']}</th><th class=\"data\">{$lang['strdefault']}</th>";
				echo "<th class=\"data\">{$lang['strcomment']}</th></tr>\n";

				echo "<tr><td><input name=\"field\" size=\"16\" maxlength=\"{$data->_maxNameLen}\" value=\"", htmlspecialchars($_POST['field'], ENT_QUOTES, 'UTF-8'), "\" /></td>\n";
				echo "<td><select name=\"type\" id=\"type\" onchange=\"checkLengths(document.getElementById('type').value,'');\">\n";
				if ($data->hasMagicTypes()) {
					foreach ($data->extraTypes as $v) {
						$types_for_js[] = strtolower($v);
						echo "\t<option value=\"", htmlspecialchars($v, ENT_QUOTES, 'UTF-8'), "\"", ($v == $_POST['type']) ? ' selected="selected"' : '', ">", $misc->printVal($v), "</option>\n";
					}
				}
				while (!$types->EOF) {
					$typname = $types->fields['typname'];
					$types_for_js[] = $typname;
					echo "\t<option value=\"", htmlspecialchars($typname, ENT_QUOTES, 'UTF-8'), "\"", ($typname == $_POST['type']) ? ' selected="selected"' : '', ">", $misc->printVal($typname), "</option>\n";
					$types->moveNext();
				}
				echo "</select></td>\n";

				echo "<td><select name=\"array\"><option value=\"\"", ($_POST['array'] == '') ? ' selected="selected"' : '', "></option><option value=\"[]\"", ($_POST['array'] == '[]') ? ' selected="selected"' : '', ">[ ]</option></select></td>\n";
				$predefined_size_types = array_intersect($data->predefined_size_types, $types_for_js);
				$escaped_predef_types = array_map(function($v) { return "'{$v}'"; }, $predefined_size_types);

				echo "<td><input name=\"length\" id=\"lengths\" size=\"8\" value=\"", htmlspecialchars($_POST['length'], ENT_QUOTES, 'UTF-8'), "\" /></td>\n";
				if ($data->hasCreateFieldWithConstraints()) {
					echo "<td><input type=\"checkbox\" name=\"notnull\"", (isset($_REQUEST['notnull'])) ? ' checked="checked"' : '', " /></td>\n";
					echo "<td><input name=\"default\" size=\"20\" value=\"", htmlspecialchars($_POST['default'], ENT_QUOTES, 'UTF-8'), "\" /></td>\n";
				}
				echo "<td><input name=\"comment\" size=\"40\" value=\"", htmlspecialchars($_POST['comment'], ENT_QUOTES, 'UTF-8'), "\" /></td></tr>\n";
				echo "</table></div>\n";
				echo "<div class=\"ppg-actions\"><input type=\"hidden\" name=\"action\" value=\"add_column\" /><input type=\"hidden\" name=\"stage\" value=\"2\" />\n";
				echo $misc->form;
				echo "<input type=\"hidden\" name=\"table\" value=\"", htmlspecialchars($_REQUEST['table'], ENT_QUOTES, 'UTF-8'), "\" />\n";
				if (!$data->hasCreateFieldWithConstraints()) echo "<input type=\"hidden\" name=\"default\" value=\"\" />\n";
				echo "<input type=\"submit\" value=\"{$lang['stradd']}\" /><input type=\"submit\" name=\"cancel\" value=\"{$lang['strcancel']}\" /></div>\n</form></div>\n";
				echo "<script type=\"text/javascript\">predefined_lengths = new Array(". implode(",", $escaped_predef_types) .");checkLengths(document.getElementById('type').value,'');</script>\n";
				break;

			case 2:
				if (trim($_POST['field']) == '') { $_REQUEST['stage'] = 1; doAddColumn($lang['strcolneedsname']); return; }
				if (!isset($_POST['length'])) $_POST['length'] = '';
				$status = $data->addColumn($_POST['table'], $_POST['field'], $_POST['type'], $_POST['array'] != '', $_POST['length'], isset($_POST['notnull']), $_POST['default'], $_POST['comment']);
				if ($status == 0) { $_reload_browser = true; doDefault($lang['strcolumnadded']); }
				else { $_REQUEST['stage'] = 1; doAddColumn($lang['strcolumnaddedbad']); }
				break;

			default:
				echo "<p>{$lang['strinvalidparam']}</p>\n";
		}
	}

	function doDrop($confirm) {
		global $data, $misc, $_reload_browser, $lang;

		if ($confirm) {
			$misc->printTrail('column');
			$misc->printTitle($lang['strdrop'], 'pg.column.drop');

			echo "<div class=\"ppg-panel\">\n<p>", sprintf($lang['strconfdropcolumn'], $misc->printVal($_REQUEST['column']), $misc->printVal($_REQUEST['table'])), "</p>\n";
			echo "<form action=\"tblproperties.php\" method=\"post\">\n";
			echo "<input type=\"hidden\" name=\"action\" value=\"drop\" />\n";
			echo "<input type=\"hidden\" name=\"table\" value=\"", htmlspecialchars($_REQUEST['table'], ENT_QUOTES, 'UTF-8'), "\" />\n";
			echo "<input type=\"hidden\" name=\"column\" value=\"", htmlspecialchars($_REQUEST['column'], ENT_QUOTES, 'UTF-8'), "\" />\n";
			echo $misc->form;
			echo "<p><input type=\"checkbox\" id=\"cascade\" name=\"cascade\" /> <label for=\"cascade\">{$lang['strcascade']}</label></p>\n";
			echo "<div class=\"ppg-actions\"><input type=\"submit\" name=\"drop\" value=\"{$lang['strdrop']}\" /><input type=\"submit\" name=\"cancel\" value=\"{$lang['strcancel']}\" /></div>\n</form></div>\n";
		} else {
			$status = $data->dropColumn($_POST['table'], $_POST['column'], isset($_POST['cascade']));
			if ($status == 0) { $_reload_browser = true; doDefault($lang['strcolumndropped']); }
			else doDefault($lang['strcolumndroppedbad']);
		}
	}

	function doTree() {
		global $misc, $data;
		$columns = $data->getTableAttributes($_REQUEST['table']);
		$reqvars = $misc->getRequestVars('column');
		$attrs = array(
			'text' => field('attname'),
			'action' => url('colproperties.php', $reqvars, array('table' => $_REQUEST['table'], 'column' => field('attname'))),
			'icon' => 'Column',
			'iconAction' => url('display.php', $reqvars, array('table' => $_REQUEST['table'], 'column' => field('attname'), 'query' => replace('SELECT "%column%", count(*) AS "count" FROM "%table%" GROUP BY "%column%" ORDER BY "%column%"', array('%column%' => field('attname'), '%table%' => $_REQUEST['table'])))),
			'toolTip' => field('comment')
		);
		$misc->printTree($columns, $attrs, 'tblcolumns');
		exit;
	}

	if ($action == 'tree') doTree();

	function cstrRender($s, $p) {
		global $misc, $data;
		$str = '';
		foreach ($p['keys'] as $k => $c) {
			if (is_null($p['keys'][$k]['consrc'])) {
				$atts = $data->getAttributeNames($_REQUEST['table'], explode(' ', $p['keys'][$k]['indkey']));
				$c['consrc'] = ($c['contype'] == 'u' ? "UNIQUE (" : "PRIMARY KEY (") . join(',', $atts) . ')';
			}
			if ($c['p_field'] == $s) {
				switch ($c['contype']) {
					case 'p': $str .= '<a href="constraints.php?'. $misc->href ."&amp;table=". urlencode($c['p_table']) ."&amp;schema=". urlencode($c['p_schema']) ."\"><img src=\"". $misc->icon('PrimaryKey') .'" alt="[pk]" title="'. htmlentities($c['consrc'], ENT_QUOTES, 'UTF-8') .'" /></a>'; break;
					case 'f': $str .= '<a href="tblproperties.php?'. $misc->href ."&amp;table=". urlencode($c['f_table']) ."&amp;schema=". urlencode($c['f_schema']) ."\"><img src=\"". $misc->icon('ForeignKey') .'" alt="[fk]" title="'. htmlentities($c['consrc'], ENT_QUOTES, 'UTF-8') .'" /></a>'; break;
					case 'u': $str .= '<a href="constraints.php?'. $misc->href ."&amp;table=". urlencode($c['p_table']) ."&amp;schema=". urlencode($c['p_schema']) ."\"><img src=\"". $misc->icon('UniqueConstraint') .'" alt="[uniq]" title="'. htmlentities($c['consrc'], ENT_QUOTES, 'UTF-8') .'" /></a>'; break;
					case 'c': $str .= '<a href="constraints.php?'. $misc->href ."&amp;table=". urlencode($c['p_table']) ."&amp;schema=". urlencode($c['p_schema']) ."\"><img src=\"". $misc->icon('CheckConstraint') .'" alt="[check]" title="'. htmlentities($c['consrc'], ENT_QUOTES, 'UTF-8') .'" /></a>'; break;
				}
			}
		}
		return $str;
	}

	function doDefault($msg = '') {
		global $data, $misc, $lang;

		function attPre(&$rowdata, $actions) {
			global $data;
			$rowdata->fields['+type'] = $data->formatType($rowdata->fields['type'], $rowdata->fields['atttypmod']);
			$attname = $rowdata->fields['attname'];
			$table = $_REQUEST['table'];
			$data->fieldClean($attname);
			$data->fieldClean($table);
			$actions['browse']['attr']['href']['urlvars']['query'] = "SELECT \"{$attname}\", count(*) AS \"count\" FROM \"{$table}\" GROUP BY \"{$attname}\" ORDER BY \"{$attname}\"";
			return $actions;
		}

		$misc->printTrail('table');
		$misc->printTabs('table', 'columns');
		$misc->printMsg($msg);

		$tdata = $data->getTable($_REQUEST['table']);
		$attrs = $data->getTableAttributes($_REQUEST['table']);
		$ck = $data->getConstraintsWithFields($_REQUEST['table']);

		if ($tdata->fields['relcomment'] !== null)
			echo '<p class="comment">', $misc->printVal($tdata->fields['relcomment']), "</p>\n";

		$columns = array(
			'column' => array('title' => $lang['strcolumn'], 'field' => field('attname'), 'url' => "colproperties.php?subject=column&amp;{$misc->href}&amp;table=".urlencode($_REQUEST['table'])."&amp;", 'vars' => array('column' => 'attname')),
			'type' => array('title' => $lang['strtype'], 'field' => field('+type')),
			'notnull' => array('title' => $lang['strnotnull'], 'field' => field('attnotnull'), 'type' => 'bool', 'params' => array('true' => 'NOT NULL', 'false' => '')),
			'default' => array('title' => $lang['strdefault'], 'field' => field('adsrc')),
			'keyprop' => array('title' => $lang['strconstraints'], 'class' => 'constraint_cell', 'field' => field('attname'), 'type' => 'callback', 'params' => array('function' => 'cstrRender', 'keys' => $ck->getArray())),
			'actions' => array('title' => $lang['stractions']),
			'comment' => array('title' => $lang['strcomment'], 'field' => field('comment'))
		);

		$actions = array(
			'browse' => array('content' => $lang['strbrowse'], 'attr' => array('href' => array('url' => 'display.php', 'urlvars' => array('table' => $_REQUEST['table'], 'subject' => 'column', 'return' => 'table', 'column' => field('attname'))))),
			'alter' => array('content' => $lang['stralter'], 'attr' => array('href' => array('url' => 'colproperties.php', 'urlvars' => array('subject' => 'column', 'action' => 'properties', 'table' => $_REQUEST['table'], 'column' => field('attname'))))),
			'privileges' => array('content' => $lang['strprivileges'], 'attr' => array('href' => array('url' => 'privileges.php', 'urlvars' => array('subject' => 'column', 'table' => $_REQUEST['table'], 'column' => field('attname'))))),
			'drop' => array('content' => $lang['strdrop'], 'attr' => array('href' => array('url' => 'tblproperties.php', 'urlvars' => array('subject' => 'column', 'action' => 'confirm_drop', 'table' => $_REQUEST['table'], 'column' => field('attname')))))
		);

		$misc->printTable($attrs, $columns, $actions, 'tblproperties-tblproperties', null, 'attPre');

		$navlinks = array(
			'browse' => array('attr' => array('href' => array('url' => 'display.php', 'urlvars' => array('server' => $_REQUEST['server'], 'database' => $_REQUEST['database'], 'schema' => $_REQUEST['schema'], 'table' => $_REQUEST['table'], 'subject' => 'table', 'return' => 'table'))), 'content' => $lang['strbrowse']),
			'select' => array('attr' => array('href' => array('url' => 'tables.php', 'urlvars' => array('action' => 'confselectrows', 'server' => $_REQUEST['server'], 'database' => $_REQUEST['database'], 'schema' => $_REQUEST['schema'], 'table' => $_REQUEST['table']))), 'content' => $lang['strselect']),
			'insert' => array('attr' => array('href' => array('url' => 'tables.php', 'urlvars' => array('action' => 'confinsertrow', 'server' => $_REQUEST['server'], 'database' => $_REQUEST['database'], 'schema' => $_REQUEST['schema'], 'table' => $_REQUEST['table']))), 'content' => $lang['strinsert']),
			'empty' => array('attr' => array('href' => array('url' => 'tables.php', 'urlvars' => array('action' => 'confirm_empty', 'server' => $_REQUEST['server'], 'database' => $_REQUEST['database'], 'schema' => $_REQUEST['schema'], 'table' => $_REQUEST['table']))), 'content' => $lang['strempty']),
			'drop' => array('attr' => array('href' => array('url' => 'tables.php', 'urlvars' => array('action' => 'confirm_drop', 'server' => $_REQUEST['server'], 'database' => $_REQUEST['database'], 'schema' => $_REQUEST['schema'], 'table' => $_REQUEST['table']))), 'content' => $lang['strdrop']),
			'addcolumn' => array('attr' => array('href' => array('url' => 'tblproperties.php', 'urlvars' => array('action' => 'add_column', 'server' => $_REQUEST['server'], 'database' => $_REQUEST['database'], 'schema' => $_REQUEST['schema'], 'table' => $_REQUEST['table']))), 'content' => $lang['straddcolumn']),
			'alter' => array('attr' => array('href' => array('url' => 'tblproperties.php', 'urlvars' => array('action' => 'confirm_alter', 'server' => $_REQUEST['server'], 'database' => $_REQUEST['database'], 'schema' => $_REQUEST['schema'], 'table' => $_REQUEST['table']))), 'content' => $lang['stralter'])
		);
		$misc->printNavLinks($navlinks, 'tblproperties-tblproperties', get_defined_vars());
	}

	$misc->printHeader($lang['strtables'] . ' - ' . $_REQUEST['table'], _tblPropsHeadExtra());
	$misc->printBody();

	switch ($action) {
		case 'alter': if (isset($_POST['alter'])) doSaveAlter(); else doDefault(); break;
		case 'confirm_alter': doAlter(); break;
		case 'import': doImport(); break;
		case 'export': doExport(); break;
		case 'add_column': if (isset($_POST['cancel'])) doDefault(); else doAddColumn(); break;
		case 'properties': if (isset($_POST['cancel'])) doDefault(); else doProperties(); break;
		case 'drop': if (isset($_POST['drop'])) doDrop(false); else doDefault(); break;
		case 'confirm_drop': doDrop(true); break;
		default: doDefault(); break;
	}

	$misc->printFooter();
?>
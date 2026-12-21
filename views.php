<?php

	/**
	 * Manage views in a database
	 *
	 * $Id: views.php,v 1.75 2007/12/15 22:57:43 ioguix Exp $
	 */

	// Include application functions
	include_once('./libraries/lib.inc.php');
	include_once('./classes/Gui.php');

	$action = (isset($_REQUEST['action'])) ? $_REQUEST['action'] : '';
	if (!isset($msg)) $msg = '';

	function _viewsHeadExtra() {
		return '
		<style type="text/css">
			.ppg-panel { background: var(--bg-surface, #fff); border: 1px solid var(--border-subtle, #e2e8f0); border-radius: var(--radius-md, 10px); padding: 12px 14px; margin-bottom: 12px; box-shadow: var(--shadow-sm, 0 1px 2px rgba(15,23,42,.06)); }
			.ppg-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-top: 10px; }
			.sql-editor { width: 100%; font-family: var(--font-mono, monospace); font-size: 12.5px; line-height: 1.5; padding: 8px 10px; border: 1px solid var(--border-color, #cbd5e1); border-radius: var(--radius-sm, 6px); resize: vertical; }
		</style>';
	}

	/**
	 * Ask for select parameters and perform select
	 */
	function doSelectRows($confirm, $msg = '') {
		global $data, $misc, $_no_output, $lang;

		if ($confirm) {
			$misc->printTrail('view');
			$misc->printTabs('view', 'select');
			$misc->printMsg($msg);

			$attrs = $data->getTableAttributes($_REQUEST['view']);

			echo "<div class=\"ppg-panel\">\n<form action=\"views.php\" method=\"post\" id=\"selectform\">\n";
			if ($attrs->recordCount() > 0) {
				echo "<script type=\"text/javascript\">\n//<![CDATA[\n\tfunction selectAll() {\n\t\tfor (var i=0; i<document.getElementById('selectform').elements.length; i++) {\n\t\t\tvar e = document.getElementById('selectform').elements[i];\n\t\t\tif (e.name.indexOf('show') == 0) e.checked = document.getElementById('selectform').selectall.checked;\n\t\t}\n\t}\n//]]>\n</script>\n";

				echo "<div class=\"table-wrap\"><table>\n";
				echo "<tr><th class=\"data\">{$lang['strshow']}</th><th class=\"data\">{$lang['strcolumn']}</th>";
				echo "<th class=\"data\">{$lang['strtype']}</th><th class=\"data\">{$lang['stroperator']}</th>";
				echo "<th class=\"data\">{$lang['strvalue']}</th></tr>";

				$i = 0;
				while (!$attrs->EOF) {
					$attrs->fields['attnotnull'] = $data->phpBool($attrs->fields['attnotnull']);
					if (!isset($_REQUEST['values'][$attrs->fields['attname']])) $_REQUEST['values'][$attrs->fields['attname']] = null;
					if (!isset($_REQUEST['ops'][$attrs->fields['attname']])) $_REQUEST['ops'][$attrs->fields['attname']] = null;
					$id = (($i % 2) == 0 ? '1' : '2');
					echo "<tr class=\"data{$id}\">\n";
					echo "<td style=\"white-space:nowrap;\"><input type=\"checkbox\" name=\"show[", htmlspecialchars($attrs->fields['attname'], ENT_QUOTES, 'UTF-8'), "]\"",
						isset($_REQUEST['show'][$attrs->fields['attname']]) ? ' checked="checked"' : '', " /></td>";
					echo "<td style=\"white-space:nowrap;\">", $misc->printVal($attrs->fields['attname']), "</td>";
					echo "<td style=\"white-space:nowrap;\">", $misc->printVal($data->formatType($attrs->fields['type'], $attrs->fields['atttypmod'])), "</td>";
					echo "<td style=\"white-space:nowrap;\"><select name=\"ops[{$attrs->fields['attname']}]\">\n";
					foreach (array_keys($data->selectOps) as $v) {
						echo "<option value=\"", htmlspecialchars($v, ENT_QUOTES, 'UTF-8'), "\"", ($v == $_REQUEST['ops'][$attrs->fields['attname']]) ? ' selected="selected"' : '',
							">", htmlspecialchars($v, ENT_QUOTES, 'UTF-8'), "</option>\n";
					}
					echo "</select></td>\n";
					echo "<td style=\"white-space:nowrap;\">", $data->printField("values[{$attrs->fields['attname']}]",
						$_REQUEST['values'][$attrs->fields['attname']], $attrs->fields['type']), "</td>";
					echo "</tr>\n";
					$i++;
					$attrs->moveNext();
				}
				echo "<tr><td colspan=\"5\"><input type=\"checkbox\" id=\"selectall\" name=\"selectall\" accesskey=\"a\" onclick=\"javascript:selectAll()\" /><label for=\"selectall\">{$lang['strselectallfields']}</label></td></tr>";
				echo "</table></div>\n";
			} else {
				echo "<p>{$lang['strinvalidparam']}</p>\n";
			}

			echo "<div class=\"ppg-actions\"><input type=\"hidden\" name=\"action\" value=\"selectrows\" />\n";
			echo "<input type=\"hidden\" name=\"view\" value=\"", htmlspecialchars($_REQUEST['view'], ENT_QUOTES, 'UTF-8'), "\" />\n";
			echo "<input type=\"hidden\" name=\"subject\" value=\"view\" />\n";
			echo $misc->form;
			echo "<input type=\"submit\" name=\"select\" accesskey=\"r\" value=\"{$lang['strselect']}\" />\n";
			echo "<input type=\"submit\" name=\"cancel\" value=\"{$lang['strcancel']}\" /></div>\n";
			echo "</form>\n</div>\n";
		} else {
			if (!isset($_POST['show'])) $_POST['show'] = array();
			if (!isset($_POST['values'])) $_POST['values'] = array();
			if (!isset($_POST['nulls'])) $_POST['nulls'] = array();

			foreach ($_POST['ops'] as $k => $v) {
				if ($data->selectOps[$v] == 'p' && $_POST['values'][$k] != '') {
					doSelectRows(true, $lang['strselectunary']);
					return;
				}
			}

			if (sizeof($_POST['show']) == 0) {
				doSelectRows(true, $lang['strselectneedscol']);
			} else {
				$query = $data->getSelectSQL($_REQUEST['view'], array_keys($_POST['show']),
					$_POST['values'], $_POST['ops']);
				$_REQUEST['query'] = $query;
				$_REQUEST['return'] = "schema";
				$_no_output = true;
				include('./display.php');
				exit;
			}
		}
	}

	/**
	 * Show confirmation of drop and perform actual drop
	 */
	function doDrop($confirm) {
		global $data, $misc, $lang, $_reload_browser;

		if (empty($_REQUEST['view']) && empty($_REQUEST['ma'])) {
			doDefault($lang['strspecifyviewtodrop']);
			exit();
		}

		if ($confirm) {
			$misc->printTrail('view');
			$misc->printTitle($lang['strdrop'], 'pg.view.drop');

			echo "<div class=\"ppg-panel\">\n<form action=\"views.php\" method=\"post\">\n";
			if (isset($_REQUEST['ma'])) {
				foreach ($_REQUEST['ma'] as $v) {
					$a = unserialize(htmlspecialchars_decode($v, ENT_QUOTES));
					echo "<p>", sprintf($lang['strconfdropview'], $misc->printVal($a['view'])), "</p>\n";
					echo '<input type="hidden" name="view[]" value="', htmlspecialchars($a['view'], ENT_QUOTES, 'UTF-8'), "\" />\n";
				}
			} else {
				echo "<p>", sprintf($lang['strconfdropview'], $misc->printVal($_REQUEST['view'])), "</p>\n";
				echo "<input type=\"hidden\" name=\"view\" value=\"", htmlspecialchars($_REQUEST['view'], ENT_QUOTES, 'UTF-8'), "\" />\n";
			}

			echo "<input type=\"hidden\" name=\"action\" value=\"drop\" />\n";
			echo $misc->form;
			echo "<p><input type=\"checkbox\" id=\"cascade\" name=\"cascade\" /> <label for=\"cascade\">{$lang['strcascade']}</label></p>\n";
			echo "<div class=\"ppg-actions\"><input type=\"submit\" name=\"drop\" value=\"{$lang['strdrop']}\" />\n";
			echo "<input type=\"submit\" name=\"cancel\" value=\"{$lang['strcancel']}\" /></div>\n";
			echo "</form>\n</div>\n";
		} else {
			if (is_array($_POST['view'])) {
				$msg = '';
				if ($data->beginTransaction() == 0) {
					foreach ($_POST['view'] as $s) {
						$status = $data->dropView($s, isset($_POST['cascade']));
						if ($status == 0)
							$msg .= sprintf('%s: %s<br />', htmlentities($s, ENT_QUOTES, 'UTF-8'), $lang['strviewdropped']);
						else {
							$data->endTransaction();
							doDefault(sprintf('%s%s: %s<br />', $msg, htmlentities($s, ENT_QUOTES, 'UTF-8'), $lang['strviewdroppedbad']));
							return;
						}
					}
				}
				if ($data->endTransaction() == 0) {
					$_reload_browser = true;
					doDefault($msg);
				} else {
					doDefault($lang['strviewdroppedbad']);
				}
			} else {
				$status = $data->dropView($_POST['view'], isset($_POST['cascade']));
				if ($status == 0) {
					$_reload_browser = true;
					doDefault($lang['strviewdropped']);
				} else {
					doDefault($lang['strviewdroppedbad']);
				}
			}
		}
	}

	/**
	 * Sets up choices for table linkage, and which fields to select for the view we're creating
	 */
	function doSetParamsCreate($msg = '') {
		global $data, $misc, $lang;

		if (!isset($_POST['formTables'])) {
			doWizardCreate($lang['strviewneedsdef']);
		} else {
			if (!isset($_REQUEST['formView'])) $_REQUEST['formView'] = '';
			if (!isset($_REQUEST['formComment'])) $_REQUEST['formComment'] = '';

			$misc->printTrail('schema');
			$misc->printTitle($lang['strcreateviewwiz'], 'pg.view.create');
			$misc->printMsg($msg);

			$tblCount = sizeof($_POST['formTables']);
			$arrSelTables = array();
			for ($i = 0; $i < $tblCount; $i++) {
				$arrSelTables[] = unserialize($_POST['formTables'][$i]);
			}

			$rsLinkKeys = $data->getLinkingKeys($arrSelTables);
			$linkCount = $rsLinkKeys->recordCount() > $tblCount ? $rsLinkKeys->recordCount() : $tblCount;

			$arrFields = array();
			$curSchema = $data->_schema;
			for ($i = 0; $i < $tblCount; $i++) {
				if ($data->_schema != $arrSelTables[$i]['schemaname']) {
					$data->setSchema($arrSelTables[$i]['schemaname']);
				}
				$attrs = $data->getTableAttributes($arrSelTables[$i]['tablename']);
				while (!$attrs->EOF) {
					$arrFields["{$arrSelTables[$i]['schemaname']}.{$arrSelTables[$i]['tablename']}.{$attrs->fields['attname']}"] = serialize(array(
						'schemaname' => $arrSelTables[$i]['schemaname'],
						'tablename' => $arrSelTables[$i]['tablename'],
						'fieldname' => $attrs->fields['attname'])
					);
					$attrs->moveNext();
				}
				$data->setSchema($curSchema);
			}
			asort($arrFields);

			echo "<div class=\"ppg-panel\">\n<form action=\"views.php\" method=\"post\">\n<div class=\"table-wrap\"><table>\n";
			echo "<tr><th class=\"data\">{$lang['strviewname']}</th></tr>";
			echo "<tr><td class=\"data1\"><input name=\"formView\" value=\"", htmlspecialchars($_REQUEST['formView'], ENT_QUOTES, 'UTF-8'), "\" size=\"32\" maxlength=\"{$data->_maxNameLen}\" /></td></tr>\n";
			echo "<tr><th class=\"data\">{$lang['strcomment']}</th></tr>";
			echo "<tr><td class=\"data1\"><textarea name=\"formComment\" rows=\"3\" cols=\"32\">", htmlspecialchars($_REQUEST['formComment'], ENT_QUOTES, 'UTF-8'), "</textarea></td></tr>\n";
			echo "</table></div>\n";

			echo "<br /><div class=\"table-wrap\"><table>\n";
			echo "<tr><th class=\"data\">{$lang['strcolumns']}</th></tr>";
			echo "<tr><td class=\"data1\">", GUI::printCombo($arrFields, 'formFields[]', false, '', true), "</td></tr>";
			echo "<tr><td><input type=\"radio\" name=\"dblFldMeth\" id=\"dblFldMeth1\" value=\"rename\" /><label for=\"dblFldMeth1\">{$lang['strrenamedupfields']}</label>";
			echo "<br /><input type=\"radio\" name=\"dblFldMeth\" id=\"dblFldMeth2\" value=\"drop\" /><label for=\"dblFldMeth2\">{$lang['strdropdupfields']}</label>";
			echo "<br /><input type=\"radio\" name=\"dblFldMeth\" id=\"dblFldMeth3\" value=\"\" checked=\"checked\" /><label for=\"dblFldMeth3\">{$lang['strerrordupfields']}</label></td></tr></table></div><br />\n";

			echo "<div class=\"table-wrap\"><table>\n";
			echo "<tr><th class=\"data\">{$lang['strviewlink']}</th></tr>";
			$rowClass = 'data1';
			for ($i = 0; $i < $linkCount; $i++) {
				if (!isset($formLink[$i]['operator'])) $formLink[$i]['operator'] = 'INNER JOIN';
				echo "<tr><td class=\"{$rowClass}\">\n";
				if (!$rsLinkKeys->EOF) {
					$curLeftLink = htmlspecialchars(serialize(array('schemaname' => $rsLinkKeys->fields['p_schema'], 'tablename' => $rsLinkKeys->fields['p_table'], 'fieldname' => $rsLinkKeys->fields['p_field'])), ENT_QUOTES, 'UTF-8');
					$curRightLink = htmlspecialchars(serialize(array('schemaname' => $rsLinkKeys->fields['f_schema'], 'tablename' => $rsLinkKeys->fields['f_table'], 'fieldname' => $rsLinkKeys->fields['f_field'])), ENT_QUOTES, 'UTF-8');
					$rsLinkKeys->moveNext();
				} else {
					$curLeftLink = '';
					$curRightLink = '';
				}
				echo GUI::printCombo($arrFields, "formLink[$i][leftlink]", true, $curLeftLink, false);
				echo GUI::printCombo($data->joinOps, "formLink[$i][operator]", true, $formLink[$i]['operator']);
				echo GUI::printCombo($arrFields, "formLink[$i][rightlink]", true, $curRightLink, false);
				echo "</td></tr>\n";
				$rowClass = $rowClass == 'data1' ? 'data2' : 'data1';
			}
			echo "</table></div><br />\n";

			$arrOperators = array();
			foreach ($data->selectOps as $k => $v) {
				if ($v == 'i') $arrOperators[$k] = $k;
			}

			echo "<div class=\"table-wrap\"><table>\n";
			echo "<tr><th class=\"data\">{$lang['strviewconditions']}</th></tr>";
			$rowClass = 'data1';
			for ($i = 0; $i < $linkCount; $i++) {
				echo "<tr><td class=\"{$rowClass}\">\n";
				echo GUI::printCombo($arrFields, "formCondition[$i][field]");
				echo GUI::printCombo($arrOperators, "formCondition[$i][operator]", false, false);
				echo "<input type=\"text\" name=\"formCondition[$i][txt]\" />\n";
				echo "</td></tr>\n";
				$rowClass = $rowClass == 'data1' ? 'data2' : 'data1';
			}
			echo "</table></div>\n";

			echo "<div class=\"ppg-actions\"><input type=\"hidden\" name=\"action\" value=\"save_create_wiz\" />\n";
			foreach ($arrSelTables as $curTable) {
				echo "<input type=\"hidden\" name=\"formTables[]\" value=\"" . htmlspecialchars(serialize($curTable), ENT_QUOTES, 'UTF-8') . "\" />\n";
			}
			echo $misc->form;
			echo "<input type=\"submit\" value=\"{$lang['strcreate']}\" />\n";
			echo "<input type=\"submit\" name=\"cancel\" value=\"{$lang['strcancel']}\" /></div>\n";
			echo "</form>\n</div>\n";
		}
	}

	/**
	 * Display a wizard where they can enter a new view
	 */
	function doWizardCreate($msg = '') {
		global $data, $misc, $lang;

		$tables = $data->getTables(true);

		$misc->printTrail('schema');
		$misc->printTitle($lang['strcreateviewwiz'], 'pg.view.create');
		$misc->printMsg($msg);

		echo "<div class=\"ppg-panel\">\n<form action=\"views.php\" method=\"post\">\n<div class=\"table-wrap\"><table>\n";
		echo "<tr><th class=\"data\">{$lang['strtables']}</th></tr>";
		echo "<tr><td class=\"data1\">\n";

		$arrTables = array();
		while (!$tables->EOF) {
			$arrTmp = array(
				'schemaname' => $tables->fields['nspname'],
				'tablename' => $tables->fields['relname']
			);
			$arrTables[$tables->fields['nspname'] . '.' . $tables->fields['relname']] = serialize($arrTmp);
			$tables->moveNext();
		}
		echo GUI::printCombo($arrTables, 'formTables[]', false, '', true);

		echo "</td></tr>\n</table></div>\n";
		echo "<div class=\"ppg-actions\"><input type=\"hidden\" name=\"action\" value=\"set_params_create\" />\n";
		echo $misc->form;
		echo "<input type=\"submit\" value=\"{$lang['strnext']}\" />\n";
		echo "<input type=\"submit\" name=\"cancel\" value=\"{$lang['strcancel']}\" /></div>\n";
		echo "</form>\n</div>\n";
	}

	/**
	 * Displays a screen where they can enter a new view
	 */
	function doCreate($msg = '') {
		global $data, $misc, $lang;

		if (!isset($_REQUEST['formView'])) $_REQUEST['formView'] = '';
		if (!isset($_REQUEST['formDefinition'])) {
			$_REQUEST['formDefinition'] = isset($_SESSION['sqlquery']) ? $_SESSION['sqlquery'] : 'SELECT ';
		}
		if (!isset($_REQUEST['formComment'])) $_REQUEST['formComment'] = '';

		$misc->printTrail('schema');
		$misc->printTitle($lang['strcreateview'], 'pg.view.create');
		$misc->printMsg($msg);

		echo "<div class=\"ppg-panel\">\n<form action=\"views.php\" method=\"post\">\n<div class=\"table-wrap\"><table style=\"width: 100%\">\n";
		echo "\t<tr><th class=\"data left required\">{$lang['strname']}</th><td class=\"data1\"><input name=\"formView\" size=\"32\" maxlength=\"{$data->_maxNameLen}\" value=\"", htmlspecialchars($_REQUEST['formView'], ENT_QUOTES, 'UTF-8'), "\" /></td></tr>\n";
		echo "\t<tr><th class=\"data left required\">{$lang['strdefinition']}</th><td class=\"data1\"><textarea class=\"sql-editor\" rows=\"10\" cols=\"50\" name=\"formDefinition\">", htmlspecialchars($_REQUEST['formDefinition'], ENT_QUOTES, 'UTF-8'), "</textarea></td></tr>\n";
		echo "\t<tr><th class=\"data left\">{$lang['strcomment']}</th><td class=\"data1\"><textarea name=\"formComment\" rows=\"3\" cols=\"32\">", htmlspecialchars($_REQUEST['formComment'], ENT_QUOTES, 'UTF-8'), "</textarea></td></tr>\n";
		echo "</table></div>\n";
		echo "<div class=\"ppg-actions\"><input type=\"hidden\" name=\"action\" value=\"save_create\" />\n";
		echo $misc->form;
		echo "<input type=\"submit\" value=\"{$lang['strcreate']}\" />\n";
		echo "<input type=\"submit\" name=\"cancel\" value=\"{$lang['strcancel']}\" /></div>\n";
		echo "</form>\n</div>\n";
	}

	function doSaveCreate() {
		global $data, $lang, $_reload_browser;
		if ($_POST['formView'] == '') doCreate($lang['strviewneedsname']);
		elseif ($_POST['formDefinition'] == '') doCreate($lang['strviewneedsdef']);
		else {
			$status = $data->createView($_POST['formView'], $_POST['formDefinition'], false, $_POST['formComment']);
			if ($status == 0) { $_reload_browser = true; doDefault($lang['strviewcreated']); }
			else doCreate($lang['strviewcreatedbad']);
		}
	}

	function doSaveCreateWiz() {
		global $data, $lang, $_reload_browser;
		if (!strlen($_POST['formView'])) doSetParamsCreate($lang['strviewneedsname']);
		else if (!isset($_POST['formFields']) || !count($_POST['formFields'])) doSetParamsCreate($lang['strviewneedsfields']);
		else {
			$selFields = '';
			if (!empty($_POST['dblFldMeth'])) $tmpHsh = array();

			foreach ($_POST['formFields'] as $curField) {
				$arrTmp = unserialize($curField);
				$data->fieldArrayClean($arrTmp);
				if (!empty($_POST['dblFldMeth'])) {
					if (empty($tmpHsh[$arrTmp['fieldname']])) {
						$selFields .= "\"{$arrTmp['schemaname']}\".\"{$arrTmp['tablename']}\".\"{$arrTmp['fieldname']}\", ";
						$tmpHsh[$arrTmp['fieldname']] = 1;
					} else if ($_POST['dblFldMeth'] == 'rename') {
						$tmpHsh[$arrTmp['fieldname']]++;
						$selFields .= "\"{$arrTmp['schemaname']}\".\"{$arrTmp['tablename']}\".\"{$arrTmp['fieldname']}\" AS \"{$arrTmp['schemaname']}_{$arrTmp['tablename']}_{$arrTmp['fieldname']}{$tmpHsh[$arrTmp['fieldname']]}\", ";
					}
				} else {
					$selFields .= "\"{$arrTmp['schemaname']}\".\"{$arrTmp['tablename']}\".\"{$arrTmp['fieldname']}\", ";
				}
			}

			$selFields = substr($selFields, 0, -2);
			unset($arrTmp, $tmpHsh);
			$linkFields = '';

			if (is_array($_POST['formLink'])) {
				$arrLinks = array();
				foreach ($_POST['formLink'] as $curLink) {
					if (strlen($curLink['leftlink']) && strlen($curLink['rightlink']) && strlen($curLink['operator'])) {
						$arrLinks[] = $curLink;
					}
				}
				$count = sizeof($arrLinks);
				$arrJoined = array();
				$arrUsedTbls = array();

				if ($count > 0) {
					$j = 0;
					while ($j < $count) {
						foreach ($arrLinks as $curLink) {
							$arrLeftLink = unserialize($curLink['leftlink']);
							$arrRightLink = unserialize($curLink['rightlink']);
							$data->fieldArrayClean($arrLeftLink);
							$data->fieldArrayClean($arrRightLink);

							$tbl1 = "\"{$arrLeftLink['schemaname']}\".\"{$arrLeftLink['tablename']}\"";
							$tbl2 = "\"{$arrRightLink['schemaname']}\".\"{$arrRightLink['tablename']}\"";

							if ((!in_array($curLink, $arrJoined) && in_array($tbl1, $arrUsedTbls)) || !count($arrJoined)) {
								$adj_tbl2 = in_array($tbl2, $arrUsedTbls) ? "$tbl2 AS alias_ppa_" . mktime() : $tbl2;
								$linkFields .= strlen($linkFields)
									? "{$curLink['operator']} $adj_tbl2 ON (\"{$arrLeftLink['schemaname']}\".\"{$arrLeftLink['tablename']}\".\"{$arrLeftLink['fieldname']}\" = \"{$arrRightLink['schemaname']}\".\"{$arrRightLink['tablename']}\".\"{$arrRightLink['fieldname']}\") "
									: "$tbl1 {$curLink['operator']} $adj_tbl2 ON (\"{$arrLeftLink['schemaname']}\".\"{$arrLeftLink['tablename']}\".\"{$arrLeftLink['fieldname']}\" = \"{$arrRightLink['schemaname']}\".\"{$arrRightLink['tablename']}\".\"{$arrRightLink['fieldname']}\") ";
								$arrJoined[] = $curLink;
								if (!in_array($tbl1, $arrUsedTbls)) $arrUsedTbls[] = $tbl1;
								if (!in_array($tbl2, $arrUsedTbls)) $arrUsedTbls[] = $tbl2;
							}
						}
						$j++;
					}
				}
			}

			if (!strlen($linkFields)) {
				foreach ($_POST['formTables'] as $curTable) {
					$arrTmp = unserialize($curTable);
					$data->fieldArrayClean($arrTmp);
					$linkFields .= strlen($linkFields) ? ", \"{$arrTmp['schemaname']}\".\"{$arrTmp['tablename']}\"" : "\"{$arrTmp['schemaname']}\".\"{$arrTmp['tablename']}\"";
				}
			}

			$addConditions = '';
			if (is_array($_POST['formCondition'])) {
				foreach ($_POST['formCondition'] as $curCondition) {
					if (strlen($curCondition['field']) && strlen($curCondition['txt'])) {
						$arrTmp = unserialize($curCondition['field']);
						$data->fieldArrayClean($arrTmp);
						$addConditions .= strlen($addConditions)
							? " AND \"{$arrTmp['schemaname']}\".\"{$arrTmp['tablename']}\".\"{$arrTmp['fieldname']}\" {$curCondition['operator']} '{$curCondition['txt']}' "
							: " \"{$arrTmp['schemaname']}\".\"{$arrTmp['tablename']}\".\"{$arrTmp['fieldname']}\" {$curCondition['operator']} '{$curCondition['txt']}' ";
					}
				}
			}

			$viewQuery = "SELECT $selFields FROM $linkFields ";
			if (strlen($addConditions)) $viewQuery .= ' WHERE ' . $addConditions;

			$status = $data->createView($_POST['formView'], $viewQuery, false, $_POST['formComment']);
			if ($status == 0) { $_reload_browser = true; doDefault($lang['strviewcreated']); }
			else doSetParamsCreate($lang['strviewcreatedbad']);
		}
	}

	function doDefault($msg = '') {
		global $data, $misc, $lang;

		$misc->printTrail('schema');
		$misc->printTabs('schema', 'views');
		$misc->printMsg($msg);

		$views = $data->getViews();

		$columns = array(
			'view' => array('title' => $lang['strview'], 'field' => field('relname'), 'url' => "redirect.php?subject=view&amp;{$misc->href}&amp;", 'vars' => array('view' => 'relname')),
			'owner' => array('title' => $lang['strowner'], 'field' => field('relowner')),
			'actions' => array('title' => $lang['stractions']),
			'comment' => array('title' => $lang['strcomment'], 'field' => field('relcomment')),
		);

		$actions = array(
			'multiactions' => array('keycols' => array('view' => 'relname'), 'url' => 'views.php'),
			'browse' => array('content' => $lang['strbrowse'], 'attr' => array('href' => array('url' => 'display.php', 'urlvars' => array('action' => 'confselectrows', 'subject' => 'view', 'return' => 'schema', 'view' => field('relname'))))),
			'select' => array('content' => $lang['strselect'], 'attr' => array('href' => array('url' => 'views.php', 'urlvars' => array('action' => 'confselectrows', 'view' => field('relname'))))),
			'alter' => array('content' => $lang['stralter'], 'attr' => array('href' => array('url' => 'viewproperties.php', 'urlvars' => array('action' => 'confirm_alter', 'view' => field('relname'))))),
			'drop' => array('multiaction' => 'confirm_drop', 'content' => $lang['strdrop'], 'attr' => array('href' => array('url' => 'views.php', 'urlvars' => array('action' => 'confirm_drop', 'view' => field('relname'))))),
		);

		$misc->printTable($views, $columns, $actions, 'views-views', $lang['strnoviews']);

		$navlinks = array(
			'create' => array('attr' => array('href' => array('url' => 'views.php', 'urlvars' => array('action' => 'create', 'server' => $_REQUEST['server'], 'database' => $_REQUEST['database'], 'schema' => $_REQUEST['schema']))), 'content' => $lang['strcreateview']),
			'createwiz' => array('attr' => array('href' => array('url' => 'views.php', 'urlvars' => array('action' => 'wiz_create', 'server' => $_REQUEST['server'], 'database' => $_REQUEST['database'], 'schema' => $_REQUEST['schema']))), 'content' => $lang['strcreateviewwiz'])
		);
		$misc->printNavLinks($navlinks, 'views-views', get_defined_vars());
	}

	function doTree() {
		global $misc, $data;
		$views = $data->getViews();
		$reqvars = $misc->getRequestVars('view');
		$attrs = array(
			'text' => field('relname'),
			'icon' => 'View',
			'iconAction' => url('display.php', $reqvars, array('view' => field('relname'))),
			'toolTip' => field('relcomment'),
			'action' => url('redirect.php', $reqvars, array('view' => field('relname'))),
			'branch' => url('views.php', $reqvars, array('action' => 'subtree', 'view' => field('relname')))
		);
		$misc->printTree($views, $attrs, 'views');
		exit;
	}

	function doSubTree() {
		global $misc, $data;
		$tabs = $misc->getNavTabs('view');
		$items = $misc->adjustTabsForTree($tabs);
		$reqvars = $misc->getRequestVars('view');
		$attrs = array(
			'text' => field('title'),
			'icon' => field('icon'),
			'action' => url(field('url'), $reqvars, field('urlvars'), array('view' => $_REQUEST['view'])),
			'branch' => ifempty(field('branch'), '', url(field('url'), field('urlvars'), $reqvars, array('action' => 'tree', 'view' => $_REQUEST['view']))),
		);
		$misc->printTree($items, $attrs, 'view');
		exit;
	}

	if ($action == 'tree') doTree();
	if ($action == 'subtree') doSubTree();

	$misc->printHeader($lang['strviews'], _viewsHeadExtra());
	$misc->printBody();

	if (isset($_REQUEST['cancel'])) $action = '';

	switch ($action) {
		case 'selectrows': if (!isset($_REQUEST['cancel'])) doSelectRows(false); else doDefault(); break;
		case 'confselectrows': doSelectRows(true); break;
		case 'save_create_wiz': if (isset($_REQUEST['cancel'])) doDefault(); else doSaveCreateWiz(); break;
		case 'wiz_create': doWizardCreate(); break;
		case 'set_params_create': if (isset($_POST['cancel'])) doDefault(); else doSetParamsCreate(); break;
		case 'save_create': if (isset($_REQUEST['cancel'])) doDefault(); else doSaveCreate(); break;
		case 'create': doCreate(); break;
		case 'drop': if (isset($_POST['drop'])) doDrop(false); else doDefault(); break;
		case 'confirm_drop': doDrop(true); break;
		default: doDefault(); break;
	}

	$misc->printFooter();
?>
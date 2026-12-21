<?php

	/**
	 * Intro screen
	 *
	 * $Id: intro.php,v 1.19 2007/07/12 19:26:22 xzilla Exp $
	 */

	// Include application functions (no db conn)
	$_no_db_connection = true;
	include_once('./libraries/lib.inc.php');
	include_once('./themes/themes.php');

	$misc->printHeader('', '
		<style type="text/css">
			.intro-hero { margin: 0 0 14px; font-size: 20px; font-weight: 600; color: var(--text-main, #1e293b); }
			.ppg-panel { background: var(--bg-surface, #fff); border: 1px solid var(--border-subtle, #e2e8f0); border-radius: var(--radius-md, 10px); padding: 14px 16px; margin-bottom: 14px; box-shadow: var(--shadow-sm, 0 1px 2px rgba(15,23,42,.06)); }
			.intro-links { list-style: none; margin: 10px 0 0; padding: 0; display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 8px; }
			.intro-links li { background: var(--bg-sidebar, #f8fafc); border: 1px solid var(--border-subtle, #e2e8f0); border-radius: var(--radius-sm, 6px); padding: 9px 12px; font-weight: 500; }
			.intro-links li:hover { border-color: var(--accent, #2563eb); background: var(--accent-soft, #eff6ff); }
		</style>');
	$misc->printBody();

	$misc->printTrail('root');
	$misc->printTabs('root', 'intro');
?>

<h1 class="intro-hero"><?php echo htmlspecialchars("{$appName} {$appVersion} (PHP " . phpversion() . ')', ENT_QUOTES, 'UTF-8'); ?></h1>

<div class="ppg-panel">
	<form method="get" action="intro.php">
		<div class="table-wrap">
			<table>
				<tr class="data1">
					<th class="data"><?php echo htmlspecialchars($lang['strlanguage'], ENT_QUOTES, 'UTF-8'); ?></th>
					<td>
						<select name="language" onchange="this.form.submit()">
						<?php
						$language = isset($_SESSION['webdbLanguage']) ? $_SESSION['webdbLanguage'] : 'english';
						foreach ($appLangFiles as $k => $v) {
							$label = html_entity_decode((string)$v, ENT_QUOTES, 'UTF-8');
							echo "\t\t\t\t\t\t\t<option value=\"", htmlspecialchars((string)$k, ENT_QUOTES, 'UTF-8', false), "\"",
								($k == $language) ? ' selected="selected"' : '',
								">", htmlspecialchars($label, ENT_QUOTES, 'UTF-8'), "</option>\n";
						}
						?>
						</select>
					</td>
				</tr>
				<tr class="data2">
					<th class="data"><?php echo htmlspecialchars($lang['strtheme'], ENT_QUOTES, 'UTF-8'); ?></th>
					<td>
						<select name="theme" onchange="this.form.submit()">
						<?php
						foreach ($appThemes as $k => $v) {
							echo "\t\t\t\t\t\t\t<option value=\"", htmlspecialchars($k, ENT_QUOTES, 'UTF-8'), "\"",
								($k == $conf['theme']) ? ' selected="selected"' : '',
								">", htmlspecialchars($v, ENT_QUOTES, 'UTF-8'), "</option>\n";
						}
						?>
						</select>
					</td>
				</tr>
			</table>
		</div>
		<noscript><div class="ppg-actions"><input type="submit" value="<?php echo htmlspecialchars($lang['stralter'], ENT_QUOTES, 'UTF-8'); ?>" /></div></noscript>
	</form>
</div>

<div class="ppg-panel">
	<p><?php echo $lang['strintro']; ?></p>

	<ul class="intro intro-links">
		<li><a href="http://phppgadmin.sourceforge.net/"><?php echo htmlspecialchars($lang['strppahome'], ENT_QUOTES, 'UTF-8'); ?></a></li>
		<li><a href="<?php echo htmlspecialchars($lang['strpgsqlhome_url'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($lang['strpgsqlhome'], ENT_QUOTES, 'UTF-8'); ?></a></li>
		<li><a href="http://sourceforge.net/tracker/?group_id=37132&amp;atid=418980"><?php echo htmlspecialchars($lang['strreportbug'], ENT_QUOTES, 'UTF-8'); ?></a></li>
		<li><a href="<?php echo htmlspecialchars($lang['strviewfaq_url'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($lang['strviewfaq'], ENT_QUOTES, 'UTF-8'); ?></a></li>
		<li><a target="_top" href="tests/selenium/selenium-lib/core/TestRunner.html?test=..%2F..%2FTestSuite.php&resultsUrl=..%2FpostResults">Selenium tests</a></li>
	</ul>
</div>

<?php
	if (isset($_GET['language'])) $_reload_browser = true;
	$misc->printFooter();
?>
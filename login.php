<?php

	/**
	 * Login screen
	 *
	 * $Id: login.php,v 1.38 2007/09/04 19:39:48 ioguix Exp $
	 */
	global $conf, $plugin_manager;

	// This needs to be an include once to prevent lib.inc.php infinite recursive includes.
	require_once('./libraries/lib.inc.php');

	if (!isset($plugin_manager))
		$plugin_manager = new PluginManager($_SESSION['webdbLanguage']);

	$misc->printHeader($lang['strlogin'], '
		<style type="text/css">
			.login-shell { max-width: 460px; margin: 18px auto; background: var(--bg-surface, #fff); border: 1px solid var(--border-subtle, #e2e8f0); border-radius: var(--radius-md, 10px); padding: 18px 20px; box-shadow: var(--shadow-sm, 0 1px 2px rgba(15,23,42,.06)); }
			.login-table { width: 100%; border-collapse: separate; border-spacing: 0 8px; }
			.login-table td:first-child { font-weight: 600; color: var(--text-muted, #475569); padding-right: 12px; white-space: nowrap; }
			.login-table input[type="text"], .login-table input[type="password"] { width: 100%; }
			.login-actions { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; margin-top: 12px; }
		</style>');
	$misc->printBody();
	$misc->printTrail('root');

	$server_info = $misc->getServerInfo($_REQUEST['server']);

	$misc->printTitle(sprintf($lang['strlogintitle'], $server_info['desc']));

	if (isset($msg)) $misc->printMsg($msg);

	$md5_server = md5($_REQUEST['server']);
?>

<div class="login-shell">
	<form id="login_form" action="redirect.php" method="post" name="login_form">
	<?php
		if (!empty($_POST)) $vars =& $_POST;
		else $vars =& $_GET;
		foreach ($vars as $key => $val) {
			if (substr($key, 0, 5) == 'login') continue;
			echo "<input type=\"hidden\" name=\"", htmlspecialchars($key, ENT_QUOTES, 'UTF-8'), "\" value=\"", htmlspecialchars($val, ENT_QUOTES, 'UTF-8'), "\" />\n";
		}
	?>
		<input type="hidden" name="loginServer" value="<?php echo htmlspecialchars($_REQUEST['server'], ENT_QUOTES, 'UTF-8'); ?>" />
		<table class="login-table" border="0" cellpadding="5" cellspacing="3">
			<tr>
				<td><?php echo $lang['strusername']; ?></td>
				<td><input type="text" name="loginUsername" value="<?php if (isset($_POST['loginUsername'])) echo htmlspecialchars($_POST['loginUsername'], ENT_QUOTES, 'UTF-8'); ?>" size="24" autocomplete="username" /></td>
			</tr>
			<tr>
				<td><?php echo $lang['strpassword']; ?></td>
				<td><input id="loginPassword" type="password" name="loginPassword_<?php echo $md5_server; ?>" size="24" autocomplete="current-password" /></td>
			</tr>
		</table>
	<?php if (sizeof($conf['servers']) > 1) : ?>
		<p><input type="checkbox" id="loginShared" name="loginShared" <?php echo isset($_POST['loginShared']) ? 'checked="checked"' : '' ?> /><label for="loginShared"><?php echo $lang['strtrycred'] ?></label></p>
	<?php endif; ?>
		<div class="login-actions">
			<input type="submit" name="loginSubmit" value="<?php echo htmlspecialchars($lang['strlogin'], ENT_QUOTES, 'UTF-8'); ?>" />
		</div>
	</form>
</div>

<script type="text/javascript">
	var uname = document.login_form.loginUsername;
	var pword = document.login_form.loginPassword_<?php echo $md5_server; ?>;
	if (uname.value == "") {
		uname.focus();
	} else {
		pword.focus();
	}
</script>

<?php
	$misc->printFooter();
?>
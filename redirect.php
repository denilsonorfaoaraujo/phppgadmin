<?php
	$subject = isset($_REQUEST['subject']) ? $_REQUEST['subject'] : 'root';

	if ($subject == 'root') {
		$_no_db_connection = true;
	}

	include_once('./libraries/lib.inc.php');

	$url = $misc->getLastTabURL($subject);

	// Load query vars into superglobal arrays
	if (isset($url['urlvars'])) {
		$urlvars = array();

		foreach ($url['urlvars'] as $k => $urlvar) {
			$urlvars[$k] = value($urlvar, $_REQUEST);
		}

		// Legacy magic_quotes_gpc guard kept for compatibility with older runtimes
		if (function_exists('get_magic_quotes_gpc') && @get_magic_quotes_gpc()) {
			$misc->stripVar($urlvars);
		}

		$_REQUEST = array_merge($_REQUEST, $urlvars);
		$_GET     = array_merge($_GET, $urlvars);
	}

	require $url['url'];
?>
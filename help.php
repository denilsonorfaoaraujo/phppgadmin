<?php

	/**
	 * Help page redirection/browsing.
	 *
	 * $Id: help.php,v 1.3 2006/12/31 16:21:26 soranzo Exp $
	 */

	// Include application functions
	include_once('./libraries/lib.inc.php');

	$action = (isset($_REQUEST['action'])) ? $_REQUEST['action'] : '';

	function _helpHeadExtra() {
		return '
		<style type="text/css">
			.ppg-panel { background: var(--bg-surface, #fff); border: 1px solid var(--border-subtle, #e2e8f0); border-radius: var(--radius-md, 10px); padding: 14px 16px; margin-bottom: 12px; box-shadow: var(--shadow-sm, 0 1px 2px rgba(15,23,42,.06)); }
			.help-index dt { font-weight: 600; margin-top: 10px; color: var(--text-primary, #0f172a); }
			.help-index dd { margin: 2px 0 0 16px; }
			.help-list { margin: 0; padding-left: 20px; line-height: 1.7; }
		</style>';
	}

	function doDefault() {
		global $data, $lang;

		if (isset($_REQUEST['help'])) {
			$url = $data->getHelp($_REQUEST['help']);

			if (is_array($url)) {
				doChoosePage($url);
				return;
			}

			if ($url) {
				$safeUrl = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
				header("Location: {$url}");
				echo "<!DOCTYPE html><html><head><meta charset=\"utf-8\"><title>Redirect</title></head><body><a href=\"{$safeUrl}\">{$safeUrl}</a></body></html>";
				exit;
			}
		}

		doBrowse($lang['strinvalidhelppage']);
	}

	function doBrowse($msg = '') {
		global $misc, $data, $lang;

		$misc->printHeader($lang['strhelppagebrowser'], _helpHeadExtra());
		$misc->printBody();

		$misc->printTitle($lang['strselecthelppage']);
		$misc->printMsg($msg);

		echo "<div class=\"ppg-panel\">\n<dl class=\"help-index\">\n";

		$pages = $data->getHelpPages();
		foreach ($pages as $page => $dummy) {
			echo "<dt>", htmlspecialchars($page, ENT_QUOTES, 'UTF-8'), "</dt>\n";

			$urls = $data->getHelp($page);
			if (!is_array($urls)) $urls = array($urls);
			foreach ($urls as $url) {
				$safeUrl = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
				echo "<dd><a href=\"{$safeUrl}\" target=\"_blank\" rel=\"noopener noreferrer\">{$safeUrl}</a></dd>\n";
			}
		}

		echo "</dl>\n</div>\n";

		$misc->printFooter();
	}

	function doChoosePage($urls) {
		global $misc, $lang;

		$misc->printHeader($lang['strhelppagebrowser'], _helpHeadExtra());
		$misc->printBody();

		$misc->printTitle($lang['strselecthelppage']);

		echo "<div class=\"ppg-panel\">\n<ul class=\"help-list\">\n";
		foreach ($urls as $url) {
			$safeUrl = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
			echo "<li><a href=\"{$safeUrl}\" target=\"_blank\" rel=\"noopener noreferrer\">{$safeUrl}</a></li>\n";
		}
		echo "</ul>\n</div>\n";

		$misc->printFooter();
	}

	switch ($action) {
		case 'browse':
			doBrowse();
			break;
		default:
			doDefault();
			break;
	}
?>
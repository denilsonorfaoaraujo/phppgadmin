<?php
	/**
	 * Does an export of a database, schema, or table (via pg_dump)
	 * to the screen or as a download.
	 *
	 * $Id: dbexport.php,v 1.22 2007/03/25 03:15:09 xzilla Exp $
	 */

	if (!ini_get('safe_mode')) set_time_limit(0);

	$_no_output = true;
	$f_schema = $f_object = '';
	include_once('./libraries/lib.inc.php');

	$dumpall = ($_REQUEST['subject'] == 'server');

	if ($misc->isDumpEnabled($dumpall)) {
		$server_info = $misc->getServerInfo();
		$exe = $misc->escapeShellCmd($server_info[$dumpall ? 'pg_dumpall_path' : 'pg_dump_path']);

		$version = array();
		preg_match("/(\d+(?:\.\d+)?)(?:\.\d+)?.*$/", exec($exe . " --version"), $version);

		if (empty($version)) {
			$msg = $dumpall
				? sprintf($lang['strbadpgdumpallpath'], htmlspecialchars($server_info['pg_dumpall_path'], ENT_QUOTES, 'UTF-8'))
				: sprintf($lang['strbadpgdumppath'], htmlspecialchars($server_info['pg_dump_path'], ENT_QUOTES, 'UTF-8'));
			echo $msg;
			exit;
		}

		switch ($_REQUEST['output']) {
			case 'show':
				header('Content-Type: text/plain; charset=utf-8');
				break;
			case 'download':
				if (strstr($_SERVER['HTTP_USER_AGENT'], 'MSIE') && isset($_SERVER['HTTPS'])) {
					header('Content-Type: text/plain; charset=utf-8');
				} else {
					header('Content-Type: application/download');
					header('Content-Disposition: attachment; filename=dump.sql');
				}
				break;
			case 'gzipped':
				header('Content-Type: application/download');
				header('Content-Disposition: attachment; filename=dump.sql.gz');
				break;
		}

		putenv('PGPASSWORD=' . $server_info['password']);
		putenv('PGUSER=' . $server_info['username']);
		if (!empty($server_info['host'])) putenv('PGHOST=' . $server_info['host']);
		if (!empty($server_info['port'])) putenv('PGPORT=' . $server_info['port']);

		$cmd = $exe;

		if (isset($_REQUEST['schema'])) {
			$f_schema = $_REQUEST['schema'];
			$data->fieldClean($f_schema);
		}

		switch ($_REQUEST['subject']) {
			case 'schema':
				$cmd .= " -n " . $misc->escapeShellArg("\"{$f_schema}\"");
				break;
			case 'table':
			case 'view':
				$f_object = $_REQUEST[$_REQUEST['subject']];
				$data->fieldClean($f_object);
				if (((float)$version[1]) >= 8.2) {
					$cmd .= " -t " . $misc->escapeShellArg("\"{$f_schema}\".\"{$f_object}\"");
				} else {
					$cmd .= " -t " . $misc->escapeShellArg($f_object) . " -n " . $misc->escapeShellArg($f_schema);
				}
				break;
		}

		if ($_REQUEST['output'] == 'gzipped' && !$dumpall) {
			$cmd .= " -Z 9";
		}

		switch ($_REQUEST['what']) {
			case 'dataonly':
				$cmd .= ' -a';
				if ($_REQUEST['d_format'] == 'sql') $cmd .= ' --inserts';
				elseif (isset($_REQUEST['d_oids'])) $cmd .= ' -o';
				break;
			case 'structureonly':
				$cmd .= ' -s';
				if (isset($_REQUEST['s_clean'])) $cmd .= ' -c';
				break;
			case 'structureanddata':
				if ($_REQUEST['sd_format'] == 'sql') $cmd .= ' --inserts';
				elseif (isset($_REQUEST['sd_oids'])) $cmd .= ' -o';
				if (isset($_REQUEST['sd_clean'])) $cmd .= ' -c';
				break;
		}

		if (!$dumpall) {
			putenv('PGDATABASE=' . $_REQUEST['database']);
		}

		passthru($cmd);
	}
?>
<?php

	ob_start();

	header('Content-Type: application/json; charset=UTF-8');
	header('Cache-Control: no-store, no-cache, must-revalidate');

	$respondJson = static function (int $status, array $payload): void {
		if (ob_get_level() > 0) {
			ob_end_clean();
		}
		http_response_code($status);
		echo json_encode($payload, JSON_UNESCAPED_UNICODE);
		exit;
	};

	register_shutdown_function(static function () use ($respondJson): void {
		$err = error_get_last();
		if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
			$respondJson(500, [
				'error'   => 'Fatal PHP error in sql_autocomplete.php',
				'details' => $err['message'],
			]);
		}
	});

	if (session_status() !== PHP_SESSION_ACTIVE) {
		session_name('PPA_ID');
		@session_start();
	}

	// Extrai server / database / schema de GET, POST, Referer ou sessão
	$refererQuery = [];
	if (!empty($_SERVER['HTTP_REFERER'])) {
		$parsedQuery = parse_url((string)$_SERVER['HTTP_REFERER'], PHP_URL_QUERY);
		if (is_string($parsedQuery) && $parsedQuery !== '') {
			parse_str($parsedQuery, $refererQuery);
		}
	}

	$server = $_GET['server'] ?? $_POST['server'] ?? ($refererQuery['server'] ?? '');
	if ($server === '' && !empty($_SESSION['webdbServer']) && is_array($_SESSION['webdbServer'])) {
		$keys = array_keys($_SESSION['webdbServer']);
		if (!empty($keys)) {
			$server = (string)$keys[0];
		}
	}

	if ($server !== '') {
		$_REQUEST['server'] = (string)$server;
		$_GET['server']     = (string)$server;
	} else {
		$respondJson(400, [
			'error'   => 'No server supplied',
			'schemas' => [],
			'tables'  => [],
			'columns' => [],
		]);
	}

	$database = $_GET['database'] ?? $_POST['database'] ?? ($refererQuery['database'] ?? ($_SESSION['webdbLastDatabase'] ?? ''));
	if ($database !== '') {
		$_REQUEST['database'] = (string)$database;
		$_GET['database']     = (string)$database;
	}

	$schemaParam = $_GET['schema'] ?? $_POST['schema'] ?? ($refererQuery['schema'] ?? '');
	if ($schemaParam !== '' && !isset($_GET['schema'])) {
		$_GET['schema'] = (string)$schemaParam;
	}

	$includeApp = true;
	require_once('./libraries/lib.inc.php');

	$capturedOutput = ob_get_level() > 0 ? ob_get_contents() : '';
	if (!isset($data) || !is_object($data)) {
		$respondJson(401, [
			'error'   => 'Not connected',
			'details' => trim(strip_tags((string)$capturedOutput)),
			'schemas' => [],
			'tables'  => [],
			'columns' => [],
		]);
	}

	// Schemas visíveis
	$schemas = [];
	$rsSchemas = $data->getSchemas();
	if ($rsSchemas && !$rsSchemas->EOF) {
		while (!$rsSchemas->EOF) {
			$name = $rsSchemas->fields['nspname'] ?? '';
			if ($name !== '' && !in_array($name, ['pg_toast', 'pg_temp_1', 'pg_toast_temp_1'], true)) {
				$schemas[] = $name;
			}
			$rsSchemas->MoveNext();
		}
	}

	$schemaFilter = isset($_GET['schema']) ? trim((string)$_GET['schema']) : '';
	$tableFilter  = isset($_GET['table'])  ? trim((string)$_GET['table'])  : '';

	// Tabelas (opcionalmente filtradas por schema)
	$tables = [];
	if ($schemaFilter !== '' && $tableFilter === '') {
		$sql = "
			SELECT table_schema, table_name, table_type
			FROM information_schema.tables
			WHERE table_schema = " . $data->conn->qstr($schemaFilter) . "
			ORDER BY table_name
		";
		$rs = $data->conn->Execute($sql);
		if ($rs) {
			while (!$rs->EOF) {
				$tables[] = [
					'schema' => $rs->fields['table_schema'],
					'name'   => $rs->fields['table_name'],
					'type'   => $rs->fields['table_type'],
				];
				$rs->MoveNext();
			}
		}
	}

	// Colunas de uma tabela específica
	$columns = [];
	if ($tableFilter !== '') {
		$targetSchema = $schemaFilter !== '' ? $schemaFilter : 'public';
		$sql = "
			SELECT column_name, data_type
			FROM information_schema.columns
			WHERE table_schema = " . $data->conn->qstr($targetSchema) . "
			  AND table_name   = " . $data->conn->qstr($tableFilter) . "
			ORDER BY ordinal_position
		";
		$rs = $data->conn->Execute($sql);
		if ($rs) {
			while (!$rs->EOF) {
				$columns[] = [
					'name' => $rs->fields['column_name'],
					'type' => $rs->fields['data_type'],
				];
				$rs->MoveNext();
			}
		}
	}

	$respondJson(200, [
		'schemas' => $schemas,
		'tables'  => $tables,
		'columns' => $columns,
	]);
	
?>
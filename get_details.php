<?php
	header('Content-Type: application/json');

	include "pg_connect.php";

	// Validate required parameter
	if (!isset($_REQUEST['pid']) || trim($_REQUEST['pid']) === '') {
		http_response_code(400);
		echo json_encode(['error' => 'Missing required parameter: pid']);
		exit;
	}

	$pid = trim($_REQUEST['pid']);
	$data = [];

	// Use prepared statements to prevent SQL injection
	$result = pg_prepare($link, "sheet_query", "SELECT sheet FROM datasheet WHERE pid = $1");
	if ($result === false) {
		http_response_code(500);
		echo json_encode(['error' => 'Database error: failed to prepare query']);
		exit;
	}

	$result = pg_execute($link, "sheet_query", array($pid));
	if ($result === false) {
		http_response_code(500);
		echo json_encode(['error' => 'Database error: failed to execute query']);
		exit;
	}
	$row = pg_fetch_assoc($result);
	$data['sheet'] = $row;

	$result = pg_prepare($link, "history_query", "SELECT date, status, agent FROM history WHERE pid = $1 ORDER BY date");
	if ($result === false) {
		http_response_code(500);
		echo json_encode(['error' => 'Database error: failed to prepare history query']);
		exit;
	}

	$result = pg_execute($link, "history_query", array($pid));
	if ($result === false) {
		http_response_code(500);
		echo json_encode(['error' => 'Database error: failed to execute history query']);
		exit;
	}
	while($row = pg_fetch_assoc($result)) {
		$data['history'][] = $row;
	}

	$result = pg_prepare($link, "recovery_query", "SELECT year, TRIM(recoverytext) AS recoverytext FROM recovery WHERE pid = $1 ORDER BY year DESC");
	if ($result === false) {
		http_response_code(500);
		echo json_encode(['error' => 'Database error: failed to prepare recovery query']);
		exit;
	}

	$result = pg_execute($link, "recovery_query", array($pid));
	if ($result === false) {
		http_response_code(500);
		echo json_encode(['error' => 'Database error: failed to execute recovery query']);
		exit;
	}
	while($row = pg_fetch_assoc($result)) {
		$data['recovery'][] = $row;
	}

	$a = [];
	$a[] = $data;
	echo json_encode($a);


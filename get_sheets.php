<?php
	header('Content-Type: application/json');
	header('Access-Control-Allow-Origin: *');

	include "pg_connect.php";

	if (!isset($_REQUEST['lat']) || !isset($_REQUEST['lng'])) {
		http_response_code(400);
		echo json_encode(['error' => 'Missing required parameters: lat and lng']);
		exit;
	}

	$lat = floatval($_REQUEST['lat']);
	$lng = floatval($_REQUEST['lng']);

	if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
		http_response_code(400);
		echo json_encode(['error' => 'Invalid coordinates: lat must be -90 to 90, lng must be -180 to 180']);
		exit;
	}

	$includeNotFound = isset($_REQUEST['notFound']) && $_REQUEST['notFound'] === 'true';

	$data = [];

	$selectCols = "pid, loc[1] AS lat, loc[0] AS lng, ROUND(altitude::numeric,2) AS altitude, RTRIM(alt_type) AS altType, county, state, RTRIM(stab) AS stab, TRIM(desig) AS desig, quad, marker_type AS markerType, s.setting AS setting, TRIM(stamping) AS stamping, TRIM(hord) AS hord, TRIM(vord) AS vord, TRIM(horz_type) AS horzType, satellite, TRIM(magnetic) AS magnetic, gravity, laplace, score * 10 AS score, d.not_found AS notFound";
	$fromJoin = "FROM datasheet d, setting s WHERE s.id = nullif(d.setting, '')::int";
	$orderLimit = "ORDER BY loc <-> point(\$1,\$2) LIMIT 30";

	if ($includeNotFound) {
		$sql = "SELECT $selectCols $fromJoin $orderLimit";
	} else {
		$sql = "SELECT $selectCols $fromJoin AND d.not_found = false $orderLimit";
	}

	$result = pg_prepare($link, "sheets_query", $sql);
	if ($result === false) {
		http_response_code(500);
		echo json_encode(['error' => 'Database error: failed to prepare query']);
		exit;
	}

	$result = pg_execute($link, "sheets_query", array($lng, $lat));
	if ($result === false) {
		http_response_code(500);
		echo json_encode(['error' => 'Database error: failed to execute query']);
		exit;
	}

	while($row = pg_fetch_assoc($result)) {
		$row['notFound'] = ($row['notfound'] === 't'); unset($row['notfound']);
		$data[] = $row;
	}
	echo json_encode($data, JSON_NUMERIC_CHECK);

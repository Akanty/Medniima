<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=86400');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
	http_response_code(405);
	header('Allow: GET');
	echo json_encode(array('error' => 'Only GET requests are supported.'));
	exit();
}

$dataPath = __DIR__ . '/nigeria-state-lgas.json';
if (!is_readable($dataPath)) {
	error_log('Nigeria state/LGA data file is not readable.');
	http_response_code(500);
	echo json_encode(array('error' => 'Location data is temporarily unavailable.'));
	exit();
}

$locationData = file_get_contents($dataPath);
$decodedData = $locationData === false ? null : json_decode($locationData, true);
$validData = is_array($decodedData)
	&& is_array($decodedData['states'] ?? null)
	&& count($decodedData['states']) === 37
	&& is_array($decodedData['lgas'] ?? null)
	&& count($decodedData['lgas']) === 37;
if (!$validData) {
	error_log('Nigeria state/LGA data file is invalid.');
	http_response_code(500);
	echo json_encode(array('error' => 'Location data is temporarily unavailable.'));
	exit();
}

echo $locationData;

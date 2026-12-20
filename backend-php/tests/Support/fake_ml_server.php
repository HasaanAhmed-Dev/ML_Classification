<?php
// Router script for `php -S`: a tiny stand-in for the Flask ML service used by CurlMlClientTest.
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
header('Content-Type: application/json');
if ($path === '/health') {
    echo json_encode(['status' => 'ok', 'model' => 'fake']);
} elseif ($path === '/predict' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $in = json_decode((string) file_get_contents('php://input'), true);
    if (!is_array($in) || !isset($in['x'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Input schema mismatch', 'missing' => ['x'], 'extra' => []]);
    } else {
        echo json_encode(['prediction' => 'Benign', 'confidence' => 0.75, 'probabilities' => ['Benign' => 0.75], 'received' => count($in)]);
    }
} elseif ($path === '/broken/health') {
    echo 'this is not json';
} else {
    http_response_code(404);
    echo json_encode(['error' => 'Not found']);
}

<?php
declare(strict_types=1);

require __DIR__ . '/../src/Gateway.php';

$mlUrl = getenv('ML_SERVICE_URL') ?: 'http://127.0.0.1:5000';
$corsOrigin = getenv('CORS_ORIGIN') ?: 'http://localhost:4200';
$gateway = new Gateway($mlUrl);

function respond(int $status, array $body): never
{
    http_response_code($status);
    header('Content-Type: application/json');
    header('X-Served-By: php-gateway');
    echo json_encode($body, JSON_UNESCAPED_SLASHES);
    exit;
}

// CORS (only needed when a browser calls this API directly; the Angular dev proxy avoids it).
header('Access-Control-Allow-Origin: ' . $corsOrigin);
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

if ($method === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($path === '/health' && $method === 'GET') {
    [$status, $model] = $gateway->modelHealth();
    $ok = $status === 200 && ($model['status'] ?? '') === 'ok';
    respond($ok ? 200 : 503, [
        'status' => $ok ? 'ok' : 'degraded',
        'gateway' => 'php',
        'php_version' => PHP_VERSION,
        'model_service' => $ok ? 'reachable' : 'unavailable',
        'model' => $model,
    ]);
}

if ($path === '/predict' && $method === 'POST') {
    $started = microtime(true);
    $raw = file_get_contents('php://input') ?: '';
    if (strlen($raw) > Gateway::maxBodyBytes()) {
        respond(413, ['error' => 'Request body too large']);
    }
    $data = json_decode($raw, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        respond(400, ['error' => 'Invalid JSON']);
    }
    $problems = Gateway::validate($data);
    if ($problems !== []) {
        respond(400, ['error' => 'Invalid input', 'problems' => array_slice($problems, 0, 10)]);
    }

    [$status, $result] = $gateway->predict($data);
    $result['gateway'] = 'php';
    // Log only the outcome (never the submitted values).
    error_log(sprintf('predict status=%d class=%s ms=%d', $status, $result['prediction'] ?? '-', (int) ((microtime(true) - $started) * 1000)));
    respond($status, $result);
}

respond(404, ['error' => 'Not found']);

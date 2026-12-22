<?php
// A local stand-in for open.qwiktest.in used by TransportTest (php -S). Echoes what it received.
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path === '/slow') {
    sleep(3);
}
$headers = [];
foreach ($_SERVER as $name => $value) {
    if (str_starts_with($name, 'HTTP_')) {
        $headers[strtolower(str_replace('_', '-', substr($name, 5)))] = $value;
    }
}
if (isset($_SERVER['CONTENT_TYPE'])) {
    $headers['content-type'] = $_SERVER['CONTENT_TYPE'];
}
header('Content-Type: application/json');
header('X-Request-Id: req_local');
header('RateLimit-Remaining: 7');
if ($path === '/v1/missing') {
    http_response_code(404);
    echo json_encode(['error' => ['code' => 'NOT_FOUND', 'message' => 'Not found.', 'request_id' => 'req_404']]);
    return true;
}
if ($path === '/v1/busy') {
    $count = (int) @file_get_contents(sys_get_temp_dir() . '/qt-busy');
    file_put_contents(sys_get_temp_dir() . '/qt-busy', (string) ($count + 1));
    if ($count === 0) {
        http_response_code(503);
        header('Retry-After: 0');
        echo json_encode(['error' => ['code' => 'UNAVAILABLE', 'message' => 'busy', 'request_id' => 'req_503']]);
        return true;
    }
}
echo json_encode([
    'method' => $_SERVER['REQUEST_METHOD'],
    'path' => $path,
    'query' => $_GET,
    'headers' => $headers,
    'body' => file_get_contents('php://input'),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
return true;

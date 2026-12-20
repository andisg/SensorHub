<?php

declare(strict_types=1);

ini_set('display_errors', '0');
ini_set('log_errors', '1');

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$publicRoot = realpath(__DIR__) . DIRECTORY_SEPARATOR;
$publicFile = realpath(__DIR__ . DIRECTORY_SEPARATOR . ltrim($path, '/'));
if ($path !== '/' && $publicFile !== false
    && str_starts_with($publicFile, $publicRoot)
    && is_file($publicFile)) {
    return false;
}

try {
    require dirname(__DIR__) . '/config/bootstrap.php';
    $routes = array_merge(
        require dirname(__DIR__) . '/routes/web.php',
        require dirname(__DIR__) . '/routes/api.php',
    );
} catch (Throwable $exception) {
    error_log('SensorHub application bootstrap failed (' . $exception::class . ').');
    http_response_code(500);
    if (str_starts_with($path, '/api/')) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => 'Internal server error'], JSON_THROW_ON_ERROR);
    } else {
        echo 'Internal server error';
    }
    exit;
}

foreach ($routes as [$routeMethod, $routePath, $handler]) {
    if ($method !== $routeMethod || $path !== $routePath) {
        continue;
    }

    [$controllerName, $action] = explode('@', $handler, 2);
    $controllerClass = 'SensorHub\\Controllers\\' . $controllerName;
    try {
        (new $controllerClass())->{$action}();
    } catch (Throwable $exception) {
        error_log('SensorHub request failed (' . $exception::class . ').');
        http_response_code(500);
        if (str_starts_with($path, '/api/')) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => 'Internal server error'], JSON_THROW_ON_ERROR);
        } else {
            echo 'Internal server error';
        }
    }
    exit;
}

http_response_code(404);
if (str_starts_with($path, '/api/')) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Not found'], JSON_THROW_ON_ERROR);
} else {
    echo 'Not found';
}

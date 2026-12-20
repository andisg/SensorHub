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
    if ($method !== $routeMethod) {
        continue;
    }

    $routeArguments = [];
    $parts = preg_split('/(\{[A-Za-z][A-Za-z0-9_]*\})/', $routePath, -1, PREG_SPLIT_DELIM_CAPTURE);
    $pattern = '#^';
    foreach ($parts as $part) {
        if (preg_match('/^\{([A-Za-z][A-Za-z0-9_]*)\}$/', $part, $parameter)) {
            $routeArguments[] = $parameter[1];
            $pattern .= '(?P<' . $parameter[1] . '>[1-9][0-9]*)';
        } else {
            $pattern .= preg_quote($part, '#');
        }
    }
    $pattern .= '$#D';
    if (!preg_match($pattern, $path, $matches)) {
        continue;
    }

    [$controllerName, $action] = explode('@', $handler, 2);
    $controllerClass = 'SensorHub\\Controllers\\' . $controllerName;
    try {
        $arguments = array_map(static fn (string $name): int => (int) $matches[$name], $routeArguments);
        (new $controllerClass())->{$action}(...$arguments);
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

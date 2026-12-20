<?php

declare(strict_types=1);

namespace SensorHub\Controllers;

use PDO;
use SensorHub\Database\Connection;
use SensorHub\Services\ApiException;
use SensorHub\Services\JsonResponse;
use Throwable;

abstract class ApiController
{
    protected function handle(callable $operation): void
    {
        try {
            JsonResponse::send(['data' => $operation(fn (): PDO => $this->database())]);
        } catch (ApiException $exception) {
            JsonResponse::send(['error' => $exception->getMessage()], $exception->statusCode);
        } catch (Throwable $exception) {
            error_log('SensorHub API request failed (' . $exception::class . ').');
            JsonResponse::send(['error' => 'Internal server error'], 500);
        }
    }

    protected function positiveIntegerParameter(string $name, ?int $default = null): ?int
    {
        if (!array_key_exists($name, $_GET)) {
            return $default;
        }

        $value = $_GET[$name];
        if (!is_string($value) || !preg_match('/^[0-9]+$/D', $value)) {
            throw new ApiException(400, 'Invalid ' . $name . ' parameter.');
        }

        $integer = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($integer === false) {
            throw new ApiException(400, 'Invalid ' . $name . ' parameter.');
        }

        return $integer;
    }

    private function database(): PDO
    {
        $config = require dirname(__DIR__, 2) . '/config/database.php';
        return Connection::make($config);
    }
}

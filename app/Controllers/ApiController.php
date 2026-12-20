<?php

declare(strict_types=1);

namespace SensorHub\Controllers;

use PDO;
use SensorHub\Database\Connection;
use SensorHub\Services\ApiException;
use SensorHub\Services\JsonResponse;
use Throwable;
use JsonException;

abstract class ApiController
{
    protected function handle(callable $operation, int $successStatus = 200): void
    {
        try {
            JsonResponse::send(['data' => $operation(fn (): PDO => $this->database())], $successStatus);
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

    protected function stringParameter(string $name, int $maxLength): ?string
    {
        if (!array_key_exists($name, $_GET)) {
            return null;
        }

        $value = $_GET[$name];
        if (!is_string($value)) {
            throw new ApiException(400, 'Invalid ' . $name . ' parameter.');
        }
        $value = trim($value);
        if ($value === '' || strlen($value) > $maxLength) {
            throw new ApiException(400, 'Invalid ' . $name . ' parameter.');
        }

        return $value;
    }

    protected function jsonBody(int $maxBytes = 16384): array
    {
        $contentLength = $_SERVER['CONTENT_LENGTH'] ?? null;
        if (is_string($contentLength) && ctype_digit($contentLength) && (int) $contentLength > $maxBytes) {
            throw new ApiException(413, 'Request body is too large.');
        }

        $rawBody = file_get_contents('php://input');
        if ($rawBody === false || strlen($rawBody) > $maxBytes) {
            throw new ApiException(413, 'Request body is too large.');
        }

        try {
            $body = json_decode($rawBody, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new ApiException(400, 'Request body must be valid JSON.');
        }

        if (!is_array($body) || array_is_list($body)) {
            throw new ApiException(400, 'Request body must be a JSON object.');
        }

        return $body;
    }

    protected function database(): PDO
    {
        $config = require dirname(__DIR__, 2) . '/config/database.php';
        return Connection::make($config);
    }
}

<?php

declare(strict_types=1);

namespace SensorHub\Controllers;

use SensorHub\Models\Device;
use SensorHub\Models\Measurement;
use SensorHub\Services\ApiException;
use SensorHub\Services\JsonResponse;
use DateTimeImmutable;
use DateTimeZone;
use JsonException;
use Throwable;

final class MeasurementsController extends ApiController
{
    public function index(): void
    {
        $this->handle(function (callable $database): array {
            $deviceId = $this->positiveIntegerParameter('device_id');
            $limit = $this->positiveIntegerParameter('limit', 100);

            if ($limit > 1000) {
                throw new ApiException(400, 'The limit must not exceed 1000.');
            }
            $pdo = $database();
            if ($deviceId !== null && !Device::exists($pdo, $deviceId)) {
                throw new ApiException(404, 'Device not found.');
            }

            return Measurement::all($pdo, $deviceId, $limit);
        });
    }

    public function ingest(): void
    {
        try {
            $token = $this->bearerToken();
            $body = $this->jsonBody(8192);
            $this->assertFields($body, ['device_identifier', 'timestamp', 'event_id', 'measurements']);
            $identifier = $body['device_identifier'] ?? null;
            if (!is_string($identifier) || trim($identifier) === '' || strlen(trim($identifier)) > 100) {
                throw new ApiException(422, 'A valid device_identifier is required.');
            }
            $identifier = trim($identifier);
            if (!array_key_exists('measurements', $body)) {
                throw new ApiException(422, 'A measurements object is required.');
            }
            $values = $this->measurementValues($body['measurements']);
            $timestampProvided = array_key_exists('timestamp', $body);
            $measuredAt = $this->timestamp($timestampProvided ? $body['timestamp'] : null, $timestampProvided);
            $eventId = $this->eventId($body['event_id'] ?? null, $timestampProvided, $measuredAt, $values);

            $pdo = $this->database();
            $pdo->beginTransaction();
            try {
                $device = Device::ingestionCredentials($pdo, $identifier);
                if ($device === null) {
                    throw new ApiException(404, 'Device not found.');
                }
                $providedHash = hash('sha256', $token);
                $storedHash = (string) ($device['api_token_hash'] ?? '');
                if ($storedHash === '' || !hash_equals($storedHash, $providedHash)) {
                    throw new ApiException(401, 'Invalid device token.');
                }
                if ($device['status'] !== 'active') {
                    throw new ApiException(403, 'Device is inactive.');
                }

                $receivedAt = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s');
                $duplicate = $eventId === null ? null : Measurement::findByEventId($pdo, (int) $device['id'], $eventId);
                if ($duplicate !== null) {
                    if (!$this->sameMeasurement($duplicate, $values, $timestampProvided ? $measuredAt : null)) {
                        throw new ApiException(409, 'event_id was already used for a different measurement.');
                    }
                    Measurement::markDuplicateReceived($pdo, (int) $device['id'], $receivedAt);
                    $pdo->commit();

                    JsonResponse::send([
                        'status' => 'ok',
                        'message' => 'Measurement already received',
                        'duplicate' => true,
                        'data' => [
                            'measurement_id' => (int) $duplicate['id'],
                            'device_identifier' => $identifier,
                            'received_at' => $this->isoUtc($receivedAt),
                        ],
                    ], 200);
                    return;
                }

                $measurementId = Measurement::receive($pdo, (int) $device['id'], $eventId, $values, $measuredAt, $receivedAt);
                $pdo->commit();
                JsonResponse::send([
                    'status' => 'ok',
                    'message' => 'Measurement received',
                    'duplicate' => false,
                    'data' => [
                        'measurement_id' => $measurementId,
                        'device_identifier' => $identifier,
                        'received_at' => $this->isoUtc($receivedAt),
                    ],
                ], 201);
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $exception;
            }
        } catch (ApiException $exception) {
            JsonResponse::send(['error' => $exception->getMessage()], $exception->statusCode);
        } catch (Throwable $exception) {
            error_log('SensorHub measurement ingestion failed (' . $exception::class . ').');
            JsonResponse::send(['error' => 'Internal server error'], 500);
        }
    }

    private function bearerToken(): string
    {
        $authorization = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        if ($authorization === '' && function_exists('getallheaders')) {
            foreach (getallheaders() as $name => $value) {
                if (strcasecmp((string) $name, 'Authorization') === 0 && is_string($value)) {
                    $authorization = $value;
                    break;
                }
            }
        }
        if (!is_string($authorization) || !preg_match('/^Bearer ([a-f0-9]{64})$/iD', trim($authorization), $matches)) {
            throw new ApiException(401, 'A valid Bearer token is required.');
        }

        return $matches[1];
    }

    private function assertFields(array $body, array $allowed): void
    {
        foreach (array_keys($body) as $field) {
            if (!in_array($field, $allowed, true)) {
                throw new ApiException(422, 'Unsupported request field.');
            }
        }
    }

    private function measurementValues(mixed $measurements): array
    {
        if (!is_array($measurements) || array_is_list($measurements)) {
            throw new ApiException(422, 'measurements must be a non-empty JSON object.');
        }
        $allowed = ['temperature', 'humidity', 'eco2', 'co2', 'tvoc'];
        foreach (array_keys($measurements) as $field) {
            if (!in_array($field, $allowed, true)) {
                throw new ApiException(422, 'Unsupported measurement field.');
            }
        }
        if (array_key_exists('eco2', $measurements) && array_key_exists('co2', $measurements)) {
            throw new ApiException(422, 'Use either eco2 or co2, not both.');
        }

        $values = ['temperature' => null, 'humidity' => null, 'co2' => null, 'tvoc' => null];
        $provided = 0;
        foreach (['temperature', 'humidity', 'eco2', 'co2', 'tvoc'] as $field) {
            if (!array_key_exists($field, $measurements) || $measurements[$field] === null) {
                continue;
            }
            $value = $measurements[$field];
            if ((!is_int($value) && !is_float($value)) || !is_finite((float) $value)) {
                throw new ApiException(422, 'Measurement values must be finite JSON numbers.');
            }
            if ($field === 'temperature') {
                if ($value < -9999.99 || $value > 9999.99) {
                    throw new ApiException(422, 'temperature is outside the supported range.');
                }
                $values['temperature'] = number_format((float) $value, 2, '.', '');
            } elseif ($field === 'humidity') {
                if ($value < 0 || $value > 100) {
                    throw new ApiException(422, 'humidity must be between 0 and 100.');
                }
                $values['humidity'] = number_format((float) $value, 2, '.', '');
            } else {
                if (!is_int($value) || $value < 0 || $value > 4294967295) {
                    throw new ApiException(422, $field . ' must be an unsigned integer.');
                }
                $values[$field === 'eco2' ? 'co2' : $field] = $value;
            }
            $provided++;
        }
        if ($provided === 0) {
            throw new ApiException(422, 'At least one numeric measurement is required.');
        }

        return $values;
    }

    private function timestamp(mixed $timestamp, bool $provided): string
    {
        if (!$provided) {
            return (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s');
        }
        if (!is_string($timestamp)
            || !preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d{1,6})?(?:Z|[+-]\d{2}:\d{2})$/D', $timestamp)) {
            throw new ApiException(422, 'timestamp must be ISO 8601 and include a timezone.');
        }
        $parts = date_parse($timestamp);
        if (($parts['error_count'] ?? 0) > 0 || ($parts['warning_count'] ?? 0) > 0) {
            throw new ApiException(422, 'timestamp is invalid.');
        }

        try {
            return (new DateTimeImmutable($timestamp))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        } catch (Throwable) {
            throw new ApiException(422, 'timestamp is invalid.');
        }
    }

    private function eventId(mixed $eventId, bool $timestampProvided, string $measuredAt, array $values): ?string
    {
        if ($eventId !== null) {
            if (!is_string($eventId) || trim($eventId) === '' || strlen(trim($eventId)) > 100) {
                throw new ApiException(422, 'event_id must be a non-empty string of at most 100 characters.');
            }
            return 'client:' . trim($eventId);
        }
        if ($timestampProvided) {
            try {
                $canonical = json_encode([$measuredAt, $values], JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION);
            } catch (JsonException) {
                throw new ApiException(422, 'Measurement data could not be normalized.');
            }
            return 'payload:' . hash('sha256', $canonical);
        }

        return null;
    }

    private function sameMeasurement(array $existing, array $values, ?string $measuredAt): bool
    {
        foreach (['temperature', 'humidity'] as $field) {
            $stored = $existing[$field] === null ? null : number_format((float) $existing[$field], 2, '.', '');
            if ($stored !== $values[$field]) {
                return false;
            }
        }
        foreach (['co2', 'tvoc'] as $field) {
            if (($existing[$field] === null ? null : (int) $existing[$field]) !== $values[$field]) {
                return false;
            }
        }

        return $measuredAt === null || $existing['measured_at'] === $measuredAt;
    }

    private function isoUtc(string $datetime): string
    {
        return (new DateTimeImmutable($datetime, new DateTimeZone('UTC')))->format('Y-m-d\TH:i:s\Z');
    }
}

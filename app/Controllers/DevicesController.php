<?php

declare(strict_types=1);

namespace SensorHub\Controllers;

use SensorHub\Models\Device;
use SensorHub\Models\Location;
use SensorHub\Services\ApiException;
use PDO;
use PDOException;

final class DevicesController extends ApiController
{
    public function index(): void
    {
        $this->handle(function (callable $database): array {
            $locationId = $this->positiveIntegerParameter('location_id');
            $deviceType = $this->stringParameter('device_type', 100);
            $status = $this->stringParameter('status', 32);
            $search = $this->stringParameter('search', 100);
            if ($status !== null && !in_array(strtolower($status), ['active', 'inactive'], true)) {
                throw new ApiException(400, 'Status must be active or inactive.');
            }

            $pdo = $database();
            if ($locationId !== null && !Location::exists($pdo, $locationId)) {
                throw new ApiException(404, 'Location not found.');
            }

            return Device::all($pdo, [
                'location_id' => $locationId,
                'device_type' => $deviceType,
                'status' => $status === null ? null : strtolower($status),
                'search' => $search,
            ]);
        });
    }

    public function show(int $id): void
    {
        $this->handle(function (callable $database) use ($id): array {
            $pdo = $database();
            $device = Device::find($pdo, $id);
            if ($device === null) {
                throw new ApiException(404, 'Device not found.');
            }

            return $device;
        });
    }

    public function create(): void
    {
        $this->handle(function (callable $database): array {
            $body = $this->jsonBody();
            $this->assertAllowedFields($body, ['name', 'device_identifier', 'device_type', 'location_id', 'description']);
            $pdo = $database();
            $data = $this->validatedData($body, null, $pdo, true);

            if (Device::identifierExists($pdo, $data['device_identifier'])) {
                throw new ApiException(409, 'Device identifier already exists.');
            }

            try {
                $id = Device::create($pdo, $data);
            } catch (PDOException $exception) {
                if (($exception->errorInfo[1] ?? null) === 1062) {
                    throw new ApiException(409, 'Device identifier already exists.');
                }
                throw $exception;
            }

            return Device::find($pdo, $id) ?? throw new ApiException(500, 'Device could not be loaded.');
        }, 201);
    }

    public function update(int $id): void
    {
        $this->handle(function (callable $database) use ($id): array {
            $body = $this->jsonBody();
            if (array_key_exists('device_identifier', $body)) {
                throw new ApiException(400, 'Device identifier cannot be changed.');
            }
            $this->assertAllowedFields($body, ['name', 'device_type', 'location_id', 'description']);
            if ($body === []) {
                throw new ApiException(400, 'At least one editable field is required.');
            }

            $pdo = $database();
            $current = Device::find($pdo, $id);
            if ($current === null) {
                throw new ApiException(404, 'Device not found.');
            }
            $data = $this->validatedData($body, $current, $pdo, false);
            Device::update($pdo, $id, $data);

            return Device::find($pdo, $id) ?? throw new ApiException(404, 'Device not found.');
        });
    }

    public function setStatus(int $id): void
    {
        $this->handle(function (callable $database) use ($id): array {
            $body = $this->jsonBody();
            $this->assertAllowedFields($body, ['status']);
            $status = $body['status'] ?? null;
            if (!is_string($status) || !in_array(strtolower(trim($status)), ['active', 'inactive'], true)) {
                throw new ApiException(400, 'Status must be active or inactive.');
            }

            $pdo = $database();
            if (!Device::exists($pdo, $id)) {
                throw new ApiException(404, 'Device not found.');
            }
            Device::setStatus($pdo, $id, strtolower(trim($status)));

            return Device::find($pdo, $id) ?? throw new ApiException(404, 'Device not found.');
        });
    }

    private function validatedData(array $body, ?array $current, PDO $pdo, bool $isCreate): array
    {
        $name = array_key_exists('name', $body) ? $body['name'] : ($current['name'] ?? null);
        if (!is_string($name) || trim($name) === '' || strlen(trim($name)) > 150) {
            throw new ApiException(400, 'Name is required and must be at most 150 characters.');
        }

        $deviceType = array_key_exists('device_type', $body) ? $body['device_type'] : ($current['device_type'] ?? '');
        if (!is_string($deviceType) || strlen(trim($deviceType)) > 100) {
            throw new ApiException(400, 'Device type must be at most 100 characters.');
        }

        $description = $body['description'] ?? ($current['description'] ?? null);
        if ($description !== null && (!is_string($description) || strlen($description) > 10000)) {
            throw new ApiException(400, 'Description must be at most 10000 characters.');
        }

        $locationId = array_key_exists('location_id', $body) ? $body['location_id'] : ($current['location_id'] ?? null);
        if ($locationId !== null) {
            if ((!is_int($locationId) && !is_string($locationId)) || !preg_match('/^[0-9]+$/D', (string) $locationId)) {
                throw new ApiException(400, 'Location id must be a positive integer or null.');
            }
            $locationId = filter_var((string) $locationId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($locationId === false) {
                throw new ApiException(400, 'Location id must be a positive integer or null.');
            }
            if (!Location::exists($pdo, $locationId)) {
                throw new ApiException(404, 'Location not found.');
            }
        }

        $data = [
            'name' => trim($name),
            'device_type' => trim($deviceType),
            'location_id' => $locationId,
            'description' => $description === null ? null : trim($description),
        ];

        if ($isCreate) {
            $identifier = $body['device_identifier'] ?? null;
            if (!is_string($identifier) || trim($identifier) === '' || strlen(trim($identifier)) > 100) {
                throw new ApiException(400, 'Device identifier is required and must be at most 100 characters.');
            }
            $data['device_identifier'] = trim($identifier);
        }

        return $data;
    }

    private function assertAllowedFields(array $body, array $allowed): void
    {
        foreach (array_keys($body) as $field) {
            if (!in_array($field, $allowed, true)) {
                throw new ApiException(400, 'Unsupported device field.');
            }
        }
    }
}

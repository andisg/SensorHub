<?php

declare(strict_types=1);

namespace SensorHub\Controllers;

use SensorHub\Models\Device;
use SensorHub\Models\Measurement;
use SensorHub\Services\ApiException;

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
}

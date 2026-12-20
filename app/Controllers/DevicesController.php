<?php

declare(strict_types=1);

namespace SensorHub\Controllers;

use SensorHub\Models\Device;
use SensorHub\Models\Location;
use SensorHub\Services\ApiException;

final class DevicesController extends ApiController
{
    public function index(): void
    {
        $this->handle(function (callable $database): array {
            $locationId = $this->positiveIntegerParameter('location_id');
            $pdo = $database();
            if ($locationId !== null && !Location::exists($pdo, $locationId)) {
                throw new ApiException(404, 'Location not found.');
            }

            return Device::all($pdo, $locationId);
        });
    }
}

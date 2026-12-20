<?php

declare(strict_types=1);

namespace SensorHub\Controllers;

use SensorHub\Services\JsonResponse;

final class HealthController
{
    public function show(): void
    {
        JsonResponse::send(['status' => 'ok', 'service' => 'SensorHub']);
    }
}

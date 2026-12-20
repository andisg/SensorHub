<?php

declare(strict_types=1);

namespace SensorHub\Controllers;

use SensorHub\Models\Location;

final class LocationsController extends ApiController
{
    public function index(): void
    {
        $this->handle(static fn (callable $database): array => Location::all($database()));
    }
}

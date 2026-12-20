<?php

declare(strict_types=1);

namespace SensorHub\Controllers;

use SensorHub\Models\DashboardSummary;

final class DashboardSummaryController extends ApiController
{
    public function show(): void
    {
        $this->handle(static fn (callable $database): array => DashboardSummary::get($database()));
    }
}

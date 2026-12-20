<?php

declare(strict_types=1);

namespace SensorHub\Controllers;

final class DashboardController
{
    public function index(): void
    {
        require dirname(__DIR__) . '/Views/dashboard.php';
    }
}

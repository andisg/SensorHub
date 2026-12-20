<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

SensorHub\Bootstrap\Environment::load(dirname(__DIR__));

return [
    'app' => require __DIR__ . '/app.php',
    'database' => require __DIR__ . '/database.php',
];

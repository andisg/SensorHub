<?php

declare(strict_types=1);

// Version API routes from the start so clients can evolve safely.
return [
    ['GET', '/api/v1/health', 'HealthController@show'],
    ['GET', '/api/v1/locations', 'LocationsController@index'],
    ['GET', '/api/v1/devices', 'DevicesController@index'],
    ['GET', '/api/v1/devices/{id}', 'DevicesController@show'],
    ['POST', '/api/v1/devices', 'DevicesController@create'],
    ['PATCH', '/api/v1/devices/{id}', 'DevicesController@update'],
    ['PATCH', '/api/v1/devices/{id}/status', 'DevicesController@setStatus'],
    ['GET', '/api/v1/measurements', 'MeasurementsController@index'],
    ['POST', '/api/v1/measurements', 'MeasurementsController@ingest'],
    ['GET', '/api/v1/dashboard/summary', 'DashboardSummaryController@show'],
];

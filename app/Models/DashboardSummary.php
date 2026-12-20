<?php

declare(strict_types=1);

namespace SensorHub\Models;

use PDO;

final class DashboardSummary
{
    public static function get(PDO $pdo): array
    {
        $statement = $pdo->prepare(
            "SELECT
                (SELECT COUNT(*) FROM locations) AS location_count,
                (SELECT COUNT(*) FROM devices) AS device_count,
                (SELECT COUNT(*) FROM devices WHERE LOWER(status) = 'active') AS active_device_count,
                (SELECT COUNT(*) FROM devices WHERE LOWER(status) = 'offline') AS offline_device_count,
                (SELECT COUNT(*) FROM devices WHERE LOWER(status) = 'inactive') AS inactive_device_count,
                (SELECT COUNT(*) FROM measurements) AS measurement_count,
                (SELECT MAX(measured_at) FROM measurements) AS latest_measurement_at"
        );
        $statement->execute();

        return $statement->fetch() ?: [];
    }
}

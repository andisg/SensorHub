<?php

declare(strict_types=1);

namespace SensorHub\Models;

use PDO;

final class Measurement
{
    public static function all(PDO $pdo, ?int $deviceId, int $limit): array
    {
        $sql = 'SELECT id, device_id, temperature, humidity, co2, tvoc, measured_at
                FROM measurements';
        if ($deviceId !== null) {
            $sql .= ' WHERE device_id = :device_id';
        }
        $sql .= ' ORDER BY measured_at DESC, id DESC LIMIT :limit';

        $statement = $pdo->prepare($sql);
        if ($deviceId !== null) {
            $statement->bindValue(':device_id', $deviceId, PDO::PARAM_INT);
        }
        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }
}

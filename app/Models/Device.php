<?php

declare(strict_types=1);

namespace SensorHub\Models;

use PDO;

final class Device
{
    public static function all(PDO $pdo, ?int $locationId = null): array
    {
        $sql = 'SELECT d.id, d.location_id, l.name AS location_name, d.name, d.device_type,
                       d.description, d.status, d.created_at, d.updated_at
                FROM devices d
                LEFT JOIN locations l ON l.id = d.location_id';
        if ($locationId !== null) {
            $sql .= ' WHERE d.location_id = :location_id';
        }
        $sql .= ' ORDER BY d.id';

        $statement = $pdo->prepare($sql);
        if ($locationId !== null) {
            $statement->bindValue(':location_id', $locationId, PDO::PARAM_INT);
        }
        $statement->execute();

        return $statement->fetchAll();
    }

    public static function exists(PDO $pdo, int $id): bool
    {
        $statement = $pdo->prepare('SELECT 1 FROM devices WHERE id = :id LIMIT 1');
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchColumn() !== false;
    }
}

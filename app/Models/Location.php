<?php

declare(strict_types=1);

namespace SensorHub\Models;

use PDO;

final class Location
{
    public static function all(PDO $pdo): array
    {
        $statement = $pdo->prepare('SELECT id, name, description, created_at FROM locations ORDER BY id');
        $statement->execute();

        return $statement->fetchAll();
    }

    public static function exists(PDO $pdo, int $id): bool
    {
        $statement = $pdo->prepare('SELECT 1 FROM locations WHERE id = :id LIMIT 1');
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchColumn() !== false;
    }
}

<?php

declare(strict_types=1);

namespace SensorHub\Models;

use PDO;

final class Device
{
    public static function all(PDO $pdo, array $filters = []): array
    {
        $sql = 'SELECT d.id, d.location_id, l.name AS location_name, d.name, d.device_type,
                       d.device_identifier, d.description, d.status, d.created_at, d.updated_at,
                       (d.api_token_hash IS NOT NULL) AS api_token_active, d.api_token_created_at,
                       d.last_data_received_at,
                       (SELECT m.measured_at FROM measurements m WHERE m.device_id = d.id
                        ORDER BY m.measured_at DESC, m.id DESC LIMIT 1) AS last_measured_at,
                       (SELECT m.temperature FROM measurements m WHERE m.device_id = d.id
                        ORDER BY m.measured_at DESC, m.id DESC LIMIT 1) AS last_temperature,
                       (SELECT m.humidity FROM measurements m WHERE m.device_id = d.id
                        ORDER BY m.measured_at DESC, m.id DESC LIMIT 1) AS last_humidity,
                       (SELECT m.co2 FROM measurements m WHERE m.device_id = d.id
                        ORDER BY m.measured_at DESC, m.id DESC LIMIT 1) AS last_co2,
                       (SELECT m.tvoc FROM measurements m WHERE m.device_id = d.id
                        ORDER BY m.measured_at DESC, m.id DESC LIMIT 1) AS last_tvoc
                FROM devices d
                LEFT JOIN locations l ON l.id = d.location_id';

        $conditions = [];
        $parameters = [];
        if (isset($filters['location_id'])) {
            $conditions[] = 'd.location_id = :location_id';
            $parameters[':location_id'] = [$filters['location_id'], PDO::PARAM_INT];
        }
        if (isset($filters['device_type'])) {
            $conditions[] = 'd.device_type = :device_type';
            $parameters[':device_type'] = [$filters['device_type'], PDO::PARAM_STR];
        }
        if (isset($filters['status'])) {
            $conditions[] = 'LOWER(d.status) = :status';
            $parameters[':status'] = [$filters['status'], PDO::PARAM_STR];
        }
        if (isset($filters['search'])) {
            $conditions[] = '(d.name LIKE :name_search OR d.device_identifier LIKE :identifier_search)';
            $search = '%' . $filters['search'] . '%';
            $parameters[':name_search'] = [$search, PDO::PARAM_STR];
            $parameters[':identifier_search'] = [$search, PDO::PARAM_STR];
        }
        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $sql .= ' ORDER BY d.id';

        $statement = $pdo->prepare($sql);
        foreach ($parameters as $name => [$value, $type]) {
            $statement->bindValue($name, $value, $type);
        }
        $statement->execute();

        return $statement->fetchAll();
    }

    public static function find(PDO $pdo, int $id): ?array
    {
        $statement = $pdo->prepare(
            'SELECT d.id, d.location_id, l.name AS location_name, d.name, d.device_identifier,
                    d.device_type, d.description, d.status, d.created_at, d.updated_at,
                    (d.api_token_hash IS NOT NULL) AS api_token_active, d.api_token_created_at,
                    d.last_data_received_at,
                    (SELECT COUNT(*) FROM measurements m WHERE m.device_id = d.id) AS measurement_count,
                    (SELECT m.measured_at FROM measurements m WHERE m.device_id = d.id
                     ORDER BY m.measured_at DESC, m.id DESC LIMIT 1) AS last_measured_at,
                    (SELECT m.temperature FROM measurements m WHERE m.device_id = d.id
                     ORDER BY m.measured_at DESC, m.id DESC LIMIT 1) AS last_temperature,
                    (SELECT m.humidity FROM measurements m WHERE m.device_id = d.id
                     ORDER BY m.measured_at DESC, m.id DESC LIMIT 1) AS last_humidity,
                    (SELECT m.co2 FROM measurements m WHERE m.device_id = d.id
                     ORDER BY m.measured_at DESC, m.id DESC LIMIT 1) AS last_co2,
                    (SELECT m.tvoc FROM measurements m WHERE m.device_id = d.id
                     ORDER BY m.measured_at DESC, m.id DESC LIMIT 1) AS last_tvoc
             FROM devices d
             LEFT JOIN locations l ON l.id = d.location_id
             WHERE d.id = :id LIMIT 1'
        );
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();
        $device = $statement->fetch();

        return $device === false ? null : $device;
    }

    public static function identifierExists(PDO $pdo, string $identifier, ?int $exceptId = null): bool
    {
        $sql = 'SELECT 1 FROM devices WHERE device_identifier = :identifier';
        if ($exceptId !== null) {
            $sql .= ' AND id <> :except_id';
        }
        $sql .= ' LIMIT 1';

        $statement = $pdo->prepare($sql);
        $statement->bindValue(':identifier', $identifier, PDO::PARAM_STR);
        if ($exceptId !== null) {
            $statement->bindValue(':except_id', $exceptId, PDO::PARAM_INT);
        }
        $statement->execute();

        return $statement->fetchColumn() !== false;
    }

    public static function ingestionCredentials(PDO $pdo, string $identifier): ?array
    {
        $statement = $pdo->prepare(
            'SELECT id, status, api_token_hash FROM devices WHERE device_identifier = :identifier LIMIT 1 FOR UPDATE'
        );
        $statement->bindValue(':identifier', $identifier, PDO::PARAM_STR);
        $statement->execute();
        $device = $statement->fetch();

        return $device === false ? null : $device;
    }

    public static function create(PDO $pdo, array $data): int
    {
        $statement = $pdo->prepare(
            "INSERT INTO devices (location_id, name, device_identifier, device_type, description, status)
             VALUES (:location_id, :name, :device_identifier, :device_type, :description, 'active')"
        );
        self::bindData($statement, $data);
        $statement->execute();

        return (int) $pdo->lastInsertId();
    }

    public static function update(PDO $pdo, int $id, array $data): void
    {
        $statement = $pdo->prepare(
            'UPDATE devices
             SET location_id = :location_id, name = :name, device_type = :device_type, description = :description
             WHERE id = :id'
        );
        self::bindData($statement, $data);
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();
    }

    public static function setStatus(PDO $pdo, int $id, string $status): void
    {
        $statement = $pdo->prepare('UPDATE devices SET status = :status WHERE id = :id');
        $statement->bindValue(':status', $status, PDO::PARAM_STR);
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();
    }

    public static function exists(PDO $pdo, int $id): bool
    {
        $statement = $pdo->prepare('SELECT 1 FROM devices WHERE id = :id LIMIT 1');
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchColumn() !== false;
    }

    private static function bindData(\PDOStatement $statement, array $data): void
    {
        $statement->bindValue(
            ':location_id',
            $data['location_id'],
            $data['location_id'] === null ? PDO::PARAM_NULL : PDO::PARAM_INT,
        );
        $statement->bindValue(':name', $data['name'], PDO::PARAM_STR);
        $statement->bindValue(':device_type', $data['device_type'], PDO::PARAM_STR);
        $statement->bindValue(':description', $data['description'], $data['description'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        if (array_key_exists('device_identifier', $data)) {
            $statement->bindValue(':device_identifier', $data['device_identifier'], PDO::PARAM_STR);
        }
    }
}

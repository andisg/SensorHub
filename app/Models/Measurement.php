<?php

declare(strict_types=1);

namespace SensorHub\Models;

use PDO;

final class Measurement
{
    public static function findByEventId(PDO $pdo, int $deviceId, string $eventId): ?array
    {
        $statement = $pdo->prepare(
            'SELECT id, temperature, humidity, co2, tvoc, measured_at
             FROM measurements WHERE device_id = :device_id AND event_id = :event_id LIMIT 1'
        );
        $statement->bindValue(':device_id', $deviceId, PDO::PARAM_INT);
        $statement->bindValue(':event_id', $eventId, PDO::PARAM_STR);
        $statement->execute();
        $measurement = $statement->fetch();

        return $measurement === false ? null : $measurement;
    }

    public static function receive(PDO $pdo, int $deviceId, ?string $eventId, array $values, string $measuredAt, string $receivedAt): int
    {
        $statement = $pdo->prepare(
            'INSERT INTO measurements (device_id, event_id, temperature, humidity, co2, tvoc, measured_at)
             VALUES (:device_id, :event_id, :temperature, :humidity, :co2, :tvoc, :measured_at)'
        );
        $statement->bindValue(':device_id', $deviceId, PDO::PARAM_INT);
        $statement->bindValue(':event_id', $eventId, $eventId === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        foreach (['temperature', 'humidity', 'co2', 'tvoc'] as $field) {
            $statement->bindValue(':' . $field, $values[$field], $values[$field] === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        }
        $statement->bindValue(':measured_at', $measuredAt, PDO::PARAM_STR);
        $statement->execute();
        $measurementId = (int) $pdo->lastInsertId();

        $received = $pdo->prepare('UPDATE devices SET last_data_received_at = :received_at WHERE id = :id');
        $received->bindValue(':received_at', $receivedAt, PDO::PARAM_STR);
        $received->bindValue(':id', $deviceId, PDO::PARAM_INT);
        $received->execute();

        return $measurementId;
    }

    public static function markDuplicateReceived(PDO $pdo, int $deviceId, string $receivedAt): void
    {
        $statement = $pdo->prepare('UPDATE devices SET last_data_received_at = :received_at WHERE id = :id');
        $statement->bindValue(':received_at', $receivedAt, PDO::PARAM_STR);
        $statement->bindValue(':id', $deviceId, PDO::PARAM_INT);
        $statement->execute();
    }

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

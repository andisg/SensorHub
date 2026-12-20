<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/config/bootstrap.php';

use SensorHub\Database\Connection;

$operation = $argv[1] ?? '';
$identifier = $argv[2] ?? '';
if (!in_array($operation, ['issue', 'revoke'], true) || $identifier === '' || strlen($identifier) > 100) {
    fwrite(STDERR, "Usage: php bin/device-token.php <issue|revoke> <device_identifier>\n");
    exit(2);
}

try {
    $config = require dirname(__DIR__) . '/config/database.php';
    $pdo = Connection::make($config);
    $lookup = $pdo->prepare('SELECT id FROM devices WHERE device_identifier = :identifier LIMIT 1');
    $lookup->execute([':identifier' => $identifier]);
    $deviceId = $lookup->fetchColumn();
    if ($deviceId === false) {
        fwrite(STDERR, "Device not found.\n");
        exit(1);
    }

    if ($operation === 'issue') {
        $token = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);
        $statement = $pdo->prepare(
            'UPDATE devices SET api_token_hash = :token_hash, api_token_created_at = UTC_TIMESTAMP() WHERE id = :id'
        );
        $statement->execute([':token_hash' => $tokenHash, ':id' => (int) $deviceId]);
        fwrite(STDOUT, "Device token (copy it now; it cannot be shown again):\n" . $token . "\n");
        exit(0);
    }

    $statement = $pdo->prepare(
        'UPDATE devices SET api_token_hash = NULL, api_token_created_at = NULL WHERE id = :id'
    );
    $statement->execute([':id' => (int) $deviceId]);
    fwrite(STDOUT, "Device token revoked.\n");
} catch (Throwable $exception) {
    error_log('SensorHub device-token CLI failed (' . $exception::class . ').');
    fwrite(STDERR, "Token operation failed. Check database connectivity and migration status.\n");
    exit(1);
}

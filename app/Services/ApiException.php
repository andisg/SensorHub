<?php

declare(strict_types=1);

namespace SensorHub\Services;

use RuntimeException;

final class ApiException extends RuntimeException
{
    public function __construct(public readonly int $statusCode, string $message)
    {
        parent::__construct($message);
    }
}

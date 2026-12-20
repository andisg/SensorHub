<?php

declare(strict_types=1);

namespace SensorHub\Bootstrap;

use RuntimeException;

final class Environment
{
    public static function load(string $projectRoot): void
    {
        $path = rtrim($projectRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . '.env';
        if (!is_file($path)) {
            return;
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES);
        if ($lines === false) {
            throw new RuntimeException('Unable to read environment configuration.');
        }

        foreach ($lines as $offset => $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            if (!preg_match('/^(?:export\s+)?([A-Za-z_][A-Za-z0-9_]*)\s*=\s*(.*)$/', $line, $matches)) {
                throw new RuntimeException('Invalid environment configuration at line ' . ($offset + 1) . '.');
            }

            $name = $matches[1];
            $value = self::parseValue(trim($matches[2]), $offset + 1);
            if (getenv($name) !== false || array_key_exists($name, $_ENV) || array_key_exists($name, $_SERVER)) {
                continue;
            }

            putenv($name . '=' . $value);
            $_ENV[$name] = $value;
            $_SERVER[$name] = $value;
        }
    }

    private static function parseValue(string $value, int $lineNumber): string
    {
        if ($value === '') {
            return '';
        }

        $quote = $value[0];
        if ($quote === '"' || $quote === "'") {
            if (strlen($value) < 2 || substr($value, -1) !== $quote) {
                throw new RuntimeException('Invalid quoted environment value at line ' . $lineNumber . '.');
            }

            $value = substr($value, 1, -1);
            if ($quote === '"') {
                $value = strtr($value, [
                    '\\n' => "\n",
                    '\\r' => "\r",
                    '\\t' => "\t",
                    '\\"' => '"',
                    '\\\\' => '\\',
                ]);
            }

            return $value;
        }

        $commentStart = preg_split('/\s+#/', $value, 2);
        return trim($commentStart[0]);
    }
}

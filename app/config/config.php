<?php
declare(strict_types=1);

/**
 * Application Configuration Loader
 * Precedence: real environment variables win over .env file values, which
 * win over the caller's default. A configured "0" or "" is respected
 * (null-coalescing only — never truthiness).
 */
final class Config
{
    private static array $values = [];

    public static function load(string $envPath): void
    {
        if (is_file($envPath) && is_readable($envPath)) {
            $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            if ($lines !== false) {
                foreach ($lines as $line) {
                    $trimmed = trim($line);
                    if ($trimmed === '' || str_starts_with($trimmed, '#') || !str_contains($trimmed, '=')) {
                        continue;
                    }
                    [$key, $val] = explode('=', $trimmed, 2);
                    $key = trim($key);
                    $val = trim($val, " \t\n\r\0\x0B\"");
                    self::$values[$key] = $val;
                }
            }
        }
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $env = getenv($key);
        if ($env !== false) {
            return $env;
        }
        if (isset($_ENV[$key])) {
            return $_ENV[$key];
        }
        return self::$values[$key] ?? $default;
    }

    public static function bool(string $key, bool $default = false): bool
    {
        $val = self::get($key);
        if ($val === null) {
            return $default;
        }
        return in_array(strtolower((string)$val), ['1', 'true', 'yes', 'on'], true);
    }
}

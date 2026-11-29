<?php

declare(strict_types=1);

namespace Rent;

/**
 * Configuration from real environment variables, falling back to a `.env` file (KEY=value lines).
 * Secrets (Telegram token, DB password, APP_KEY) must only ever live here, never in code or git.
 */
final class Config
{
    /** @var array<string,string> */
    private static array $file = [];

    public static function load(string $path): void
    {
        if (!is_file($path)) {
            return;
        }
        foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
                continue;
            }
            [$key, $value] = array_map('trim', explode('=', $line, 2));
            if (strlen($value) >= 2 && ($value[0] === '"' || $value[0] === "'") && $value[-1] === $value[0]) {
                $value = substr($value, 1, -1);
            } elseif (($p = strpos($value, ' #')) !== false) {
                $value = rtrim(substr($value, 0, $p));     // inline comment after an unquoted value
            }
            self::$file[$key] = $value;
        }
    }

    public static function get(string $key, string $default = ''): string
    {
        $env = getenv($key);
        if ($env !== false && $env !== '') {
            return $env;
        }

        return self::$file[$key] ?? $default;
    }

    public static function int(string $key, int $default): int
    {
        $v = self::get($key);

        return is_numeric($v) ? (int)$v : $default;
    }

    public static function bool(string $key, bool $default = false): bool
    {
        $v = strtolower(self::get($key));
        if ($v === '') {
            return $default;
        }

        return in_array($v, ['1', 'true', 'yes', 'on'], true);
    }

    public static function env(): string
    {
        return self::get('APP_ENV', 'production');
    }

    public static function isDev(): bool
    {
        return self::env() !== 'production';
    }

    public static function baseUrl(): string
    {
        return rtrim(self::get('APP_URL', 'https://rent.nightdestiny.com'), '/');
    }

    /** Secret used for HMAC (form timestamps, IP hashing). Fails closed in production. */
    public static function appKey(): string
    {
        static $cached;
        if ($cached !== null) {
            return $cached;
        }
        $key = self::get('APP_KEY');
        if (strlen($key) >= 32) {
            return $cached = $key;
        }
        // No APP_KEY in .env: use (or create once) a random key in storage/app.key, so the site works without manual setup.
        $file = APP_ROOT.'/storage/app.key';
        $stored = is_file($file) ? trim((string)@file_get_contents($file)) : '';
        if (strlen($stored) >= 32) {
            return $cached = $stored;
        }
        $new = bin2hex(random_bytes(32));
        if (@file_put_contents($file, $new, LOCK_EX) !== false) {
            @chmod($file, 0600);

            return $cached = $new;
        }
        if (self::isDev()) {
            return $cached = 'dev-only-insecure-key-change-me-0000000000';
        }
        throw new \RuntimeException('APP_KEY is missing in .env and storage/ is not writable (run: php bin/doctor.php).');
    }
}

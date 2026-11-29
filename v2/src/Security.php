<?php

declare(strict_types=1);

namespace Rent;

/** Sessions, CSRF tokens, spam guards, rate limiting, IP hashing. */
final class Security
{
    public static function startSession(bool $admin = false): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $https = self::isHttps();
        session_name($https ? '__Host-nd_sess' : 'nd_sess');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $https,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.gc_maxlifetime', '7200');
        $dir = APP_ROOT.'/storage/sessions';
        if (!is_dir($dir)) {
            @mkdir($dir, 0700, true);
        }
        if (is_dir($dir) && is_writable($dir)) {
            session_save_path($dir);
        }
        session_start();
    }

    public static function isHttps(): bool
    {
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    }

    public static function csrfToken(): string
    {
        self::startSession();
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf'];
    }

    public static function checkCsrf(mixed $token): bool
    {
        self::startSession();

        return is_string($token) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
    }

    /** Signed form-issue timestamp: rejects bots that post instantly and forms replayed days later. */
    public static function formStamp(): string
    {
        $t = (string)time();

        return $t.'.'.hash_hmac('sha256', 'form|'.$t, Config::appKey());
    }

    /** @return string|null error code or null when OK */
    public static function checkFormStamp(mixed $stamp): ?string
    {
        if (!is_string($stamp) || !preg_match('/^(\d{10})\.([a-f0-9]{64})$/', $stamp, $m)) {
            return 'stamp_invalid';
        }
        if (!hash_equals(hash_hmac('sha256', 'form|'.$m[1], Config::appKey()), $m[2])) {
            return 'stamp_invalid';
        }
        $age = time() - (int)$m[1];
        if ($age < Config::int('FORM_MIN_SECONDS', 3)) {
            return 'too_fast';
        }
        if ($age > 86400) {
            return 'expired';
        }

        return null;
    }

    public static function clientIp(): string
    {
        // Only trust proxy headers when explicitly configured (e.g. behind Cloudflare).
        if (Config::bool('TRUST_PROXY') && !empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
            return (string)$_SERVER['HTTP_CF_CONNECTING_IP'];
        }
        if (Config::bool('TRUST_PROXY') && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            return trim(explode(',', (string)$_SERVER['HTTP_X_FORWARDED_FOR'])[0]);
        }

        return (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    }

    /** Keyed hash: lets us rate-limit and spot abuse without storing raw IP addresses. */
    public static function ipHash(): string
    {
        return hash_hmac('sha256', 'ip|'.self::clientIp(), Config::appKey());
    }

    /** Fixed-window limiter. Returns false when the limit is exceeded (the hit is still counted). */
    public static function rateLimit(string $bucket, int $max, int $windowSeconds): bool
    {
        $pdo = Db::pdo();
        $now = time();
        $key = substr(hash('sha256', $bucket), 0, 64);
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare('SELECT hits, reset_at FROM rate_limits WHERE bucket = ?');
            $st->execute([$key]);
            $row = $st->fetch();
            if (!$row || (int)$row['reset_at'] <= $now) {
                $pdo->prepare('DELETE FROM rate_limits WHERE bucket = ?')->execute([$key]);
                $pdo->prepare('INSERT INTO rate_limits (bucket, hits, reset_at) VALUES (?, 1, ?)')->execute([$key, $now + $windowSeconds]);
                $hits = 1;
            } else {
                $pdo->prepare('UPDATE rate_limits SET hits = hits + 1 WHERE bucket = ?')->execute([$key]);
                $hits = (int)$row['hits'] + 1;
            }
            if (random_int(1, 50) === 1) {
                $pdo->prepare('DELETE FROM rate_limits WHERE reset_at < ?')->execute([$now]);
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        return $hits <= $max;
    }

    public static function resetRateLimit(string $bucket): void
    {
        Db::pdo()->prepare('DELETE FROM rate_limits WHERE bucket = ?')->execute([substr(hash('sha256', $bucket), 0, 64)]);
    }

    public static function sendSecurityHeaders(bool $private = false): void
    {
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('X-Frame-Options: SAMEORIGIN');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
        $csp = "default-src 'self'; img-src 'self' data: https://www.google-analytics.com https://www.googletagmanager.com https://*.gstatic.com; "
            ."style-src 'self' 'unsafe-inline'; font-src 'self'; "
            ."script-src 'self' https://www.googletagmanager.com; "
            ."connect-src 'self' https://www.google-analytics.com https://*.google-analytics.com https://*.analytics.google.com https://www.googletagmanager.com; "
            ."frame-ancestors 'self'; base-uri 'self'; form-action 'self'; object-src 'none'";
        header('Content-Security-Policy: '.$csp);
        if (self::isHttps()) {
            header('Strict-Transport-Security: max-age=31536000');
        }
        if ($private) {
            header('Cache-Control: no-store, private');
            header('X-Robots-Tag: noindex, nofollow');
        }
    }
}

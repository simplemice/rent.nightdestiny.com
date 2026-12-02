<?php

declare(strict_types=1);

namespace Rent;

/**
 * The ONE place that knows the USD → THB exchange rate. Prices are stored and calculated in USD (the source currency);
 * everything shown to visitors converts through here: THB = USD × rate, rounded to whole baht ONLY for display.
 *
 * Rate selection (rate()):  manual override (if switched on)  →  last successful automatic rate  →  FX_FALLBACK_RATE.
 * Automatic updates: a keyless public API (Frankfurter = ECB reference rates; second source: fawazahmed0 currency-api via
 * jsDelivr). Refresh is lazy (first request after the interval, run AFTER the response is sent) and/or by cron
 * (bin/refresh-rates.php). A failed or implausible response never replaces a good stored rate and never breaks a page.
 */
final class Currency
{
    public const MIN_RATE = 10.0;      // sanity window for 1 USD in THB
    public const MAX_RATE = 100.0;
    public const MAX_JUMP = 0.25;      // reject an automatic rate that differs >25 % from the stored one
    public const RETRY_AFTER = 900;    // after a failed attempt wait 15 min before trying again

    private const DEFAULT_URLS = [
        'https://api.frankfurter.dev/v1/latest?base=USD&symbols=THB',
        'https://cdn.jsdelivr.net/npm/@fawazahmed0/currency-api@latest/v1/currencies/usd.min.json',
    ];

    private static ?array $state = null;
    /** @var ?callable(string):?string test hook: URL → response body */
    private static $fetcher = null;

    // ------------------------------------------------------------------ reading

    /** Current exchange-rate state with safe defaults (never throws). */
    public static function state(): array
    {
        if (self::$state !== null) {
            return self::$state;
        }
        $row = null;
        try {
            $row = Db::pdo()->query('SELECT * FROM fx_state WHERE id = 1')->fetch() ?: null;
        } catch (\Throwable $e) {
            error_log('[fx] cannot read state: '.$e->getMessage());
        }
        $row ??= [];

        return self::$state = $row + [
            'auto_enabled' => 1, 'interval_h' => 24, 'manual_on' => 0, 'manual_rate' => null, 'rate' => null,
            'provider' => '', 'fetched_at' => null, 'attempt_at' => null, 'status' => '', 'error' => '',
        ];
    }

    public static function reset(): void
    {
        self::$state = null;
    }

    public static function valid(mixed $r): bool
    {
        return is_numeric($r) && is_finite((float)$r) && (float)$r >= self::MIN_RATE && (float)$r <= self::MAX_RATE;
    }

    /** @return 'manual'|'auto'|'fallback' */
    public static function source(): string
    {
        $s = self::state();
        if ($s['manual_on'] && self::valid($s['manual_rate'])) {
            return 'manual';
        }

        return self::valid($s['rate']) ? 'auto' : 'fallback';
    }

    /** THB per 1 USD actually used on the site. */
    public static function rate(): float
    {
        $s = self::state();

        return match (self::source()) {
            'manual' => (float)$s['manual_rate'],
            'auto' => (float)$s['rate'],
            default => self::fallback(),
        };
    }

    public static function fallback(): float
    {
        $f = (float)Config::get('FX_FALLBACK_RATE', '34');

        return self::valid($f) ? $f : 34.0;
    }

    /** Run $fn with a hypothetical rate (admin previews); the stored state is untouched. */
    public static function usingRate(?float $rate, callable $fn): mixed
    {
        if (!self::valid($rate)) {
            return $fn();
        }
        $saved = self::state();
        self::$state = ['manual_on' => 1, 'manual_rate' => $rate] + $saved;
        try {
            return $fn();
        } finally {
            self::$state = $saved;
        }
    }

    /** THB → USD reference amount (display only): USD = THB ÷ rate. */
    public static function usd(float|int|string $thb, ?float $rate = null): float
    {
        return (float)$thb / ($rate ?? self::rate());
    }

    /** One-off conversion of an old USD amount to a clean THB base price (rounded to 10 baht). */
    public static function toBase(float|int|string $usd, ?float $rate = null): float
    {
        return round((float)$usd * ($rate ?? self::rate()) / 10) * 10;
    }

    /** USD → whole baht (legacy USD data only). */
    public static function thb(float|int|string $usd, ?float $rate = null): int
    {
        return (int)round((float)$usd * ($rate ?? self::rate()));
    }

    // ------------------------------------------------------------------ writing (admin)

    public static function saveSettings(bool $auto, int $intervalH, bool $manualOn, ?float $manualRate): ?string
    {
        if ($manualOn && !self::valid($manualRate)) {
            return 'Ручной курс: введите число от '.self::MIN_RATE.' до '.self::MAX_RATE.'.';
        }
        $intervalH = max(1, min(168, $intervalH));
        Db::pdo()->prepare('UPDATE fx_state SET auto_enabled = ?, interval_h = ?, manual_on = ?, manual_rate = ?, updated_at = ? WHERE id = 1')
            ->execute([(int)$auto, $intervalH, (int)$manualOn, self::valid($manualRate) ? $manualRate : self::state()['manual_rate'], Db::now()]);
        self::reset();

        return null;
    }

    // ------------------------------------------------------------------ automatic refresh

    /** Is an automatic refresh due (enabled, interval elapsed, not tried too recently)? */
    public static function due(?int $now = null): bool
    {
        $now ??= time();
        $s = self::state();
        if (!$s['auto_enabled']) {
            return false;
        }
        $fresh = $s['fetched_at'] && $now - (int)strtotime((string)$s['fetched_at']) < (int)$s['interval_h'] * 3600 && self::valid($s['rate']);
        $recent = $s['attempt_at'] && $now - (int)strtotime((string)$s['attempt_at']) < self::RETRY_AFTER;

        return !$fresh && !$recent;
    }

    /** Called at the very end of a public request: refresh after the response has been sent to the visitor. */
    public static function refreshIfDue(): void
    {
        try {
            if (!Config::bool('FX_LAZY_REFRESH', true) || !self::due()) {
                return;
            }
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_write_close();   // don't hold the visitor's session lock during the API call
            }
            if (function_exists('fastcgi_finish_request')) {
                @fastcgi_finish_request();
            }
            self::refresh(false);
        } catch (\Throwable $e) {
            error_log('[fx] lazy refresh failed: '.$e->getMessage());
        }
    }

    /**
     * Fetch the latest rate. $force = admin button / cron (ignores the interval and the retry pause).
     * @return array{ok:bool, message:string, rate:?float}
     */
    public static function refresh(bool $force = true): array
    {
        $pdo = Db::pdo();
        $now = Db::now();
        // Claim the attempt atomically so parallel requests don't all hit the API.
        $cut = date('Y-m-d H:i:s', time() - ($force ? 0 : self::RETRY_AFTER));
        $st = $pdo->prepare('UPDATE fx_state SET attempt_at = ? WHERE id = 1 AND (attempt_at IS NULL OR attempt_at <= ?)');
        $st->execute([$now, $cut]);
        if ($st->rowCount() < 1 && !$force) {
            return ['ok' => false, 'message' => 'Попытка уже выполняется.', 'rate' => null];
        }
        if ($force) {
            $pdo->prepare('UPDATE fx_state SET attempt_at = ? WHERE id = 1')->execute([$now]);
        }
        self::reset();
        $prev = self::valid(self::state()['rate']) ? (float)self::state()['rate'] : null;

        $errors = [];
        foreach (self::urls() as $url) {
            $host = (string)parse_url($url, PHP_URL_HOST);
            try {
                $rate = self::parse(self::http($url));
                if (!self::valid($rate)) {
                    throw new \RuntimeException('курс вне допустимого диапазона');
                }
                if ($prev && abs($rate / $prev - 1) > self::MAX_JUMP) {
                    throw new \RuntimeException('курс слишком сильно отличается от сохранённого ('.$rate.' vs '.$prev.')');
                }
                $pdo->prepare("UPDATE fx_state SET rate = ?, provider = ?, fetched_at = ?, status = 'ok', error = '', updated_at = ? WHERE id = 1")
                    ->execute([$rate, $host, Db::now(), Db::now()]);
                self::reset();

                return ['ok' => true, 'message' => 'Курс обновлён: 1 USD = '.rtrim(rtrim(number_format($rate, 4, '.', ''), '0'), '.').' THB ('.$host.').', 'rate' => $rate];
            } catch (\Throwable $e) {
                $errors[] = $host.': '.$e->getMessage();
            }
        }
        $msg = mb_substr(implode('; ', $errors), 0, 250);
        $pdo->prepare("UPDATE fx_state SET status = 'error', error = ?, updated_at = ? WHERE id = 1")->execute([$msg, Db::now()]);
        self::reset();
        error_log('[fx] refresh failed: '.$msg);

        return ['ok' => false, 'message' => 'Не удалось обновить курс — сохранён прежний. '.$msg, 'rate' => null];
    }

    /** @return list<string> */
    private static function urls(): array
    {
        $custom = array_values(array_filter([Config::get('FX_API_URL'), Config::get('FX_API_URL_2')]));

        return $custom ?: self::DEFAULT_URLS;
    }

    /** Accepts {"rates":{"THB":x}} (Frankfurter, exchangerate-style) and {"usd":{"thb":x}} (currency-api). */
    public static function parse(string $body): float
    {
        $j = json_decode($body, true);
        $v = is_array($j) ? ($j['rates']['THB'] ?? $j['usd']['thb'] ?? $j['conversion_rates']['THB'] ?? null) : null;
        if (!is_numeric($v)) {
            throw new \RuntimeException('в ответе нет курса THB');
        }

        return (float)$v;
    }

    public static function setFetcher(?callable $f): void
    {
        self::$fetcher = $f;
    }

    private static function http(string $url): string
    {
        if (self::$fetcher) {
            $body = (self::$fetcher)($url);
            if ($body === null) {
                throw new \RuntimeException('нет ответа');
            }

            return $body;
        }
        if (!function_exists('curl_init')) {
            throw new \RuntimeException('нет расширения PHP curl');
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 6,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_MAXFILESIZE => 1_000_000,
            CURLOPT_USERAGENT => 'rent-fx/1.0',
            CURLOPT_HTTPHEADER => ['Accept: application/json'],
        ]);
        $body = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($body === false || $code !== 200) {
            throw new \RuntimeException($err ?: 'HTTP '.$code);
        }

        return (string)$body;
    }
}

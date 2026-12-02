<?php

declare(strict_types=1);

namespace Rent;

use PDO;

/**
 * Catalogue persistence (cars, delivery areas, seasons, settings) — edited in the admin panel.
 * On first use the tables are seeded ONCE from the original data files (data/cars.php, car_meta.php, regions.php,
 * periods.php, extra.php); after that the database is the only source of truth and the data files are not read again.
 * The data files hold the ORIGINAL USD prices; the site currency is THB, so the seed converts them once (rate × USD,
 * rounded to 10 baht). $rate = 1.0 imports the numbers unchanged (used by the pricing regression test).
 */
final class CatalogStore
{
    /** Settings editable in the admin (amounts in THB), with defaults used when a value is missing. */
    public const SETTINGS = [
        'insurance' => 35,        // extended insurance, % of rental price
        'baby_chair' => 120,      // child seat, ฿ per day
        'sim' => 340,             // SIM card, ฿ per rental
        'extra_hour' => 4,        // +1 day if the return is more than N hours later than the pick-up time of day
        'min_rental_days' => 3,   // minimum rental period
    ];

    public function __construct(private PDO $pdo)
    {
    }

    public static function default(): self
    {
        return new self(Db::pdo());
    }

    /** Import the original data files if the catalogue tables are empty (idempotent). */
    public function seedIfEmpty(string $dataDir, ?float $rate = null): void
    {
        $rate ??= Currency::rate();
        $thb = static fn (float|int|string $usd): float => $rate === 1.0 ? (float)$usd : Currency::toBase($usd, $rate);
        if ((int)$this->pdo->query('SELECT COUNT(*) FROM cars')->fetchColumn() > 0) {
            return;
        }
        $now = Db::now();
        $this->pdo->beginTransaction();
        try {
            $meta = require $dataDir.'/car_meta.php';
            $ins = $this->pdo->prepare('INSERT INTO cars (id, name, model, slug, category, premium, year, engine, transmission, ac, fuel, consumption, seats,
                multimedia, rating, price, discount, deposit, available_from, available_to, image, gallery, active, sort, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?)');
            $i = 0;
            foreach (require $dataDir.'/cars.php' as $id => $c) {
                $id = (int)$id;
                $m = $meta[$id] ?? [];
                $name = $m['name'] ?? trim((string)preg_replace('/\s+/', ' ', (string)$c['model']));
                $ins->execute([
                    $id, $name, trim((string)$c['model']), $m['slug'] ?? Catalog::slugify($name), $m['category'] ?? 'sedan', !empty($m['premium']) ? 1 : 0,
                    (int)$c['year'] ?: null, (string)$c['engine'], (string)($c['transmission'] ?? 'auto'), !empty($c['ac']) ? 1 : 0,
                    trim((string)$c['fuel']), (string)($c['consumption'] ?? ''), Catalog::seats($c['seats'] ?? ''), (string)($c['multimedia'] ?? ''),
                    (string)($c['rating'] ?? ''), $thb($c['price']), (int)$c['discount'], $thb($c['deposit']),
                    self::dt($c['available']['start'] ?? null), self::dt($c['available']['end'] ?? null),
                    (string)$c['image'], json_encode(array_values($m['gallery'] ?? [])), (++$i) * 10, $now,
                ]);
            }
            $ins = $this->pdo->prepare('INSERT INTO regions (id, name, price, active, sort, updated_at) VALUES (?, ?, ?, 1, ?, ?)');
            $i = 0;
            foreach (require $dataDir.'/regions.php' as $id => $r) {
                $ins->execute([(int)$id, (string)$r['name'], $thb($r['price']), (++$i) * 10, $now]);
            }
            $ins = $this->pdo->prepare('INSERT INTO seasons (start_date, end_date, ratio, updated_at) VALUES (?, ?, ?, ?)');
            foreach (require $dataDir.'/periods.php' as $p) {
                $ins->execute([self::ymd($p['start']), self::ymd($p['end']), (float)$p['ratio'], $now]);
            }
            $extra = require $dataDir.'/extra.php';
            $set = $this->pdo->prepare('INSERT INTO settings (name, value, updated_at) VALUES (?, ?, ?)');
            foreach (self::SETTINGS as $k => $def) {
                $v = $k === 'min_rental_days' ? Config::int('MIN_RENTAL_DAYS', $def)
                    : (in_array($k, ['baby_chair', 'sim'], true) && isset($extra[$k]) ? $thb($extra[$k]) : ($extra[$k] ?? $def));
                $set->execute([$k, (string)$v, $now]);
            }
            $this->pdo->commit();
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /** @return list<array> cars ordered for display ($activeOnly = what visitors see). */
    public function cars(bool $activeOnly = true): array
    {
        return $this->pdo->query('SELECT * FROM cars'.($activeOnly ? ' WHERE active = 1' : '').' ORDER BY sort, id')->fetchAll();
    }

    public function regions(bool $activeOnly = true): array
    {
        return $this->pdo->query('SELECT * FROM regions'.($activeOnly ? ' WHERE active = 1' : '').' ORDER BY sort, id')->fetchAll();
    }

    public function seasons(): array
    {
        return $this->pdo->query('SELECT * FROM seasons ORDER BY start_date')->fetchAll();
    }

    /** @return array<string,string> */
    public function settings(): array
    {
        $out = array_map('strval', self::SETTINGS);
        foreach ($this->pdo->query('SELECT name, value FROM settings') as $r) {
            $out[$r['name']] = $r['value'];
        }

        return $out;
    }

    public function saveSetting(string $name, string $value): void
    {
        $this->pdo->prepare('DELETE FROM settings WHERE name = ?')->execute([$name]);
        $this->pdo->prepare('INSERT INTO settings (name, value, updated_at) VALUES (?, ?, ?)')->execute([$name, $value, Db::now()]);
    }

    /** Latest change in the catalogue (for sitemap lastmod). */
    public function lastModified(): int
    {
        $max = 0;
        foreach (['cars', 'regions', 'seasons', 'settings'] as $t) {
            $v = $this->pdo->query("SELECT MAX(updated_at) FROM $t")->fetchColumn();
            if ($v) {
                $max = max($max, (int)strtotime((string)$v));
            }
        }

        return $max ?: time();
    }

    private static function dt(?string $v): ?string
    {
        return $v ? date('Y-m-d H:i:s', strtotime($v)) : null;
    }

    private static function ymd(string $dmy): string
    {
        return \DateTimeImmutable::createFromFormat('!d.m.Y', $dmy)->format('Y-m-d');
    }
}

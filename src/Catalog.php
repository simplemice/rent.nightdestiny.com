<?php

declare(strict_types=1);

namespace Rent;

/**
 * Read-only view of the catalogue for the public site: cars, delivery areas, seasons and settings (from the database,
 * managed in /admin/) plus texts (data/translate.php, data/terms_en.php). One instance per request.
 */
final class Catalog
{
    public const CATEGORIES = [
        'sedan' => 'Седаны',
        'crossover' => 'Кроссоверы',
        'suv' => 'Внедорожники',
        'pickup' => 'Пикапы',
        'minivan' => 'Минивэны',
    ];

    public const CATEGORY_SINGULAR = [
        'sedan' => 'Седан',
        'crossover' => 'Кроссовер',
        'suv' => 'Внедорожник',
        'pickup' => 'Пикап',
        'minivan' => 'Минивэн',
    ];

    /** @var array<int,array<string,mixed>> */
    private array $cars = [];
    /** @var array<int,array{id:int,name:string,price:float}> */
    private array $regions = [];
    private array $periods;
    private array $extra;
    private array $texts;
    private array $textsEn;

    private static ?self $instance = null;

    public static function instance(): self
    {
        if (self::$instance === null) {
            $store = CatalogStore::default();
            $store->seedIfEmpty(APP_ROOT.'/data');
            self::$instance = new self($store, APP_ROOT.'/data');
        }

        return self::$instance;
    }

    /** Use a specific catalogue (tests). */
    public static function setInstance(self $c): void
    {
        self::$instance = $c;
    }

    /** Forget the cached instance (after admin edits within the same request, and in tests). */
    public static function reset(): void
    {
        self::$instance = null;
    }

    /**
     * Cars, delivery areas, seasons and settings come from the database (edited in /admin/).
     * Texts (rental terms, reviews) stay in data/translate.php and data/terms_en.php.
     */
    public function __construct(CatalogStore $store, string $dir)
    {
        foreach ($store->cars() as $row) {
            $id = (int)$row['id'];
            $this->cars[$id] = [
                'id' => $id,
                'name' => (string)$row['name'],
                'model' => (string)$row['model'],
                'slug' => (string)$row['slug'],
                'category' => isset(self::CATEGORIES[$row['category']]) ? (string)$row['category'] : 'sedan',
                'premium' => (bool)$row['premium'],
                'type' => (string)$row['category'],
                'year' => $row['year'] !== null ? (string)$row['year'] : '',
                'engine' => (string)$row['engine'],
                'transmission' => (string)$row['transmission'],
                'ac' => (int)$row['ac'],
                'fuel' => (string)$row['fuel'],
                'consumption' => (string)$row['consumption'],
                'seats' => $row['seats'] !== null ? (string)$row['seats'] : '',
                'seats_n' => $row['seats'] !== null ? (int)$row['seats'] : null,
                'multimedia' => (string)$row['multimedia'],
                'rating' => (string)$row['rating'],
                'price' => (float)$row['price'],
                'discount' => (int)$row['discount'],
                'deposit' => (float)$row['deposit'],
                'available' => [
                    'start' => $row['available_from'] ? date('Y-m-d H:i', strtotime((string)$row['available_from'])) : '',
                    'end' => $row['available_to'] ? date('Y-m-d H:i', strtotime((string)$row['available_to'])) : '',
                ],
                'image' => (string)$row['image'],
                'gallery' => array_values(array_filter((array)json_decode((string)$row['gallery'], true), 'is_string')),
                'tabs' => [],
            ];
        }
        foreach ($store->regions() as $r) {
            $this->regions[(int)$r['id']] = ['id' => (int)$r['id'], 'name' => (string)$r['name'], 'price' => (float)$r['price']];
        }
        // Same shape as the original data/periods.php (d.m.Y) — Pricing is unchanged.
        $this->periods = array_map(fn ($p) => [
            'start' => date('d.m.Y', strtotime((string)$p['start_date'])),
            'end' => date('d.m.Y', strtotime((string)$p['end_date'])),
            'ratio' => (float)$p['ratio'],
        ], $store->seasons());
        $this->extra = array_map(fn ($v) => is_numeric($v) ? $v + 0 : $v, $store->settings());
        $this->lastModified = $store->lastModified();
        $this->texts = (require $dir.'/translate.php')['ru'] ?? [];
        $this->textsEn = is_file($dir.'/terms_en.php') ? require $dir.'/terms_en.php' : [];
    }

    private int $lastModified = 0;

    public function lastModified(): int
    {
        return $this->lastModified;
    }

    /** @return array<int,array<string,mixed>> */
    public function cars(): array
    {
        return $this->cars;
    }

    public function car(int $id): ?array
    {
        return $this->cars[$id] ?? null;
    }

    /** Cars whose availability window covers [from, to] — same rule as the original Store::isCarAvailable. */
    public function availableCars(\DateTimeImmutable $from, \DateTimeImmutable $to): array
    {
        return array_filter($this->cars, fn (array $car) => $this->isAvailable($car, $from, $to));
    }

    public function isAvailable(array $car, \DateTimeImmutable $from, \DateTimeImmutable $to): bool
    {
        $start = $car['available']['start'] ?? '';
        $end = $car['available']['end'] ?? '';
        if ($start !== '' && ($d = \DateTimeImmutable::createFromFormat('Y-m-d H:i', $start)) && $d > $from) {
            return false;
        }
        if ($end !== '' && ($d = \DateTimeImmutable::createFromFormat('Y-m-d H:i', $end)) && $d < $to) {
            return false;
        }

        return true;
    }

    /** @return array<int,array{id:int,name:string,price:float}> in the original display order */
    public function regions(): array
    {
        return $this->regions;
    }

    public function region(int $id): ?array
    {
        return $this->regions[$id] ?? null;
    }

    public function defaultRegionId(): int
    {
        return (int)array_key_first($this->regions);
    }

    public function periods(): array
    {
        return $this->periods;
    }

    /** Last day covered by a seasonal ratio (used for the admin warning, audit D1). */
    public function seasonsEnd(): ?\DateTimeImmutable
    {
        $last = null;
        foreach ($this->periods as $p) {
            $d = \DateTimeImmutable::createFromFormat('!d.m.Y', (string)$p['end']);
            if ($d && (!$last || $d > $last)) {
                $last = $d;
            }
        }

        return $last;
    }

    public function extra(string $key): mixed
    {
        return $this->extra[$key] ?? null;
    }

    public function text(string $key): mixed
    {
        if (I18n::locale() === 'en' && isset($this->textsEn[$key])) {
            return $this->textsEn[$key];
        }

        return $this->texts[$key] ?? null;
    }

    /** @return list<array{name:string,date:string,description:string}> */
    public function reviews(int $carId): array
    {
        $r = $this->texts['car-review:'.$carId] ?? [];

        return is_array($r) ? $r : [];
    }

    public function minPrice(): float
    {
        return min(array_column($this->cars, 'price'));
    }

    public static function url(array $car): string
    {
        return '/cars/'.$car['id'].'-'.$car['slug'].'/';
    }

    /** Public URL of a car image: plain file name = original photo in assets/img/cars/, "uploads/…" = uploaded in the admin. */
    public static function imageUrl(string $file): string
    {
        if (str_contains($file, '/')) {
            return '/assets/'.implode('/', array_map('rawurlencode', explode('/', ltrim($file, '/'))));
        }

        return '/assets/img/cars/'.rawurlencode($file);
    }

    /** Absolute file path of a car image (see imageUrl). */
    public static function imagePath(string $file): string
    {
        return APP_ROOT.(str_contains($file, '/') ? '/assets/'.ltrim($file, '/') : '/assets/img/cars/'.$file);
    }

    public static function seats(mixed $raw): ?int
    {
        $key = mb_strtolower(trim((string)$raw));
        $map = ['пять' => 5, 'семь' => 7, 'четыре' => 4, 'шесть' => 6, 'восемь' => 8, 'девять' => 9];

        return $map[$key] ?? (ctype_digit($key) ? (int)$key : null);
    }

    public static function slugify(string $s): string
    {
        return trim((string)preg_replace('/[^a-z0-9]+/', '-', strtolower($s)), '-');
    }
}

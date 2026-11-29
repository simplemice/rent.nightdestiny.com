<?php

declare(strict_types=1);

namespace Rent;

/**
 * Read-only access to the business data files in data/ (cars, regions, periods, extras, texts).
 * Data files keep the exact format of the original app/payload/*.php so they can be synced 1:1.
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
        return self::$instance ??= new self(APP_ROOT.'/data');
    }

    public function __construct(string $dir)
    {
        $meta = require $dir.'/car_meta.php';
        foreach (require $dir.'/cars.php' as $id => $car) {
            $id = (int)$id;
            $m = $meta[$id] ?? [];
            $car['id'] = $id;
            $car['name'] = $m['name'] ?? trim((string)preg_replace('/\s+/', ' ', (string)$car['model']));
            $car['slug'] = $m['slug'] ?? self::slugify($car['name']);
            $car['category'] = $m['category'] ?? 'sedan';
            $car['premium'] = !empty($m['premium']);
            $car['gallery'] = $m['gallery'] ?? [];
            $car['seats_n'] = self::seats($car['seats'] ?? '');
            $car['price'] = (float)$car['price'];
            $car['deposit'] = (float)$car['deposit'];
            $car['discount'] = (int)$car['discount'];
            $this->cars[$id] = $car;
        }
        foreach (require $dir.'/regions.php' as $id => $r) {
            $this->regions[(int)$id] = ['id' => (int)$id, 'name' => (string)$r['name'], 'price' => (float)$r['price']];
        }
        $this->periods = require $dir.'/periods.php';
        $this->extra = require $dir.'/extra.php';
        $this->texts = (require $dir.'/translate.php')['ru'] ?? [];
        $this->textsEn = is_file($dir.'/terms_en.php') ? require $dir.'/terms_en.php' : [];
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

    public static function imageUrl(string $file): string
    {
        return '/assets/img/cars/'.rawurlencode($file);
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

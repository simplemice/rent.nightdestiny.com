<?php

declare(strict_types=1);

namespace Rent;

/**
 * Live business numbers for content pages (guides, locations, FAQs). Content never hard-codes prices or fees:
 * it calls these helpers, so text always matches data/*.php and the booking calculator.
 */
final class Facts
{
    /** Collections = landing pages under /cars/{key}/ (body types + two cross-cutting groups). */
    public const COLLECTIONS = ['sedan', 'crossover', 'suv', 'pickup', 'minivan', 'family', 'premium'];

    private Pricing $pricing;
    private array $fromCache = [];

    public function __construct(public Catalog $catalog)
    {
        $this->pricing = new Pricing($catalog);
    }

    public static function collectionCars(Catalog $c, string $key): array
    {
        return array_filter($c->cars(), fn ($car) => match ($key) {
            'family' => ($car['seats_n'] ?? 0) >= 7,
            'premium' => $car['premium'],
            default => $car['category'] === $key,
        });
    }

    public function cars(string $collection): array
    {
        return self::collectionCars($this->catalog, $collection);
    }

    public function count(string $collection): int
    {
        return count($this->cars($collection));
    }

    /** Lowest default per-day price (tomorrow, min rental) in a collection, or for all cars. */
    public function from(?string $collection = null): string
    {
        return View::money($this->fromRaw($collection));
    }

    public function fromRaw(?string $collection = null): float
    {
        $cars = $collection ? $this->cars($collection) : $this->catalog->cars();
        $min = INF;
        foreach ($cars as $car) {
            $min = min($min, $this->fromCache[$car['id']] ??= $this->pricing->quote($car, Rental::defaults($this->catalog))['per_day']);
        }

        return $min === INF ? 0.0 : $min;
    }

    public function maxFrom(): string
    {
        $max = 0.0;
        foreach ($this->catalog->cars() as $car) {
            $max = max($max, $this->fromCache[$car['id']] ??= $this->pricing->quote($car, Rental::defaults($this->catalog))['per_day']);
        }

        return View::money($max);
    }

    public function fee(int $regionId): string
    {
        return View::money($this->catalog->region($regionId)['price'] ?? 0);
    }

    public function region(int $regionId): string
    {
        return (string)($this->catalog->region($regionId)['name'] ?? '');
    }

    public function minFee(): string
    {
        return View::money(min(array_column($this->catalog->regions(), 'price')));
    }

    public function maxFee(): string
    {
        return View::money(max(array_column($this->catalog->regions(), 'price')));
    }

    public function regionCount(): int
    {
        return count($this->catalog->regions());
    }

    public function depositMin(?string $collection = null): string
    {
        return View::money(min(array_column($collection ? $this->cars($collection) : $this->catalog->cars(), 'deposit')));
    }

    public function depositMax(?string $collection = null): string
    {
        return View::money(max(array_column($collection ? $this->cars($collection) : $this->catalog->cars(), 'deposit')));
    }

    public function insurancePct(): string
    {
        return (string)$this->catalog->extra('insurance');
    }

    public function chair(): string
    {
        return View::money((float)$this->catalog->extra('baby_chair'));
    }

    public function sim(): string
    {
        return View::money((float)$this->catalog->extra('sim'));
    }

    public function extraHour(): int
    {
        return (int)$this->catalog->extra('extra_hour');
    }

    public function minDays(): int
    {
        return Rental::minDays();
    }

    public function carCount(): int
    {
        return count($this->catalog->cars());
    }

    public function hours(): string
    {
        return View::HOURS;
    }

    /** Localised link to a car page. */
    public function car(int $id): string
    {
        $car = $this->catalog->car($id);

        return $car ? '<a href="'.View::e(View::u(Catalog::url($car))).'">'.View::e($car['name']).'</a>' : '';
    }

    /** Localised link to any page. */
    public function link(string $path, string $text): string
    {
        return '<a href="'.View::e(View::u($path)).'">'.$text.'</a>';
    }

    /**
     * Example quote: total for $days days starting at 12:00 on $date (Y-m-d), pick-up & return at $regionId, no extras.
     * Used for transparent, clearly labelled examples (e.g. monthly rental).
     * @return array{total:string, per_day:string, rent:string, delivery:string, deposit:string, start:string}
     */
    public function example(int $carId, string $date, int $days, int $regionId = 1): array
    {
        $car = $this->catalog->car($carId);
        $from = (new \DateTimeImmutable($date))->setTime(12, 0);
        $q = $this->pricing->quote($car, new Rental($from, $from->add(new \DateInterval("P{$days}D")), $regionId, $regionId, explicitDates: true));

        return [
            'total' => View::money($q['total']), 'per_day' => View::money($q['per_day']), 'rent' => View::money($q['rent']),
            'delivery' => View::money($q['delivery']), 'deposit' => View::money($q['deposit']), 'start' => $from->format('d.m.Y'),
        ];
    }

    /**
     * Start dates (Y-m-d) of the upcoming season periods with the lowest and the highest price ratio (null if none ahead).
     * @return array{low:?string, high:?string}
     */
    public function seasonStarts(): array
    {
        $low = $high = null;
        $lowR = INF;
        $highR = 0.0;
        $tomorrow = new \DateTimeImmutable('tomorrow');
        foreach ($this->catalog->periods() as $p) {
            $start = \DateTimeImmutable::createFromFormat('!d.m.Y', (string)$p['start']);
            if (!$start || $start < $tomorrow) {
                continue;
            }
            $r = (float)$p['ratio'];
            if ($r < $lowR) { $lowR = $r; $low = $start->format('Y-m-d'); }
            if ($r > $highR) { $highR = $r; $high = $start->format('Y-m-d'); }
        }

        return ['low' => $low, 'high' => $high];
    }

}

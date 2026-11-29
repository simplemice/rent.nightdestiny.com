<?php

declare(strict_types=1);

namespace Rent;

/**
 * Price calculation. A faithful port of the original Monkeycar\Calculator::calculatePrice():
 *   1. per-day base = car price reduced by the car discount %, rounded UP to a whole dollar;
 *   2. days = whole days between pick-up and return, +1 if the remaining hours exceed extra_hour (4), min 1;
 *   3. each day is multiplied by the seasonal ratio of the period that day falls into (no period → ratio 1);
 *   4. per-day average is rounded to cents, rent = average × days;
 *   5. options: insurance = rent × 35 %, child seat = 3.5 × days, SIM = 10 (flat);
 *   6. delivery = pick-up region fee + return region fee;
 *   7. total = rent + delivery + options (the refundable deposit is NOT part of the total).
 *
 * One deliberate fix (audit S6): season boundaries are whole days (00:00 first day … 23:59:59 last day).
 * The original inherited the current wall-clock time, so prices on season edge days changed with the time of day.
 */
final class Pricing
{
    public function __construct(private Catalog $catalog)
    {
    }

    /**
     * @return array{days:int, per_day:float, per_day_old:?float, rent:float, discount_percent:int, discount_amount:?float,
     *   delivery:float, pickup_fee:float, return_fee:float, options:float, option_prices:array{insurance:float,child_seat:float,sim:float},
     *   total:float, deposit:float, currency:string}
     */
    public function quote(array $car, Rental $r): array
    {
        $discount = (int)$car['discount'];
        $base = self::reduce((float)$car['price'], $discount);

        $days = self::billableDays($r->from, $r->to, (int)$this->catalog->extra('extra_hour'));

        $rent = 0.0;
        for ($i = 0; $i < $days; $i++) {
            $rent += $base * $this->ratioFor($r->from->add(new \DateInterval("P{$i}D")));
        }

        $optionPrices = [
            'insurance' => round($rent * (float)$this->catalog->extra('insurance') / 100, 2),
            'child_seat' => round($days * (float)$this->catalog->extra('baby_chair'), 2),
            'sim' => round((float)$this->catalog->extra('sim'), 2),
        ];
        $options = 0.0;
        if ($r->insurance) {
            $options += $rent * (float)$this->catalog->extra('insurance') / 100;
        }
        if ($r->childSeat) {
            $options += $days * (float)$this->catalog->extra('baby_chair');
        }
        if ($r->sim) {
            $options += (float)$this->catalog->extra('sim');
        }
        $options = round($options, 2);

        $pickupFee = (float)($this->catalog->region($r->pickupId)['price'] ?? 0);
        $returnFee = (float)($this->catalog->region($r->returnId)['price'] ?? 0);

        $perDay = round($rent / $days, 2);
        $rent = $perDay * $days;

        return [
            'days' => $days,
            'per_day' => $perDay,
            'per_day_old' => $discount ? self::increase($perDay, $discount) : null,
            'rent' => round($rent, 2),
            'discount_percent' => $discount,
            'discount_amount' => $discount ? $rent - self::reduce($rent, $discount) : null,
            'delivery' => $pickupFee + $returnFee,
            'pickup_fee' => $pickupFee,
            'return_fee' => $returnFee,
            'options' => $options,
            'option_prices' => $optionPrices,
            'total' => round($rent + $pickupFee + $returnFee + $options, 2),
            'deposit' => (float)$car['deposit'],
            'currency' => 'USD',
        ];
    }

    public static function billableDays(\DateTimeImmutable $from, \DateTimeImmutable $to, int $extraHour): int
    {
        $diff = $to->diff($from);
        $days = (int)$diff->days;
        if ($diff->h > $extraHour) {
            $days++;
        }

        return max(1, $days);
    }

    public function ratioFor(\DateTimeImmutable $day): float
    {
        foreach ($this->catalog->periods() as $p) {
            $ratio = (float)$p['ratio'];
            if (!$ratio) {
                continue;
            }
            $start = \DateTimeImmutable::createFromFormat('!d.m.Y', (string)$p['start']);
            $end = \DateTimeImmutable::createFromFormat('!d.m.Y', (string)$p['end']);
            if ($start && $end && $day >= $start && $day <= $end->setTime(23, 59, 59)) {
                return $ratio;
            }
        }

        return 1.0;
    }

    private static function reduce(float $price, int $percent): float
    {
        return $percent ? ceil($price * (1 - $percent / 100)) : $price;
    }

    private static function increase(float $price, int $percent): float
    {
        return $percent ? ceil($price * (1 + $percent / 100)) : $price;
    }
}

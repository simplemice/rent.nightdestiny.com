<?php

declare(strict_types=1);

namespace Rent;

/**
 * Rental parameters (dates, locations, extras) parsed from query/POST data.
 * Accepts both the old link format "Y-m-d H:i" (place_from/place_to/date_from/date_to/insurance/chair/sim — kept so
 * existing links keep working) and the HTML datetime-local format "Y-m-d\TH:i".
 */
final class Rental
{
    /** @var array<string,string> field => error message (current language, shown to the visitor) */
    public array $errors = [];

    public function __construct(
        public \DateTimeImmutable $from,
        public \DateTimeImmutable $to,
        public int $pickupId,
        public int $returnId,
        public bool $insurance = false,
        public bool $childSeat = false,
        public bool $sim = false,
        public bool $explicitDates = false,
    ) {
    }

    public static function defaults(Catalog $c): self
    {
        $from = (new \DateTimeImmutable('tomorrow'))->setTime(12, 0);
        $region = $c->defaultRegionId();

        return new self($from, $from->add(new \DateInterval('P'.self::minDays().'D')), $region, $region);
    }

    public static function minDays(): int
    {
        return max(1, (int)(Catalog::instance()->extra('min_rental_days') ?? Config::int('MIN_RENTAL_DAYS', 3)));
    }

    /**
     * Lenient parse for browsing (invalid values fall back to defaults, like the original site).
     * Use validate() before accepting a booking.
     */
    public static function fromArray(array $in, Catalog $c): self
    {
        $r = self::defaults($c);
        $pickup = self::scalarInt($in['place_from'] ?? null);
        if ($pickup && $c->region($pickup)) {
            $r->pickupId = $pickup;
        }
        $return = self::scalarInt($in['place_to'] ?? null);
        $differentReturn = !empty($in['new_return']) || ($return && $return !== $r->pickupId && !array_key_exists('new_return', $in));
        $r->returnId = ($differentReturn && $return && $c->region($return)) ? $return : $r->pickupId;

        $from = self::parseDate($in['date_from'] ?? null);
        $to = self::parseDate($in['date_to'] ?? null);
        if ($from && $to && $to > $from && $from->getTimestamp() >= time()) {
            $r->from = $from;
            $r->to = $to;
            $r->explicitDates = true;
        }
        $r->insurance = self::flag($in['insurance'] ?? null);
        $r->childSeat = self::flag($in['chair'] ?? null);
        $r->sim = self::flag($in['sim'] ?? null);

        return $r;
    }

    /** Strict parse for a booking submission: every problem is reported in $errors. */
    public static function strict(array $in, Catalog $c): self
    {
        $r = self::defaults($c);
        $pickup = self::scalarInt($in['place_from'] ?? null);
        if (!$pickup || !$c->region($pickup)) {
            $r->errors['place_from'] = __('v.place_from');
        } else {
            $r->pickupId = $pickup;
        }
        $r->returnId = $r->pickupId;
        if (!empty($in['new_return'])) {
            $return = self::scalarInt($in['place_to'] ?? null);
            if (!$return || !$c->region($return)) {
                $r->errors['place_to'] = __('v.place_to');
            } else {
                $r->returnId = $return;
            }
        }

        $from = self::parseDate($in['date_from'] ?? null);
        $to = self::parseDate($in['date_to'] ?? null);
        if (!$from) {
            $r->errors['date_from'] = __('v.date_from');
        } elseif ($from->getTimestamp() < time()) {
            $r->errors['date_from'] = __('v.date_from_past');
        } elseif ($from > new \DateTimeImmutable('+2 years')) {
            $r->errors['date_from'] = __('v.date_from_far');
        }
        if (!$to) {
            $r->errors['date_to'] = __('v.date_to');
        } elseif ($from && $to <= $from) {
            $r->errors['date_to'] = __('v.date_to_before');
        } elseif ($from && $to->getTimestamp() - $from->getTimestamp() < self::minDays() * 86400) {
            $r->errors['date_to'] = __('v.min_days', self::minDays());
        } elseif ($from && $to > $from->add(new \DateInterval('P1Y'))) {
            $r->errors['date_to'] = __('v.max');
        }
        if ($from && $to && !isset($r->errors['date_from']) && !isset($r->errors['date_to'])) {
            $r->from = $from;
            $r->to = $to;
            $r->explicitDates = true;
        }
        $r->insurance = self::flag($in['insurance'] ?? null);
        $r->childSeat = self::flag($in['chair'] ?? null);
        $r->sim = self::flag($in['sim'] ?? null);

        return $r;
    }

    /** Query parameters for links (old parameter names kept for compatibility). */
    public function query(bool $withDates = true): array
    {
        $q = ['place_from' => $this->pickupId];
        if ($this->returnId !== $this->pickupId) {
            $q['new_return'] = 1;
            $q['place_to'] = $this->returnId;
        }
        if ($withDates && $this->explicitDates) {
            $q['date_from'] = $this->from->format('Y-m-d H:i');
            $q['date_to'] = $this->to->format('Y-m-d H:i');
        }
        foreach (['insurance' => $this->insurance, 'chair' => $this->childSeat, 'sim' => $this->sim] as $k => $v) {
            if ($v) {
                $q[$k] = 1;
            }
        }

        return $q;
    }

    public static function parseDate(mixed $raw): ?\DateTimeImmutable
    {
        if (!is_string($raw) || strlen($raw) > 25) {
            return null;
        }
        $raw = str_replace('T', ' ', trim($raw));
        foreach (['!Y-m-d H:i', '!Y-m-d H:i:s'] as $fmt) {
            $d = \DateTimeImmutable::createFromFormat($fmt, $raw);
            $errors = \DateTimeImmutable::getLastErrors();
            if ($d && (!$errors || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))) {
                return $d->setTime((int)$d->format('H'), (int)$d->format('i'));
            }
        }

        return null;
    }

    private static function scalarInt(mixed $v): int
    {
        return is_scalar($v) && is_numeric($v) ? (int)$v : 0;
    }

    private static function flag(mixed $v): bool
    {
        return is_scalar($v) && in_array((string)$v, ['1', 'on', 'true', 'yes'], true);
    }
}

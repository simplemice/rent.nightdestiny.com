<?php

declare(strict_types=1);

namespace Rent;

/**
 * Telegram text for a stored booking request (HTML parse mode).
 * Keeps every field and English label of the original api/send.php message, adds the new fields
 * (request id, email, messenger, comment, submission time, status). All user text is HTML-escaped.
 */
final class BookingMessage
{
    public static function render(array $b, bool $isRetry = false): string
    {
        $yn = static fn ($v) => $v ? 'Yes' : 'No';
        // new requests are in THB (฿), requests created before the THB switch are in USD ($)
        $thb = ($b['currency'] ?? 'USD') === 'THB';
        $money = static fn ($v) => $thb ? '฿'.number_format((float)$v, 0, '.', ',') : self::money((float)$v).'$';
        $date = static fn (string $v) => (new \DateTimeImmutable($v))->format('d.m.Y H:i');

        $rows = [
            'Request ID' => $b['public_id'],
            'Status' => 'New request',
            'Name' => $b['customer_name'],
            'Phone' => $b['customer_phone'],
            'Email' => $b['customer_email'] ?: null,
            'Telegram / WhatsApp' => $b['customer_messenger'] ?: null,

            'Car' => $b['car_name'].' ('.$b['car_id'].')',
            'Car Deposit' => $money($b['deposit']),

            'Pick up' => $b['pickup_location'],
            'Drop off' => $b['return_location'],
            'Start Date' => $date($b['pickup_at']),
            'End Date' => $date($b['return_at']),
            'Days' => (string)$b['days'],

            'Insurance' => $yn($b['opt_insurance']),
            'Baby Chair' => $yn($b['opt_child_seat']),
            'Sim' => $yn($b['opt_sim']),

            'Price' => $money($b['price_rent']).' ('.$money($b['price_per_day']).'/day)',
            'Discount' => $b['discount_percent'].'%',
            'Delivery' => $money($b['price_delivery']),
            'Options' => $money($b['price_options']),
            'Total Price' => $money($b['price_total']),
            'Total in USD (reference)' => $thb && !empty($b['fx_rate']) ? '$'.number_format((float)$b['price_total'] / (float)$b['fx_rate'], 2, '.', ',').' (1 USD = '.rtrim(rtrim(number_format((float)$b['fx_rate'], 4, '.', ''), '0'), '.').' THB)' : null,
            'Comment' => $b['customer_comment'] ?: null,
            'Language' => strtoupper((string)($b['locale'] ?? 'ru')),
            'Submitted' => $date($b['created_at']).' (Phuket time)',
        ];

        $out = '<b>'.($isRetry ? '🔁 NEW CAR RENTAL REQUEST (delayed delivery)' : '🚗 NEW CAR RENTAL REQUEST')."</b>\n\n";
        foreach ($rows as $label => $value) {
            if ($value === null || $value === '') {
                continue;
            }
            $out .= '<b>'.self::e($label).'</b>: '.self::e((string)$value)."\n";
        }
        $out .= "\nOrder from rent.nightdestiny.com";

        return $out;
    }

    public static function money(float $v): string
    {
        return rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.');
    }

    private static function e(string $s): string
    {
        return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

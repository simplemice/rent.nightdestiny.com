<?php

declare(strict_types=1);

namespace Rent;

/**
 * Verified business identity — the ONLY place these facts live. Every value is taken from the original website
 * (header/footer/contacts) or confirmed by the owner (opening hours 09:00–22:00, 2026-11-30). Nothing here is invented:
 * no street address (the original shows only district + postcode), no email (none on the rental site), no geo coordinates,
 * no founding date, no ratings. Schema.org output and visible pages both read from here, so they cannot disagree.
 */
final class Business
{
    public const NAME = 'Nightdestiny';
    public const BRAND = 'Nightdestiny Car Rental';
    public const LEGAL_NAME = 'Nightdestiny Co.,Ltd';
    public const PHONE = View::PHONE;
    public const PHONE_DISPLAY = View::PHONE_DISPLAY;
    public const LOCALITY = 'Mueang Phuket District';
    public const REGION = 'Phuket';
    public const POSTCODE = '83100';
    public const COUNTRY = 'TH';
    public const MAP_OFFICE = View::MAPS_OFFICE;
    public const MAP_ADDRESS = View::MAPS_ADDRESS;
    public const SAME_AS = [View::INSTAGRAM, View::TELEGRAM];
    public const LANGUAGES = ['English', 'Russian'];

    public static function addressLine(): string
    {
        return self::LOCALITY.', '.self::REGION.' '.self::POSTCODE.', Thailand';
    }
}

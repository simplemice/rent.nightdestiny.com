<?php

declare(strict_types=1);

namespace Rent;

/**
 * Editorial content (collections, locations, guides, about/contact, FAQs) in content/{en,ru}/{name}.php.
 * Each file returns a function(Facts $F): array, so prices/fees/deposits are inserted from live data, never typed by hand.
 */
final class Content
{
    private static array $cache = [];

    public static function get(string $name, ?string $locale = null): array
    {
        $locale ??= I18n::locale();
        $key = $locale.'/'.$name;
        if (!isset(self::$cache[$key])) {
            $file = APP_ROOT.'/content/'.$locale.'/'.$name.'.php';
            $prev = I18n::locale();
            I18n::set($locale);    // money formatting / links inside content use the content's language
            try {
                $fn = require $file;
                self::$cache[$key] = $fn(new Facts(Catalog::instance()));
            } finally {
                I18n::set($prev);
            }
        }

        return self::$cache[$key];
    }

    public static function item(string $name, string $slug): ?array
    {
        return self::get($name)[$slug] ?? null;
    }
}

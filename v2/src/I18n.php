<?php

declare(strict_types=1);

namespace Rent;

/**
 * Two languages: English (default, no URL prefix) and Russian (/ru/ prefix).
 * Strings live in lang/{en,ru}.php; a missing Russian key falls back to English, a missing key shows the key.
 */
final class I18n
{
    public const LOCALES = ['en', 'ru'];
    public const DEFAULT = 'en';

    private static string $locale = self::DEFAULT;
    /** @var array<string,array<string,string>> */
    private static array $dicts = [];

    public static function set(string $locale): void
    {
        self::$locale = in_array($locale, self::LOCALES, true) ? $locale : self::DEFAULT;
    }

    public static function locale(): string
    {
        return self::$locale;
    }

    public static function t(string $key, mixed ...$args): string
    {
        $s = self::dict(self::$locale)[$key] ?? self::dict(self::DEFAULT)[$key] ?? $key;

        return $args ? vsprintf($s, $args) : $s;
    }

    /** Localised path: "/cars/" → "/cars/" (en) or "/ru/cars/" (ru). $path must start with "/". */
    public static function url(string $path, ?string $locale = null): string
    {
        $locale ??= self::$locale;

        return $locale === self::DEFAULT ? $path : '/'.$locale.$path;
    }

    /** Subset of the dictionary for client-side JS. */
    public static function export(array $keys): array
    {
        $out = [];
        foreach ($keys as $k) {
            $out[$k] = self::t($k);
        }

        return $out;
    }

    private static function dict(string $locale): array
    {
        return self::$dicts[$locale] ??= (require APP_ROOT.'/lang/'.$locale.'.php');
    }
}

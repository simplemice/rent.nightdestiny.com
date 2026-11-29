<?php

declare(strict_types=1);

namespace Rent;

/**
 * Schema.org JSON-LD builders. Rules (see docs/seo/SEO-03):
 *  - one business node (AutoRental, a LocalBusiness subtype) with a stable @id; other pages reference it;
 *  - only facts that are visible on the site (Business constants, delivery areas, hours);
 *  - no ratings/reviews markup, no Offer/availability for cars (prices are enquiry quotes, not confirmed offers);
 *  - FAQPage only on pages that show the same questions and answers.
 */
final class Schema
{
    public static function id(string $frag): string
    {
        return View::abs('/#'.$frag);
    }

    public static function business(Catalog $c): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'AutoRental',
            '@id' => self::id('business'),
            'name' => Business::NAME,
            'alternateName' => Business::BRAND,
            'legalName' => Business::LEGAL_NAME,
            'url' => View::abs('/'),
            'logo' => View::abs('/assets/img/brand/logo.png'),
            'image' => View::abs('/assets/img/brand/og-cover.jpg'),
            'telephone' => Business::PHONE,
            'address' => [
                '@type' => 'PostalAddress',
                'addressLocality' => Business::LOCALITY,
                'addressRegion' => Business::REGION,
                'postalCode' => Business::POSTCODE,
                'addressCountry' => Business::COUNTRY,
            ],
            'hasMap' => Business::MAP_OFFICE,
            'openingHoursSpecification' => [[
                '@type' => 'OpeningHoursSpecification',
                'dayOfWeek' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'],
                'opens' => View::OPENS,
                'closes' => View::CLOSES,
            ]],
            'areaServed' => array_merge(
                [['@type' => 'AdministrativeArea', 'name' => 'Phuket']],
                array_values(array_map(fn ($r) => ['@type' => 'Place', 'name' => $r['name'].', Phuket'], $c->regions()))
            ),
            'knowsLanguage' => ['en', 'ru'],
            'contactPoint' => [[
                '@type' => 'ContactPoint',
                'telephone' => Business::PHONE,
                'contactType' => 'reservations',
                'availableLanguage' => Business::LANGUAGES,
            ]],
            'sameAs' => Business::SAME_AS,
        ];
    }

    public static function website(): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            '@id' => self::id('website'),
            'url' => View::abs('/'),
            'name' => Business::BRAND,
            'inLanguage' => ['en', 'ru'],
            'publisher' => ['@id' => self::id('business')],
        ];
    }

    /** @param string $type WebPage|CollectionPage|AboutPage|ContactPage|ItemPage */
    public static function page(string $type, string $path, string $name, string $description = '', array $extra = []): array
    {
        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => $type,
            '@id' => View::abs(I18n::url($path)).'#webpage',
            'url' => View::abs(I18n::url($path)),
            'name' => $name,
            'description' => $description ?: null,
            'inLanguage' => I18n::locale(),
            'isPartOf' => ['@id' => self::id('website')],
            'about' => ['@id' => self::id('business')],
        ] + $extra, fn ($v) => $v !== null);
    }

    /** @param list<array{0:string,1:string}> $items [name, unprefixed path] */
    public static function breadcrumbs(array $items): array
    {
        $list = [];
        foreach ($items as $i => [$name, $url]) {
            $list[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $name, 'item' => View::abs(I18n::url($url))];
        }

        return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $list];
    }

    /** @param list<array{q:string,a:string}> $faq answers may contain simple HTML links */
    public static function faq(array $faq): ?array
    {
        if (!$faq) {
            return null;
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'inLanguage' => I18n::locale(),
            'mainEntity' => array_map(fn ($f) => [
                '@type' => 'Question',
                'name' => $f['q'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => trim(strip_tags($f['a'], '<a><b><strong><br><ul><li>'))],
            ], $faq),
        ];
    }

    public static function itemList(array $cars): array
    {
        $items = [];
        $i = 0;
        foreach ($cars as $car) {
            $items[] = ['@type' => 'ListItem', 'position' => ++$i, 'url' => View::abs(I18n::url(Catalog::url($car))), 'name' => $car['name']];
        }

        return ['@context' => 'https://schema.org', '@type' => 'ItemList', 'numberOfItems' => count($items), 'itemListElement' => $items];
    }

    /** Vehicle description only (no Offer: rental prices on this site are enquiry quotes, see class doc). */
    public static function car(array $car): array
    {
        $diesel = str_contains(mb_strtolower((string)$car['fuel']), 'дизел');

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Car',
            '@id' => View::abs(I18n::url(Catalog::url($car))).'#car',
            'name' => $car['name'],
            'brand' => ['@type' => 'Brand', 'name' => explode(' ', $car['name'])[0]],
            'image' => View::abs(View::carImagePath($car, 800, 'webp') ?? Catalog::imageUrl($car['image'])),
            'url' => View::abs(I18n::url(Catalog::url($car))),
            'vehicleModelDate' => (string)$car['year'],
            'bodyType' => __('cat1.'.$car['category']),
            'vehicleTransmission' => 'Automatic',
            'fuelType' => $diesel ? 'Diesel' : 'Gasoline',
            'vehicleSeatingCapacity' => $car['seats_n'],
            'vehicleEngine' => ['@type' => 'EngineSpecification', 'engineDisplacement' => ['@type' => 'QuantitativeValue', 'value' => (float)$car['engine'], 'unitCode' => 'LTR']],
        ], fn ($v) => $v !== null);
    }

    public static function article(string $path, string $headline, string $description, string $updated, string $published): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            '@id' => View::abs(I18n::url($path)).'#article',
            'headline' => $headline,
            'description' => $description,
            'inLanguage' => I18n::locale(),
            'datePublished' => $published,
            'dateModified' => $updated,
            'mainEntityOfPage' => View::abs(I18n::url($path)),
            'image' => View::abs('/assets/img/brand/og-cover.jpg'),
            'author' => ['@id' => self::id('business')],
            'publisher' => ['@id' => self::id('business')],
        ];
    }
}

<?php

declare(strict_types=1);

namespace Rent;

/** Plain-PHP templates with escaping helpers. Templates live in templates/. */
final class View
{
    public const PHONE = '+66942654121';
    public const PHONE_DISPLAY = '+66 94 265 4121';
    public const WHATSAPP = 'https://wa.me/66942654121';
    /** Car of the page being rendered (set by App::html) — WhatsApp links on that page ask about this car. */
    public static ?string $waCar = null;
    public const TELEGRAM = 'https://t.me/simplemice';
    public const INSTAGRAM = 'https://www.instagram.com/simplemice_';
    public const MAPS_OFFICE = 'https://maps.app.goo.gl/9b4uR9qGfEuf6xnRA';
    public const MAPS_ADDRESS = 'https://maps.app.goo.gl/kx18WyUyw1NcPhos5';
    public const REVIEW_URL = 'https://g.page/nightdestiny?gm';
    public const ESTATE_URL = 'https://estate.nightdestiny.com/';
    public const HOURS = '09:00–22:00';
    public const OPENS = '09:00';
    public const CLOSES = '22:00';
    public const SITE_NAME = 'Nightdestiny';

    public static function render(string $template, array $vars = [], ?string $layout = 'layout'): string
    {
        $content = self::partial($template, $vars);
        if ($layout === null) {
            return $content;
        }

        return self::partial($layout, $vars + ['content' => $content]);
    }

    /** Pre-filled WhatsApp message: about $car (or the page's car) when known, otherwise the general request. */
    public static function waMessage(?string $car = null): string
    {
        $car = trim((string)($car ?? self::$waCar));

        return $car !== '' ? __('wa.msg_car', $car) : __('wa.msg_general');
    }

    /** wa.me link with the message properly URL-encoded (RFC 3986, %20 for spaces). */
    public static function wa(?string $car = null, ?string $message = null): string
    {
        return self::WHATSAPP.'?text='.rawurlencode($message ?? self::waMessage($car));
    }

    public static function partial(string $template, array $vars = []): string
    {
        extract($vars, EXTR_SKIP);
        ob_start();
        try {
            include APP_ROOT.'/templates/'.$template.'.php';
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }

        return (string)ob_get_clean();
    }

    public static function e(mixed $v): string
    {
        return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /** Price in Thai baht — THE site currency: all prices are stored and entered in THB ("฿1,635" / "฿1 635"). */
    public static function money(float|int|string $thb): string
    {
        $sep = I18n::locale() === 'ru' ? "\u{00A0}" : ',';

        return '฿'.number_format((float)round((float)$thb), 0, '.', $sep);
    }

    /** Secondary reference currency, calculated from THB at the current rate: "$48" (whole dollars from $10, else cents). */
    public static function usd(float|int|string $thb): string
    {
        $u = Currency::usd((float)$thb);
        $sep = I18n::locale() === 'ru' ? "\u{00A0}" : ',';

        return '$'.number_format($u, $u >= 10 ? 0 : 2, '.', $sep);
    }

    /** "฿5,110 (≈ $150)" */
    public static function moneyUsd(float|int|string $thb): string
    {
        return self::money($thb).' (≈ '.self::usd($thb).')';
    }

    /** Secondary price line: "From: $48 USD /day". */
    public static function usdFrom(float|int|string $thb): string
    {
        return __('price.from_usd', self::usd($thb)).' '.__('price.per_day');
    }

    /** Amount of a stored booking: old requests are in USD, new ones in THB. */
    public static function amount(float|int|string $v, string $currency = 'THB'): string
    {
        return $currency === 'USD' ? '$'.number_format((float)$v, floor((float)$v) == (float)$v ? 0 : 2, '.', ',') : self::money($v);
    }

    public static function asset(string $path): string
    {
        $file = APP_ROOT.$path;

        return $path.(is_file($file) ? '?v='.substr(md5((string)filemtime($file)), 0, 8) : '');
    }

    public static function abs(string $path): string
    {
        return Config::baseUrl().$path;
    }

    /** Localised link: View::u('/cars/') → '/cars/' or '/ru/cars/'. */
    public static function u(string $path, array $query = []): string
    {
        return I18n::url($path).($query ? '?'.http_build_query($query) : '');
    }

    /** Fuel label from the Russian source data ("Бензин A91", "Дизель"). */
    public static function fuel(array $car): string
    {
        $raw = trim((string)$car['fuel']);
        $grade = preg_match('/[AА]\s?(\d{2})/u', $raw, $m) ? ' A'.$m[1] : '';

        return (str_contains(mb_strtolower($raw), 'дизел') ? __('fuel.diesel') : __('fuel.petrol')).$grade;
    }

    /** "6л/100км" → "6 l/100 km" / "6 л/100 км". */
    public static function consumption(array $car): string
    {
        return preg_match('/([\d.,]+)/', (string)$car['consumption'], $m) ? $m[1].' '.__('unit.l100') : (string)$car['consumption'];
    }

    /** @return array<string,array> image manifest built by tools/build-images.py */
    private static function imageManifest(): array
    {
        static $m;

        return $m ??= (json_decode((string)@file_get_contents(APP_ROOT.'/assets/img/cars/manifest.json'), true) ?: []);
    }

    /** Pre-built responsive variants for this car — only while its photo is still the one they were built from. */
    private static function manifestEntry(array $car): ?array
    {
        if ($car['image_override'] ?? false) {
            return null;
        }
        $e = self::imageManifest()[$car['slug'] ?? ''] ?? null;

        return $e && ($e['src'] ?? null) === ($car['image'] ?? '') ? $e : null;
    }

    /** [width, height] of the large generated variant, or null. */
    public static function carImageSize(array $car): ?array
    {
        $e = self::manifestEntry($car);

        return $e ? [(int)$e['lg']['w'], (int)$e['lg']['h']] : null;
    }

    /** Path of a generated variant ($width 420|800, $fmt avif|webp) or the descriptive PNG ($fmt png), null if not built. */
    public static function carImagePath(array $car, int $width = 800, string $fmt = 'webp'): ?string
    {
        $e = self::manifestEntry($car);
        if (!$e) {
            return $fmt === 'png' ? Catalog::imageUrl((string)$car['image']) : null;
        }

        return '/assets/img/cars/'.($fmt === 'png' ? $e['png'] : ($width <= 420 ? $e['sm'] : $e['lg'])['base'].'.'.$fmt);
    }

    /**
     * Responsive car image: AVIF + WebP sources at 2 widths (descriptive file names) with PNG fallback, explicit
     * width/height (no layout shift), lazy loading below the fold, high fetch priority for the LCP image.
     * Cut-outs on transparent background.
     */
    public static function carImage(array $car, string $class = '', bool $eager = false, string $sizes = '(min-width: 1024px) 400px, 100vw'): string
    {
        $alt = __('img.alt', $car['name']);
        $load = $eager ? ' fetchpriority="high"' : ' loading="lazy" decoding="async"';
        $e = self::manifestEntry($car);
        if ($e) {
            $set = static fn (string $fmt) => '/assets/img/cars/'.$e['sm']['base'].'.'.$fmt.' '.$e['sm']['w'].'w, /assets/img/cars/'.$e['lg']['base'].'.'.$fmt.' '.$e['lg']['w'].'w';

            return '<picture>'
                .'<source type="image/avif" srcset="'.self::e($set('avif')).'" sizes="'.self::e($sizes).'">'
                .'<source type="image/webp" srcset="'.self::e($set('webp')).'" sizes="'.self::e($sizes).'">'
                .'<img src="/assets/img/cars/'.self::e($e['png']).'" alt="'.self::e($alt).'" class="'.self::e($class).'" width="'.(int)$e['lg']['w'].'" height="'.(int)$e['lg']['h'].'"'.$load.'>'
                .'</picture>';
        }

        // Uploaded photos and gallery images: file + sibling .webp.
        $file = (string)$car['image'];
        $webp = (string)preg_replace('/\.(png|jpe?g)$/i', '.webp', $file);
        $size = is_file(Catalog::imagePath($file)) ? @getimagesize(Catalog::imagePath($file)) : false;
        $attrs = $size ? ' width="'.(int)$size[0].'" height="'.(int)$size[1].'"' : '';
        $html = '<picture>';
        if ($webp !== $file && is_file(Catalog::imagePath($webp))) {
            $html .= '<source type="image/webp" srcset="'.self::e(Catalog::imageUrl($webp)).'">';
        }

        return $html.'<img src="'.self::e(Catalog::imageUrl($file)).'" alt="'.self::e($alt).'" class="'.self::e($class).'"'.$attrs.$load.'></picture>';
    }

    /** Inline SVG icons (stroke, currentColor) — replaces the old icon font + Font Awesome. */
    public static function icon(string $name, string $class = 'ico'): string
    {
        static $paths = [
            'gear' => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M4.2 4.2l2.1 2.1M17.7 17.7l2.1 2.1M2 12h3M19 12h3M4.2 19.8l2.1-2.1M17.7 6.3l2.1-2.1"/>',
            'fuel' => '<path d="M4 21V5a2 2 0 0 1 2-2h7a2 2 0 0 1 2 2v16M3 21h13M15 9h2a2 2 0 0 1 2 2v6a1.5 1.5 0 0 0 3 0V8l-3-3M7 8h5"/>',
            'seat' => '<circle cx="9" cy="7" r="3"/><path d="M3 21v-2a5 5 0 0 1 5-5h2a5 5 0 0 1 5 5v2M16 3.5a3 3 0 0 1 0 7M21 21v-2a5 5 0 0 0-3-4.6"/>',
            'snow' => '<path d="M12 2v20M4.9 4.9l14.2 14.2M2 12h20M4.9 19.1L19.1 4.9"/>',
            'calendar' => '<rect x="3" y="4" width="18" height="17" rx="2"/><path d="M3 9h18M8 2v4M16 2v4"/>',
            'pin' => '<path d="M12 22s7-6.1 7-12a7 7 0 1 0-14 0c0 5.9 7 12 7 12z"/><circle cx="12" cy="10" r="2.5"/>',
            'phone' => '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/>',
            'shield' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/>',
            'road' => '<path d="M4 22L9 2M20 22L15 2M12 6v2M12 12v2M12 18v2"/>',
            'globe' => '<circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15 15 0 0 1 0 20M12 2a15 15 0 0 0 0 20"/>',
            'chat' => '<path d="M21 12a8 8 0 0 1-11.6 7.1L3 21l1.9-6.4A8 8 0 1 1 21 12z"/>',
            'lifebuoy' => '<circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="4"/><path d="M4.9 4.9l4.3 4.3M14.8 14.8l4.3 4.3M14.8 9.2l4.3-4.3M4.9 19.1l4.3-4.3"/>',
            'users' => '<circle cx="9" cy="7" r="4"/><path d="M2 21v-2a5 5 0 0 1 5-5h4a5 5 0 0 1 5 5v2M17 11h5M19.5 8.5v5"/>',
            'key' => '<circle cx="7.5" cy="15.5" r="4.5"/><path d="M10.7 12.3L21 2M17 6l3 3M14 9l2 2"/>',
            'check' => '<path d="M20 6L9 17l-5-5"/>',
            'arrow' => '<path d="M5 12h14M13 5l7 7-7 7"/>',
            'menu' => '<path d="M3 6h18M3 12h18M3 18h18"/>',
            'close' => '<path d="M6 6l12 12M18 6L6 18"/>',
            'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
            'clock' => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
            'star' => '<path d="M12 2l3.1 6.3 6.9 1-5 4.9 1.2 6.8L12 17.8 5.8 21l1.2-6.8-5-4.9 6.9-1z"/>',
            'doc' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h6"/>',
            'music' => '<path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/>',
            'bag' => '<rect x="4" y="7" width="16" height="14" rx="2"/><path d="M9 7V4h6v3"/>',
            'whatsapp' => '<path d="M3 21l1.7-5A9 9 0 1 1 8 19.4z"/><path d="M9 9.5c0 3 2.5 5.5 5.5 5.5l1.2-1.4-2-1-1 .8a4 4 0 0 1-2-2l.8-1-1-2z"/>',
            'telegram' => '<path d="M21.5 3.5L2.5 11l6.5 2.5 2.5 7 3.5-4.5 5 3.5z"/><path d="M9 13.5l8-6"/>',
            'instagram' => '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r=".6"/>',
            'translate' => '<path d="M4 5h8M8 3v2M6 5c0 4 3 7 6 8M10 5c0 4-3 7-6 8M13 21l4-10 4 10M14.5 17h5"/>',
        ];

        return '<svg class="'.self::e($class).'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'.($paths[$name] ?? '').'</svg>';
    }
}

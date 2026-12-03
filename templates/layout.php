<?php
use Rent\View as V;
use Rent\Config;
use Rent\I18n;

/** @var string $content @var array $seo @var string $path (without language prefix) @var string $qs */
$seo = $seo ?? [];
$lang = I18n::locale();
$title = $seo['title'] ?? V::SITE_NAME;
$desc = $seo['description'] ?? '';
$canonPath = $seo['path'] ?? null;               // language-neutral canonical path, e.g. "/cars/10-toyota-fortuner/"
$canonical = $canonPath !== null ? V::abs(I18n::url($canonPath)) : null;
$robots = $seo['robots'] ?? 'index, follow, max-image-preview:large';
$ogImage = $seo['og_image'] ?? V::abs('/assets/img/brand/og-cover.jpg');
$path = $path ?? '/';
$qs = $qs ?? '';
$nav = [
    '/cars/' => __('nav.cars'),
    '/locations/' => __('nav.locations'),
    '/guides/' => __('nav.guides'),
    '/rental-conditions/' => __('nav.conditions'),
    '/contact/' => __('nav.contact'),
];
$langNames = ['en' => 'EN', 'ru' => 'RU'];
$langFull = ['en' => 'English', 'ru' => 'Русский'];
// GA4 web stream "Car Rent" (https://rent.nightdestiny.com). One ID for loading and config.
$gaId = Config::get('GA_MEASUREMENT_ID', 'G-7LP6NTXNHG');
$jsI18n = I18n::export(['js.sending', 'js.err_send', 'js.offline', 'js.server', 'v.car', 'v.name', 'v.phone', 'v.email', 'v.date_from', 'v.date_to', 'sum.days', 'r.plus_dep', 'r.notified', 'r.saved', 'wa.msg_enquiry', 'wa.msg_enquiry_nocar']);
$jsI18n['v.min_days'] = __('v.min_days', \Rent\Rental::minDays());
$jsI18n['hours'] = V::HOURS;
?><!DOCTYPE html>
<html lang="<?=$lang?>" data-min-days="<?=\Rent\Rental::minDays()?>"<?php if (V::$waCar !== null && is_array($car ?? null)): ?> data-car-id="<?=(int)$car['id']?>" data-car-name="<?=V::e($car['name'])?>"<?php endif ?>>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?=V::e($title)?></title>
<?php if ($desc !== ''): ?><meta name="description" content="<?=V::e($desc)?>">
<?php endif ?>
<meta name="robots" content="<?=V::e($robots)?>">
<?php if ($canonical): ?><link rel="canonical" href="<?=V::e($canonical)?>">
<?php foreach (I18n::LOCALES as $l): ?><link rel="alternate" hreflang="<?=$l?>" href="<?=V::e(V::abs(I18n::url($canonPath, $l)))?>">
<?php endforeach ?><link rel="alternate" hreflang="x-default" href="<?=V::e(V::abs(I18n::url($canonPath, I18n::DEFAULT)))?>">
<?php endif ?>
<meta name="theme-color" content="#0b0c0f">
<meta property="og:site_name" content="Nightdestiny Car Rental">
<meta property="og:type" content="<?=V::e($seo['og_type'] ?? 'website')?>">
<meta property="og:locale" content="<?= $lang === 'ru' ? 'ru_RU' : 'en_US' ?>">
<meta property="og:locale:alternate" content="<?= $lang === 'ru' ? 'en_US' : 'ru_RU' ?>">
<meta property="og:title" content="<?=V::e($title)?>">
<?php if ($desc !== ''): ?><meta property="og:description" content="<?=V::e($desc)?>">
<?php endif ?>
<?php if ($canonical): ?><meta property="og:url" content="<?=V::e($canonical)?>">
<?php endif ?>
<meta property="og:image" content="<?=V::e($ogImage)?>">
<meta name="twitter:card" content="summary_large_image">
<link rel="icon" href="/favicon.ico" sizes="any">
<link rel="icon" href="/assets/img/brand/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/assets/img/brand/apple-touch-icon.png">
<link rel="manifest" href="/assets/img/brand/site.webmanifest">
<?php foreach ($lang === 'ru' ? ['manrope-9f286813-cyrillic.woff2', 'lora-a94aecf7-cyrillic.woff2'] : ['manrope-66cfc065-latin.woff2', 'lora-ecda3beb-latin.woff2'] as $font): ?><link rel="preload" href="/assets/fonts/<?=$font?>" as="font" type="font/woff2" crossorigin>
<?php endforeach ?>
<?php if (!empty($seo['preload_car']) && V::carImagePath($seo['preload_car'], 420, 'avif')): $pc = $seo['preload_car']; ?><link rel="preload" as="image" type="image/avif" imagesrcset="<?=V::e(V::carImagePath($pc, 420, 'avif'))?> 420w, <?=V::e(V::carImagePath($pc, 800, 'avif'))?> 800w" imagesizes="<?=V::e($seo['preload_sizes'] ?? '100vw')?>" fetchpriority="high">
<?php endif ?><link rel="stylesheet" href="<?=V::asset('/assets/css/site.css')?>">
<?php foreach (($seo['schema'] ?? []) as $schema): ?>
<script type="application/ld+json"><?=json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP)?></script>
<?php endforeach ?>
<script type="application/json" id="i18n"><?=json_encode($jsI18n, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP)?></script>
<?php if (!Config::isDev() || Config::bool('GA_IN_DEV')): ?>
<script async src="https://www.googletagmanager.com/gtag/js?id=<?=V::e($gaId)?>"></script>
<script src="<?=V::asset('/assets/js/ga.js')?>" data-ga="<?=V::e($gaId)?>"></script>
<?php endif ?>
<script src="<?=V::asset('/assets/js/site.js')?>" defer></script>
</head>
<body>
<a class="skip" href="#main"><?=__('skip')?></a>

<header class="site-header" data-header>
  <div class="topbar">
    <div class="wrap topbar__in">
      <ul class="topbar__contacts">
        <li><a href="tel:<?=V::PHONE?>" data-track="phone"><?=V::icon('phone')?><?=V::PHONE_DISPLAY?></a> <span class="muted">Eng / Rus</span></li>
        <li class="hide-sm"><?=V::icon('clock')?><span><?=__('daily', V::HOURS)?></span></li>
      </ul>
      <div class="topbar__right">
        <nav class="langs" aria-label="<?=__('lang.label')?>">
          <?php foreach (I18n::LOCALES as $l): ?>
            <a href="<?=V::e(I18n::url($path, $l).$qs)?>" hreflang="<?=$l?>" lang="<?=$l?>" title="<?=$langFull[$l]?>"<?= $l === $lang ? ' aria-current="true"' : '' ?>><?=$langNames[$l]?></a>
          <?php endforeach ?>
        </nav>
        <a href="<?=V::e(V::wa())?>" target="_blank" rel="noopener" class="btn btn--gold btn--xs" data-track="whatsapp" data-wa-loc="header">WhatsApp</a>
      </div>
    </div>
  </div>
  <div class="wrap navbar">
    <a class="wordmark" href="<?=V::u('/')?>" aria-label="<?=__('brand.home')?>">
      <span class="wordmark__name">Nightdestiny</span><span class="wordmark__sub">Car Rental · Phuket</span>
    </a>
    <nav class="mainnav" id="mainnav" aria-label="<?=__('nav.main')?>">
      <ul>
        <?php foreach ($nav as $href => $label): ?>
          <li><a href="<?=V::u($href)?>"<?= $href === $path || ($href !== '/' && str_starts_with($path, $href)) ? ' aria-current="page"' : '' ?>><?=$label?></a></li>
        <?php endforeach ?>
      </ul>
      <a class="btn btn--gold mainnav__cta" href="<?=V::u('/booking/')?>"><?=__('cta.request')?></a>
    </nav>
    <button class="burger" type="button" aria-controls="mainnav" aria-expanded="false" aria-label="<?=__('menu')?>" data-burger><?=V::icon('menu')?></button>
  </div>
</header>

<main id="main">
<?=$content?>
</main>

<footer class="site-footer">
  <div class="wrap footer__grid">
    <div class="footer__brand">
      <a class="wordmark" href="<?=V::u('/')?>"><span class="wordmark__name">Nightdestiny</span><span class="wordmark__sub">Car Rental · Phuket</span></a>
      <p class="muted"><?=__('footer.about')?></p>
      <div class="social">
        <a href="<?=V::e(V::wa())?>" target="_blank" rel="noopener" aria-label="WhatsApp" data-track="whatsapp" data-wa-loc="footer"><?=V::icon('whatsapp')?></a>
        <a href="<?=V::TELEGRAM?>" target="_blank" rel="noopener" aria-label="Telegram" data-track="telegram"><?=V::icon('telegram')?></a>
        <a href="<?=V::INSTAGRAM?>" target="_blank" rel="noopener" aria-label="Instagram"><?=V::icon('instagram')?></a>
      </div>
    </div>
    <div>
      <p class="footer__title"><?=__('footer.rent')?></p>
      <ul>
        <li><a href="<?=V::u('/cars/')?>"><?=__('footer.all')?></a></li>
        <?php foreach (\Rent\Facts::COLLECTIONS as $k): ?>
          <li><a href="<?=V::u('/cars/'.$k.'/')?>"><?=__('col.'.$k)?></a></li>
        <?php endforeach ?>
        <li><a href="<?=V::u('/rental-conditions/')?>"><?=__('footer.terms')?></a></li>
        <li><a href="<?=V::u('/booking/')?>"><?=__('footer.online')?></a></li>
      </ul>
    </div>
    <div>
      <p class="footer__title"><?=__('footer.info')?></p>
      <ul>
        <li><a href="<?=V::u('/locations/')?>"><?=__('rel.areas')?></a></li>
        <li><a href="<?=V::u('/locations/phuket-airport/')?>"><?=__('rel.airport')?></a></li>
        <li><a href="<?=V::u('/guides/')?>"><?=__('nav.guides')?></a></li>
        <li><a href="<?=V::u('/about/')?>"><?=__('nav.about')?></a></li>
        <li><a href="<?=V::u('/contact/')?>"><?=__('nav.contact')?></a></li>
      </ul>
      <p class="footer__title mt"><?=__('footer.other')?></p>
      <ul>
        <li><a href="<?=V::e(V::wa())?>" target="_blank" rel="noopener" data-track="whatsapp" data-wa-loc="footer_service_yacht"><?=__('svc.yacht')?></a></li>
        <li><a href="<?=V::e(V::wa())?>" target="_blank" rel="noopener" data-track="whatsapp" data-wa-loc="footer_service_tours"><?=__('svc.tours')?></a></li>
        <li><a href="<?=V::e(V::wa())?>" target="_blank" rel="noopener" data-track="whatsapp" data-wa-loc="footer_service_exchange"><?=__('svc.exchange')?></a></li>
        <li><a href="<?=V::e(V::wa())?>" target="_blank" rel="noopener" data-track="whatsapp" data-wa-loc="footer_service_visa"><?=__('svc.visa')?></a></li>
        <li><a href="<?=V::ESTATE_URL?><?= $lang === 'ru' ? 'ru/' : '' ?>" target="_blank" rel="noopener"><?=__('svc.estate')?></a></li>
      </ul>
    </div>
    <div>
      <p class="footer__title"><?=__('footer.contacts')?></p>
      <ul class="contact-list">
        <li><?=V::icon('phone')?><a href="tel:<?=V::PHONE?>" data-track="phone"><?=V::PHONE_DISPLAY?></a></li>
        <li><?=V::icon('clock')?><span><?=__('daily', V::HOURS)?></span></li>
        <li><?=V::icon('pin')?><a href="<?=V::MAPS_ADDRESS?>" target="_blank" rel="noopener">Mueang Phuket District, Phuket 83100</a></li>
        <li><?=V::icon('star')?><a href="<?=V::REVIEW_URL?>" target="_blank" rel="noopener"><?=__('footer.review')?></a></li>
      </ul>
    </div>
  </div>
  <div class="wrap footer__bottom">
    <small>© 2018–<?=date('Y')?> Nightdestiny Co.,Ltd</small>
    <small class="langs"><?php foreach (I18n::LOCALES as $l): ?><a href="<?=V::e(I18n::url($path, $l).$qs)?>" hreflang="<?=$l?>"<?= $l === $lang ? ' aria-current="true"' : '' ?>><?=$langFull[$l]?></a><?php endforeach ?></small>
  </div>
</footer>

<a class="fab-wa" href="<?=V::e(V::wa())?>" target="_blank" rel="noopener" aria-label="<?=__('wa.write')?>" data-track="whatsapp" data-wa-loc="floating_button"><?=V::icon('whatsapp')?></a>
</body>
</html>

<?php
use Rent\View as V;

/** @var \Rent\Rental $rental @var \Rent\Catalog $catalog @var \Rent\Facts $facts @var array $featured @var array $quotes @var array $collections @var int $carCount @var array $faq @var array $quickFacts @var array $locations @var array $guides */
$hero = $catalog->car(19) ?? $featured[0] ?? null;
$deposits = array_column($catalog->cars(), 'deposit');
$byFee = [];
foreach ($catalog->regions() as $r) {
    $byFee[(string)$r['price']][] = $r['name'];
}
krsort($byFee, SORT_NUMERIC);
?>
<section class="hero">
  <div class="hero__glow" aria-hidden="true"></div>
  <div class="wrap hero__grid">
    <div class="hero__text">
      <p class="eyebrow eyebrow--gold">Car Rental · Phuket</p>
      <h1><?=__('hero.h1')?></h1>
      <p class="lead"><?=__('hero.lead')?></p>
      <div class="hero__ctas">
        <a class="btn btn--gold btn--lg" href="<?=V::u('/cars/')?>"><?=__('hero.choose')?> <?=V::icon('arrow')?></a>
        <a class="btn btn--ghost btn--lg" href="<?=V::u('/booking/')?>"><?=__('cta.request')?></a>
      </div>
      <ul class="chips">
        <li><?=V::icon('shield')?><?=__('chip.insurance')?></li>
        <li><?=V::icon('road')?><?=__('chip.mileage')?></li>
        <li><?=V::icon('pin')?><?=__('chip.airport')?></li>
        <li><?=V::icon('chat')?><?=__('chip.support')?></li>
      </ul>
    </div>
    <?php if ($hero): ?>
    <div class="hero__car">
      <?=V::carImage($hero, 'hero__img', true, '(min-width: 900px) 50vw, 90vw')?>
    </div>
    <?php endif ?>
  </div>
  <div class="wrap">
    <div class="panel hero__search">
      <?=V::partial('partials/search-form', ['rental' => $rental, 'catalog' => $catalog])?>
    </div>
  </div>
</section>

<section class="section section--facts" aria-labelledby="facts-h">
  <div class="wrap">
    <h2 id="facts-h" class="h3"><?=__('facts.h')?></h2>
    <dl class="facts">
      <?php foreach ($quickFacts as [$k, $v]): ?><div><dt><?=V::e($k)?></dt><dd><?=V::e($v)?></dd></div><?php endforeach ?>
    </dl>
  </div>
</section>

<section class="section">
  <div class="wrap">
    <div class="section__head">
      <div>
        <p class="eyebrow eyebrow--gold"><?=__('home.fleet')?></p>
        <h2><?=__('home.popular')?></h2>
      </div>
      <a class="link-arrow" href="<?=V::u('/cars/')?>"><?=__('home.all_n', $carCount)?> <?=V::icon('arrow')?></a>
    </div>
    <div class="grid grid--cards grid--popular">
      <?php foreach ($featured as $car): ?>
        <?=V::partial('partials/car-card', ['car' => $car, 'q' => $quotes[$car['id']], 'rental' => $rental, 'eager' => false])?>
      <?php endforeach ?>
    </div>
  </div>
</section>

<section class="section section--alt">
  <div class="wrap">
    <div class="section__head">
      <div>
        <p class="eyebrow eyebrow--gold"><?=__('home.categories')?></p>
        <h2><?=__('home.cat_h')?></h2>
      </div>
    </div>
    <div class="grid grid--cats">
      <?php foreach ($collections as $key => $c): ?>
        <a class="cat" href="<?=V::u('/cars/'.$key.'/')?>">
          <span class="cat__img"><?=V::carImage($c['car'], '', false, '240px')?></span>
          <span class="cat__name"><?=__('col.'.$key)?></span>
          <span class="cat__meta"><?=__('cat.meta', $c['count'], V::money($c['from']))?></span>
        </a>
      <?php endforeach ?>
    </div>
  </div>
</section>

<section class="section" id="why">
  <div class="wrap">
    <div class="section__head section__head--center">
      <p class="eyebrow eyebrow--gold"><?=__('home.included')?></p>
      <h2><?=__('home.included_h')?></h2>
    </div>
    <div class="grid grid--features">
      <?php foreach (['shield', 'road', 'globe', 'chat', 'lifebuoy', 'users'] as $i => $ic): ?>
        <div class="feature">
          <span class="feature__ic"><?=V::icon($ic)?></span>
          <h3><?=__('feat.'.($i + 1))?></h3>
          <p><?=__('feat.'.($i + 1).'d')?></p>
        </div>
      <?php endforeach ?>
    </div>
  </div>
</section>

<section class="section section--alt" id="how">
  <div class="wrap">
    <div class="section__head section__head--center">
      <p class="eyebrow eyebrow--gold"><?=__('how.eyebrow')?></p>
      <h2><?=__('how.h')?></h2>
    </div>
    <ol class="steps">
      <?php for ($i = 1; $i <= 4; $i++): ?>
        <li><span class="steps__n">0<?=$i?></span><h3><?=__('how.'.$i)?></h3><p><?=__('how.'.$i.'d', V::HOURS)?></p></li>
      <?php endfor ?>
    </ol>
    <p class="center"><a class="btn btn--gold" href="<?=V::u('/booking/')?>"><?=__('cta.request')?></a></p>
  </div>
</section>

<section class="section" id="delivery">
  <div class="wrap split">
    <div>
      <p class="eyebrow eyebrow--gold"><?=__('del.eyebrow')?></p>
      <h2><?=__('del.h')?></h2>
      <p class="muted"><?=__('del.text')?></p>
      <ul class="fees">
        <?php foreach ($byFee as $fee => $names): ?>
          <li><span class="fees__price"><?=V::money((float)$fee)?></span><span class="fees__places"><?=V::e(implode(', ', $names))?></span></li>
        <?php endforeach ?>
      </ul>
    </div>
    <div class="panel info">
      <h3><?=__('info.h')?></h3>
      <ul class="check">
        <li><?=V::icon('check')?><?=__('info.1')?></li>
        <li><?=V::icon('check')?><?=__('info.2', V::money(min($deposits)), V::money(max($deposits)))?></li>
        <li><?=V::icon('check')?><?=__('info.3', V::e($catalog->extra('insurance')))?></li>
        <li><?=V::icon('check')?><?=__('info.4', V::money((float)$catalog->extra('baby_chair')), V::money((float)$catalog->extra('sim')))?></li>
        <li><?=V::icon('check')?><?=__('info.5', V::e($catalog->extra('extra_hour')))?></li>
        <li><?=V::icon('check')?><?=__('info.6', \Rent\Rental::minDays())?></li>
      </ul>
      <a class="link-arrow" href="<?=V::u('/rental-conditions/')?>"><?=__('info.all')?> <?=V::icon('arrow')?></a>
    </div>
  </div>
  <div class="wrap">
    <h3 class="mt"><?=__('home.areas_h')?></h3>
    <ul class="chips chips--links">
      <?php foreach ($locations as $slug => $l): ?><li><a href="<?=V::u('/locations/'.$slug.'/')?>"><?=V::icon('pin')?><?=V::e($l['name'])?></a></li><?php endforeach ?>
      <li><a href="<?=V::u('/locations/')?>"><?=__('rel.areas')?> →</a></li>
    </ul>
  </div>
</section>

<section class="section">
  <div class="wrap">
    <div class="section__head">
      <div><p class="eyebrow eyebrow--gold"><?=__('nav.guides')?></p><h2><?=__('home.guides_h')?></h2></div>
      <a class="link-arrow" href="<?=V::u('/guides/')?>"><?=__('home.guides_all')?> <?=V::icon('arrow')?></a>
    </div>
    <div class="grid grid--guides">
      <?php foreach ($guides as $slug => $g): ?>
        <article class="guide-card panel"><h3><a href="<?=V::u('/guides/'.$slug.'/')?>"><?=V::e($g['h1'])?></a></h3><p class="muted"><?=V::e($g['description'])?></p></article>
      <?php endforeach ?>
    </div>
    <div class="faq-wrap"><?=V::partial('partials/faq', ['faq' => $faq])?></div>
  </div>
</section>

<section class="section section--alt" id="contact">
  <div class="wrap contact">
    <div>
      <p class="eyebrow eyebrow--gold"><?=__('c.eyebrow')?></p>
      <h2><?=__('c.h')?></h2>
      <p class="muted"><?=__('c.text', V::HOURS)?></p>
    </div>
    <div class="contact__cards">
      <a class="contact-card" href="tel:<?=V::PHONE?>" data-track="phone"><?=V::icon('phone')?><span><b><?=__('c.call')?></b><?=V::PHONE_DISPLAY?></span></a>
      <a class="contact-card" href="<?=V::e(V::wa())?>" target="_blank" rel="noopener" data-track="whatsapp" data-wa-loc="home_contact_card"><?=V::icon('whatsapp')?><span><b>WhatsApp</b><?=__('c.wa_sub')?></span></a>
      <a class="contact-card" href="<?=V::TELEGRAM?>" target="_blank" rel="noopener" data-track="telegram"><?=V::icon('telegram')?><span><b>Telegram</b>@simplemice</span></a>
      <a class="contact-card" href="<?=V::MAPS_OFFICE?>" target="_blank" rel="noopener"><?=V::icon('pin')?><span><b><?=__('c.office')?></b><?=__('c.map')?></span></a>
    </div>
  </div>
</section>

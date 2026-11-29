<?php
use Rent\View as V;
use Rent\Catalog;
use Rent\I18n;

/** @var array $car @var \Rent\Rental $rental @var Catalog $catalog @var array $quote @var bool $available @var array $reviews @var array $similar @var array $similarQuotes @var array $form */
$images = array_merge([$car['image']], $car['gallery']);
$specs = [
    ['calendar', __('sp.year'), $car['year']],
    ['gear', __('sp.gearbox'), __('sp.auto_full')],
    ['fuel', __('sp.engine'), $car['engine'].' '.__('sp.l')],
    ['fuel', __('sp.fuel'), V::fuel($car)],
    ['fuel', __('sp.consumption'), V::consumption($car)],
    ['seat', __('sp.seats'), $car['seats_n'] ? __('sp.seats_val', $car['seats_n']) : $car['seats']],
    ['snow', __('sp.ac'), !empty($car['ac']) ? __('yes') : __('no')],
    ['music', __('sp.media'), str_replace('*', '', (string)$car['multimedia'])],
    ['star', __('sp.rating'), $car['rating']],
    ['key', __('sp.deposit'), V::money($car['deposit'])],
];
$catLabel = __('cat.'.$car['category']);
?>
<section class="page-head page-head--car">
  <div class="wrap">
    <nav class="crumbs" aria-label="<?=__('crumbs')?>"><a href="<?=V::u('/')?>"><?=__('crumbs.home')?></a><span>/</span><a href="<?=V::u('/cars/')?>"><?=__('nav.cars')?></a><span>/</span><span aria-current="page"><?=V::e($car['name'])?></span></nav>
  </div>
</section>

<section class="section section--tight">
  <div class="wrap car-layout">
    <div class="car-main">
      <div class="gallery" data-gallery>
        <button class="gallery__main" type="button" data-gallery-open="0" aria-label="<?=V::e(__('car.photo_open', $car['name']))?>">
          <?=V::carImage($car, 'gallery__img', true, '(min-width: 1060px) 60vw, 100vw')?>
          <?php if ($quote['discount_percent']): ?><span class="tag tag--gold">−<?=$quote['discount_percent']?>%</span><?php endif ?>
        </button>
        <?php if (count($images) > 1): ?>
          <div class="gallery__thumbs">
            <?php foreach ($images as $i => $img): ?>
              <button type="button" data-gallery-open="<?=$i?>" aria-label="<?=__('car.photo_n', $i + 1)?>"><?=V::carImage($i === 0 ? $car : ['image' => $img, 'image_override' => true] + $car, '', false, '96px')?></button>
            <?php endforeach ?>
          </div>
        <?php endif ?>
        <dialog class="lightbox" data-lightbox>
          <button class="lightbox__close" type="button" data-lightbox-close aria-label="<?=__('close')?>"><?=V::icon('close')?></button>
          <?php foreach ($images as $i => $img): ?>
            <?php $sz = $i === 0 ? V::carImageSize($car) : null; ?><img src="<?=V::e($i === 0 ? (V::carImagePath($car, 800, 'webp') ?? Catalog::imageUrl($img)) : Catalog::imageUrl($img))?>"<?= $sz ? ' width="'.$sz[0].'" height="'.$sz[1].'"' : '' ?> alt="<?=V::e($car['name'])?> — <?=__('car.photo_n', $i + 1)?>" loading="lazy" data-lightbox-img="<?=$i?>" hidden>
          <?php endforeach ?>
        </dialog>
      </div>

      <div class="car-title">
        <p class="eyebrow eyebrow--gold"><?=__('cat1.'.$car['category'])?><?= $car['premium'] ? ' · Premium' : '' ?></p>
        <h1><?=V::e($car['name'])?> <span class="muted"><?=V::e($car['year'])?></span></h1>
        <ul class="specs specs--lg">
          <li><?=V::icon('gear')?><?=__('spec.auto')?></li>
          <li><?=V::icon('fuel')?><?=V::e(V::fuel($car))?></li>
          <?php if ($car['seats_n']): ?><li><?=V::icon('seat')?><?=__('spec.seats', $car['seats_n'])?></li><?php endif ?>
          <li><?=V::icon('snow')?><?=__('spec.ac')?></li>
        </ul>
      </div>

      <div class="price-band panel">
        <div class="price">
          <?php if ($quote['per_day_old']): ?><s class="price__old"><?=V::money($quote['per_day_old'])?></s><?php endif ?>
          <span class="price__now"><?=V::money($quote['per_day'])?></span><span class="price__unit"><?=__('price.per_day')?></span>
          <span class="price__note"><?= $rental->explicitDates ? __('car.note_dates', $quote['days']) : __('car.note_default', \Rent\Rental::minDays()) ?></span>
        </div>
        <div class="price-band__dep"><span class="muted"><?=__('sp.deposit')?></span><b><?=V::money($car['deposit'])?></b></div>
        <a class="btn btn--gold" href="#book"><?=__('btn.book')?></a>
      </div>

      <h2 class="h3"><?=__('car.specs')?></h2>
      <dl class="spec-table">
        <?php foreach ($specs as [$ic, $k, $v]): ?>
          <div><dt><?=V::icon($ic)?><?=V::e($k)?></dt><dd><?=V::e($v)?></dd></div>
        <?php endforeach ?>
      </dl>

      <h2 class="h3"><?=__('car.included')?></h2>
      <ul class="check check--cols">
        <?php for ($i = 1; $i <= 8; $i++): ?>
          <li><?=V::icon('check')?><?=__('inc.'.$i)?></li>
        <?php endfor ?>
      </ul>

      <h2 class="h3"><?=__('car.key_terms')?></h2>
      <ul class="check">
        <li><?=V::icon('check')?><?=__('kt.1')?></li>
        <li><?=V::icon('check')?><?=__('kt.2')?></li>
        <li><?=V::icon('check')?><?=__('kt.3', V::money($car['deposit']))?></li>
        <li><?=V::icon('check')?><?=__('kt.4')?></li>
      </ul>
      <p><a class="link-arrow" href="<?=V::u('/rental-conditions/')?>"><?=__('car.full_terms')?> <?=V::icon('arrow')?></a></p>

      <?=V::partial('partials/faq', ['faq' => $faq, 'title' => __('car.faq_h', $car['name'])])?>

      <p class="footer__title mt"><?=__('rel.useful')?></p>
      <ul class="chips chips--links">
        <?php foreach ($collections as $k): ?><li><a href="<?=V::u('/cars/'.$k.'/')?>"><?=__('col.'.$k)?></a></li><?php endforeach ?>
        <li><a href="<?=V::u('/locations/phuket-airport/')?>"><?=__('rel.airport')?></a></li>
        <li><a href="<?=V::u('/guides/car-rental-insurance-and-deposit/')?>"><?=__('rel.insurance')?></a></li>
      </ul>

      <?php if ($reviews): ?>
        <h2 class="h3"><?=__('car.reviews')?></h2>
        <?php if (__('car.reviews_note') !== ''): ?><p class="muted"><?=__('car.reviews_note')?></p><?php endif ?>
        <div class="reviews">
          <?php foreach ($reviews as $r): ?>
            <blockquote class="review" lang="ru">
              <p><?=V::e($r['description'])?></p>
              <footer><b><?=V::e($r['name'])?></b> · <?=V::e($r['date'])?></footer>
            </blockquote>
          <?php endforeach ?>
        </div>
      <?php endif ?>
    </div>

    <aside class="car-aside" id="book">
      <div class="panel panel--form">
        <h2 class="h3"><?=__('car.request_h')?></h2>
        <?php if (!$available): ?>
          <div class="alert"><?=__('car.unavailable')?> <a href="<?=V::WHATSAPP?>" target="_blank" rel="noopener"><?=__('car.message_us')?></a>.</div>
        <?php endif ?>
        <?=V::partial('partials/booking-form', ['car' => $car, 'rental' => $rental, 'quote' => $quote, 'catalog' => $catalog, 'form' => $form])?>
      </div>
    </aside>
  </div>
</section>

<?php if ($similar): ?>
<section class="section section--alt">
  <div class="wrap">
    <div class="section__head"><h2><?=__('car.similar')?></h2><a class="link-arrow" href="<?=V::u('/cars/'.$car['category'].'/')?>"><?=__('car.all_cat', I18n::locale() === 'ru' ? mb_strtolower($catLabel) : $catLabel)?> <?=V::icon('arrow')?></a></div>
    <div class="grid grid--cards">
      <?php foreach ($similar as $c): ?>
        <?=V::partial('partials/car-card', ['car' => $c, 'q' => $similarQuotes[$c['id']], 'rental' => $rental, 'hTag' => 'h3'])?>
      <?php endforeach ?>
    </div>
  </div>
</section>
<?php endif ?>

<div class="sticky-cta" data-sticky-cta>
  <div><span class="price__now"><?=V::money($quote['per_day'])?></span><span class="price__unit"><?=__('price.per_day')?></span></div>
  <a class="btn btn--gold" href="#book"><?=__('btn.book')?></a>
</div>

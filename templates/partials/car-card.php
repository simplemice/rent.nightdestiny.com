<?php
use Rent\View as V;
use Rent\Catalog;

/** @var array $car @var array $q quote @var \Rent\Rental $rental @var bool $eager @var string $hTag */
$query = $rental->query();
$url = V::u(Catalog::url($car), $query && $rental->explicitDates ? $query : []);
$hTag = $hTag ?? 'h3';
?>
<article class="car-card">
  <a class="car-card__media" href="<?=V::e($url)?>" tabindex="-1" aria-hidden="true">
    <?=V::carImage($car, 'car-card__img', !empty($eager), '(min-width: 1100px) 360px, (min-width: 700px) 45vw, 92vw')?>
    <?php if ($q['discount_percent']): ?><span class="tag tag--gold">−<?=$q['discount_percent']?>%</span><?php endif ?>
    <?php if ($car['premium']): ?><span class="tag tag--line">Premium</span><?php endif ?>
  </a>
  <div class="car-card__body">
    <p class="eyebrow"><?=__('cat1.'.$car['category'])?> · <?=V::e($car['year'])?></p>
    <<?=$hTag?> class="car-card__title"><a href="<?=V::e($url)?>"><?=V::e($car['name'])?></a></<?=$hTag?>>
    <ul class="specs">
      <li><?=V::icon('gear')?><?=__('spec.auto')?></li>
      <li><?=V::icon('fuel')?><?=V::e(V::fuel($car))?></li>
      <?php if ($car['seats_n']): ?><li><?=V::icon('seat')?><?=__('spec.seats', $car['seats_n'])?></li><?php endif ?>
      <?php if (!empty($car['ac'])): ?><li><?=V::icon('snow')?><?=__('spec.ac')?></li><?php endif ?>
    </ul>
    <div class="car-card__foot">
      <?=V::partial('partials/price', ['perDay' => $q['per_day'], 'perDayOld' => $q['per_day_old'],
          'note' => V::e($rental->explicitDates ? __('price.total_for', V::money($q['total']), $q['days']) : __('price.deposit', V::moneyUsd($q['deposit'])))])?>
      <a class="btn btn--gold btn--sm" href="<?=V::e($url)?>#book" aria-label="<?=V::e(__('aria.book', $car['name']))?>"><?=__('btn.book')?></a>
    </div>
  </div>
</article>

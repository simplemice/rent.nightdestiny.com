<?php
use Rent\View as V;
use Rent\Facts;

/** @var \Rent\Rental $rental @var \Rent\Catalog $catalog @var array $list @var array $quotes @var ?string $collection @var string $sort @var int $total @var array $page */
$keep = $rental->explicitDates ? $rental->query() : [];
$link = static fn (?string $c) => V::u('/cars/'.($c ? $c.'/' : ''), $keep);
$here = '/cars/'.($collection ? $collection.'/' : '');
?>
<section class="page-head">
  <div class="wrap">
    <nav class="crumbs" aria-label="<?=__('crumbs')?>"><a href="<?=V::u('/')?>"><?=__('crumbs.home')?></a><span>/</span><?php if ($collection): ?><a href="<?=V::u('/cars/')?>"><?=__('nav.cars')?></a><span>/</span><span aria-current="page"><?=V::e($page['h1'])?></span><?php else: ?><span aria-current="page"><?=__('nav.cars')?></span><?php endif ?></nav>
    <h1><?=V::e($page['h1'])?></h1>
    <div class="lead-block"><?=$page['intro']?></div>
    <p class="muted small"><?=__('cars.count', count($list), $total)?></p>
  </div>
</section>

<section class="section section--tight">
  <div class="wrap">
    <details class="panel filters-dates"<?= $rental->explicitDates ? ' open' : '' ?>>
      <summary><?=V::icon('calendar')?><span><?php if ($rental->explicitDates): ?>
        <?=$rental->from->format('d.m H:i')?> — <?=$rental->to->format('d.m H:i')?>, <?=V::e($catalog->region($rental->pickupId)['name'])?>
      <?php else: ?><?=__('cars.dates')?><?php endif ?></span><span class="muted summary__hint"><?=__('cars.change')?></span></summary>
      <?=V::partial('partials/search-form', ['rental' => $rental, 'catalog' => $catalog, 'button' => __('cars.recalc'), 'action' => V::u($here),
          'hidden' => $sort !== 'price_asc' ? ['sort' => $sort] : []])?>
    </details>

    <div class="toolbar">
      <nav class="pills" aria-label="<?=__('cars.cats')?>">
        <a class="pill" href="<?=V::e($link(null))?>"<?= !$collection ? ' aria-current="true"' : '' ?>><?=__('cars.all')?></a>
        <?php foreach (Facts::COLLECTIONS as $k): ?>
          <a class="pill" href="<?=V::e($link($k))?>"<?= $collection === $k ? ' aria-current="true"' : '' ?>><?=__('col.'.$k)?></a>
        <?php endforeach ?>
      </nav>
      <form class="sort" method="get" action="<?=V::u($here)?>" data-autosubmit>
        <?php foreach ($keep as $k => $v): ?><input type="hidden" name="<?=V::e($k)?>" value="<?=V::e($v)?>"><?php endforeach ?>
        <label for="sort"><?=__('sort.label')?></label>
        <select id="sort" name="sort">
          <option value="price_asc"<?= $sort === 'price_asc' ? ' selected' : '' ?>><?=__('sort.asc')?></option>
          <option value="price_desc"<?= $sort === 'price_desc' ? ' selected' : '' ?>><?=__('sort.desc')?></option>
          <option value="seats"<?= $sort === 'seats' ? ' selected' : '' ?>><?=__('sort.seats')?></option>
        </select>
        <noscript><button class="btn btn--ghost btn--sm" type="submit">OK</button></noscript>
      </form>
    </div>

    <?php if ($list): ?>
      <div class="grid grid--cards">
        <?php $i = 0; foreach ($list as $car): ?>
          <?=V::partial('partials/car-card', ['car' => $car, 'q' => $quotes[$car['id']], 'rental' => $rental, 'eager' => $i++ < 2, 'hTag' => 'h2'])?>
        <?php endforeach ?>
      </div>
    <?php else: ?>
      <div class="empty panel">
        <p><?=__('cars.empty')?></p>
        <a class="btn btn--ghost" href="<?=V::u('/cars/')?>"><?=__('cars.reset')?></a>
        <a class="btn btn--gold" href="<?=V::e(V::wa())?>" target="_blank" rel="noopener" data-track="whatsapp" data-wa-loc="catalog_empty"><?=__('cars.ask_wa')?></a>
      </div>
    <?php endif ?>

    <div class="content-cols">
      <?=V::partial('partials/faq', ['faq' => $page['faq'] ?? []])?>
      <aside class="related">
        <p class="footer__title"><?=__('rel.useful')?></p>
        <ul>
          <li><a href="<?=V::u('/locations/phuket-airport/')?>"><?=__('rel.airport')?></a></li>
          <li><a href="<?=V::u('/locations/')?>"><?=__('rel.areas')?></a></li>
          <li><a href="<?=V::u('/guides/car-rental-insurance-and-deposit/')?>"><?=__('rel.insurance')?></a></li>
          <li><a href="<?=V::u('/rental-conditions/')?>"><?=__('footer.terms')?></a></li>
        </ul>
      </aside>
    </div>
  </div>
</section>

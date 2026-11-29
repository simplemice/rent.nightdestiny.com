<?php
use Rent\View as V;

/** @var array $loc @var string $slug @var array $cars @var array $quotes @var \Rent\Rental $rental @var \Rent\Facts $facts @var array $others */
?>
<section class="page-head">
  <div class="wrap">
    <nav class="crumbs" aria-label="<?=__('crumbs')?>"><a href="<?=V::u('/')?>"><?=__('crumbs.home')?></a><span>/</span><a href="<?=V::u('/locations/')?>"><?=__('nav.locations')?></a><span>/</span><span aria-current="page"><?=V::e($loc['name'])?></span></nav>
    <h1><?=V::e($loc['h1'])?></h1>
    <div class="lead-block"><?=$loc['intro']?></div>
    <p class="muted small"><?=__('updated', $loc['updated'])?></p>
  </div>
</section>
<section class="section section--tight">
  <div class="wrap content-cols">
    <article class="prose-block">
      <div class="facts-box panel">
        <p class="footer__title"><?=__('loc.fees_here')?></p>
        <ul class="check">
          <?php foreach ($loc['regions'] as $rid): ?>
            <li><?=V::icon('pin')?><?=V::e($facts->region($rid))?>: <b><?=$facts->fee($rid)?></b> <?=__('loc.each_way')?></li>
          <?php endforeach ?>
          <li><?=V::icon('check')?><?=__('loc.cars_from', $facts->from())?></li>
          <li><?=V::icon('clock')?><?=__('daily', V::HOURS)?></li>
        </ul>
        <a class="btn btn--gold btn--block" href="<?=V::e(V::u('/booking/', ['place_from' => $loc['regions'][0]]))?>"><?=__('loc.book_here', $loc['name'])?></a>
      </div>
      <?php foreach ($loc['sections'] as [$h, $html]): ?>
        <h2 class="h3"><?=V::e($h)?></h2>
        <?=$html?>
      <?php endforeach ?>
      <?=V::partial('partials/faq', ['faq' => $loc['faq']])?>
    </article>
    <aside class="related">
      <p class="footer__title"><?=__('loc.other_areas')?></p>
      <ul>
        <?php foreach ($others as $s => $o): ?><li><a href="<?=V::u('/locations/'.$s.'/')?>"><?=V::e($o['name'])?></a></li><?php endforeach ?>
        <li><a href="<?=V::u('/locations/')?>"><?=__('rel.areas')?></a></li>
      </ul>
      <p class="footer__title"><?=__('rel.useful')?></p>
      <ul>
        <?php foreach ($loc['collections'] as $k): ?><li><a href="<?=V::u('/cars/'.$k.'/')?>"><?=__('col.'.$k)?></a></li><?php endforeach ?>
        <li><a href="<?=V::u('/guides/driving-in-phuket/')?>"><?=__('rel.driving')?></a></li>
      </ul>
    </aside>
  </div>
</section>
<?php if ($cars): ?>
<section class="section section--alt">
  <div class="wrap">
    <div class="section__head"><h2><?=__('loc.popular', $loc['name'])?></h2><a class="link-arrow" href="<?=V::u('/cars/')?>"><?=__('home.all_n', $facts->carCount())?> <?=V::icon('arrow')?></a></div>
    <div class="grid grid--cards">
      <?php foreach ($cars as $c): ?>
        <?=V::partial('partials/car-card', ['car' => $c, 'q' => $quotes[$c['id']], 'rental' => $rental, 'hTag' => 'h3'])?>
      <?php endforeach ?>
    </div>
  </div>
</section>
<?php endif ?>

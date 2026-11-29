<?php
use Rent\View as V;

/** @var array $hub @var array $locations @var \Rent\Catalog $catalog @var \Rent\Facts $facts */
$pageFor = [];
foreach ($locations as $slug => $l) {
    foreach ($l['regions'] as $rid) {
        $pageFor[$rid] ??= $slug;
    }
}
$regions = $catalog->regions();
uasort($regions, fn ($a, $b) => [$a['price'], $a['name']] <=> [$b['price'], $b['name']]);
?>
<section class="page-head">
  <div class="wrap">
    <nav class="crumbs" aria-label="<?=__('crumbs')?>"><a href="<?=V::u('/')?>"><?=__('crumbs.home')?></a><span>/</span><span aria-current="page"><?=V::e($hub['h1'])?></span></nav>
    <h1><?=V::e($hub['h1'])?></h1>
    <div class="lead-block"><?=$hub['intro']?></div>
  </div>
</section>
<section class="section section--tight">
  <div class="wrap">
    <div class="grid grid--locs">
      <?php foreach ($locations as $slug => $l): ?>
        <a class="loc-card panel" href="<?=V::u('/locations/'.$slug.'/')?>">
          <span class="loc-card__name"><?=V::icon('pin')?><?=V::e($l['name'])?></span>
          <span class="muted"><?=__('loc.delivery_from', $facts->fee($l['regions'][0]))?></span>
          <span class="link-arrow"><?=__('loc.more')?> <?=V::icon('arrow')?></span>
        </a>
      <?php endforeach ?>
    </div>

    <h2 class="h3 mt"><?=__('loc.all_fees')?></h2>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th><?=__('loc.area')?></th><th><?=__('loc.fee_each')?></th><th></th></tr></thead>
        <tbody>
          <?php foreach ($regions as $r): ?>
            <tr><td><?=V::e($r['name'])?></td><td><b><?=V::money($r['price'])?></b></td>
              <td><?php if (isset($pageFor[$r['id']])): ?><a href="<?=V::u('/locations/'.$pageFor[$r['id']].'/')?>"><?=__('loc.guide')?></a><?php endif ?></td></tr>
          <?php endforeach ?>
        </tbody>
      </table>
    </div>
    <p class="muted small"><?=__('loc.fee_note')?></p>
    <?=V::partial('partials/faq', ['faq' => $hub['faq'] ?? []])?>
    <p class="center"><a class="btn btn--gold" href="<?=V::u('/booking/')?>"><?=__('cta.request')?></a></p>
  </div>
</section>

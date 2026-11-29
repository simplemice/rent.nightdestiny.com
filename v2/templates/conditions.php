<?php
use Rent\View as V;

/** Rental terms. RU: verbatim from data/translate.php (original site). EN: data/terms_en.php (translation). @var \Rent\Catalog $catalog */
$sections = [
    ['car-terms', 'car-terms-list'],
    ['car-conditions', 'car-conditions-list'],
    ['car-use', 'car-use-list'],
    ['car-tenant', 'car-tenant-list'],
];
?>
<section class="page-head">
  <div class="wrap">
    <nav class="crumbs" aria-label="<?=__('crumbs')?>"><a href="<?=V::u('/')?>"><?=__('crumbs.home')?></a><span>/</span><span aria-current="page"><?=__('cond.crumb')?></span></nav>
    <h1><?=__('cond.h')?></h1>
    <p class="muted"><?=__('cond.lead')?></p>
    <p class="muted small"><?=__('updated', $page['updated'])?></p>
  </div>
</section>
<section class="section section--tight">
  <div class="wrap narrow terms">
    <?php foreach ($sections as $i => [$title, $body]): ?>
      <details class="panel terms__item"<?= $i === 0 ? ' open' : '' ?>>
        <summary><h2 class="h3"><?=V::e($catalog->text($title))?></h2></summary>
        <div class="prose"><?= /* trusted static HTML from data/ */ $catalog->text($body) ?></div>
      </details>
    <?php endforeach ?>
    <div class="panel info">
      <h2 class="h3"><?=__('cond.prices')?></h2>
      <ul class="check">
        <li><?=V::icon('check')?><?=__('info.3', V::e($catalog->extra('insurance')))?></li>
        <li><?=V::icon('check')?><?=__('info.4', V::money((float)$catalog->extra('baby_chair')), V::money((float)$catalog->extra('sim')))?></li>
        <li><?=V::icon('check')?><?=__('info.5', V::e($catalog->extra('extra_hour')))?></li>
        <li><?=V::icon('check')?><?=__('info.6', \Rent\Rental::minDays())?></li>
      </ul>
    </div>
    <p><a class="link-arrow" href="<?=V::u('/guides/car-rental-insurance-and-deposit/')?>"><?=__('rel.insurance')?> <?=V::icon('arrow')?></a> &nbsp; <a class="link-arrow" href="<?=V::u('/guides/documents-to-rent-a-car-in-thailand/')?>"><?=__('rel.documents')?> <?=V::icon('arrow')?></a></p>
    <?=V::partial('partials/faq', ['faq' => $page['faq']])?>
    <p class="center"><a class="btn btn--gold" href="<?=V::u('/cars/')?>"><?=__('cond.choose')?></a></p>
  </div>
</section>

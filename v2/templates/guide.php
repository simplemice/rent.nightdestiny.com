<?php
use Rent\View as V;

/** @var array $g @var string $slug @var array $others */
?>
<article>
<section class="page-head">
  <div class="wrap narrow">
    <nav class="crumbs" aria-label="<?=__('crumbs')?>"><a href="<?=V::u('/')?>"><?=__('crumbs.home')?></a><span>/</span><a href="<?=V::u('/guides/')?>"><?=__('nav.guides')?></a><span>/</span><span aria-current="page"><?=V::e($g['h1'])?></span></nav>
    <h1><?=V::e($g['h1'])?></h1>
    <p class="lead"><?=$g['lead']?></p>
    <p class="muted small"><?=__('updated', $g['updated'])?> · Nightdestiny</p>
  </div>
</section>
<section class="section section--tight">
  <div class="wrap narrow prose-block">
    <?php foreach ($g['sections'] as [$h, $html]): ?>
      <h2 class="h3"><?=V::e($h)?></h2>
      <?=$html?>
    <?php endforeach ?>
    <?=V::partial('partials/faq', ['faq' => $g['faq'] ?? []])?>
    <div class="panel cta-box">
      <p><b><?=__('guide.cta')?></b></p>
      <a class="btn btn--gold" href="<?=V::u('/cars/')?>"><?=__('hero.choose')?></a>
      <a class="btn btn--ghost" href="<?=V::u('/booking/')?>"><?=__('cta.request')?></a>
    </div>
    <p class="footer__title mt"><?=__('guide.more')?></p>
    <ul class="link-list">
      <?php foreach ($others as $s => $o): ?><li><a href="<?=V::u('/guides/'.$s.'/')?>"><?=V::e($o['h1'])?></a></li><?php endforeach ?>
    </ul>
  </div>
</section>
</article>

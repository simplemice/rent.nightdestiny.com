<?php
use Rent\View as V;

/** @var array $p */
?>
<section class="page-head">
  <div class="wrap narrow">
    <nav class="crumbs" aria-label="<?=__('crumbs')?>"><a href="<?=V::u('/')?>"><?=__('crumbs.home')?></a><span>/</span><span aria-current="page"><?=V::e($p['h1'])?></span></nav>
    <h1><?=V::e($p['h1'])?></h1>
  </div>
</section>
<section class="section section--tight">
  <div class="wrap narrow prose-block">
    <?=$p['body']?>
    <?=V::partial('partials/business-card')?>
  </div>
</section>

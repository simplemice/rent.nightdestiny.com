<?php
use Rent\View as V;

/** @var array $hub @var array $guides */
?>
<section class="page-head">
  <div class="wrap">
    <nav class="crumbs" aria-label="<?=__('crumbs')?>"><a href="<?=V::u('/')?>"><?=__('crumbs.home')?></a><span>/</span><span aria-current="page"><?=V::e($hub['h1'])?></span></nav>
    <h1><?=V::e($hub['h1'])?></h1>
    <div class="lead-block"><?=$hub['intro']?></div>
  </div>
</section>
<section class="section section--tight">
  <div class="wrap grid grid--guides">
    <?php foreach ($guides as $slug => $g): ?>
      <article class="guide-card panel">
        <h2 class="h3"><a href="<?=V::u('/guides/'.$slug.'/')?>"><?=V::e($g['h1'])?></a></h2>
        <p class="muted"><?=V::e($g['description'])?></p>
        <p class="small muted"><?=__('updated', $g['updated'])?></p>
      </article>
    <?php endforeach ?>
  </div>
</section>

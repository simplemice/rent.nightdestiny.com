<?php use Rent\View as V; ?>
<section class="section">
  <div class="wrap narrow center">
    <p class="eyebrow eyebrow--gold">404</p>
    <h1><?=__('nf.h')?></h1>
    <p class="muted"><?=__('nf.text')?></p>
    <p><a class="btn btn--gold" href="<?=V::u('/cars/')?>"><?=__('nf.catalog')?></a> <a class="btn btn--ghost" href="<?=V::e(V::wa())?>" target="_blank" rel="noopener" data-track="whatsapp" data-wa-loc="page_404">WhatsApp</a></p>
  </div>
</section>

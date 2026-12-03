<?php use Rent\View as V; ?>
<section class="section">
  <div class="wrap narrow center">
    <h1><?=__('err.h')?></h1>
    <p class="muted"><?=__('err.text')?> <a href="<?=V::e(V::wa())?>" target="_blank" rel="noopener" data-wa-loc="page_error">WhatsApp</a>, <a href="tel:<?=V::PHONE?>"><?=V::PHONE_DISPLAY?></a>.</p>
  </div>
</section>

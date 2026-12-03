<?php
use Rent\View as V;

/** @var array $p */
?>
<section class="page-head">
  <div class="wrap narrow">
    <nav class="crumbs" aria-label="<?=__('crumbs')?>"><a href="<?=V::u('/')?>"><?=__('crumbs.home')?></a><span>/</span><span aria-current="page"><?=V::e($p['h1'])?></span></nav>
    <h1><?=V::e($p['h1'])?></h1>
    <div class="lead-block"><?=$p['intro']?></div>
  </div>
</section>
<section class="section section--tight">
  <div class="wrap narrow">
    <div class="contact__cards">
      <a class="contact-card" href="tel:<?=V::PHONE?>" data-track="phone"><?=V::icon('phone')?><span><b><?=__('c.call')?></b><?=V::PHONE_DISPLAY?></span></a>
      <a class="contact-card" href="<?=V::e(V::wa())?>" target="_blank" rel="noopener" data-track="whatsapp" data-wa-loc="contact_page"><?=V::icon('whatsapp')?><span><b>WhatsApp</b><?=V::PHONE_DISPLAY?></span></a>
      <a class="contact-card" href="<?=V::TELEGRAM?>" target="_blank" rel="noopener" data-track="telegram"><?=V::icon('telegram')?><span><b>Telegram</b>@simplemice</span></a>
      <a class="contact-card" href="<?=V::INSTAGRAM?>" target="_blank" rel="noopener"><?=V::icon('instagram')?><span><b>Instagram</b>@simplemice_</span></a>
    </div>
    <?=V::partial('partials/business-card')?>
  </div>
</section>

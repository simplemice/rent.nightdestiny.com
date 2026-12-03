<?php
use Rent\View as V;

/** @var \Rent\Rental $rental @var \Rent\Catalog $catalog @var ?array $car @var ?array $quote @var array $form */
?>
<section class="page-head">
  <div class="wrap">
    <nav class="crumbs" aria-label="<?=__('crumbs')?>"><a href="<?=V::u('/')?>"><?=__('crumbs.home')?></a><span>/</span><span aria-current="page"><?=__('bk.crumb')?></span></nav>
    <h1><?=__('bk.h')?></h1>
    <p class="muted"><?=__('bk.lead')?></p>
  </div>
</section>
<section class="section section--tight">
  <div class="wrap narrow">
    <div class="panel panel--form" id="book">
      <?=V::partial('partials/booking-form', [
          'car' => $car, 'rental' => $rental, 'quote' => $quote, 'catalog' => $catalog, 'form' => $form,
          'old' => $old ?? [], 'errors' => $errors ?? [], 'formMessage' => $formMessage ?? null,
      ])?>
    </div>
    <p class="center muted"><?=__('bk.prefer')?> <a href="<?=V::e(V::wa())?>" target="_blank" rel="noopener" data-track="whatsapp" data-wa-loc="booking_page" data-wa-enquiry data-wa-car="<?=V::e((string)($car['name'] ?? ''))?>">WhatsApp</a> · <a href="<?=V::TELEGRAM?>" target="_blank" rel="noopener" data-track="telegram">Telegram</a> · <a href="tel:<?=V::PHONE?>" data-track="phone"><?=V::PHONE_DISPLAY?></a></p>
  </div>
</section>

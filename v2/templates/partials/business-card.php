<?php
use Rent\View as V;
use Rent\Business as B;

/** Visible NAP block — must stay identical to Schema::business() (both read src/Business.php). */
?>
<div class="panel business-card">
  <p class="footer__title"><?=V::e(B::BRAND)?></p>
  <dl class="kv-list">
    <div><dt><?=__('biz.company')?></dt><dd><?=V::e(B::LEGAL_NAME)?></dd></div>
    <div><dt><?=__('biz.phone')?></dt><dd><a href="tel:<?=B::PHONE?>" data-track="phone"><?=V::e(B::PHONE_DISPLAY)?></a> (<?=__('biz.wa_too')?>)</dd></div>
    <div><dt><?=__('biz.office')?></dt><dd><?=V::e(B::addressLine())?> · <a href="<?=V::e(B::MAP_OFFICE)?>" target="_blank" rel="noopener"><?=__('c.map')?></a></dd></div>
    <div><dt><?=__('biz.hours')?></dt><dd><?=__('daily', V::HOURS)?></dd></div>
    <div><dt><?=__('biz.langs')?></dt><dd><?=__('biz.langs_v')?></dd></div>
    <div><dt><?=__('biz.area')?></dt><dd><a href="<?=V::u('/locations/')?>"><?=__('biz.area_v', count(\Rent\Catalog::instance()->regions()) - 1)?></a></dd></div>
  </dl>
</div>

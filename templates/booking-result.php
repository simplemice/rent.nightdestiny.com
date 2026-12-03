<?php
use Rent\View as V;

/** No-JS confirmation page. @var array $result */
$s = $result['summary'];
?>
<section class="section">
  <div class="wrap narrow">
    <div class="result panel">
      <span class="result__ic"><?=V::icon('check')?></span>
      <h1 class="h2"><?=__('r.h')?></h1>
      <p><?=__('r.id')?> <b><?=V::e($result['request_id'])?></b></p>
      <dl class="result__dl">
        <div><dt><?=__('r.car')?></dt><dd><?=V::e($s['car'])?></dd></div>
        <div><dt><?=__('r.pickup')?></dt><dd><?=V::e($s['pickup'])?></dd></div>
        <div><dt><?=__('r.return')?></dt><dd><?=V::e($s['return'])?></dd></div>
        <div><dt><?=__('r.total')?></dt><dd><?=V::e(__('r.plus_dep', $s['total'], $s['deposit']))?></dd></div>
      </dl>
      <p class="muted"><?= $result['notified'] ? __('r.notified', V::HOURS) : __('r.saved', V::HOURS) ?></p>
      <p><a class="btn btn--ghost" href="<?=V::e(V::wa())?>" target="_blank" rel="noopener" data-wa-loc="booking_result">WhatsApp</a> <a class="btn btn--gold" href="<?=V::u('/cars/')?>"><?=__('r.to_cars')?></a></p>
    </div>
  </div>
</section>

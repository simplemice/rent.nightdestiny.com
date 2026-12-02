<?php
use Rent\View as V;

/**
 * Price block (THB primary, USD reference). One template for car cards, the car page and the admin preview.
 * @var float $perDay USD per day (after discount/season) @var ?float $perDayOld USD per day before discount @var string $note HTML-safe note line
 */
?>
<div class="price">
  <?php if (!empty($perDayOld)): ?><s class="price__old"><?=V::money($perDayOld)?></s><?php endif ?>
  <span class="price__now"><?=V::money($perDay)?></span><span class="price__unit"><?=__('price.per_day')?></span>
  <span class="price__usd"><?=V::e(V::usdFrom($perDay))?></span>
  <?php if (!empty($note)): ?><span class="price__note"><?=$note?></span><?php endif ?>
</div>

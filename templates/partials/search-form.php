<?php
use Rent\View as V;

/** Quick search (GET → /cars/). @var \Rent\Rental $rental @var \Rent\Catalog $catalog */
$action = $action ?? V::u('/cars/');
$diff = $rental->returnId !== $rental->pickupId;
$hidden = $hidden ?? [];
?>
<form class="search" action="<?=V::e($action)?>" method="get" data-search>
  <?php foreach ($hidden as $k => $v): ?><input type="hidden" name="<?=V::e($k)?>" value="<?=V::e($v)?>"><?php endforeach ?>
  <div class="field">
    <label for="s-from"><?=V::icon('pin')?><?=__('f.pickup_place')?></label>
    <select id="s-from" name="place_from">
      <?php foreach ($catalog->regions() as $r): ?>
        <option value="<?=$r['id']?>"<?= $r['id'] === $rental->pickupId ? ' selected' : '' ?>><?=V::e($r['name'])?></option>
      <?php endforeach ?>
    </select>
  </div>
  <div class="field" data-return-field<?= $diff ? '' : ' hidden' ?>>
    <label for="s-to"><?=V::icon('pin')?><?=__('f.return_place')?></label>
    <select id="s-to" name="place_to"<?= $diff ? '' : ' disabled' ?>>
      <?php foreach ($catalog->regions() as $r): ?>
        <option value="<?=$r['id']?>"<?= $r['id'] === $rental->returnId ? ' selected' : '' ?>><?=V::e($r['name'])?></option>
      <?php endforeach ?>
    </select>
  </div>
  <div class="field">
    <label for="s-df"><?=V::icon('calendar')?><?=__('f.pickup')?></label>
    <input id="s-df" type="datetime-local" name="date_from" step="1800" value="<?=$rental->from->format('Y-m-d\TH:i')?>" data-date-from>
  </div>
  <div class="field">
    <label for="s-dt"><?=V::icon('calendar')?><?=__('f.return')?></label>
    <input id="s-dt" type="datetime-local" name="date_to" step="1800" value="<?=$rental->to->format('Y-m-d\TH:i')?>" data-date-to>
  </div>
  <label class="switch">
    <input type="checkbox" name="new_return" value="1"<?= $diff ? ' checked' : '' ?> data-return-toggle>
    <span><?=__('f.return_elsewhere')?></span>
  </label>
  <button class="btn btn--gold search__btn" type="submit"><?=$button ?? __('btn.show_cars')?></button>
</form>

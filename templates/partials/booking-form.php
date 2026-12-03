<?php
use Rent\View as V;
use Rent\Catalog;

/**
 * Booking request form. Works without JS (normal POST → result page); with JS it posts via fetch and shows the result inline,
 * and the price summary is refreshed from /api/quote (server is the single source of truth for prices).
 * @var ?array $car @var \Rent\Rental $rental @var ?array $quote @var Catalog $catalog @var array $form @var array $old @var array $errors
 */
$old = $old ?? [];
$errors = $errors ?? [];
$diff = $rental->returnId !== $rental->pickupId;
$val = static fn (string $k) => V::e(is_scalar($old[$k] ?? null) ? (string)$old[$k] : '');
$err = static fn (string $k) => isset($errors[$k]) ? '<p class="field__error" id="err-'.$k.'">'.V::e($errors[$k]).'</p>' : '<p class="field__error" id="err-'.$k.'" hidden></p>';
$inv = static fn (string $k) => isset($errors[$k]) ? ' aria-invalid="true" aria-describedby="err-'.$k.'"' : ' aria-describedby="err-'.$k.'"';
$fmtOpt = $quote['option_prices'] ?? null;
?>
<form class="booking" method="post" action="<?=V::u('/booking/')?>" novalidate data-booking>
  <input type="hidden" name="_csrf" value="<?=V::e($form['csrf'])?>">
  <input type="hidden" name="_ts" value="<?=V::e($form['ts'])?>">
  <input type="hidden" name="_idem" value="<?=V::e($form['idem'])?>">
  <input type="hidden" name="_landing" value="" data-attr-landing>
  <input type="hidden" name="_ref" value="" data-attr-ref>
  <div class="hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

  <?php if (!empty($formMessage)): ?><div class="alert alert--error" role="alert"><?=V::e($formMessage)?></div><?php endif ?>
  <div class="alert alert--error" role="alert" data-form-alert hidden></div>

  <fieldset>
    <legend><span class="legend__n">1</span><?=__('b.step1')?></legend>
    <?php if ($car): ?>
      <input type="hidden" name="car" value="<?=$car['id']?>">
      <div class="selected-car">
        <?=V::carImage($car, '', false, '120px')?>
        <div><p class="eyebrow"><?=__('cat1.'.$car['category'])?> · <?=V::e($car['year'])?></p><p class="selected-car__name"><?=V::e($car['name'])?></p>
        <a class="link-sm" href="<?=V::u('/booking/')?>"><?=__('b.other')?></a></div>
      </div>
    <?php else: ?>
      <div class="field">
        <label for="b-car"><?=__('b.car')?> <span class="req">*</span></label>
        <select id="b-car" name="car" required data-car-select<?=$inv('car')?>>
          <option value=""><?=__('b.choose')?></option>
          <?php foreach (array_keys(Catalog::CATEGORIES) as $cat): ?>
            <optgroup label="<?=V::e(__('cat.'.$cat))?>">
              <?php foreach ($catalog->cars() as $c): if ($c['category'] !== $cat) { continue; } ?>
                <option value="<?=$c['id']?>"<?= (string)($old['car'] ?? '') === (string)$c['id'] ? ' selected' : '' ?>><?=V::e($c['name'].' '.$c['year'])?></option>
              <?php endforeach ?>
            </optgroup>
          <?php endforeach ?>
        </select>
        <?=$err('car')?>
      </div>
    <?php endif ?>

    <div class="row2">
      <div class="field">
        <label for="b-df"><?=__('f.pickup')?> <span class="req">*</span></label>
        <input id="b-df" type="datetime-local" name="date_from" step="1800" required value="<?=$rental->from->format('Y-m-d\TH:i')?>" data-date-from<?=$inv('date_from')?>>
        <?=$err('date_from')?>
      </div>
      <div class="field">
        <label for="b-dt"><?=__('f.return')?> <span class="req">*</span></label>
        <input id="b-dt" type="datetime-local" name="date_to" step="1800" required value="<?=$rental->to->format('Y-m-d\TH:i')?>" data-date-to<?=$inv('date_to')?>>
        <?=$err('date_to')?>
      </div>
    </div>
    <div class="row2">
      <div class="field">
        <label for="b-pf"><?=__('f.pickup_place')?> <span class="req">*</span></label>
        <select id="b-pf" name="place_from" required<?=$inv('place_from')?>>
          <?php foreach ($catalog->regions() as $r): ?>
            <option value="<?=$r['id']?>"<?= $r['id'] === $rental->pickupId ? ' selected' : '' ?>><?=V::e($r['name'])?> (+<?=V::money($r['price'])?>)</option>
          <?php endforeach ?>
        </select>
        <?=$err('place_from')?>
      </div>
      <div class="field" data-return-field<?= $diff ? '' : ' hidden' ?>>
        <label for="b-pt"><?=__('f.return_place')?></label>
        <select id="b-pt" name="place_to"<?= $diff ? '' : ' disabled' ?><?=$inv('place_to')?>>
          <?php foreach ($catalog->regions() as $r): ?>
            <option value="<?=$r['id']?>"<?= $r['id'] === $rental->returnId ? ' selected' : '' ?>><?=V::e($r['name'])?> (+<?=V::money($r['price'])?>)</option>
          <?php endforeach ?>
        </select>
        <?=$err('place_to')?>
      </div>
    </div>
    <label class="switch">
      <input type="checkbox" name="new_return" value="1"<?= $diff ? ' checked' : '' ?> data-return-toggle>
      <span><?=__('f.return_elsewhere')?></span>
    </label>
  </fieldset>

  <fieldset>
    <legend><span class="legend__n">2</span><?=__('b.step2')?></legend>
    <div class="extras">
      <label class="extra"><input type="checkbox" name="insurance" value="1"<?= $rental->insurance ? ' checked' : '' ?>>
        <span><b><?=__('ex.ins')?></b><small><?=__('ex.ins_sub', V::e($catalog->extra('insurance')))?></small></span>
        <em data-opt="insurance"><?= $fmtOpt ? '+'.V::money($fmtOpt['insurance']) : '' ?></em></label>
      <label class="extra"><input type="checkbox" name="chair" value="1"<?= $rental->childSeat ? ' checked' : '' ?>>
        <span><b><?=__('ex.chair')?></b><small><?=__('ex.chair_sub', V::money((float)$catalog->extra('baby_chair')))?></small></span>
        <em data-opt="child_seat"><?= $fmtOpt ? '+'.V::money($fmtOpt['child_seat']) : '' ?></em></label>
      <label class="extra"><input type="checkbox" name="sim" value="1"<?= $rental->sim ? ' checked' : '' ?>>
        <span><b><?=__('ex.sim')?></b><small><?=__('ex.sim_sub')?></small></span>
        <em data-opt="sim">+<?=V::money((float)$catalog->extra('sim'))?></em></label>
    </div>
  </fieldset>

  <fieldset>
    <legend><span class="legend__n">3</span><?=__('b.step3')?></legend>
    <div class="row2">
      <div class="field">
        <label for="b-name"><?=__('b.name')?> <span class="req">*</span></label>
        <input id="b-name" name="name" type="text" autocomplete="name" required minlength="2" maxlength="120" value="<?=$val('name')?>" placeholder="<?=__('b.name_ph')?>"<?=$inv('name')?>>
        <?=$err('name')?>
      </div>
      <div class="field">
        <label for="b-phone"><?=__('b.phone')?> <span class="req">*</span></label>
        <input id="b-phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" required maxlength="25" value="<?=$val('phone')?>" placeholder="<?=__('b.phone_ph')?>"<?=$inv('phone')?>>
        <?=$err('phone')?>
      </div>
    </div>
    <div class="row2">
      <div class="field">
        <label for="b-email"><?=__('b.email')?> <span class="opt"><?=__('b.optional')?></span></label>
        <input id="b-email" name="email" type="email" inputmode="email" autocomplete="email" maxlength="190" value="<?=$val('email')?>"<?=$inv('email')?>>
        <?=$err('email')?>
      </div>
      <div class="field">
        <label for="b-msg"><?=__('b.messenger')?> <span class="opt"><?=__('b.optional')?></span></label>
        <input id="b-msg" name="messenger" type="text" maxlength="64" value="<?=$val('messenger')?>" placeholder="@username">
      </div>
    </div>
    <div class="field">
      <label for="b-comment"><?=__('b.comment')?> <span class="opt"><?=__('b.optional')?></span></label>
      <textarea id="b-comment" name="comment" rows="3" maxlength="1000" placeholder="<?=__('b.comment_ph')?>"><?=$val('comment')?></textarea>
    </div>
  </fieldset>

  <div class="summary" data-summary<?= $quote ? '' : ' hidden' ?> aria-live="polite">
    <dl>
      <div><dt><?=__('sum.rent')?> <span data-q="days_label"><?= $quote ? __('sum.days', $quote['days'], V::money($quote['per_day'])) : '' ?></span></dt><dd><span data-q="rent"><?= $quote ? V::money($quote['rent']) : '' ?></span><small class="usd" data-q="rent_usd"><?= $quote ? V::usd($quote['rent']).' USD' : '' ?></small></dd></div>
      <div><dt><?=__('sum.delivery')?></dt><dd><span data-q="delivery"><?= $quote ? V::money($quote['delivery']) : '' ?></span><small class="usd" data-q="delivery_usd"><?= $quote ? V::usd($quote['delivery']).' USD' : '' ?></small></dd></div>
      <div data-q-row="options"<?= $quote && $quote['options'] > 0 ? '' : ' hidden' ?>><dt><?=__('sum.options')?></dt><dd><span data-q="options"><?= $quote ? V::money($quote['options']) : '' ?></span><small class="usd" data-q="options_usd"><?= $quote ? V::usd($quote['options']).' USD' : '' ?></small></dd></div>
      <div class="summary__total"><dt><?=__('sum.total')?></dt><dd><span data-q="total"><?= $quote ? V::money($quote['total']) : '' ?></span><small class="usd" data-q="total_usd"><?= $quote ? V::usd($quote['total']).' USD' : '' ?></small></dd></div>
      <div class="summary__dep"><dt><?=__('sum.deposit')?> <small><?=__('sum.deposit_note')?></small></dt><dd><span data-q="deposit"><?= $quote ? V::money($quote['deposit']) : '' ?></span><small class="usd" data-q="deposit_usd"><?= $quote ? V::usd($quote['deposit']).' USD' : '' ?></small></dd></div>
    </dl>
    <?php if ($quote && $quote['discount_percent']): ?><p class="summary__note" data-q="discount_note"><?=__('sum.discount', $quote['discount_percent'])?></p><?php endif ?>
  </div>

  <button class="btn btn--gold btn--lg btn--block" type="submit" data-submit><?=__('b.submit')?></button>
  <p class="form-note"><?=__('b.note')?> <a href="<?=V::u('/rental-conditions/')?>" target="_blank"><?=__('b.note_link')?></a>.</p>
</form>

<div class="result panel" data-result hidden tabindex="-1">
  <span class="result__ic"><?=V::icon('check')?></span>
  <h2 class="h3"><?=__('r.h')?></h2>
  <p><?=__('r.id')?> <b data-r="request_id"></b></p>
  <dl class="result__dl">
    <div><dt><?=__('r.car')?></dt><dd data-r="car"></dd></div>
    <div><dt><?=__('r.pickup')?></dt><dd data-r="pickup"></dd></div>
    <div><dt><?=__('r.return')?></dt><dd data-r="return"></dd></div>
    <div><dt><?=__('r.total')?></dt><dd data-r="total"></dd></div>
  </dl>
  <p class="muted" data-r="note"></p>
  <p><a class="btn btn--ghost" href="<?=V::e(V::wa())?>" target="_blank" rel="noopener" data-track="whatsapp" data-wa-loc="booking_form_result" data-wa-enquiry data-wa-car="<?=V::e((string)($car['name'] ?? ''))?>"><?=__('wa.write')?></a></p>
</div>

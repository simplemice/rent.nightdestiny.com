<?php
use Rent\View as V;

/** @var array $fields @var array $values @var array $errors @var string $csrf @var array $fx @var string $fxSource @var float $fxRate @var bool $fxDue */
$rateStr = static fn ($r) => rtrim(rtrim(number_format((float)$r, 4, '.', ''), '0'), '.');
$srcLabel = ['manual' => 'Ручной курс (переопределение)', 'auto' => 'Автоматический курс', 'fallback' => 'Резервный курс (API ещё ни разу не отвечал)'][$fxSource];
$fmtDt = static fn ($d) => $d ? date('d.m.Y H:i', strtotime((string)$d)) : '—';
$next = $fx['fetched_at'] && $fx['auto_enabled'] ? date('d.m.Y H:i', strtotime((string)$fx['fetched_at']) + (int)$fx['interval_h'] * 3600) : null;
?>
<section class="panel admin-form" id="fx">
  <h1 class="h2">Курс USD / THB</h1>
  <p class="muted small">Все цены хранятся и вводятся в батах (THB) — это основная валюта сайта. Курс нужен только для второй, справочной строки в USD: USD = THB ÷ курс. Курс один для всего сайта и админки.</p>
  <dl class="fx-rows">
    <div><dt>Сейчас на сайте</dt><dd><b>1 USD = <?=$rateStr($fxRate)?> THB</b> <span class="badge <?= $fxSource === 'manual' ? 'badge--warn' : ($fxSource === 'auto' ? 'badge--ok' : 'badge--bad') ?>"><?=V::e($srcLabel)?></span></dd></div>
    <div><dt>Автоматический курс (кэш)</dt><dd><?= $fx['rate'] ? '1 USD = '.$rateStr($fx['rate']).' THB' : '—' ?><?= $fxSource === 'manual' && $fx['rate'] ? ' <span class="muted">(не используется, пока включён ручной курс)</span>' : '' ?></dd></div>
    <div><dt>Источник</dt><dd><?=V::e($fx['provider'] ?: '—')?> <span class="muted">(бесплатный, без ключа: Frankfurter / ЕЦБ, резерв — currency-api)</span></dd></div>
    <div><dt>Последнее успешное обновление</dt><dd><?=$fmtDt($fx['fetched_at'])?></dd></div>
    <div><dt>Статус API</dt><dd><?php if ($fx['status'] === 'ok'): ?><span class="badge badge--ok">работает</span><?php elseif ($fx['status'] === 'error'): ?><span class="badge badge--bad">ошибка</span> <span class="muted small"><?=V::e($fx['error'])?></span> <span class="muted small">— сайт использует сохранённый курс</span><?php else: ?><span class="muted">ещё не запрашивался</span><?php endif ?> <span class="muted small">(последняя попытка: <?=$fmtDt($fx['attempt_at'])?>)</span></dd></div>
    <div><dt>Следующее автообновление</dt><dd><?php if (!$fx['auto_enabled']): ?><span class="muted">автообновление выключено</span><?php elseif ($fxDue): ?>при ближайшем посещении сайта<?php else: ?><?=V::e((string)$next)?><?php endif ?></dd></div>
  </dl>

  <form method="post" action="/admin/currency" class="fx-form">
    <input type="hidden" name="_csrf" value="<?=V::e($csrf)?>">
    <input type="hidden" name="do" value="save">
    <div class="form-grid">
      <div class="field">
        <label class="check-line"><input type="checkbox" name="auto_enabled" value="1"<?= $fx['auto_enabled'] ? ' checked' : '' ?>> Автоматически получать курс из API</label>
        <p class="muted small">Выключите, если курс не должен обновляться сам (будет использоваться последний сохранённый).</p>
      </div>
      <div class="field">
        <label for="fx-int">Как часто обновлять</label>
        <select id="fx-int" name="interval_h">
          <?php foreach ([6 => 'каждые 6 часов', 12 => 'каждые 12 часов', 24 => 'раз в сутки', 48 => 'раз в 2 суток'] as $h => $l): ?>
            <option value="<?=$h?>"<?= (int)$fx['interval_h'] === $h ? ' selected' : '' ?>><?=$l?></option>
          <?php endforeach ?>
        </select>
      </div>
      <div class="field">
        <label>Какой курс использовать</label>
        <label class="check-line"><input type="radio" name="mode" value="auto"<?= $fx['manual_on'] ? '' : ' checked' ?>> Автоматический (рыночный)</label>
        <label class="check-line"><input type="radio" name="mode" value="manual"<?= $fx['manual_on'] ? ' checked' : '' ?>> Мой курс (ручное переопределение)</label>
      </div>
      <div class="field">
        <label for="fx-manual">Ручной курс, THB за 1 USD</label>
        <input id="fx-manual" type="number" name="manual_rate" step="0.0001" min="<?=\Rent\Currency::MIN_RATE?>" max="<?=\Rent\Currency::MAX_RATE?>" value="<?=V::e($fx['manual_rate'] ? $rateStr($fx['manual_rate']) : '')?>" placeholder="например <?=$rateStr($fxRate)?>" data-fx-rate>
        <p class="muted small">Нужен, если хотите свой коммерческий курс. Допустимо от <?=\Rent\Currency::MIN_RATE?> до <?=\Rent\Currency::MAX_RATE?>. Чтобы вернуться к автоматическому, выберите «Автоматический» и сохраните.</p>
      </div>
    </div>
    <div class="form-actions"><button class="btn btn--gold" type="submit">Сохранить курс</button></div>
  </form>
  <form method="post" action="/admin/currency" class="fx-refresh">
    <input type="hidden" name="_csrf" value="<?=V::e($csrf)?>">
    <input type="hidden" name="do" value="refresh">
    <button class="btn btn--ghost btn--sm" type="submit">Обновить курс сейчас</button>
    <span class="muted small">Запросит API немедленно. Если ответ некорректен — прежний курс сохраняется.</span>
  </form>

  <h2 class="h3">Предпросмотр на сайте</h2>
  <div class="form-grid">
    <div class="field"><label for="fx-p">Цена, ฿/сутки</label><input id="fx-p" type="number" step="1" min="1" value="1635" data-fx-price></div>
    <div class="field"><label for="fx-d">Скидка, %</label><input id="fx-d" type="number" step="1" min="0" max="90" value="10" data-fx-discount></div>
  </div>
  <div class="price-preview" data-price-preview data-url="/admin/price-preview" data-use-rate></div>
</section>

<h2 class="h2" style="margin-top:28px">Настройки цен и правил</h2>
<p class="muted small">Применяются сразу ко всем ценам и текстам на сайте (английская и русская версии).</p>
<form class="panel admin-form" method="post" action="/admin/settings">
  <input type="hidden" name="_csrf" value="<?=V::e($csrf)?>">
  <div class="form-grid">
  <?php foreach ($fields as $k => $f): ?>
    <div class="field">
      <label for="s-<?=$k?>"><?=V::e($f['label'])?></label>
      <input id="s-<?=$k?>" type="number" name="<?=$k?>" value="<?=V::e($values[$k] ?? '')?>" step="<?=V::e($f['step'])?>"<?= isset($f['min']) ? ' min="'.$f['min'].'"' : '' ?><?= isset($f['max']) ? ' max="'.$f['max'].'"' : '' ?> required>
      <?php if (isset($errors[$k])): ?><p class="field__error"><?=V::e($errors[$k])?></p><?php endif ?>
    </div>
  <?php endforeach ?>
  </div>
  <div class="form-actions"><button class="btn btn--gold" type="submit">Сохранить</button></div>
</form>

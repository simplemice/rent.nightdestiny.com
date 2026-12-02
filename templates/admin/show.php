<?php
use Rent\View as V;
use Rent\BookingRepository as R;

/** @var array $b @var array $events @var string $csrf */
$d = static fn (?string $v) => $v ? date('d.m.Y H:i', strtotime($v)) : '—';
$yn = static fn ($v) => $v ? 'Да' : 'Нет';
$rows = [
    'Клиент' => [
        'Имя' => $b['customer_name'],
        'Телефон' => $b['customer_phone'],
        'Email' => $b['customer_email'] ?: '—',
        'Telegram / WhatsApp' => $b['customer_messenger'] ?: '—',
        'Комментарий' => $b['customer_comment'] ?: '—',
        'Язык сайта' => strtoupper((string)($b['locale'] ?? '—')),
        'Точка входа' => $b['landing_page'] ?? '—',
        'Источник (домен)' => ($b['referrer_host'] ?? '') ?: 'прямой заход / неизвестно',
    ],
    'Аренда' => [
        'Автомобиль' => $b['car_name'].' (#'.$b['car_id'].')',
        'Подача' => $d($b['pickup_at']).' — '.$b['pickup_location'],
        'Возврат' => $d($b['return_at']).' — '.$b['return_location'],
        'Суток' => $b['days'],
        'Страховка / кресло / SIM' => $yn($b['opt_insurance']).' / '.$yn($b['opt_child_seat']).' / '.$yn($b['opt_sim']),
    ],
    'Стоимость' => [
        'Аренда' => V::amount($b['price_rent'], (string)$b['currency']).' ('.V::amount($b['price_per_day'], (string)$b['currency']).'/сутки, скидка '.$b['discount_percent'].'%)',
        'Подача и возврат' => V::amount($b['price_delivery'], (string)$b['currency']),
        'Опции' => V::amount($b['price_options'], (string)$b['currency']),
        'Итого' => V::amount($b['price_total'], (string)$b['currency']),
        'Депозит' => V::amount($b['deposit'], (string)$b['currency']),
    ],
    'Telegram' => [
        'Статус' => R::TG_STATUSES[$b['telegram_status']] ?? $b['telegram_status'],
        'Message ID' => $b['telegram_message_id'] ?: '—',
        'Попыток' => $b['telegram_attempts'],
        'Отправлено' => $d($b['telegram_sent_at']),
        'Последняя ошибка' => $b['telegram_last_error'] ?: '—',
    ],
];
?>
<p><a class="link-sm" href="/admin/">← Все заявки</a></p>
<div class="show-head">
  <div>
    <h1 class="h2"><?=V::e($b['public_id'])?></h1>
    <p class="muted">Создана <?=$d($b['created_at'])?> · обновлена <?=$d($b['updated_at'])?></p>
  </div>
  <form class="status-form" method="post" action="/admin/requests/<?=$b['id']?>/status">
    <input type="hidden" name="_csrf" value="<?=V::e($csrf)?>">
    <label for="st">Статус</label>
    <select id="st" name="status"><?php foreach (R::STATUSES as $k => $l): ?><option value="<?=$k?>"<?= $b['status'] === $k ? ' selected' : '' ?>><?=$l?></option><?php endforeach ?></select>
    <button class="btn btn--gold btn--sm" type="submit">Сохранить</button>
  </form>
</div>

<div class="show-grid">
  <?php foreach ($rows as $title => $kv): ?>
    <section class="panel">
      <h2 class="h4"><?=$title?></h2>
      <dl class="kv"><?php foreach ($kv as $k => $v): ?><div><dt><?=V::e($k)?></dt><dd><?=nl2br(V::e($v))?></dd></div><?php endforeach ?></dl>
      <?php if ($title === 'Telegram'): ?>
        <form method="post" action="/admin/requests/<?=$b['id']?>/retry">
          <input type="hidden" name="_csrf" value="<?=V::e($csrf)?>">
          <?php if ($b['telegram_status'] === 'sent'): ?>
            <input type="hidden" name="force" value="1">
            <button class="btn btn--ghost btn--sm" type="submit">Отправить в Telegram ещё раз</button>
          <?php else: ?>
            <button class="btn btn--gold btn--sm" type="submit">Повторить отправку</button>
          <?php endif ?>
        </form>
      <?php endif ?>
    </section>
  <?php endforeach ?>
</div>

<section class="panel">
  <h2 class="h4">История</h2>
  <ul class="timeline">
    <?php foreach ($events as $e): ?>
      <li><span class="muted"><?=$d($e['created_at'])?></span> <b><?=V::e($e['type'])?></b> <?=V::e($e['detail'] ?? '')?> <span class="muted"><?=V::e($e['actor'] ?? '')?></span></li>
    <?php endforeach ?>
  </ul>
</section>

<form class="danger-zone" method="post" action="/admin/requests/<?=$b['id']?>/delete" data-confirm="Удалить заявку <?=V::e($b['public_id'])?> безвозвратно?">
  <input type="hidden" name="_csrf" value="<?=V::e($csrf)?>">
  <button class="btn btn--danger btn--sm" type="submit">Удалить заявку</button>
  <span class="muted small">Например, тестовые или спам-заявки. Для отказа клиента лучше статус «Отменена» — история сохранится.</span>
</form>

<?php
use Rent\View as V;
use Rent\BookingRepository as R;

/** @var array $rows @var int $total @var int $page @var array $filters @var array $counts @var string $csrf @var ?\DateTimeImmutable $seasonsWarning */
$tgClass = ['sent' => 'ok', 'failed' => 'bad', 'pending' => 'warn', 'sending' => 'warn'];
$pages = max(1, (int)ceil($total / 30));
?>

<div class="stats">
  <?php foreach (R::STATUSES as $k => $label): ?>
    <a class="stat<?= $filters['status'] === $k ? ' is-active' : '' ?>" href="/admin/?status=<?=$k?>"><b><?=$counts[$k]?></b><span><?=$label?></span></a>
  <?php endforeach ?>
  <a class="stat stat--bad<?= $filters['telegram'] === 'failed' ? ' is-active' : '' ?>" href="/admin/?telegram=failed"><b><?=$counts['tg_failed']?></b><span>Не доставлено в Telegram</span></a>
</div>

<div class="admin-tools">
  <form class="admin-filter" method="get" action="/admin/">
    <input type="search" name="q" value="<?=V::e($filters['q'])?>" placeholder="ID, имя, телефон, авто">
    <select name="status"><option value="">Все статусы</option><?php foreach (R::STATUSES as $k => $l): ?><option value="<?=$k?>"<?= $filters['status'] === $k ? ' selected' : '' ?>><?=$l?></option><?php endforeach ?></select>
    <select name="telegram"><option value="">Telegram: все</option><?php foreach (R::TG_STATUSES as $k => $l): ?><option value="<?=$k?>"<?= $filters['telegram'] === $k ? ' selected' : '' ?>><?=$l?></option><?php endforeach ?></select>
    <button class="btn btn--ghost btn--sm" type="submit">Найти</button>
    <?php if (array_filter($filters)): ?><a class="link-sm" href="/admin/">Сбросить</a><?php endif ?>
  </form>
  <?php if ($counts['tg_failed']): ?>
  <form method="post" action="/admin/retry-failed"><input type="hidden" name="_csrf" value="<?=V::e($csrf)?>"><button class="btn btn--gold btn--sm" type="submit">Повторить отправку недоставленных (<?=$counts['tg_failed']?>)</button></form>
  <?php endif ?>
</div>

<form method="post" action="/admin/requests/bulk-delete" id="bulk" data-confirm="Удалить выбранные заявки безвозвратно?">
  <input type="hidden" name="_csrf" value="<?=V::e($csrf)?>">
</form>
<div class="bulk-bar"><button class="btn btn--danger btn--xs" type="submit" form="bulk" data-bulk-btn disabled>Удалить выбранные (<span data-bulk-count>0</span>)</button></div>
<div class="table-wrap">
<table class="admin-table">
  <thead><tr><th><input type="checkbox" aria-label="Выбрать все" data-check-all></th><th>Заявка</th><th>Создана</th><th>Клиент</th><th>Телефон</th><th>Автомобиль</th><th>Подача</th><th>Возврат</th><th>Итого</th><th>Статус</th><th>Telegram</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $b): ?>
    <tr>
      <td><input type="checkbox" name="ids[]" value="<?=$b['id']?>" form="bulk" aria-label="Выбрать <?=V::e($b['public_id'])?>" data-check></td>
      <td><a href="/admin/requests/<?=$b['id']?>"><b><?=V::e($b['public_id'])?></b></a></td>
      <td><?=V::e(date('d.m.y H:i', strtotime($b['created_at'])))?></td>
      <td><?=V::e($b['customer_name'])?></td>
      <td><a href="tel:<?=V::e(preg_replace('/[^0-9+]/', '', $b['customer_phone']))?>"><?=V::e($b['customer_phone'])?></a></td>
      <td><?=V::e($b['car_name'])?></td>
      <td><?=V::e(date('d.m.y H:i', strtotime($b['pickup_at'])))?></td>
      <td><?=V::e(date('d.m.y H:i', strtotime($b['return_at'])))?></td>
      <td><?=V::amount($b['price_total'], (string)$b['currency'])?></td>
      <td><span class="badge badge--<?=V::e($b['status'])?>"><?=V::e(R::STATUSES[$b['status']] ?? $b['status'])?></span></td>
      <td><span class="badge badge--<?=$tgClass[$b['telegram_status']] ?? 'warn'?>"><?=V::e(R::TG_STATUSES[$b['telegram_status']] ?? 'Отправляется')?></span></td>
    </tr>
  <?php endforeach ?>
  <?php if (!$rows): ?><tr><td colspan="11" class="muted center">Заявок нет.</td></tr><?php endif ?>
  </tbody>
</table>
</div>
<?php if ($pages > 1): ?>
  <nav class="pager"><?php for ($p = 1; $p <= $pages; $p++): ?><a href="/admin/?<?=V::e(http_build_query(array_filter($filters) + ['page' => $p]))?>"<?= $p === $page ? ' aria-current="page"' : '' ?>><?=$p?></a><?php endfor ?></nav>
<?php endif ?>

<?php
use Rent\View as V;
use Rent\WhatsappLeads as W;

/** @var array $rows @var int $total @var int $page @var array $filters @var array $summary @var array $options */
$pages = max(1, (int)ceil($total / W::PER_PAGE));
$qs = array_filter(['from' => $filters['from'], 'to' => $filters['to'], 'car' => $filters['car'], 'device' => $filters['device'], 'page_url' => $filters['page'], 'button' => $filters['button'], 'q' => $filters['q']]);
$max = static fn (array $a): int => max(1, max($a ?: [0]));
$mon = ['01' => 'янв', '02' => 'фев', '03' => 'мар', '04' => 'апр', '05' => 'май', '06' => 'июн', '07' => 'июл', '08' => 'авг', '09' => 'сен', '10' => 'окт', '11' => 'ноя', '12' => 'дек'];
?>
<h1 class="h2">WhatsApp: клики по кнопкам</h1>
<p class="muted">Запись означает, что посетитель <b>нажал</b> кнопку WhatsApp и браузер попытался открыть WhatsApp. Это не подтверждает, что сообщение отправлено, и не является заявкой или бронированием.</p>

<div class="stats">
  <div class="stat"><b><?=$summary['total']?></b><span>Всего кликов</span></div>
  <div class="stat"><b><?=$summary['today']?></b><span>Сегодня</span></div>
  <div class="stat"><b><?=$summary['week']?></b><span>Эта неделя</span></div>
  <div class="stat"><b><?=$summary['month']?></b><span>Этот месяц</span></div>
  <div class="stat"><b><?=$summary['sessions']?></b><span>Анонимных сессий</span></div>
</div>

<div class="wa-grid">
  <section class="panel wa-card"><h2 class="h4">Чаще всего спрашивают</h2>
    <?php if ($summary['top_cars']): ?><ol class="wa-top"><?php foreach ($summary['top_cars'] as $r): ?><li><a href="/admin/whatsapp/?car=<?=V::e(rawurlencode($r['k']))?>"><?=V::e($r['k'])?></a><b><?=$r['n']?></b></li><?php endforeach ?></ol>
    <?php else: ?><p class="muted">Пока нет данных.</p><?php endif ?></section>
  <section class="panel wa-card"><h2 class="h4">Самые эффективные страницы</h2>
    <?php if ($summary['top_pages']): ?><ol class="wa-top"><?php foreach ($summary['top_pages'] as $r): ?><li><a href="/admin/whatsapp/?page_url=<?=V::e(rawurlencode($r['k']))?>"><?=V::e($r['k'])?></a><b><?=$r['n']?></b></li><?php endforeach ?></ol>
    <?php else: ?><p class="muted">Пока нет данных.</p><?php endif ?></section>
  <section class="panel wa-card"><h2 class="h4">По дням (14 дн.)</h2>
    <table class="wa-bars"><?php $m = $max($summary['daily']); foreach ($summary['daily'] as $d => $n): ?><tr><th><?=V::e(date('d.m', strtotime($d)))?></th><td><i style="width:<?=round($n / $m * 100)?>%"></i></td><td><?=$n?></td></tr><?php endforeach ?></table></section>
  <section class="panel wa-card"><h2 class="h4">По неделям / месяцам</h2>
    <table class="wa-bars"><?php $m = $max($summary['weekly']); foreach ($summary['weekly'] as $d => $n): ?><tr><th>нед. <?=V::e(date('d.m', strtotime($d)))?></th><td><i style="width:<?=round($n / $m * 100)?>%"></i></td><td><?=$n?></td></tr><?php endforeach ?></table>
    <table class="wa-bars"><?php $m = $max($summary['monthly']); foreach ($summary['monthly'] as $d => $n): ?><tr><th><?=$mon[substr($d, 5, 2)]?> <?=substr($d, 0, 4)?></th><td><i style="width:<?=round($n / $m * 100)?>%"></i></td><td><?=$n?></td></tr><?php endforeach ?></table></section>
</div>

<div class="admin-tools">
  <form class="admin-filter" method="get" action="/admin/whatsapp/">
    <input type="search" name="q" value="<?=V::e($filters['q'])?>" placeholder="Поиск: сообщение, страница, авто, сессия">
    <label class="muted">с <input type="date" name="from" value="<?=V::e($filters['from'])?>"></label>
    <label class="muted">по <input type="date" name="to" value="<?=V::e($filters['to'])?>"></label>
    <select name="car"><option value="">Все автомобили</option><?php foreach ($options['cars'] as $c): ?><option<?= $filters['car'] === $c ? ' selected' : '' ?>><?=V::e($c)?></option><?php endforeach ?></select>
    <select name="device"><option value="">Все устройства</option><?php foreach (W::DEVICES as $k => $l): ?><option value="<?=$k?>"<?= $filters['device'] === $k ? ' selected' : '' ?>><?=$l?></option><?php endforeach ?></select>
    <select name="page_url"><option value="">Все страницы</option><?php foreach ($options['pages'] as $pg): ?><option value="<?=V::e($pg)?>"<?= $filters['page'] === $pg ? ' selected' : '' ?>><?=V::e(mb_strimwidth($pg, 0, 50, '…'))?></option><?php endforeach ?></select>
    <select name="button"><option value="">Все кнопки</option><?php foreach (W::BUTTONS as $k => $l): ?><option value="<?=$k?>"<?= $filters['button'] === $k ? ' selected' : '' ?>><?=V::e($l)?></option><?php endforeach ?></select>
    <button class="btn btn--ghost btn--sm" type="submit">Найти</button>
    <?php if ($qs): ?><a class="link-sm" href="/admin/whatsapp/">Сбросить</a><?php endif ?>
  </form>
  <a class="btn btn--gold btn--sm" href="/admin/whatsapp/export?<?=V::e(http_build_query($qs))?>">Скачать CSV (<?=$total?>)</a>
</div>

<div class="table-wrap">
<table class="admin-table">
  <thead><tr><th>Дата</th><th>Время</th><th>Страница</th><th>Автомобиль</th><th>Кнопка</th><th>Устройство</th><th>Сообщение</th><th>Сессия</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): $t = strtotime((string)$r['created_at']); ?>
    <tr>
      <td><?=date('d.m.Y', $t)?></td>
      <td><?=date('H:i:s', $t)?></td>
      <td title="<?=V::e($r['page_title'])?>"><a href="<?=V::e($r['page_url'])?>" target="_blank" rel="noopener"><?=V::e(mb_strimwidth($r['page_url'], 0, 40, '…'))?></a></td>
      <td><?=$r['car_name'] !== '' ? V::e($r['car_name']) : '—'?></td>
      <td><?=V::e(W::BUTTONS[$r['button_location']] ?? $r['button_location'])?></td>
      <td><?=V::e(W::DEVICES[$r['device']] ?? $r['device'])?></td>
      <td class="wa-msg" title="<?=V::e($r['message'])?>"><?=V::e(mb_strimwidth($r['message'], 0, 70, '…'))?></td>
      <td><code><?=V::e($r['session_id'] !== '' ? substr($r['session_id'], 0, 8) : '—')?></code></td>
    </tr>
  <?php endforeach ?>
  <?php if (!$rows): ?><tr><td colspan="8" class="muted center">Кликов нет.</td></tr><?php endif ?>
  </tbody>
</table>
</div>
<?php if ($pages > 1): ?>
  <nav class="pager"><?php for ($p = 1; $p <= $pages; $p++): ?><a href="/admin/whatsapp/?<?=V::e(http_build_query($qs + ['page' => $p]))?>"<?= $p === $page ? ' aria-current="page"' : '' ?>><?=$p?></a><?php endfor ?></nav>
<?php endif ?>

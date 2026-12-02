<?php
use Rent\View as V;
use Rent\Catalog;

/** Generic list. @var string $name @var array $res @var array $rows @var array $extra @var string $csrf */
$cols = array_filter($res['fields'], fn ($f) => !empty($f['list']));
?>
<div class="page-title">
  <h1 class="h2"><?=V::e($res['title'])?> <span class="muted">(<?=count($rows)?>)</span></h1>
  <a class="btn btn--gold btn--sm" href="/admin/<?=$name?>/new">+ Добавить <?=V::e($res['item'])?></a>
</div>
<?php if (!empty($res['help'])): ?><p class="muted small"><?=V::e($res['help'])?></p><?php endif ?>
<div class="table-wrap">
<table class="admin-table">
  <thead><tr>
    <?php foreach ($cols as $k => $f): ?><th><?=V::e($f['label'])?></th><?php endforeach ?>
    <?php if ($name === 'cars'): ?><th title="Цена за сутки для клиента сегодня (со скидкой и сезоном)">Сейчас / сутки</th><?php endif ?>
    <th></th>
  </tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr class="<?= isset($r['active']) && !$r['active'] ? 'is-off' : '' ?>">
      <?php foreach ($cols as $k => $f): $v = $r[$k] ?? ''; ?>
        <td>
          <?php if ($f['type'] === 'image'): ?>
            <?php if ($v): ?><img class="thumb" src="<?=V::e(Catalog::imageUrl((string)$v))?>" alt="" loading="lazy"><?php endif ?>
          <?php elseif ($f['type'] === 'checkbox'): ?>
            <?= $v ? '<span class="badge badge--ok">да</span>' : '<span class="badge badge--cancelled">нет</span>' ?>
          <?php elseif ($f['type'] === 'select'): ?>
            <?=V::e($f['options'][$v] ?? $v)?>
          <?php elseif ($f['type'] === 'date'): ?>
            <?=V::e($v ? date('d.m.Y', strtotime((string)$v)) : '—')?>
          <?php elseif ($k === 'name'): ?>
            <a href="/admin/<?=$name?>/<?=$r['id']?>"><b><?=V::e($v)?></b></a>
          <?php elseif ($k === 'price' && $name === 'cars'): ?>
            <?=V::money((float)$v)?> <span class="muted">· <?=V::usd((float)$v)?></span>
          <?php elseif ($k === 'price' || $k === 'deposit'): ?>
            <?=V::money((float)$v)?>
          <?php elseif ($k === 'discount'): ?>
            <?=(int)$v?>%
          <?php else: ?>
            <?=V::e($v)?>
          <?php endif ?>
        </td>
      <?php endforeach ?>
      <?php if ($name === 'cars'): ?><td><b><?=V::e($extra[$r['id']] ?? '—')?></b></td><?php endif ?>
      <td class="actions">
        <a class="btn btn--ghost btn--xs" href="/admin/<?=$name?>/<?=$r['id']?>">Изменить</a>
        <form method="post" action="/admin/<?=$name?>/<?=$r['id']?>/delete" data-confirm="Удалить «<?=V::e($r['name'] ?? ($r['start_date'] ?? '#'.$r['id']))?>»? Это нельзя отменить.">
          <input type="hidden" name="_csrf" value="<?=V::e($csrf)?>"><button class="btn btn--danger btn--xs" type="submit">Удалить</button>
        </form>
      </td>
    </tr>
  <?php endforeach ?>
  <?php if (!$rows): ?><tr><td colspan="20" class="muted center">Пока пусто.</td></tr><?php endif ?>
  </tbody>
</table>
</div>

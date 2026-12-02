<?php
use Rent\View as V;
use Rent\Catalog;

/** Generic form. @var string $name @var array $res @var array $row @var array $errors @var string $csrf */
$isNew = empty($row['id']);
$val = static fn ($k) => $row[$k] ?? '';
?>
<p><a class="link-sm" href="/admin/<?=$name?>/">← <?=V::e($res['title'])?></a></p>
<div class="page-title">
  <h1 class="h2"><?= $isNew ? 'Новый '.V::e($res['item']) : V::e($row['name'] ?? ($res['item'].' #'.$row['id'])) ?></h1>
  <?php if (!$isNew && $name === 'cars' && !empty($row['slug'])): ?><a class="link-sm" href="<?=V::e(Catalog::url(['id' => $row['id'], 'slug' => $row['slug']]))?>" target="_blank" rel="noopener">Открыть на сайте ↗</a><?php endif ?>
</div>
<?php if ($errors): ?><div class="alert alert--error" role="alert">Проверьте отмеченные поля.</div><?php endif ?>
<form class="panel admin-form" method="post" enctype="multipart/form-data" action="/admin/<?=$name?>/<?= $isNew ? 'new' : (int)$row['id'] ?>">
  <input type="hidden" name="_csrf" value="<?=V::e($csrf)?>">
  <div class="form-grid">
  <?php foreach ($res['fields'] as $k => $f): $v = $val($k); $id = 'f-'.$k; $err = $errors[$k] ?? null; ?>
    <div class="field field--<?=$f['type']?><?= in_array($f['type'], ['image', 'gallery'], true) ? ' field--wide' : '' ?>">
      <?php if ($f['type'] === 'checkbox'): ?>
        <label class="check-line"><input type="checkbox" id="<?=$id?>" name="<?=$k?>" value="1"<?= $v ? ' checked' : '' ?>> <?=V::e($f['label'])?></label>
      <?php else: ?>
        <label for="<?=$id?>"><?=V::e($f['label'])?><?= !empty($f['required']) ? ' <span class="req">*</span>' : '' ?></label>
      <?php endif ?>

      <?php if ($f['type'] === 'select'): ?>
        <select id="<?=$id?>" name="<?=$k?>"<?= !empty($f['required']) ? ' required' : '' ?>>
          <?php if (empty($f['required'])): ?><option value="">—</option><?php endif ?>
          <?php foreach ($f['options'] as $ov => $ol): ?><option value="<?=V::e($ov)?>"<?= (string)$v === (string)$ov ? ' selected' : '' ?>><?=V::e($ol)?></option><?php endforeach ?>
        </select>
      <?php elseif ($f['type'] === 'number'): ?>
        <input id="<?=$id?>" type="number" name="<?=$k?>" value="<?=V::e($v)?>" step="<?=V::e($f['step'] ?? '1')?>"<?= isset($f['min']) ? ' min="'.$f['min'].'"' : '' ?><?= isset($f['max']) ? ' max="'.$f['max'].'"' : '' ?><?= !empty($f['required']) ? ' required' : '' ?>>
      <?php elseif ($f['type'] === 'date'): ?>
        <input id="<?=$id?>" type="date" name="<?=$k?>" value="<?=V::e($v ? substr((string)$v, 0, 10) : '')?>"<?= !empty($f['required']) ? ' required' : '' ?>>
      <?php elseif ($f['type'] === 'datetime'): ?>
        <input id="<?=$id?>" type="datetime-local" name="<?=$k?>" value="<?=V::e($v ? date('Y-m-d\TH:i', strtotime((string)$v)) : '')?>">
      <?php elseif ($f['type'] === 'textarea'): ?>
        <textarea id="<?=$id?>" name="<?=$k?>" rows="4"><?=V::e($v)?></textarea>
      <?php elseif ($f['type'] === 'image'): ?>
        <div class="img-field">
          <?php if ($v): ?><img class="preview" src="<?=V::e(Catalog::imageUrl((string)$v))?>" alt="" data-preview="<?=$id?>"><?php else: ?><img class="preview" alt="" data-preview="<?=$id?>" hidden><?php endif ?>
          <input id="<?=$id?>" type="file" name="<?=$k?>" accept="image/jpeg,image/png,image/webp" data-preview-input>
        </div>
      <?php elseif ($f['type'] === 'gallery'): ?>
        <div class="gallery-field">
          <?php foreach ((array)json_decode((string)($v ?: '[]'), true) as $g): ?>
            <label class="gallery-item"><img src="<?=V::e(Catalog::imageUrl((string)$g))?>" alt="" loading="lazy"><span><input type="checkbox" name="<?=$k?>_remove[]" value="<?=V::e($g)?>"> удалить</span></label>
          <?php endforeach ?>
        </div>
        <input id="<?=$id?>" type="file" name="<?=$k?>[]" accept="image/jpeg,image/png,image/webp" multiple>
      <?php elseif ($f['type'] !== 'checkbox'): ?>
        <input id="<?=$id?>" type="text" name="<?=$k?>" value="<?=V::e($v)?>"<?= !empty($f['required']) ? ' required' : '' ?><?= $f['type'] === 'slug' ? ' pattern="[a-z0-9-]*" placeholder="создать из названия"' : '' ?>>
      <?php endif ?>
      <?php if ($err): ?><p class="field__error"><?=V::e($err)?></p><?php elseif (!empty($f['help'])): ?><p class="muted small"><?=V::e($f['help'])?></p><?php endif ?>
    </div>
  <?php endforeach ?>
  </div>
  <?php if ($name === 'cars'): ?>
    <h2 class="h3">Предпросмотр цены на сайте</h2>
    <p class="muted small">Все цены вводятся в батах. USD на сайте — вторая, справочная строка, считается автоматически по текущему курсу (<a href="/admin/settings#fx">курс и настройки</a>). Предпросмотр обновляется сразу при изменении цены, скидки или депозита.</p>
    <div class="price-preview" data-price-preview data-url="/admin/price-preview" data-src-price="f-price" data-src-discount="f-discount" data-src-deposit="f-deposit"></div>
  <?php endif ?>
  <div class="form-actions">
    <button class="btn btn--gold" type="submit">Сохранить</button>
    <button class="btn btn--ghost" type="submit" name="_stay" value="1">Сохранить и остаться</button>
    <a class="btn btn--ghost" href="/admin/<?=$name?>/">Отмена</a>
  </div>
</form>
<?php if (!$isNew): ?>
  <form class="danger-zone" method="post" action="/admin/<?=$name?>/<?=(int)$row['id']?>/delete" data-confirm="Удалить безвозвратно?">
    <input type="hidden" name="_csrf" value="<?=V::e($csrf)?>">
    <button class="btn btn--danger btn--sm" type="submit">Удалить <?=V::e($res['item'])?></button>
    <?php if ($name === 'cars'): ?><span class="muted small">Совет: чтобы временно убрать авто с сайта, снимите «Показывать на сайте» — история заявок и ссылка сохранятся.</span><?php endif ?>
  </form>
<?php endif ?>

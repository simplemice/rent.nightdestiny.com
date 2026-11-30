<?php
use Rent\View as V;

/** @var array $fields @var array $values @var array $errors @var string $csrf */
?>
<h1 class="h2">Настройки цен и правил</h1>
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

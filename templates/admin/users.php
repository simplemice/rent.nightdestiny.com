<?php
use Rent\View as V;

/** @var array $rows @var array $user @var string $csrf */
?>
<h1 class="h2">Пользователи админ-панели</h1>
<div class="table-wrap">
<table class="admin-table">
  <thead><tr><th>Логин</th><th>Доступ</th><th>Последний вход</th><th>Новый пароль</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr class="<?= $r['is_active'] ? '' : 'is-off' ?>">
      <td><b><?=V::e($r['username'])?></b><?= (int)$r['id'] === (int)$user['id'] ? ' <span class="muted">(вы)</span>' : '' ?></td>
      <td><?= $r['is_active'] ? '<span class="badge badge--ok">активен</span>' : '<span class="badge badge--cancelled">отключён</span>' ?></td>
      <td><?=V::e($r['last_login_at'] ? date('d.m.Y H:i', strtotime($r['last_login_at'])) : '—')?></td>
      <td>
        <form class="inline-form" method="post" action="/admin/users">
          <input type="hidden" name="_csrf" value="<?=V::e($csrf)?>"><input type="hidden" name="action" value="password"><input type="hidden" name="id" value="<?=$r['id']?>">
          <input type="password" name="password" minlength="12" placeholder="мин. 12 символов" autocomplete="new-password" required>
          <button class="btn btn--ghost btn--xs" type="submit">Сменить</button>
        </form>
      </td>
      <td>
        <?php if ((int)$r['id'] !== (int)$user['id']): ?>
        <form method="post" action="/admin/users" data-confirm="<?= $r['is_active'] ? 'Отключить доступ?' : 'Включить доступ?' ?>">
          <input type="hidden" name="_csrf" value="<?=V::e($csrf)?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?=$r['id']?>">
          <button class="btn btn--ghost btn--xs" type="submit"><?= $r['is_active'] ? 'Отключить' : 'Включить' ?></button>
        </form>
        <?php endif ?>
      </td>
    </tr>
  <?php endforeach ?>
  </tbody>
</table>
</div>
<h2 class="h4 mt">Добавить пользователя</h2>
<form class="panel inline-form" method="post" action="/admin/users">
  <input type="hidden" name="_csrf" value="<?=V::e($csrf)?>"><input type="hidden" name="action" value="add">
  <input name="username" placeholder="логин" pattern="[a-zA-Z0-9_.\-]{3,64}" required autocomplete="off">
  <input type="password" name="password" minlength="12" placeholder="пароль, мин. 12 символов" autocomplete="new-password" required>
  <button class="btn btn--gold btn--sm" type="submit">Добавить</button>
</form>

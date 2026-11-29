<?php use Rent\View as V; /** @var ?string $error @var string $csrf */ ?><!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Вход — Nightdestiny Admin</title>
<link rel="stylesheet" href="<?=V::asset('/assets/css/site.css')?>">
<link rel="stylesheet" href="<?=V::asset('/assets/css/admin.css')?>">
</head>
<body class="admin admin--login">
<form class="panel login" method="post" action="/admin/login">
  <p class="wordmark"><span class="wordmark__name">Nightdestiny</span><span class="wordmark__sub">Админ-панель</span></p>
  <?php if ($error): ?><div class="alert alert--error" role="alert"><?=V::e($error)?></div><?php endif ?>
  <input type="hidden" name="_csrf" value="<?=V::e($csrf)?>">
  <div class="field"><label for="u">Логин</label><input id="u" name="username" autocomplete="username" required autofocus></div>
  <div class="field"><label for="p">Пароль</label><input id="p" name="password" type="password" autocomplete="current-password" required></div>
  <button class="btn btn--gold btn--block" type="submit">Войти</button>
</form>
</body>
</html>

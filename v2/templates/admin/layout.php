<?php use Rent\View as V; /** @var string $content @var array $user @var string $csrf */ ?><!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Заявки — Nightdestiny Admin</title>
<link rel="stylesheet" href="<?=V::asset('/assets/css/site.css')?>">
<link rel="stylesheet" href="<?=V::asset('/assets/css/admin.css')?>">
</head>
<body class="admin">
<header class="admin-bar">
  <a class="wordmark" href="/admin/"><span class="wordmark__name">Nightdestiny</span><span class="wordmark__sub">Заявки на аренду</span></a>
  <div class="admin-bar__right">
    <span class="muted"><?=V::e($user['username'])?></span>
    <a href="/" target="_blank" rel="noopener">Сайт</a>
    <form method="post" action="/admin/logout"><input type="hidden" name="_csrf" value="<?=V::e($csrf)?>"><button class="link-btn" type="submit">Выйти</button></form>
  </div>
</header>
<main class="admin-main">
<?php if (!empty($flash)): ?><div class="alert alert--ok" role="status"><?=V::e($flash)?></div><?php endif ?>
<?php if (($telegramMode ?? 'live') !== 'live'): ?><div class="alert">Telegram: режим <b><?=V::e($telegramMode)?></b> — сообщения не уходят в рабочий чат.</div><?php endif ?>
<?=$content?>
</main>
</body>
</html>

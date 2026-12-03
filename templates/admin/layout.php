<?php use Rent\View as V; /** @var string $content @var array $user @var string $csrf */
$p = rtrim((string)parse_url($_SERVER['REQUEST_URI'] ?? '/admin', PHP_URL_PATH), '/');
$nav = ['/admin' => 'Заявки', '/admin/whatsapp' => 'WhatsApp', '/admin/cars' => 'Автомобили', '/admin/regions' => 'Районы подачи', '/admin/seasons' => 'Сезоны', '/admin/settings' => 'Настройки', '/admin/users' => 'Пользователи'];
$active = '/admin';
foreach (array_keys($nav) as $href) { if ($href !== '/admin' && str_starts_with($p, $href)) { $active = $href; } }
?><!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?=V::e($nav[$active])?> — Nightdestiny Admin</title>
<link rel="stylesheet" href="<?=V::asset('/assets/css/site.css')?>">
<link rel="stylesheet" href="<?=V::asset('/assets/css/admin.css')?>">
<script src="<?=V::asset('/assets/js/admin.js')?>" defer></script>
</head>
<body class="admin">
<header class="admin-bar">
  <a class="wordmark" href="/admin/"><span class="wordmark__name">Nightdestiny</span><span class="wordmark__sub">Админ-панель</span></a>
  <nav class="admin-nav" aria-label="Разделы">
    <?php foreach ($nav as $href => $label): ?>
      <a href="<?=$href?>/"<?= $href === $active ? ' aria-current="page"' : '' ?>><?=$label?></a>
    <?php endforeach ?>
  </nav>
  <div class="admin-bar__right">
    <span class="muted"><?=V::e($user['username'])?></span>
    <a href="/" target="_blank" rel="noopener">Сайт ↗</a>
    <form method="post" action="/admin/logout"><input type="hidden" name="_csrf" value="<?=V::e($csrf)?>"><button class="link-btn" type="submit">Выйти</button></form>
  </div>
</header>
<main class="admin-main">
<?php if (!empty($flash)): ?><div class="alert alert--ok" role="status"><?=V::e($flash)?></div><?php endif ?>
<?php if (($telegramMode ?? 'live') !== 'live'): ?><div class="alert">Telegram: режим <b><?=V::e($telegramMode)?></b> — сообщения не уходят в рабочий чат.</div><?php endif ?>
<?php if (!empty($seasonsWarning)): ?><div class="alert alert--error">Сезонные коэффициенты заканчиваются <b><?=$seasonsWarning->format('d.m.Y')?></b>. После этой даты цены считаются по базовому тарифу (×1). <a href="/admin/seasons/">Добавить сезоны →</a></div><?php endif ?>
<?=$content?>
</main>
</body>
</html>

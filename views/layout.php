<?php
$isAdminPage = str_starts_with((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/admin');
$menu = !empty($_SESSION['aid']) && ($isAdminPage || empty($_SESSION['pid'])) ? 'admin' : (!empty($_SESSION['pid']) ? 'participant' : null);
?>
<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title ?? 'Amigo Oculto') ?> · Amigo Oculto</title>
  <link rel="stylesheet" href="<?= e(asset('style.css')) ?>">
</head>
<body>
<header class="top">
  <a class="brand" href="<?= $menu === 'admin' ? '/admin' : '/' ?>">🎁 Amigo Oculto</a>
  <?php if ($menu): ?>
  <nav>
    <?php if ($menu === 'admin'): ?>
      <?= nav_link('/admin', 'Painel') ?>
      <?= nav_link('/admin/participantes', 'Participantes') ?>
      <?= nav_link('/admin/restricoes', 'Restrições') ?>
      <?= nav_link('/admin/admins', 'Admins') ?>
      <form method="post" action="/admin/sair"><?= csrf_field() ?><button class="link">Sair</button></form>
    <?php else: ?>
      <?= nav_link('/meu/amigo', 'Meu amigo oculto') ?>
      <?= nav_link('/meu/lista', 'Minha lista') ?>
      <form method="post" action="/sair"><?= csrf_field() ?><button class="link">Sair</button></form>
    <?php endif; ?>
  </nav>
  <?php endif; ?>
</header>
<main class="wrap">
  <?php foreach ($flashes as [$type, $msg]): ?>
    <div class="flash <?= e($type) ?>" role="alert"><?= e($msg) ?></div>
  <?php endforeach; ?>
  <?= $content ?>
</main>
<script src="<?= e(asset('app.js')) ?>" defer></script>
</body>
</html>

<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title ?? 'Amigo Oculto') ?> · Amigo Oculto</title>
  <link rel="stylesheet" href="/assets/style.css">
</head>
<body>
<header class="top">
  <a class="brand" href="/">🎁 Amigo Oculto</a>
  <nav>
    <?php if (!empty($_SESSION['aid'])): ?>
      <a href="/admin">Painel</a>
      <a href="/admin/participantes">Participantes</a>
      <a href="/admin/restricoes">Restrições</a>
      <a href="/admin/admins">Admins</a>
      <form method="post" action="/admin/sair"><?= csrf_field() ?><button class="link">Sair</button></form>
    <?php elseif (!empty($_SESSION['pid'])): ?>
      <a href="/meu/amigo">Meu amigo oculto</a>
      <a href="/meu/lista">Minha lista</a>
      <form method="post" action="/sair"><?= csrf_field() ?><button class="link">Sair</button></form>
    <?php endif; ?>
  </nav>
</header>
<main class="wrap">
  <?php foreach ($flashes as [$type, $msg]): ?>
    <div class="flash <?= e($type) ?>" role="alert"><?= e($msg) ?></div>
  <?php endforeach; ?>
  <?= $content ?>
</main>
<script src="/assets/app.js" defer></script>
</body>
</html>

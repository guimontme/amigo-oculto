<h1>Administradores</h1>
<p class="muted">Máximo de <?= (int) $max ?> por evento. Administradores cuidam dos cadastros e <strong>não têm acesso aos sorteados</strong>.</p>
<?php foreach ($list as $a): ?>
  <div class="card between">
    <span><strong><?= e($a['name']) ?></strong> · <?= e($a['email']) ?></span>
    <?php if ((int) $a['id'] !== (int) $admin['id']): ?>
    <form method="post" action="/admin/admins/<?= (int) $a['id'] ?>/remover"><?= csrf_field() ?><button class="btn small danger">Remover</button></form>
    <?php else: ?><span class="tag ok">você</span><?php endif; ?>
  </div>
<?php endforeach; ?>
<?php if (count($list) < $max): ?>
<form method="post" class="card stack">
  <?= csrf_field() ?>
  <h2>Adicionar administrador</h2>
  <label>Nome <input name="name" required maxlength="120"></label>
  <label>E-mail <input name="email" type="email" required></label>
  <label>Senha inicial (mín. 8) <input name="password" type="password" minlength="8" required autocomplete="new-password"></label>
  <button class="btn">Adicionar</button>
</form>
<?php else: ?>
<p class="flash info">Limite de administradores atingido.</p>
<?php endif; ?>

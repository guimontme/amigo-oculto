<h1>Participantes</h1>
<?php if (!$event['drawn_at']): ?>
<form method="post" class="card stack">
  <?= csrf_field() ?>
  <h2>Adicionar</h2>
  <div class="row">
    <label>Nome <input name="name" required maxlength="120"></label>
    <label>E-mail (opcional) <input name="email" type="email"></label>
  </div>
  <button class="btn">Adicionar</button>
</form>
<?php else: ?>
<p class="flash info">Sorteio realizado. Para alterar participantes, desfaça o sorteio no painel.</p>
<?php endif; ?>

<?php foreach ($list as $p): $link = $base . '/p/' . $p['token']; ?>
<div class="card">
  <div class="between">
    <strong><?= e($p['name']) ?></strong>
    <span class="tag <?= $p['ativo'] ? 'ok' : 'wait' ?>"><?= $p['ativo'] ? 'PIN criado' : 'Aguardando acesso' ?></span>
  </div>
  <?php if ($event['drawn_at']): ?>
    <p class="muted">Já consultou o amigo oculto: <?= $p['viewed_at'] ? 'sim' : 'não' ?></p>
  <?php endif; ?>
  <div class="copy">
    <input readonly value="<?= e($link) ?>" aria-label="Link pessoal de <?= e($p['name']) ?>">
    <button type="button" class="btn small" data-copy="<?= e($link) ?>">Copiar</button>
    <a class="btn small" target="_blank" rel="noopener" href="https://wa.me/?text=<?= rawurlencode('Seu link do Amigo Oculto: ' . $link) ?>">WhatsApp</a>
  </div>
  <div class="actions">
    <form method="post" action="/admin/participantes/<?= (int) $p['id'] ?>/resetar" class="inline">
      <?= csrf_field() ?>
      <label class="check"><input type="checkbox" name="confirm" value="1"> confirmo</label>
      <button class="btn small ghost">Resetar acesso (esqueceu o PIN)</button>
    </form>
    <?php if (!$event['drawn_at']): ?>
    <form method="post" action="/admin/participantes/<?= (int) $p['id'] ?>/remover" class="inline">
      <?= csrf_field() ?><button class="btn small danger">Remover</button>
    </form>
    <?php endif; ?>
  </div>
</div>
<?php endforeach; ?>
<?php if (!$list): ?><p class="muted">Nenhum participante ainda.</p><?php endif; ?>

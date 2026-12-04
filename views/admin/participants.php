<h1>Participantes</h1>
<?php if (!$event['drawn_at']): ?>
<form method="post" class="card stack">
  <?= csrf_field() ?>
  <h2>Adicionar uma pessoa</h2>
  <div class="row">
    <label>Nome <input name="name" required maxlength="120"></label>
    <label>E-mail (opcional) <input name="email" type="email"></label>
  </div>
  <button class="btn">Adicionar</button>
</form>

<details class="card">
  <summary>📋 Adicionar várias pessoas de uma vez</summary>
  <form method="post" action="/admin/participantes/lote" class="stack">
    <?= csrf_field() ?>
    <label>Uma pessoa por linha: <em>Nome</em> ou <em>Nome, email</em>
      <textarea name="list" rows="8" required placeholder="Maria Silva&#10;João Souza, joao@exemplo.com&#10;Tia Ana"></textarea></label>
    <button class="btn">Adicionar todos</button>
  </form>
</details>
<?php else: ?>
<p class="flash info">Sorteio realizado. Para alterar participantes, desfaça o sorteio no painel.</p>
<?php endif; ?>

<?php if ($list): ?><p class="muted">Envie cada convite em <strong>conversa privada</strong>.</p><?php endif; ?>
<?php foreach ($list as $p): ?>
<div class="card person">
  <div class="between">
    <strong class="person-name"><?= e($p['name']) ?></strong>
    <span class="tag <?= $p['ativo'] ? 'ok' : 'wait' ?>"><?= $p['ativo'] ? '✔ Senha criada' : '⏳ Aguardando acesso' ?></span>
  </div>
  <?php if ($event['drawn_at']): ?>
    <p class="muted small-text">Já consultou o amigo oculto: <?= $p['viewed_at'] ? 'sim' : 'não' ?></p>
  <?php endif; ?>
  <?php if ($p['duplicate']): ?>
    <p class="muted small-text">⚠️ Há outra pessoa com este nome. Prefira que ela entre pelo link.</p>
  <?php endif; ?>
  <div class="actions">
    <button type="button" class="btn small" data-copy="<?= e($p['message']) ?>">Copiar mensagem</button>
    <a class="btn small whats" target="_blank" rel="noopener noreferrer" href="https://wa.me/?text=<?= rawurlencode($p['message']) ?>">WhatsApp</a>
    <button type="button" class="btn small ghost" data-copy="<?= e($p['link']) ?>">Copiar link</button>
  </div>
  <details>
    <summary>Ver mensagem e opções</summary>
    <textarea readonly rows="10" aria-label="Mensagem para <?= e($p['name']) ?>"><?= e($p['message']) ?></textarea>
    <div class="actions">
      <form method="post" action="/admin/participantes/<?= (int) $p['id'] ?>/resetar" class="inline">
        <?= csrf_field() ?>
        <label class="check"><input type="checkbox" name="confirm" value="1"> confirmo</label>
        <button class="btn small ghost">Resetar acesso (esqueceu a senha)</button>
      </form>
      <?php if (!$event['drawn_at']): ?>
      <form method="post" action="/admin/participantes/<?= (int) $p['id'] ?>/remover" class="inline">
        <?= csrf_field() ?><button class="btn small danger">Remover</button>
      </form>
      <?php endif; ?>
    </div>
  </details>
</div>
<?php endforeach; ?>
<?php if (!$list): ?><p class="muted center">Nenhum participante ainda.</p><?php endif; ?>

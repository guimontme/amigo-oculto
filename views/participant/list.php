<h1>Minha lista de desejos</h1>
<p class="chips"><span class="chip">💰 Presente: <?= money($event['price_min']) ?> a <?= money($event['price_max']) ?></span></p>

<form method="post" action="/meu/perfil" class="card stack">
  <?= csrf_field() ?>
  <h2>Preferências</h2>
  <label class="check"><input type="checkbox" name="prefers_surprise" value="1" <?= $me['prefers_surprise'] ? 'checked' : '' ?>> Prefiro ser surpreendido(a) (aceito qualquer coisa)</label>
  <div class="row">
    <label>Minha faixa — de (R$) <input name="pref_min" inputmode="decimal" value="<?= $me['pref_min'] !== null ? e(number_format((float) $me['pref_min'], 2, ',', '')) : '' ?>"></label>
    <label>até (R$) <input name="pref_max" inputmode="decimal" value="<?= $me['pref_max'] !== null ? e(number_format((float) $me['pref_max'], 2, ',', '')) : '' ?>"></label>
  </div>
  <button class="btn">Salvar preferências</button>
</form>

<form method="post" action="/meu/lista" class="card stack">
  <?= csrf_field() ?>
  <h2>Novo item</h2>
  <label>Presente <input name="title" required maxlength="160"></label>
  <label>Observações (tamanho, cor…) <textarea name="notes" maxlength="500" rows="2"></textarea></label>
  <label>Links (um por linha, até 5) <textarea name="links" rows="3" placeholder="https://..."></textarea></label>
  <div class="row">
    <label>Prioridade
      <select name="priority"><option value="alta">Alta</option><option value="media" selected>Média</option><option value="baixa">Baixa</option></select></label>
    <label class="check"><input type="checkbox" name="surprise" value="1"> Pode ser surpresa</label>
  </div>
  <button class="btn">Adicionar</button>
</form>

<?php foreach ($items as $it): ?>
  <div class="card">
    <?php require __DIR__ . '/../partials/wish.php'; ?>
    <div class="actions">
      <a class="btn small ghost" href="/meu/lista/<?= (int) $it['id'] ?>/editar">Editar</a>
      <form method="post" action="/meu/lista/<?= (int) $it['id'] ?>/remover" class="inline"><?= csrf_field() ?><button class="btn small danger">Remover</button></form>
    </div>
  </div></div>
<?php endforeach; ?>
<?php if (!$items): ?><p class="muted">Sua lista está vazia.</p><?php endif; ?>

<details class="card">
  <summary>🔒 Trocar minha senha</summary>
  <form method="post" action="/meu/senha" class="stack">
    <?= csrf_field() ?>
    <input type="text" value="<?= e($me['email'] ?: $me['name']) ?>" autocomplete="username" readonly hidden>
    <label>Senha atual (ou PIN antigo) <input name="current" type="password" maxlength="64" required autocomplete="current-password"></label>
    <label>Nova senha (mínimo de 8 caracteres) <input name="password" type="password" minlength="8" maxlength="64" required autocomplete="new-password"></label>
    <label>Repita a nova senha <input name="password2" type="password" minlength="8" maxlength="64" required autocomplete="new-password"></label>
    <button class="btn">Trocar senha</button>
  </form>
</details>

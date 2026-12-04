<h1>Olá, <?= e($p['name']) ?>!</h1>
<form method="post" class="card stack">
  <?= csrf_field() ?>
  <?php if ($first): ?>
    <p>Crie um <strong>PIN de 6 números</strong>. Ele protege o seu sorteado e <strong>não pode ser recuperado</strong> — anote!</p>
    <label>PIN <input name="pin" inputmode="numeric" pattern="\d{6}" maxlength="6" required autocomplete="new-password"></label>
    <label>Repita o PIN <input name="pin2" inputmode="numeric" pattern="\d{6}" maxlength="6" required autocomplete="new-password"></label>
    <button class="btn">Criar PIN e entrar</button>
  <?php else: ?>
    <label>Seu PIN <input name="pin" inputmode="numeric" pattern="\d{6}" maxlength="6" required autofocus autocomplete="current-password"></label>
    <button class="btn">Entrar</button>
    <p class="muted">Esqueceu o PIN? Peça ao administrador para resetar o seu acesso (o sorteio terá de ser refeito).</p>
  <?php endif; ?>
</form>

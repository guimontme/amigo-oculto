<h1>Olá, <?= e($p['name']) ?>!</h1>
<form method="post" class="card stack narrow">
  <?= csrf_field() ?>
  <input type="text" value="<?= e($p['email'] ?: $p['name']) ?>" autocomplete="username" readonly hidden>
  <?php if ($first): ?>
    <p>Crie a sua <strong>senha</strong>. Ela protege o seu sorteado e <strong>não pode ser recuperada</strong>: guarde bem!</p>
    <label>Senha (mínimo de 8 caracteres) <input name="password" type="password" minlength="8" maxlength="64" required autocomplete="new-password"></label>
    <label>Repita a senha <input name="password2" type="password" minlength="8" maxlength="64" required autocomplete="new-password"></label>
    <button class="btn block">Criar senha e entrar</button>
    <p class="muted small-text">Evite sequências como 12345678 e o seu próprio nome.</p>
  <?php else: ?>
    <label>Sua senha (ou o PIN que você criou) <input name="password" type="password" maxlength="64" required autofocus autocomplete="current-password"></label>
    <button class="btn block">Entrar</button>
    <p class="muted small-text">Esqueceu? Peça ao administrador para resetar o seu acesso (o sorteio terá de ser refeito).</p>
  <?php endif; ?>
</form>

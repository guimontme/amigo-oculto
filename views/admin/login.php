<h1>Entrar como administrador</h1>
<form method="post" class="card stack">
  <?= csrf_field() ?>
  <label>E-mail <input name="email" type="email" required autocomplete="username"></label>
  <label>Senha <input name="password" type="password" required autocomplete="current-password"></label>
  <button class="btn">Entrar</button>
</form>

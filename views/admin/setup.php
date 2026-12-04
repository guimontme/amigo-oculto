<h1>Configuração inicial</h1>
<p>Crie o evento e a primeira conta de administrador.</p>
<form method="post" class="card stack">
  <?= csrf_field() ?>
  <label>Nome do evento <input name="event_name" value="Amigo Oculto da Família" required maxlength="120"></label>
  <label>Ano <input name="year" type="number" value="<?= date('Y') ?>" required></label>
  <div class="row">
    <label>Preço mínimo (R$) <input name="price_min" inputmode="decimal" value="50" required></label>
    <label>Preço máximo (R$) <input name="price_max" inputmode="decimal" value="100" required></label>
  </div>
  <hr>
  <label>Seu nome <input name="name" required maxlength="120"></label>
  <label>E-mail <input name="email" type="email" required autocomplete="username"></label>
  <label>Senha (mín. 8 caracteres) <input name="password" type="password" minlength="8" required autocomplete="new-password"></label>
  <button class="btn">Criar</button>
</form>

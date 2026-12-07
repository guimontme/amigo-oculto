<section class="hero">
  <p class="hero-icon" aria-hidden="true">🎄🎁🎄</p>
  <h1><?= e($event['name']) ?> <?= str_contains($event['name'], (string) $event['year']) ? '' : (int) $event['year'] ?></h1>
  <p class="chips">
    <span class="chip">💰 <?= money($event['price_min']) ?> a <?= money($event['price_max']) ?></span>
    <?php if ($event['reveal_date']): ?>
      <span class="chip">📅 Revelação em <?= e(date('d/m/Y', strtotime($event['reveal_date']))) ?></span>
    <?php endif; ?>
  </p>
</section>

<form method="post" action="/entrar" class="card stack narrow">
  <?= csrf_field() ?>
  <h2>Entrar</h2>
  <label>Seu e-mail <input name="email" type="email" required maxlength="190" autocomplete="username" placeholder="O mesmo do convite"></label>
  <label>Senha <input name="password" type="password" required maxlength="64" autocomplete="current-password"></label>
  <button class="btn block">Ver meu amigo oculto</button>
  <p class="muted small-text"><strong>Primeiro acesso?</strong> Abra o link pessoal que você recebeu e crie a sua senha.</p>
</form>

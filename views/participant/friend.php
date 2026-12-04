<h1>Meu amigo oculto</h1>
<p class="chips">
  <span class="chip">💰 <?= money($event['price_min']) ?> a <?= money($event['price_max']) ?></span>
  <?php if ($event['reveal_date']): ?><span class="chip">📅 Revelação em <?= e(date('d/m/Y', strtotime($event['reveal_date']))) ?></span><?php endif; ?>
</p>

<?php if (!$event['drawn_at']): ?>
  <div class="card"><p>O sorteio ainda não foi realizado. Enquanto isso, <a href="/meu/lista">monte a sua lista de desejos</a>.</p></div>
<?php elseif ($needsRelogin): ?>
  <div class="card"><p>O sorteio foi feito depois que você entrou. Saia e entre de novo com a sua senha para ver o resultado.</p>
    <form method="post" action="/sair"><?= csrf_field() ?><button class="btn">Sair e entrar de novo</button></form></div>
<?php else: ?>
  <div class="card reveal">
    <p class="hero-icon" aria-hidden="true">🎁</p>
    <p>Você tirou:</p>
    <p class="big"><?= e($friend['name']) ?></p>
    <p class="muted">Psiu! É segredo. 🤫</p>
  </div>
  <?php if ($friend['prefers_surprise']): ?><p class="flash info">🎲 <?= e($friend['name']) ?> prefere ser surpreendido(a)!</p><?php endif; ?>
  <?php if ($friend['pref_min'] !== null || $friend['pref_max'] !== null): ?>
    <p>Faixa preferida: <strong><?= $friend['pref_min'] !== null ? money($friend['pref_min']) : 'qualquer' ?> a <?= $friend['pref_max'] !== null ? money($friend['pref_max']) : 'qualquer' ?></strong></p>
  <?php endif; ?>
  <h2>Lista de desejos</h2>
  <?php foreach ($items as $it): ?><div class="card"><?php require __DIR__ . '/../partials/wish.php'; ?></div></div><?php endforeach; ?>
  <?php if (!$items): ?><p class="muted">Ainda não colocou nada na lista.</p><?php endif; ?>
<?php endif; ?>

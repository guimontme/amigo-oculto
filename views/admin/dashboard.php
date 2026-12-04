<?php
$total = (int) $stats['total'];
$active = (int) $stats['ativos'];
$seen = (int) $stats['viram'];
$drawn = (bool) $event['drawn_at'];
?>
<h1>Painel</h1>
<p class="muted center">Olá, <?= e($admin['name']) ?>. Administradores <strong>não veem</strong> quem tirou quem.</p>

<div class="stats">
  <div class="stat"><strong><?= $total ?></strong><span>participantes</span></div>
  <div class="stat"><strong><?= $active ?></strong><span>com senha criada</span></div>
  <div class="stat"><strong><?= $drawn ? $seen : '—' ?></strong><span>viram o sorteado</span></div>
</div>

<ol class="steps">
  <li class="<?= $total >= 3 ? 'done' : '' ?>"><a href="/admin/participantes">Cadastrar pessoas</a></li>
  <li class="<?= $total >= 3 && $active === $total ? 'done' : '' ?>"><a href="/admin/participantes">Enviar convites</a></li>
  <li class="<?= $drawn ? 'done' : '' ?>">Sortear</li>
</ol>

<div class="card">
  <h2>Sorteio</h2>
  <?php if ($drawn): ?>
    <p>✅ Sorteio realizado em <strong><?= e(date('d/m/Y H:i', strtotime($event['drawn_at']))) ?></strong>.</p>
    <label>Já consultaram: <?= $seen ?> de <?= $total ?> <progress value="<?= $seen ?>" max="<?= max(1, $total) ?>"></progress></label>
    <details>
      <summary>Desfazer sorteio</summary>
      <form method="post" action="/admin/desfazer-sorteio" class="stack">
        <?= csrf_field() ?>
        <label class="check"><input type="checkbox" name="confirm" value="1"> Entendo que isto apaga o sorteio atual e todos precisarão consultar de novo.</label>
        <button class="btn danger">Desfazer sorteio</button>
      </form>
    </details>
  <?php else: ?>
    <label>Senhas criadas: <?= $active ?> de <?= $total ?> <progress value="<?= $active ?>" max="<?= max(1, $total) ?>"></progress></label>
    <?php if ($pending): ?><p class="muted small-text">Falta: <?= e(implode(', ', $pending)) ?>.</p><?php endif; ?>
    <form method="post" action="/admin/sorteio" class="stack">
      <?= csrf_field() ?>
      <label class="check"><input type="checkbox" name="confirm" value="1"> Confirmo que os participantes e as restrições estão corretos.</label>
      <button class="btn block">🎲 Realizar sorteio</button>
    </form>
    <p class="muted small-text">Requisitos: 3 ou mais participantes, todos com senha criada.</p>
  <?php endif; ?>
</div>

<form method="post" action="/admin/evento" class="card stack">
  <h2>Evento e faixa de preço</h2>
  <?= csrf_field() ?>
  <label>Nome <input name="event_name" value="<?= e($event['name']) ?>" required maxlength="120"></label>
  <div class="row">
    <label>Ano <input name="year" type="number" value="<?= (int) $event['year'] ?>" required></label>
    <label>Dia da revelação <input name="reveal_date" type="date" value="<?= e((string) $event['reveal_date']) ?>"></label>
  </div>
  <div class="row">
    <label>Preço mínimo (R$) <input name="price_min" inputmode="decimal" value="<?= e(number_format((float) $event['price_min'], 2, ',', '')) ?>" required></label>
    <label>Preço máximo (R$) <input name="price_max" inputmode="decimal" value="<?= e(number_format((float) $event['price_max'], 2, ',', '')) ?>" required></label>
  </div>
  <button class="btn">Salvar</button>
</form>

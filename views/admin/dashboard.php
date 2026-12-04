<h1>Painel</h1>
<p class="muted">Olá, <?= e($admin['name']) ?>. Administradores <strong>não veem</strong> quem tirou quem.</p>

<div class="card">
  <h2>Sorteio</h2>
  <p>Participantes: <strong><?= (int) $stats['total'] ?></strong> ·
     com PIN criado: <strong><?= (int) $stats['ativos'] ?></strong></p>
  <?php if ($event['drawn_at']): ?>
    <p>✅ Sorteio realizado em <strong><?= e(date('d/m/Y H:i', strtotime($event['drawn_at']))) ?></strong>.
       Já consultaram o resultado: <strong><?= (int) $stats['viram'] ?></strong> de <?= (int) $stats['total'] ?>.</p>
    <form method="post" action="/admin/desfazer-sorteio" class="stack">
      <?= csrf_field() ?>
      <label class="check"><input type="checkbox" name="confirm" value="1"> Entendo que isto apaga o sorteio atual e todos precisarão consultar de novo.</label>
      <button class="btn danger">Desfazer sorteio</button>
    </form>
  <?php else: ?>
    <form method="post" action="/admin/sorteio" class="stack">
      <?= csrf_field() ?>
      <label class="check"><input type="checkbox" name="confirm" value="1"> Confirmo que os participantes e as restrições estão corretos.</label>
      <button class="btn">Realizar sorteio</button>
    </form>
    <p class="muted">Requisitos: 3+ participantes e todos com PIN criado (cada um abre o seu link uma vez).</p>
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

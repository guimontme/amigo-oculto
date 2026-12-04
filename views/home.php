<h1><?= e($event['name']) ?> <?= (int) $event['year'] ?></h1>
<div class="card">
  <p>Faixa de preço do presente: <strong><?= money($event['price_min']) ?> a <?= money($event['price_max']) ?></strong></p>
  <?php if ($event['reveal_date']): ?>
    <p>Dia da revelação: <strong><?= e(date('d/m/Y', strtotime($event['reveal_date']))) ?></strong></p>
  <?php endif; ?>
  <p>Participante? Use o <strong>link pessoal</strong> que o administrador enviou para você.</p>
  <p><a class="btn" href="/admin/login">Sou administrador</a></p>
</div>

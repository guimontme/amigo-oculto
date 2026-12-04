<h1>Restrições</h1>
<p class="muted">Pares que <strong>não</strong> podem se tirar (ex.: casais). Valem nos dois sentidos.</p>
<?php if (!$event['drawn_at']): ?>
<form method="post" class="card stack">
  <?= csrf_field() ?>
  <div class="row">
    <label>Pessoa A
      <select name="a" required><option value="">Escolha…</option>
        <?php foreach ($people as $p): ?><option value="<?= (int) $p['id'] ?>"><?= e($p['name']) ?></option><?php endforeach; ?>
      </select></label>
    <label>Pessoa B
      <select name="b" required><option value="">Escolha…</option>
        <?php foreach ($people as $p): ?><option value="<?= (int) $p['id'] ?>"><?= e($p['name']) ?></option><?php endforeach; ?>
      </select></label>
  </div>
  <button class="btn">Adicionar restrição</button>
</form>
<?php else: ?>
<p class="flash info">Sorteio realizado. Para alterar restrições, desfaça o sorteio no painel.</p>
<?php endif; ?>
<?php foreach ($pairs as $x): ?>
  <div class="card between">
    <span><?= e($x['a_name']) ?> ↔ <?= e($x['b_name']) ?></span>
    <?php if (!$event['drawn_at']): ?>
    <form method="post" action="/admin/restricoes/<?= (int) $x['a_id'] ?>/<?= (int) $x['b_id'] ?>/remover">
      <?= csrf_field() ?><button class="btn small danger">Remover</button>
    </form>
    <?php endif; ?>
  </div>
<?php endforeach; ?>
<?php if (!$pairs): ?><p class="muted">Nenhuma restrição.</p><?php endif; ?>

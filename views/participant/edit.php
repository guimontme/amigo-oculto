<h1>Editar item</h1>
<form method="post" class="card stack">
  <?= csrf_field() ?>
  <label>Presente <input name="title" required maxlength="160" value="<?= e($item['title']) ?>"></label>
  <label>Observações <textarea name="notes" maxlength="500" rows="2"><?= e($item['notes']) ?></textarea></label>
  <label>Links (um por linha) <textarea name="links" rows="3"><?= e(implode("\n", $item['links'])) ?></textarea></label>
  <div class="row">
    <label>Prioridade
      <select name="priority">
        <?php foreach (['alta' => 'Alta', 'media' => 'Média', 'baixa' => 'Baixa'] as $k => $v): ?>
          <option value="<?= $k ?>" <?= $item['priority'] === $k ? 'selected' : '' ?>><?= $v ?></option>
        <?php endforeach; ?>
      </select></label>
    <label class="check"><input type="checkbox" name="surprise" value="1" <?= $item['surprise'] ? 'checked' : '' ?>> Pode ser surpresa</label>
  </div>
  <button class="btn">Salvar</button> <a href="/meu/lista">Cancelar</a>
</form>

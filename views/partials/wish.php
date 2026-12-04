<?php /** @var array $it */ ?>
<div class="wish">
  <div class="between">
    <strong><?= e($it['title']) ?></strong>
    <span>
      <span class="tag prio-<?= e($it['priority']) ?>"><?= e(['alta' => 'prioridade alta', 'media' => 'prioridade média', 'baixa' => 'prioridade baixa'][$it['priority']]) ?></span>
      <?php if ($it['surprise']): ?><span class="tag">🎲 surpresa</span><?php endif; ?>
    </span>
  </div>
  <?php if ($it['notes']): ?><p><?= nl2br(e($it['notes'])) ?></p><?php endif; ?>
  <?php foreach ($it['links'] as $u): ?>
    <div><a href="<?= e($u) ?>" target="_blank" rel="noopener noreferrer nofollow"><?= e(mb_strimwidth($u, 0, 70, '…')) ?></a></div>
  <?php endforeach; ?>

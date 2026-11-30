<?php
/**
 * PARTE REUTILIZÁVEL (incluída por outras telas)
 *
 * Faixa de indicadores. Recebe $stats = [[ícone, rótulo, valor, cor?], ...].
 */
?>
<section class="stat-grid<?= count($stats) === 3 ? ' cols-3' : '' ?>" aria-label="Indicadores atuais (calculados do banco de dados)">
<?php foreach ($stats as $st): [$icon, $label, $value] = $st; $color = $st[3] ?? ''; ?>
  <article class="stat-card"><span class="<?= $color ?>" aria-hidden="true"><?= icon($icon) ?></span><div><small><?= e($label) ?></small><strong><?= e($value) ?></strong></div></article>
<?php endforeach; ?>
</section>

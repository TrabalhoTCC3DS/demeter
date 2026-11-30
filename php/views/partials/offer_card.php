<?php
/**
 * PARTE REUTILIZÁVEL (incluída por outras telas)
 *
 * Cartão de uma oferta $o no catálogo. Mostra só a região, nunca o endereço (RN07).
 */
?>
<article class="food-card">
  <div class="food-card-top"><span aria-hidden="true"><?= food_icon($o['category']) ?></span><small><?= e($o['category']) ?></small><?= isset($o['status']) ? badge($o['status'], OFFER_STATUS) : '' ?></div>
  <div class="food-card-body">
    <span class="code"><?= e($o['code']) ?></span><?= deadline_alert($o + ['status' => 'DISPONIVEL']) ?>
    <h3><a href="index.php?view=offer&amp;id=<?= $o['id'] ?>"><?= e($o['title']) ?></a></h3>
    <p><?= e($o['description']) ?></p>
    <div class="donor-row"><strong><?= e($o['donor_name'] ?? '') ?></strong><span><?= icon('map-pin') ?> <?= e($o['region'] ?? '') ?><?= isset($o['distance']) && $o['distance'] !== null ? ' · ~' . number_format($o['distance'], 1, ',', '.') . ' km' : '' ?></span></div>
    <dl>
      <div><dt>Quantidade</dt><dd><?= fmt_qty($o['quantity']) ?> <?= e($o['unit']) ?></dd></div>
      <div><dt>Conservação</dt><dd><?= e(CONSERVATION[$o['conservation']]) ?></dd></div>
      <div><dt>Validade</dt><dd><?= fmt_dt($o['expires_at']) ?></dd></div>
      <div><dt>Retirada até</dt><dd><?= fmt_dt($o['pickup_end']) ?></dd></div>
    </dl>
    <div class="card-cta"><?php if (!empty($o['my_request'])): ?><span class="status status-pendente">Você já solicitou</span><?php endif; ?>
      <a class="button" href="index.php?view=offer&amp;id=<?= $o['id'] ?>">Ver detalhes e solicitar</a></div>
  </div>
</article>

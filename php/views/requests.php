<?php
/**
 * TELA: Solicitações
 * Endereço: index.php?view=requests
 * Quem acessa: doador (recebidas) e ONG (feitas)
 *
 * Lista as solicitações com filtro por situação; o doador pode aprovar ou recusar daqui. RF06, RF11.
 */
$status = $_GET['status'] ?? '';
if ($me['role'] === 'DOADOR') {
    $sql = 'SELECT r.*, o.code AS offer_code, o.title, o.category, o.quantity, o.unit, o.id AS offer_id, o.status AS offer_status, u.name AS party, rg.name AS ngo_region,
        (SELECT code FROM receipts c WHERE c.request_id = r.id) AS receipt_code
        FROM requests r JOIN offers o ON o.id = r.offer_id JOIN users u ON u.id = r.ngo_id LEFT JOIN regions rg ON rg.id = u.region_id WHERE o.donor_id = ?';
} else {
    $sql = 'SELECT r.*, o.code AS offer_code, o.title, o.category, o.quantity, o.unit, o.id AS offer_id, o.status AS offer_status, u.name AS party, NULL AS ngo_region,
        (SELECT code FROM receipts c WHERE c.request_id = r.id) AS receipt_code
        FROM requests r JOIN offers o ON o.id = r.offer_id JOIN users u ON u.id = o.donor_id WHERE r.ngo_id = ?';
}
$p = [$me['id']];
if (isset(REQUEST_STATUS[$status])) { $sql .= ' AND r.status = ?'; $p[] = $status; }
$rows = fetch_all($sql . ' ORDER BY r.id DESC', $p);
?>
<header class="page-header"><div><span class="eyebrow"><?= $me['role'] === 'DOADOR' ? 'Doador' : 'ONG receptora' ?></span>
  <h1><?= $me['role'] === 'DOADOR' ? 'Solicitações recebidas' : 'Minhas solicitações' ?></h1>
  <p>Cada solicitação liga a oferta (DOA), o pedido (SOL) e, ao final, o comprovante (CMP).</p></div></header>
<nav class="tabs" aria-label="Filtrar por situação"><a href="index.php?view=requests" <?= $status === '' ? 'aria-current="page"' : '' ?>>Todas</a>
<?php foreach (REQUEST_STATUS as $k => $l): ?><a href="index.php?view=requests&amp;status=<?= $k ?>" <?= $status === $k ? 'aria-current="page"' : '' ?>><?= $l ?></a><?php endforeach; ?></nav>
<?php if (!$rows): ?><div class="empty-state"><span aria-hidden="true"><?= icon('inbox') ?></span><h3>Nenhuma solicitação<?= $status ? ' nesta situação' : '' ?></h3><p><?= $me['role'] === 'ONG' ? 'Encontre ofertas no catálogo e solicite a retirada.' : 'As solicitações das ONGs aparecerão aqui.' ?></p><?php if ($me['role'] === 'ONG'): ?><a class="button" href="index.php?view=offers"><?= icon('search') ?> Abrir catálogo</a><?php endif; ?></div><?php endif; ?>
<section class="transaction-list">
<?php foreach ($rows as $r): ?>
  <article class="transaction-card">
    <header><div><span class="code"><?= e($r['code']) ?></span><h2><a href="index.php?view=offer&amp;id=<?= $r['offer_id'] ?>"><?= food_icon($r['category']) ?> <?= e($r['title']) ?></a></h2>
      <p><?= fmt_qty($r['quantity']) ?> <?= e($r['unit']) ?> · <?= $me['role'] === 'DOADOR' ? 'ONG' : 'Doador' ?>: <strong><?= e($r['party']) ?></strong><?= $r['ngo_region'] ? ' (' . e($r['ngo_region']) . ')' : '' ?></p></div>
      <?= badge($r['status'], REQUEST_STATUS) ?></header>
    <div class="id-grid">
      <div><small>Oferta</small><strong><?= e($r['offer_code']) ?></strong></div>
      <div><small>Situação da oferta</small><strong><?= e(OFFER_STATUS[$r['offer_status']]) ?></strong></div>
      <div><small>Decisão</small><strong><?= $r['decided_at'] ? fmt_dt($r['decided_at']) : '—' ?></strong></div>
      <div><small>Comprovante</small><strong><?= $r['receipt_code'] ? e($r['receipt_code']) : '—' ?></strong></div>
    </div>
    <?php if ($r['message']): ?><p class="quote">“<?= e($r['message']) ?>”</p><?php endif; ?>
    <?php if ($r['decision_reason']): ?><p class="small muted"><?= e($r['decision_reason']) ?></p><?php endif; ?>
    <footer style="margin-top:12px"><span class="transaction-date">Solicitada em <?= fmt_dt($r['created_at']) ?></span>
      <div class="row-actions">
        <?php if ($me['role'] === 'DOADOR' && $r['status'] === 'PENDENTE' && $r['offer_status'] === 'DISPONIVEL') require __DIR__ . '/partials/request_actions.php'; ?>
        <?php if ($me['role'] === 'ONG' && $r['status'] === 'PENDENTE'): ?>
          <form method="post"><?= form_action('cancel_request') ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="danger">Cancelar</button></form>
        <?php endif; ?>
        <a href="index.php?view=offer&amp;id=<?= $r['offer_id'] ?>">Abrir oferta</a>
        <?php if ($r['receipt_code']): ?><a href="index.php?view=receipt&amp;code=<?= e($r['receipt_code']) ?>">Comprovante</a><?php endif; ?>
      </div></footer>
  </article>
<?php endforeach; ?>
</section>

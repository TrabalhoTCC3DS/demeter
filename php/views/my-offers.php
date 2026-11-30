<?php
/**
 * TELA: Minhas ofertas
 * Endereço: index.php?view=my-offers
 * Quem acessa: doador
 *
 * Lista as ofertas do próprio doador, com filtro por situação. RF11.
 */
$status = $_GET['status'] ?? '';
$p = [$me['id']];
$sql = "SELECT o.*, r.name AS region, (SELECT COUNT(*) FROM requests q WHERE q.offer_id = o.id AND q.status = 'PENDENTE') AS pending
    FROM offers o JOIN regions r ON r.id = o.region_id WHERE o.donor_id = ?";
if (isset(OFFER_STATUS[$status])) { $sql .= ' AND o.status = ?'; $p[] = $status; }
$rows = fetch_all($sql . ' ORDER BY o.id DESC', $p);
?>
<header class="page-header"><div><span class="eyebrow">Doador</span><h1>Minhas ofertas</h1><p>Acompanhe a situação de cada oferta, as solicitações pendentes e o prazo de retirada.</p></div>
  <a class="button" href="index.php?view=offer-form">+ Nova oferta</a></header>
<nav class="tabs" aria-label="Filtrar por situação"><a href="index.php?view=my-offers" <?= $status === '' ? 'aria-current="page"' : '' ?>>Todas</a>
<?php foreach (OFFER_STATUS as $k => $l): ?><a href="index.php?view=my-offers&amp;status=<?= $k ?>" <?= $status === $k ? 'aria-current="page"' : '' ?>><?= $l ?></a><?php endforeach; ?></nav>
<?php if (!$rows): ?><div class="empty-state"><span aria-hidden="true"><?= icon('package') ?></span><h3>Nenhuma oferta<?= $status ? ' nesta situação' : '' ?></h3><p>Publique um excedente próprio para consumo para que as ONGs possam solicitar.</p><a class="button" href="index.php?view=offer-form">+ Publicar oferta</a></div>
<?php else: ?>
<section class="table-card"><div class="table-scroll"><table><thead><tr><th>Oferta</th><th>Quantidade</th><th>Validade</th><th>Retirada até</th><th>Solicitações</th><th>Situação</th><th>Ações</th></tr></thead><tbody>
<?php foreach ($rows as $o): ?><tr>
  <td><strong><?= food_icon($o['category']) ?> <?= e($o['title']) ?></strong><small><?= e($o['code']) ?> · <?= e($o['category']) ?> · <?= e($o['region']) ?></small></td>
  <td><?= fmt_qty($o['quantity']) ?> <?= e($o['unit']) ?></td><td><?= fmt_dt($o['expires_at']) ?></td><td><?= fmt_dt($o['pickup_end']) ?></td>
  <td><?= $o['pending'] ? '<span class="status status-pendente">' . $o['pending'] . ' aguardando</span>' : '—' ?></td>
  <td><?= badge($o['status'], OFFER_STATUS) ?></td>
  <td><div class="row-actions"><a class="primary-mini" href="index.php?view=offer&amp;id=<?= $o['id'] ?>">Abrir</a><?php if ($o['status'] === 'DISPONIVEL'): ?><a href="index.php?view=offer-form&amp;id=<?= $o['id'] ?>">Editar</a><?php endif; ?></div></td></tr><?php endforeach; ?>
</tbody></table></div></section>
<?php endif; ?>

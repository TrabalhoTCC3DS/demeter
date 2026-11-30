<?php
/**
 * TELA: Histórico
 * Endereço: index.php?view=history
 * Quem acessa: doador, ONG e administrador
 *
 * Doações encerradas (concluídas, expiradas, canceladas) com o comprovante quando houver. RF11.
 */
// RF11: histórico de doações (ofertas), solicitações e recebimentos.
$filter = ''; $p = [];
if ($me['role'] === 'DOADOR') { $filter = 'WHERE o.donor_id = ?'; $p[] = $me['id']; }
if ($me['role'] === 'ONG') { $filter = 'WHERE o.id IN (SELECT offer_id FROM requests WHERE ngo_id = ?)'; $p[] = $me['id']; }
$closed = fetch_all("SELECT o.*, d.name AS donor_name, c.code AS receipt_code, c.quantity_received, n.name AS ngo_name,
        (SELECT status FROM requests q WHERE q.offer_id = o.id AND q.ngo_id = ? ORDER BY q.id DESC LIMIT 1) AS my_status
    FROM offers o JOIN users d ON d.id = o.donor_id LEFT JOIN receipts c ON c.offer_id = o.id LEFT JOIN users n ON n.id = c.ngo_id
    $filter ORDER BY o.updated_at DESC LIMIT 500", array_merge([$me['id']], $p));
$tot = ['all' => count($closed), 'CONCLUIDA' => 0, 'EXPIRADA' => 0, 'CANCELADA' => 0];
foreach ($closed as $o) if (isset($tot[$o['status']])) $tot[$o['status']]++;
$stats = [['history', 'Registros no histórico', $tot['all']], ['circle-check', 'Concluídas', $tot['CONCLUIDA']], ['timer', 'Expiradas', $tot['EXPIRADA'], 'yellow'], ['circle-x', 'Canceladas', $tot['CANCELADA'], 'orange']];
?>
<header class="page-header"><div><span class="eyebrow">Rastreabilidade</span><h1>Histórico</h1>
  <p>Todas as doações em que você participou, com situação final e comprovante. A linha do tempo de cada oferta vem do registro de auditoria, que não pode ser alterado.</p></div></header>
<?php require __DIR__ . '/partials/stats.php'; ?>
<?php if (!$closed): ?><div class="empty-state"><span aria-hidden="true"><?= icon('history') ?></span><h3>Ainda não há registros</h3><p>As ofertas e solicitações aparecerão aqui com seus códigos.</p></div><?php else: ?>
<section class="table-card"><div class="table-scroll"><table><thead><tr><th>Oferta</th><th><?= $me['role'] === 'ONG' ? 'Doador' : 'ONG receptora' ?></th><th>Ofertado</th><th>Recebido</th><th>Situação</th><?php if ($me['role'] === 'ONG'): ?><th>Minha solicitação</th><?php endif; ?><th>Atualizada</th><th>Comprovante</th></tr></thead><tbody>
<?php foreach ($closed as $o): ?><tr>
  <td><a href="index.php?view=offer&amp;id=<?= $o['id'] ?>"><strong><?= e($o['title']) ?></strong></a><small><?= e($o['code']) ?></small></td>
  <td><?= e($me['role'] === 'ONG' ? $o['donor_name'] : ($o['ngo_name'] ?? '—')) ?></td>
  <td><?= fmt_qty($o['quantity']) ?> <?= e($o['unit']) ?></td>
  <td><?= $o['quantity_received'] !== null && ($me['role'] !== 'ONG' || $o['my_status'] === 'CONCLUIDA') ? fmt_qty($o['quantity_received']) . ' ' . e($o['unit']) : '—' ?></td>
  <td><?= badge($o['status'], OFFER_STATUS) ?></td>
  <?php if ($me['role'] === 'ONG'): ?><td><?= $o['my_status'] ? badge($o['my_status'], REQUEST_STATUS) : '—' ?></td><?php endif; ?>
  <td><?= fmt_dt($o['updated_at']) ?></td>
  <td><?php if ($o['receipt_code'] && ($me['role'] !== 'ONG' || $o['my_status'] === 'CONCLUIDA')): ?><a href="index.php?view=receipt&amp;code=<?= e($o['receipt_code']) ?>"><?= e($o['receipt_code']) ?></a><?php else: ?>—<?php endif; ?></td>
</tr><?php endforeach; ?>
</tbody></table></div></section>
<?php endif; ?>

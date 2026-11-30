<?php
/**
 * TELA: Incidentes
 * Endereço: index.php?view=incidents
 * Quem acessa: doador e ONG (os próprios) e administrador (todos)
 *
 * Lista de incidentes com filtro por situação. RF16, RN05.
 */
$status = $_GET['status'] ?? '';
$sql = 'SELECT i.*, u.name AS reporter, o.code AS offer_code FROM incidents i JOIN users u ON u.id = i.reporter_id LEFT JOIN offers o ON o.id = i.offer_id';
$w = []; $p = [];
if ($me['role'] !== 'ADMIN') { $w[] = '(i.reporter_id = ? OR o.donor_id = ? OR i.offer_id IN (SELECT offer_id FROM requests WHERE ngo_id = ? AND status IN (\'APROVADA\',\'CONCLUIDA\',\'ENCERRADA\')))'; array_push($p, $me['id'], $me['id'], $me['id']); }
if (isset(INCIDENT_STATUS[$status])) { $w[] = 'i.status = ?'; $p[] = $status; }
$rows = fetch_all($sql . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' ORDER BY i.id DESC', $p);
?>
<header class="page-header"><div><span class="eyebrow">Ocorrências</span><h1>Incidentes</h1>
  <p>Divergências sanitárias, logísticas, cadastrais ou pedidos sobre dados pessoais. <?= $me['role'] === 'ADMIN' ? 'Analise e registre a resolução.' : 'Acompanhe a análise do administrador.' ?></p></div>
  <button type="button" class="button" data-modal="dlg-new-incident">+ Registrar incidente</button></header>
<nav class="tabs"><a href="index.php?view=incidents" <?= $status === '' ? 'aria-current="page"' : '' ?>>Todos</a>
<?php foreach (INCIDENT_STATUS as $k => $l): ?><a href="index.php?view=incidents&amp;status=<?= $k ?>" <?= $status === $k ? 'aria-current="page"' : '' ?>><?= $l ?></a><?php endforeach; ?></nav>
<?php if (!$rows): ?><div class="empty-state"><span aria-hidden="true"><?= icon('triangle-alert') ?></span><h3>Nenhum incidente</h3><p>Problemas em uma doação específica são registrados pela página da oferta.</p></div><?php else: ?>
<section class="table-card"><div class="table-scroll"><table><thead><tr><th>Código</th><th>Tipo</th><th>Oferta</th><th>Aberto por</th><th>Data</th><th>Situação</th></tr></thead><tbody>
<?php foreach ($rows as $i): ?><tr><td><a href="index.php?view=incident&amp;id=<?= $i['id'] ?>"><strong><?= e($i['code']) ?></strong></a></td><td><?= e(INCIDENT_TYPES[$i['type']]) ?></td>
  <td><?= $i['offer_code'] ? e($i['offer_code']) : '—' ?></td><td><?= e($i['reporter']) ?></td><td><?= fmt_dt($i['created_at']) ?></td><td><?= badge($i['status'], INCIDENT_STATUS) ?></td></tr><?php endforeach; ?>
</tbody></table></div></section>
<?php endif; ?>
<dialog class="modal" id="dlg-new-incident" aria-labelledby="dlg-new-incident-t">
  <header><h2 id="dlg-new-incident-t">Registrar incidente geral</h2><button type="button" data-close aria-label="Fechar">×</button></header>
  <form method="post" class="modal-form"><?= form_action('open_incident') ?>
    <p class="muted">Para problemas em uma doação específica, use o botão na página da oferta.</p>
    <div class="field"><label for="type">Tipo</label><select id="type" name="type"><?php foreach (INCIDENT_TYPES as $k => $l): ?><option value="<?= $k ?>" <?= old('type') === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="description">Descrição</label><textarea id="description" name="description" required minlength="10"><?= e(old('description')) ?></textarea></div>
    <div class="modal-actions"><button type="button" class="button button-secondary" data-close>Cancelar</button><button class="button">Registrar</button></div>
  </form>
</dialog>

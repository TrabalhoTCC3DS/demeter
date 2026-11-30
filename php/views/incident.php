<?php
/**
 * TELA: Detalhe do incidente
 * Endereço: index.php?view=incident&id=N
 * Quem acessa: quem abriu, participantes da oferta e administrador
 *
 * Mostra o incidente; o administrador analisa e decide se a doação é retomada ou cancelada. RF16,
 * RN05.
 */
$i = fetch_one('SELECT i.*, u.name AS reporter, o.code AS offer_code, o.status AS offer_status, o.donor_id, rb.name AS resolver
    FROM incidents i JOIN users u ON u.id = i.reporter_id LEFT JOIN offers o ON o.id = i.offer_id LEFT JOIN users rb ON rb.id = i.resolved_by WHERE i.id = ?', [(int)($_GET['id'] ?? 0)]);
$allowed = $i && ($me['role'] === 'ADMIN' || (int)$i['reporter_id'] === (int)$me['id'] || (int)$i['donor_id'] === (int)$me['id']
    || ($i['offer_id'] && ($ar = approved_request_for((int)$i['offer_id'])) && (int)$ar['ngo_id'] === (int)$me['id']));
if (!$allowed) { http_response_code(403); echo '<div class="empty-state"><span aria-hidden="true">⊘</span><h3>Incidente indisponível</h3><a class="button" href="index.php?view=incidents">Voltar</a></div>'; return; }
?>
<a class="back-link" href="index.php?view=incidents">← Incidentes</a>
<header class="page-header"><div><span class="eyebrow"><?= e(INCIDENT_TYPES[$i['type']]) ?></span><h1>Incidente <?= e($i['code']) ?></h1>
  <p>Aberto por <?= e($i['reporter']) ?> em <?= fmt_dt($i['created_at']) ?></p></div><?= badge($i['status'], INCIDENT_STATUS, 'big') ?></header>
<div class="detail-grid">
<div>
  <section class="card"><h2>Descrição</h2><p><?= nl2br(e($i['description'])) ?></p>
    <?php if ($i['offer_id']): ?><p style="margin-bottom:0">Oferta: <a class="link" href="index.php?view=offer&amp;id=<?= $i['offer_id'] ?>"><?= e($i['offer_code']) ?></a> — situação atual: <?= badge($i['offer_status'], OFFER_STATUS) ?></p><?php endif; ?></section>
  <?php if ($i['resolution']): ?><section class="card"><h2>Parecer do administrador</h2><p><?= nl2br(e($i['resolution'])) ?></p>
    <?php if ($i['resolved_at']): ?><p class="small muted" style="margin-bottom:0">Resolvido por <?= e($i['resolver']) ?> em <?= fmt_dt($i['resolved_at']) ?> · resultado: <?= e(['RETOMAR' => 'fluxo retomado', 'CANCELAR_OFERTA' => 'doação cancelada', 'SEM_ALTERACAO' => 'sem alteração na oferta'][$i['outcome']] ?? '—') ?></p><?php endif; ?></section><?php endif; ?>
</div>
<?php if ($me['role'] === 'ADMIN' && $i['status'] !== 'RESOLVIDO'): ?>
<aside><section class="card"><h2>Tratar incidente</h2>
  <form method="post"><?= form_action('update_incident') ?><input type="hidden" name="id" value="<?= $i['id'] ?>">
    <div class="field"><label for="status">Nova situação</label><select id="status" name="status"><option value="EM_ANALISE">Em análise</option><option value="RESOLVIDO">Resolvido</option></select></div>
    <?php if ($i['offer_status'] === 'INCIDENTE'): ?>
    <div class="field"><label for="outcome">Resultado para a oferta (ao resolver)</label><select id="outcome" name="outcome">
      <option value="RETOMAR">Retomar o fluxo da doação</option><option value="CANCELAR_OFERTA">Cancelar a doação</option></select></div>
    <?php else: ?><input type="hidden" name="outcome" value="SEM_ALTERACAO"><?php endif; ?>
    <div class="field"><label for="resolution">Parecer / resolução</label><textarea id="resolution" name="resolution"><?= e(old('resolution', $i['resolution'] ?? '')) ?></textarea></div>
    <button class="button full">Salvar</button></form></section></aside>
<?php endif; ?>
</div>

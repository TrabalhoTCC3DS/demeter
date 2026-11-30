<?php
/**
 * TELA: Detalhe da oferta
 * Endereço: index.php?view=offer&id=N
 * Quem acessa: doador dono, ONGs que podem ver a oferta e administrador
 *
 * Dados do alimento, alertas de boas práticas, ações conforme o perfil e a situação (solicitar,
 * aprovar, recusar, retirar, confirmar, cancelar, incidente) e linha do tempo. Endereço e telefone só
 * para a ONG aprovada, até a conclusão. RF05–RF09, RN07.
 */
$o = fetch_one('SELECT o.*, r.name AS region, d.name AS donor_name, d.responsible AS donor_responsible, d.phone AS donor_phone, d.email AS donor_email
    FROM offers o JOIN regions r ON r.id = o.region_id JOIN users d ON d.id = o.donor_id WHERE o.id = ?', [(int)($_GET['id'] ?? 0)]);
if (!$o || !can_view_offer($me, $o)) {
    if ($o) audit((int)$me['id'], 'ACESSO_NEGADO', 'offer', (int)$o['id'], (int)$o['id'], 'Oferta não disponível para este perfil', 'NEGADO');
    http_response_code($o ? 403 : 404);
    echo '<div class="empty-state"><span aria-hidden="true">⊘</span><h3>Oferta indisponível</h3><p>Esta oferta não existe ou não está disponível para o seu perfil.</p><a class="button" href="index.php">Voltar ao painel</a></div>';
    return;
}
$id = (int)$o['id'];
$approved = approved_request_for($id);
$approvedNgo = $approved ? fetch_one('SELECT u.*, r.name AS region FROM users u LEFT JOIN regions r ON r.id = u.region_id WHERE u.id = ?', [$approved['ngo_id']]) : null;
$isOwner = $me['role'] === 'DOADOR' && (int)$o['donor_id'] === (int)$me['id'];
$isApprovedNgo = $me['role'] === 'ONG' && $approved && (int)$approved['ngo_id'] === (int)$me['id'];
$isAdmin = $me['role'] === 'ADMIN';
$activeStates = ['RESERVADA', 'EM_RETIRADA', 'INCIDENTE'];
// RN07: endereço e contato só para perfis autorizados e no momento necessário.
$showPickupData = $isOwner || $isAdmin || ($isApprovedNgo && in_array($o['status'], $activeStates, true));
$showNgoContact = ($isOwner && in_array($o['status'], $activeStates, true)) || $isAdmin;
if ($isAdmin) audit((int)$me['id'], 'ADMIN_VISUALIZOU_DADOS_RESTRITOS', 'offer', $id, null, 'Endereço/contato da oferta ' . $o['code']);
$myPending = $me['role'] === 'ONG' ? fetch_one("SELECT * FROM requests WHERE offer_id = ? AND ngo_id = ? AND status = 'PENDENTE'", [$id, $me['id']]) : null;
$requests = ($isOwner || $isAdmin)
    ? fetch_all('SELECT q.*, u.name AS ngo_name, rg.name AS ngo_region FROM requests q JOIN users u ON u.id = q.ngo_id LEFT JOIN regions rg ON rg.id = u.region_id WHERE q.offer_id = ? ORDER BY q.id', [$id])
    : fetch_all('SELECT q.*, u.name AS ngo_name, NULL AS ngo_region FROM requests q JOIN users u ON u.id = q.ngo_id WHERE q.offer_id = ? AND q.ngo_id = ? ORDER BY q.id', [$id, $me['id']]);
$receipt = fetch_one('SELECT * FROM receipts WHERE offer_id = ?', [$id]);
$canSeeHistory = $isOwner || $isAdmin || $isApprovedNgo;
$incidents = $canSeeHistory ? fetch_all('SELECT * FROM incidents WHERE offer_id = ? ORDER BY id', [$id]) : [];
$home = ($me['role'] === 'ONG' && $me['region_id']) ? fetch_one('SELECT * FROM regions WHERE id = ?', [$me['region_id']]) : null;
$offRegion = fetch_one('SELECT * FROM regions WHERE id = ?', [$o['region_id']]);
$dist = $home ? distance_km((float)$home['lat'], (float)$home['lng'], (float)$offRegion['lat'], (float)$offRegion['lng']) : null;
$back = $me['role'] === 'DOADOR' ? 'index.php?view=my-offers' : 'index.php?view=offers';
?>
<a class="back-link" href="<?= $back ?>">← Voltar</a>
<section class="offer-hero">
  <div class="offer-emoji" aria-hidden="true"><?= food_icon($o['category']) ?></div>
  <div><span class="code"><?= e($o['code']) ?> · <?= e($o['category']) ?></span><h1><?= e($o['title']) ?></h1>
    <p>Doador: <strong><?= e($o['donor_name']) ?></strong> · publicada em <?= fmt_dt($o['created_at']) ?> · <?= icon('map-pin') ?> <?= e($o['region']) ?><?= $dist !== null ? ' (~' . number_format($dist, 1, ',', '.') . ' km de você)' : '' ?></p><?= deadline_alert($o) ?></div>
  <div class="status-big"><?= badge($o['status'], OFFER_STATUS, 'big') ?></div>
</section>

<div class="detail-grid">
<div>
  <section class="card">
    <h2>Dados do alimento</h2>
    <p class="muted"><?= nl2br(e($o['description'])) ?></p>
    <dl class="facts">
      <div><dt>Quantidade</dt><dd><?= fmt_qty($o['quantity']) ?> <?= e($o['unit']) ?></dd></div>
      <div><dt>Conservação</dt><dd><?= e(CONSERVATION[$o['conservation']]) ?></dd></div>
      <div><dt>Validade</dt><dd><?= fmt_dt($o['expires_at']) ?></dd></div>
      <div><dt>Retirada a partir de</dt><dd><?= fmt_dt($o['pickup_start']) ?></dd></div>
      <div><dt>Retirada até</dt><dd><?= fmt_dt($o['pickup_end']) ?></dd></div>
      <div><dt>Alergênicos</dt><dd><?= e($o['allergens'] ?: 'Não informados') ?></dd></div>
      <div><dt>Produção/fabricação</dt><dd><?= fmt_dt($o['prepared_at']) ?></dd></div>
      <div><dt>Bairro / cidade</dt><dd><?= e($o['region']) ?></dd></div>
      <?php if ($o['cancel_reason']): ?><div><dt>Motivo do cancelamento</dt><dd><?= e($o['cancel_reason']) ?></dd></div><?php endif; ?>
    </dl>
    <?php if ($o['storage_instructions']): ?><div class="safety-box" style="margin-top:12px"><span><?= icon('snowflake') ?></span><div><strong>Instruções de armazenamento e manipulação (informadas pelo doador)</strong><p><?= nl2br(e($o['storage_instructions'])) ?></p></div></div><?php endif; ?>
    <div class="safety-box" style="margin-top:12px"><span><?= icon('triangle-alert') ?></span><div><strong>Boas práticas para quem doa e para quem recebe</strong><p>Respeite a validade e a condição de conservação (<?= e(mb_strtolower(CONSERVATION[$o['conservation']])) ?>), mantenha o alimento armazenado e transportado na temperatura adequada e minimize o tempo fora de refrigeração. Os dados acima são declarados pelo doador: a plataforma não certifica a segurança sanitária do alimento.</p></div></div>
  </section>

  <section class="card <?= $showPickupData ? 'restricted' : '' ?>">
    <h2><?= icon('lock') ?> Retirada e contato</h2>
    <?php if ($showPickupData): ?>
      <dl class="facts">
        <div><dt>Endereço de retirada</dt><dd><?= e($o['pickup_address']) ?></dd></div>
        <?php if (!$isOwner): ?>
        <div><dt>Responsável no doador</dt><dd><?= e($o['donor_responsible']) ?></dd></div>
        <div><dt>Telefone do doador</dt><dd><?= e($o['donor_phone']) ?></dd></div>
        <?php endif; ?>
        <?php if ($approvedNgo && $showNgoContact): ?>
        <div><dt>ONG aprovada</dt><dd><?= e($approvedNgo['name']) ?> (<?= e($approvedNgo['region'] ?? '—') ?>)</dd></div>
        <div><dt>Responsável na ONG</dt><dd><?= e($approvedNgo['responsible']) ?></dd></div>
        <div><dt>Telefone da ONG</dt><dd><?= e($approvedNgo['phone']) ?></dd></div>
        <?php endif; ?>
      </dl>
      <p class="small muted" style="margin-bottom:0">Dados restritos: visíveis somente ao doador, à ONG aprovada (enquanto a doação está em andamento) e ao administrador.</p>
    <?php else: ?>
      <div class="address-lock"><span><?= icon('lock') ?></span><div><strong>Endereço e contato protegidos</strong><p>O endereço completo e o telefone do doador aparecem somente para a ONG cuja solicitação for aprovada, até a conclusão da retirada.</p></div></div>
    <?php endif; ?>
  </section>

  <?php if ($receipt && ($isOwner || $isAdmin || $isApprovedNgo)): ?>
  <section class="card success-card"><h2><?= icon('circle-check') ?> Doação concluída</h2>
    <p>Recebido: <strong><?= fmt_qty($receipt['quantity_received']) ?> <?= e($receipt['unit']) ?></strong> em <?= fmt_dt($receipt['received_at']) ?>.</p>
    <a class="button" href="index.php?view=receipt&amp;code=<?= e($receipt['code']) ?>">Ver comprovante <?= e($receipt['code']) ?></a></section>
  <?php endif; ?>

  <section class="card"><h2><?= ($isOwner || $isAdmin) ? 'Solicitações recebidas' : 'Minha solicitação' ?></h2>
    <?php if (!$requests): ?><p class="muted" style="margin:0">Nenhuma solicitação<?= $me['role'] === 'ONG' ? ' sua' : '' ?> para esta oferta.</p><?php endif; ?>
    <div class="list">
    <?php foreach ($requests as $r): ?>
      <div class="list-item"><div><strong><?= e($r['ngo_name']) ?></strong><?= $r['ngo_region'] ? ' <span class="muted">· ' . e($r['ngo_region']) . '</span>' : '' ?>
        <div class="meta"><?= e($r['code']) ?> · <?= fmt_dt($r['created_at']) ?><?= $r['decision_reason'] ? ' · ' . e($r['decision_reason']) : '' ?></div>
        <?php if ($r['message']): ?><p class="quote">“<?= e($r['message']) ?>”</p><?php endif; ?></div>
        <div style="display:flex;flex-direction:column;align-items:flex-end;gap:8px"><?= badge($r['status'], REQUEST_STATUS) ?>
        <?php if ($isOwner && $r['status'] === 'PENDENTE' && $o['status'] === 'DISPONIVEL') require __DIR__ . '/partials/request_actions.php'; ?></div>
      </div>
    <?php endforeach; ?>
    </div>
  </section>
</div>

<aside>
  <section class="card actions-card"><h2>Ações</h2>
  <?php $any = false; ?>
  <?php if ($me['role'] === 'ONG' && $o['status'] === 'DISPONIVEL' && !$myPending): $any = true; ?>
    <p class="muted">Solicite a retirada. O doador decide e, se aprovar, a oferta fica reservada só para a sua organização.</p>
    <button type="button" class="button" data-modal="dlg-request">Solicitar retirada</button>
    <dialog class="modal" id="dlg-request" aria-labelledby="dlg-request-t">
      <header><h2 id="dlg-request-t">Confirmar solicitação</h2><button type="button" data-close aria-label="Fechar">×</button></header>
      <form method="post" class="modal-form"><?= form_action('request_offer') ?><input type="hidden" name="id" value="<?= $id ?>">
        <div class="reservation-summary"><span><?= food_icon($o['category']) ?></span><div><small><?= e($o['code']) ?></small><h3><?= e($o['title']) ?></h3><p><?= fmt_qty($o['quantity']) ?> <?= e($o['unit']) ?> · <?= e($o['donor_name']) ?> · retirada até <?= fmt_dt($o['pickup_end']) ?></p></div></div>
        <div class="field"><label for="message">Mensagem ao doador (opcional)</label><textarea id="message" name="message" maxlength="500" placeholder="Ex.: podemos retirar amanhã às 10h com caixa térmica."></textarea></div>
        <div class="modal-actions"><button type="button" class="button button-secondary" data-close>Cancelar</button><button class="button" type="submit">Enviar solicitação</button></div>
      </form>
    </dialog>
  <?php endif; ?>
  <?php if ($myPending): $any = true; ?>
    <p>Sua solicitação <strong><?= e($myPending['code']) ?></strong> aguarda a decisão do doador.</p>
    <form method="post"><?= form_action('cancel_request') ?><input type="hidden" name="id" value="<?= $myPending['id'] ?>"><button class="button button-secondary">Cancelar solicitação</button></form>
  <?php endif; ?>

  <?php if ($o['status'] === 'RESERVADA' && ($isOwner || $isApprovedNgo)): $any = true; ?>
    <p>Reservada para <strong><?= e($approvedNgo['name']) ?></strong>. Depois de entregar/coletar o alimento, registre a retirada.</p>
    <form method="post"><?= form_action('register_pickup') ?><input type="hidden" name="id" value="<?= $id ?>"><button class="button">Registrar retirada realizada</button></form>
  <?php endif; ?>
  <?php if ($o['status'] === 'RESERVADA' && $isApprovedNgo): ?>
    <button type="button" class="button button-secondary" data-modal="dlg-giveup">Desistir da reserva</button>
    <dialog class="modal" id="dlg-giveup" aria-labelledby="dlg-giveup-t">
      <header><h2 id="dlg-giveup-t">Desistir da reserva</h2><button type="button" data-close aria-label="Fechar">×</button></header>
      <form method="post" class="modal-form"><?= form_action('cancel_request') ?><input type="hidden" name="id" value="<?= $approved['id'] ?>">
        <p>A reserva será desfeita e a oferta voltará a ficar disponível para outras ONGs. O doador será avisado.</p>
        <div class="field"><label for="dr">Motivo *</label><input id="dr" name="reason" required minlength="5"></div>
        <div class="modal-actions"><button type="button" class="button button-secondary" data-close>Voltar</button><button class="button danger">Confirmar desistência</button></div></form>
    </dialog>
  <?php endif; ?>

  <?php if ($o['status'] === 'EM_RETIRADA' && $isApprovedNgo): $any = true; ?>
    <form method="post"><?= form_action('confirm_receipt') ?><input type="hidden" name="id" value="<?= $id ?>">
      <p>Confira o alimento no recebimento e confirme para concluir a doação e gerar o comprovante.</p>
      <div class="field"><label for="qr">Quantidade recebida (<?= e($o['unit']) ?>) *</label><input id="qr" type="number" step="0.01" min="0.01" max="<?= e($o['quantity']) ?>" name="quantity_received" value="<?= e($o['quantity']) ?>" required></div>
      <div class="field"><label for="received_by_name">Nome de quem recebeu *</label><input id="received_by_name" name="received_by_name" required minlength="3" value="<?= e(old('received_by_name', $me['responsible'])) ?>"></div>
      <div class="field"><label for="condition_check">Condições conferidas no recebimento *</label><select id="condition_check" name="condition_check" required><option value="">Selecione</option><?php foreach (CONDITION_CHECK as $k => $l): ?><option value="<?= $k ?>" <?= old('condition_check') === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="notes">Observações</label><textarea id="notes" name="notes" maxlength="500" placeholder="Obrigatório se houver ressalvas ou se a quantidade for menor que a ofertada"><?= e(old('notes')) ?></textarea></div>
      <p class="small muted">O recebimento pode ser registrado por qualquer pessoa responsável da organização; não é exigida assinatura de nutricionista por doação. Divergências graves devem ser registradas também como incidente.</p>
      <button class="button">Confirmar recebimento</button></form>
  <?php elseif ($o['status'] === 'EM_RETIRADA' && $isOwner): $any = true; ?>
    <p>Retirada registrada em <?= fmt_dt($o['picked_up_at']) ?>. Aguardando a ONG confirmar o recebimento.</p>
  <?php endif; ?>

  <?php if ($isOwner && $o['status'] === 'DISPONIVEL'): $any = true; ?>
    <a class="button button-secondary" href="index.php?view=offer-form&amp;id=<?= $id ?>">Editar oferta</a>
  <?php endif; ?>
  <?php if (($isOwner && in_array($o['status'], ['DISPONIVEL', 'RESERVADA'], true)) || ($isAdmin && in_array($o['status'], ['DISPONIVEL', 'RESERVADA', 'INCIDENTE'], true))): $any = true; ?>
    <button type="button" class="button button-secondary" data-modal="dlg-cancel">Cancelar oferta</button>
    <dialog class="modal" id="dlg-cancel" aria-labelledby="dlg-cancel-t">
      <header><h2 id="dlg-cancel-t">Cancelar oferta</h2><button type="button" data-close aria-label="Fechar">×</button></header>
      <form method="post" class="modal-form"><?= form_action('cancel_offer') ?><input type="hidden" name="id" value="<?= $id ?>">
        <p>As ONGs com solicitação aberta serão notificadas. Esta ação não pode ser desfeita.</p>
        <div class="field"><label for="cr">Motivo *</label><input id="cr" name="reason" required minlength="5"></div>
        <div class="modal-actions"><button type="button" class="button button-secondary" data-close>Voltar</button><button class="button danger">Confirmar cancelamento</button></div></form>
    </dialog>
  <?php endif; ?>

  <?php if ($o['status'] === 'INCIDENTE'): $any = true; ?><div class="notice error" style="margin:10px 0 0"><span>!</span><p>Fluxo suspenso por incidente. Aguarde a análise do administrador.</p></div><?php endif; ?>

  <?php if (($isOwner || $isApprovedNgo || $isAdmin || ($me['role'] === 'ONG' && $requests)) && !in_array($o['status'], ['EXPIRADA', 'CANCELADA'], true)): $any = true; ?>
    <button type="button" class="button button-secondary" data-modal="dlg-incident">Registrar incidente</button>
    <dialog class="modal" id="dlg-incident" aria-labelledby="dlg-incident-t">
      <header><h2 id="dlg-incident-t">Registrar incidente</h2><button type="button" data-close aria-label="Fechar">×</button></header>
      <form method="post" class="modal-form"><?= form_action('open_incident') ?><input type="hidden" name="offer_id" value="<?= $id ?>">
        <p>Use para divergências sanitárias, logísticas ou cadastrais. Se a oferta estiver reservada ou em retirada, o fluxo fica suspenso até a análise do administrador.</p>
        <div class="field"><label for="it">Tipo</label><select id="it" name="type"><?php foreach (INCIDENT_TYPES as $k => $l): ?><option value="<?= $k ?>"><?= e($l) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="idesc">Descrição *</label><textarea id="idesc" name="description" required minlength="10"></textarea></div>
        <div class="modal-actions"><button type="button" class="button button-secondary" data-close>Voltar</button><button class="button danger">Registrar incidente</button></div></form>
    </dialog>
  <?php endif; ?>
  <?php if (!$any): ?><p class="muted" style="margin:0">Nenhuma ação disponível nesta situação.</p><?php endif; ?>
  </section>

  <?php if ($incidents): ?><section class="card"><h2>Incidentes</h2><div class="list">
    <?php foreach ($incidents as $i): ?><a class="list-item" href="index.php?view=incident&amp;id=<?= $i['id'] ?>"><span><strong><?= e($i['code']) ?></strong><div class="meta"><?= e(INCIDENT_TYPES[$i['type']]) ?></div></span><?= badge($i['status'], INCIDENT_STATUS) ?></a><?php endforeach; ?>
  </div></section><?php endif; ?>

  <?php if ($canSeeHistory): ?>
  <section class="card"><h2>Linha do tempo</h2>
    <ol class="timeline-v">
    <?php foreach (offer_timeline($id) as $ev): ?>
      <li><i aria-hidden="true"></i><strong><?= e(event_label($ev['action'])) ?></strong><span><?= fmt_dt($ev['created_at']) ?> · <?= e($ev['actor_name'] ?? 'Sistema') ?></span></li>
    <?php endforeach; ?>
    </ol>
  </section>
  <?php endif; ?>
</aside>
</div>

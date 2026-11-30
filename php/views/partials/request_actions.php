<?php
/**
 * PARTE REUTILIZÁVEL (incluída por outras telas)
 *
 * Botões do doador para decidir a solicitação $r: aprovar (reserva atômica, RN03) ou recusar com
 * motivo.
 */
?>
<div class="row-actions">
  <form method="post"><?= form_action('approve_request') ?><input type="hidden" name="id" value="<?= $r['id'] ?>">
    <button class="primary-mini" type="submit">Aprovar e reservar</button></form>
  <button type="button" class="danger" data-modal="reject-<?= $r['id'] ?>">Recusar</button>
</div>
<dialog class="modal" id="reject-<?= $r['id'] ?>" aria-labelledby="reject-title-<?= $r['id'] ?>">
  <header><h2 id="reject-title-<?= $r['id'] ?>">Recusar solicitação</h2><button type="button" data-close aria-label="Fechar">×</button></header>
  <form method="post" class="modal-form"><?= form_action('reject_request') ?><input type="hidden" name="id" value="<?= $r['id'] ?>">
    <p>A ONG será notificada. A oferta continua disponível para outras organizações.</p>
    <div class="field"><label for="rr<?= $r['id'] ?>">Motivo (opcional)</label><textarea id="rr<?= $r['id'] ?>" name="reason" maxlength="300"></textarea></div>
    <div class="modal-actions"><button type="button" class="button button-secondary" data-close>Voltar</button><button class="button danger" type="submit">Confirmar recusa</button></div>
  </form>
</dialog>

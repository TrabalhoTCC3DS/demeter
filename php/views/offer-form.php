<?php
/**
 * TELA: Publicar ou editar oferta
 * Endereço: index.php?view=offer-form[&id=N]
 * Quem acessa: doador
 *
 * Formulário da oferta: alimento, quantidade, conservação, validade, produção, armazenamento, janela e
 * endereço de retirada e declaração de elegibilidade. A edição só é permitida enquanto a oferta está
 * disponível. RF02, RF08, RN01, RN02.
 */
$editing = null;
if (!empty($_GET['id'])) {
    $editing = find_offer((int)$_GET['id']);
    if (!$editing || (int)$editing['donor_id'] !== (int)$me['id']) { echo '<div class="empty-state"><span aria-hidden="true">?</span><h3>Oferta não encontrada</h3></div>'; return; }
    if ($editing['status'] !== 'DISPONIVEL') { echo '<div class="empty-state"><span aria-hidden="true">' . icon('lock') . '</span><h3>Esta oferta não pode mais ser editada</h3><p>Situação atual: ' . e(OFFER_STATUS[$editing['status']]) . '. A edição só é permitida antes da reserva.</p><a class="button" href="index.php?view=offer&amp;id=' . $editing['id'] . '">Voltar à oferta</a></div>'; return; }
}
$v = function (string $k, $default = '') use ($editing) {
    if (isset($_SESSION['old'][$k])) return $_SESSION['old'][$k];
    if ($editing) return in_array($k, ['prepared_at', 'expires_at', 'pickup_start', 'pickup_end'], true) ? dt_input($editing[$k]) : ($editing[$k] ?? $default);
    return $default;
};
$defaultStart = date('Y-m-d\TH:i', strtotime('+30 minutes'));
$defaultEnd = date('Y-m-d\T18:00', strtotime('+1 day'));
?>
<a class="back-link" href="<?= $editing ? 'index.php?view=offer&amp;id=' . $editing['id'] : 'index.php?view=my-offers' ?>">← Voltar</a>
<header class="page-header"><div><span class="eyebrow"><?= $editing ? 'Editar ' . e($editing['code']) : 'Nova oferta' ?></span>
  <h1><?= $editing ? 'Editar oferta' : 'Publicar excedente de alimento' ?></h1>
  <p>Campos obrigatórios marcados com *. Informe as condições reais do alimento.</p></div></header>
<form method="post">
  <?= form_action($editing ? 'update_offer' : 'create_offer') ?>
  <?php if ($editing): ?><input type="hidden" name="id" value="<?= $editing['id'] ?>"><input type="hidden" name="version" value="<?= $editing['version'] ?>"><?php endif; ?>
  <section class="form-section">
    <div class="form-section-title"><span>01</span><div><h2>Alimento</h2><p>O que está sendo doado e em que condições.</p></div></div>
    <div class="field-row">
      <div class="field"><label for="title">Nome do alimento *</label><input id="title" name="title" required maxlength="120" value="<?= e($v('title')) ?>" placeholder="Ex.: Marmitas de arroz e feijão"></div>
      <div class="field"><label for="category">Categoria *</label><select id="category" name="category" required><option value="">Selecione</option>
        <?php foreach (CATEGORIES as $c): ?><option <?= $v('category') === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="field"><label for="description">Descrição e condições *</label><textarea id="description" name="description" required maxlength="1000" placeholder="Embalagem, estado, como foi armazenado..."><?= e($v('description')) ?></textarea></div>
    <div class="field-row three">
      <div class="field"><label for="quantity">Quantidade *</label><input id="quantity" type="number" step="0.01" min="0.01" name="quantity" required value="<?= e($v('quantity')) ?>"></div>
      <div class="field"><label for="unit">Unidade *</label><select id="unit" name="unit" required>
        <?php foreach (UNITS as $u): ?><option <?= $v('unit', 'kg') === $u ? 'selected' : '' ?>><?= e($u) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="conservation">Conservação *</label><select id="conservation" name="conservation" required>
        <?php foreach (CONSERVATION as $k => $c): ?><option value="<?= $k ?>" <?= $v('conservation') === $k ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="field-row">
      <div class="field"><label for="allergens">Alergênicos (se conhecidos)</label><input id="allergens" name="allergens" maxlength="200" value="<?= e($v('allergens')) ?>" placeholder="glúten, lactose..."></div>
      <div class="field"><label for="prepared_at">Data/hora de produção ou fabricação</label><input id="prepared_at" type="datetime-local" name="prepared_at" value="<?= e($v('prepared_at')) ?>"><small>Obrigatória para refeições preparadas.</small></div>
    </div>
    <div class="field"><label for="storage_instructions">Instruções de armazenamento e manipulação</label><textarea id="storage_instructions" name="storage_instructions" maxlength="500" placeholder="Ex.: manter refrigerado entre 0 °C e 5 °C; consumir em até 24 h; reaquecer até ferver."><?= e($v('storage_instructions')) ?></textarea><small>Obrigatórias para alimentos refrigerados, congelados, refeições prontas, laticínios e carnes.</small></div>
  </section>
  <section class="form-section">
    <div class="form-section-title"><span>02</span><div><h2>Validade e retirada</h2><p>A janela de retirada deve terminar antes do vencimento. Sem retirada até o fim da janela, a oferta expira automaticamente.</p></div></div>
    <div class="field-row three">
      <div class="field"><label for="expires_at">Validade do alimento *</label><input id="expires_at" type="datetime-local" name="expires_at" required value="<?= e($v('expires_at')) ?>"></div>
      <div class="field"><label for="pickup_start">Retirada a partir de *</label><input id="pickup_start" type="datetime-local" name="pickup_start" required value="<?= e($v('pickup_start', $defaultStart)) ?>"></div>
      <div class="field"><label for="pickup_end">Retirada até *</label><input id="pickup_end" type="datetime-local" name="pickup_end" required value="<?= e($v('pickup_end', $defaultEnd)) ?>"></div>
    </div>
    <div class="field-row">
      <div class="field"><label for="region_id">Bairro ou cidade de retirada *</label><select id="region_id" name="region_id" required><option value="">Selecione</option>
        <?= region_select_options($v('region_id', $me['region_id'])) ?></select></div>
      <div class="field"><label for="pickup_address">Endereço completo de retirada *</label><input id="pickup_address" name="pickup_address" required value="<?= e($v('pickup_address', $me['address'] ?? '')) ?>"></div>
    </div>
    <div class="privacy-note"><span><?= icon('lock') ?></span><div><strong>Endereço protegido</strong><p>Nas buscas aparece apenas o bairro. O endereço completo só é mostrado à ONG cuja solicitação você aprovar.</p></div></div>
    <label class="declaration"><input type="checkbox" name="eligibility" value="1" required <?= $editing ? 'checked' : '' ?>><span>Declaro que o alimento está dentro da validade, mantém as propriedades nutricionais e a segurança para consumo e foi conservado sob tempo e temperatura controlados (Lei nº 15.224/2025, art. 14). Não se trata de sobra exposta ao consumidor, resto de prato ou alimento já servido. *</span></label>
    <p class="small muted">A plataforma registra esta declaração, mas não certifica a segurança sanitária do alimento. A responsabilidade pela avaliação é do doador e a ONG confere as condições no recebimento.</p>
  </section>
  <div class="form-footer"><a class="button button-secondary" href="<?= $editing ? 'index.php?view=offer&amp;id=' . $editing['id'] : 'index.php?view=my-offers' ?>">Cancelar</a>
    <button class="button" type="submit"><?= $editing ? 'Salvar alterações' : 'Publicar oferta' ?></button></div>
</form>

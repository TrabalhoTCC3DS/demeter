<?php
/**
 * PARTE REUTILIZÁVEL (incluída por outras telas)
 *
 * Campos de perfil (nome, responsável, telefone, CNPJ, região, endereço) usados no cadastro, no perfil
 * e na criação de conta pelo admin.
 */
?>
<?php $val = fn($k) => old($k, $u[$k] ?? ''); ?>
<div class="field-row">
  <div class="field"><label for="name">Nome da instituição</label><input id="name" name="name" required value="<?= e($val('name')) ?>"></div>
  <div class="field"><label for="responsible">Pessoa responsável</label><input id="responsible" name="responsible" required value="<?= e($val('responsible')) ?>"></div>
</div>
<div class="field-row">
  <div class="field"><label for="phone">Telefone de contato</label><input id="phone" name="phone" required inputmode="tel" placeholder="(11) 99999-0000" value="<?= e($val('phone')) ?>"></div>
  <div class="field"><label for="document">CNPJ<?= ($cnpjOptional ?? false) ? ' (obrigatório para doador e ONG)' : '' ?></label><input id="document" name="document" placeholder="00.000.000/0001-00" value="<?= e($val('document')) ?>"></div>
</div>
<div class="field-row">
  <div class="field"><label for="region_id">Bairro ou cidade</label>
    <select id="region_id" name="region_id"><option value="">Selecione</option>
      <?= region_select_options($val('region_id')) ?>
    </select></div>
  <div class="field"><label for="address">Endereço institucional</label><input id="address" name="address" value="<?= e($val('address')) ?>" placeholder="Rua, número, complemento"></div>
</div>
<div class="privacy-note"><span><?= icon('lock') ?></span><div><strong>Seus dados de contato ficam protegidos</strong><p>Endereço e telefone só aparecem para a outra parte de uma doação depois da aprovação e enquanto a retirada estiver em andamento.</p></div></div>

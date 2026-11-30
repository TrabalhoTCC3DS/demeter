<?php
/**
 * TELA: Criar conta
 * Endereço: index.php?view=admin-user-new
 * Quem acessa: administrador
 *
 * Cria uma conta já ativa, com senha inicial que precisa ser trocada no primeiro acesso. RF16.
 */
?>
<a class="back-link" href="index.php?view=admin-users">← Contas</a>
<header class="page-header"><div><span class="eyebrow">Administração</span><h1>Criar conta</h1><p>Contas criadas pelo administrador já nascem ativas. O usuário troca a senha inicial no primeiro acesso.</p></div></header>
<form method="post" class="form-section" style="max-width:860px"><?= form_action('admin_create_user') ?>
  <div class="field"><label for="role">Perfil</label><select id="role" name="role"><?php foreach (ROLES as $k => $l): ?><option value="<?= $k ?>" <?= old('role') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
  <?php $u = []; $cnpjOptional = true; require __DIR__ . '/partials/profile_fields.php'; ?>
  <label class="declaration"><input type="checkbox" name="good_practices" value="1" <?= old('good_practices') ? 'checked' : '' ?>><span>Para doador ou ONG: a organização apresentou CNPJ e declarou adotar processos de boas práticas para manipular, armazenar e transportar alimentos, contando com profissional legalmente habilitado quando exigido pela legislação. (Obrigatório para doador e ONG.)</span></label>
  <div class="field-row">
    <div class="field"><label for="email">E-mail</label><input id="email" type="email" name="email" required value="<?= e(old('email')) ?>"></div>
    <div class="field"><label for="password">Senha inicial</label><input id="password" type="text" name="password" required minlength="8" autocomplete="off"><small>Mínimo 8 caracteres com letras e números.</small></div>
  </div>
  <div class="form-footer"><a class="button button-secondary" href="index.php?view=admin-users">Cancelar</a><button class="button">Criar conta</button></div>
</form>

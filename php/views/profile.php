<?php
/**
 * TELA: Minha conta
 * Endereço: index.php?view=profile
 * Quem acessa: todos os perfis logados
 *
 * Edita os dados do perfil e troca a senha (obrigatório quando a senha é temporária). RF14.
 */
?>
<?php $u = $me; $words = preg_split('/\s+/', trim(preg_replace('/\(.*?\)/', '', $me['name']))); ?>
<header class="page-header"><div><span class="eyebrow"><?= e(ROLES[$me['role']]) ?> · <?= e($me['code']) ?></span><h1>Minha conta</h1><p>Dados da organização, segurança de acesso e privacidade.</p></div></header>
<div class="settings-grid">
<section class="settings-card"><h2>Dados da organização</h2><p>O e-mail de acesso (<strong><?= e($me['email']) ?></strong>) e o perfil não podem ser alterados.</p>
  <form method="post"><?= form_action('update_profile') ?>
    <?php require __DIR__ . '/partials/profile_fields.php'; ?>
    <button class="button">Salvar alterações</button></form></section>
<div>
<section class="settings-card"><h2>Alterar senha</h2><p>Confirme a senha atual antes de escolher uma nova.</p>
  <form method="post"><?= form_action('change_password') ?>
    <div class="field"><label for="current_password">Senha atual</label><input id="current_password" type="password" name="current_password" required autocomplete="current-password"></div>
    <div class="field"><label for="new_password">Nova senha</label><div class="input-wrap"><input id="new_password" type="password" name="new_password" required minlength="8" autocomplete="new-password"><button type="button" class="password-toggle" aria-label="Mostrar senha"><?= icon('eye', 'ic-main') ?><?= icon('eye-off', 'ic-alt') ?></button></div><small>Mínimo 8 caracteres com letras e números.</small></div>
    <button class="button button-secondary full">Alterar senha</button></form></section>
<section class="settings-card"><h2>Privacidade (LGPD)</h2><p>Para pedir correção ou exclusão de dados, registre um incidente do tipo “Dados pessoais (LGPD)”.</p>
  <a class="button button-secondary full" href="index.php?view=privacy">Ver política de privacidade</a></section>
</div>
</div>

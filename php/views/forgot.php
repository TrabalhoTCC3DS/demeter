<?php
/**
 * TELA: Esqueci minha senha
 * Endereço: index.php?view=forgot
 * Quem acessa: visitantes
 *
 * Registra o pedido de nova senha; o administrador gera uma senha temporária, com troca obrigatória no
 * próximo acesso. RF14.
 */
?>
<div class="auth-page">
  <aside class="auth-side">
    <a class="brand" href="index.php?view=inicio"><span class="brand-mark">D</span><span><?= e(APP_NAME) ?></span></a>
    <h1>Recupere o seu acesso.</h1>
    <p>Por segurança, a senha temporária é fornecida pelo administrador da plataforma.</p>
  </aside>
  <section class="auth-form-wrap">
    <div class="auth-form">
      <a class="brand auth-mobile-brand" href="index.php?view=inicio"><span class="brand-mark">D</span><span><?= e(APP_NAME) ?></span></a>
      <span class="eyebrow">Recuperação de senha</span>
      <h2>Esqueci minha senha</h2>
      <p>Informe o e-mail da conta. O administrador recebe o pedido e fornece uma senha temporária; a troca é obrigatória no próximo acesso.</p>
      <?= render_flash($flash) ?>
      <form method="post">
        <?= form_action('forgot') ?>
        <div class="field"><label for="email">E-mail</label><input id="email" type="email" name="email" required></div>
        <button class="button full" type="submit">Enviar pedido</button>
      </form>
      <div class="divider">ou</div>
      <a class="button button-secondary full" href="index.php?view=login">Voltar ao login</a>
    </div>
  </section>
</div>

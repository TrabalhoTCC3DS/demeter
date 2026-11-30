<?php
/**
 * TELA: Entrar na conta
 * Endereço: index.php?view=login
 * Quem acessa: visitantes
 *
 * Formulário de login (mensagem genérica em caso de erro, sem revelar se o e-mail existe) e botões de
 * acesso rápido às contas de demonstração. RF01.
 */
?>
<div class="auth-page">
  <aside class="auth-side">
    <a class="brand" href="index.php?view=inicio"><span class="brand-mark">D</span><span><?= e(APP_NAME) ?></span></a>
    <h1>Bem-vindo de volta!</h1>
    <p>Acesse ofertas, solicitações, retiradas e comprovantes em um único lugar.</p>
    <div class="auth-flow" aria-hidden="true"><span>DOADOR<br><?= icon('store') ?></span><i>→</i><span><?= icon('heart') ?><br>RESERVA</span><i>→</i><span>ONG<br><?= icon('hand-heart') ?></span></div>
  </aside>
  <section class="auth-form-wrap">
    <div class="auth-form">
      <a class="brand auth-mobile-brand" href="index.php?view=inicio"><span class="brand-mark">D</span><span><?= e(APP_NAME) ?></span></a>
      <span class="eyebrow">Acesso seguro</span>
      <h2>Entrar na sua conta</h2>
      <p>Utilize o e-mail e a senha cadastrados.</p>
      <?= render_flash($flash) ?>
      <form method="post" novalidate>
        <?= form_action('login') ?>
        <div class="field"><label for="email">E-mail</label><input id="email" type="email" name="email" required autocomplete="username" placeholder="contato@organizacao.org" value="<?= e(old('email')) ?>"></div>
        <div class="field"><label for="password">Senha</label><div class="input-wrap"><input id="password" type="password" name="password" required autocomplete="current-password" placeholder="Digite sua senha"><button type="button" class="password-toggle" aria-label="Mostrar senha"><?= icon('eye', 'ic-main') ?><?= icon('eye-off', 'ic-alt') ?></button></div></div>
        <div class="form-meta"><a href="index.php?view=forgot">Esqueci minha senha</a></div>
        <button class="button full" type="submit">Entrar</button>
      </form>
      <div class="demo-access">
        <div><strong>Acesso rápido para apresentação</strong><small>Contas de demonstração do banco (senha <code>Demeter@2026</code>).</small></div>
        <div class="demo-access-grid">
          <?php foreach ([['ong@demeter.com', 'hand-heart', 'Entrar como ONG', 'Busca e solicitações'], ['doador@demeter.com', 'store', 'Entrar como doador', 'Ofertas e aprovações'], ['admin@demeter.com', 'users', 'Entrar como admin', 'Contas e incidentes']] as [$em, $ic, $t, $d]): ?>
          <form method="post"><?= form_action('login') ?><input type="hidden" name="email" value="<?= $em ?>"><input type="hidden" name="password" value="Demeter@2026">
            <button type="submit"><span><?= icon($ic) ?></span><strong><?= $t ?></strong><small><?= $d ?></small></button></form>
          <?php endforeach; ?>
        </div>
      </div>
      <?php if (ALLOW_PUBLIC_REGISTRATION): ?>
      <div class="divider">primeiro acesso</div>
      <a class="button button-secondary full" href="index.php?view=register">Solicitar cadastro</a>
      <?php else: ?><p class="small muted" style="margin-top:20px">Novas contas são criadas pelo administrador da plataforma.</p><?php endif; ?>
    </div>
  </section>
</div>

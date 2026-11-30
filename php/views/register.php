<?php
/**
 * TELA: Solicitar cadastro
 * Endereço: index.php?view=register
 * Quem acessa: visitantes (só se ALLOW_PUBLIC_REGISTRATION = true)
 *
 * Cadastro de doador ou ONG com CNPJ, declaração de boas práticas e aceite da privacidade. A conta
 * fica PENDENTE até o administrador habilitar. RN12.
 */
?>
<?php $role = old('role', ($_GET['tipo'] ?? '') === 'DOADOR' ? 'DOADOR' : 'ONG'); $u = []; ?>
<div class="auth-page">
  <aside class="auth-side">
    <a class="brand" href="index.php?view=inicio"><span class="brand-mark">D</span><span><?= e(APP_NAME) ?></span></a>
    <h1>Faça parte dessa corrente.</h1>
    <p>Depois do envio, o administrador analisa os dados da organização e habilita a conta. A habilitação não substitui a fiscalização sanitária.</p>
  </aside>
  <section class="auth-form-wrap">
    <div class="auth-form">
      <a class="brand auth-mobile-brand" href="index.php?view=inicio"><span class="brand-mark">D</span><span><?= e(APP_NAME) ?></span></a>
      <span class="eyebrow">Novo participante</span>
      <h2>Solicitar cadastro</h2>
      <p>O cadastro fica <strong>pendente</strong> até ser habilitado pelo administrador.</p>
      <?= render_flash($flash) ?>
      <form method="post">
        <?= form_action('register') ?>
        <fieldset class="type-cards"><legend class="group-label">Tipo de conta</legend>
          <label class="type-card"><input type="radio" name="role" value="DOADOR" <?= $role === 'DOADOR' ? 'checked' : '' ?>><span><strong><?= icon('store') ?> Sou estabelecimento</strong><small>Publico excedentes e aprovo as retiradas.</small></span></label>
          <label class="type-card"><input type="radio" name="role" value="ONG" <?= $role === 'ONG' ? 'checked' : '' ?>><span><strong><?= icon('hand-heart') ?> Sou ONG</strong><small>Busco ofertas e solicito a retirada.</small></span></label>
        </fieldset>
        <?php require __DIR__ . '/partials/profile_fields.php'; ?>
        <div class="field-row">
          <div class="field"><label for="email">E-mail de acesso</label><input id="email" type="email" name="email" required value="<?= e(old('email')) ?>"></div>
          <div class="field"><label for="password">Senha</label><div class="input-wrap"><input id="password" type="password" name="password" required minlength="8" aria-describedby="pwhelp"><button type="button" class="password-toggle" aria-label="Mostrar senha"><?= icon('eye', 'ic-main') ?><?= icon('eye-off', 'ic-alt') ?></button></div><small id="pwhelp">Mínimo de 8 caracteres, com letras e números.</small></div>
        </div>
        <label class="declaration"><input type="checkbox" name="good_practices" value="1" required <?= old('good_practices') ? 'checked' : '' ?>><span>Declaro que a organização é legalmente constituída (CNPJ ativo), adota processos de boas práticas para receber, armazenar, manipular e transportar alimentos e conta com profissional legalmente habilitado quando exigido pela legislação (Lei nº 15.224/2025, art. 14, § 1º).</span></label>
        <label class="terms"><input type="checkbox" name="privacy" value="1" required><span>Li e aceito a <a href="index.php?view=privacy" target="_blank">política de privacidade</a>. Meus dados serão usados somente para intermediar doações.</span></label>
        <button class="button full" type="submit">Enviar cadastro</button>
      </form>
      <div class="divider">ou</div>
      <a class="button button-secondary full" href="index.php?view=login">Já tenho uma conta</a>
    </div>
  </section>
</div>

<?php
/**
 * TELA: Verificar comprovante
 * Endereço: index.php?view=verificar
 * Quem acessa: qualquer pessoa, sem login (link do QR Code)
 *
 * Confere se um comprovante foi emitido pelo sistema e se continua íntegro (SHA-256). Exige o código
 * CMP e o código de verificação; não mostra nomes, endereços nem contatos.
 */
// Verificação pública de autenticidade do comprovante (QR Code). Não exige login e não mostra dados pessoais.
$code = trim($_GET['c'] ?? '');
$short = trim($_GET['h'] ?? '');
$result = ($code !== '' || $short !== '') ? verify_receipt($code, $short) : null;
?>
<section class="page-shell verify-page">
  <div class="verify-card">
    <span class="eyebrow">Rastreabilidade</span>
    <h1>Verificar comprovante</h1>
    <p class="muted">Confira se um comprovante de doação foi emitido pelo <?= e(APP_NAME) ?> e se os dados continuam iguais ao registro original. Use o QR Code do comprovante ou digite os dois códigos impressos nele.</p>

    <?php if ($result && $result['ok']): $d = $result['data']; ?>
      <div class="verify-result <?= $result['intact'] ? 'is-ok' : 'is-bad' ?>" role="status">
        <span class="verify-icon" aria-hidden="true"><?= $result['intact'] ? icon('check') : icon('x') ?></span>
        <div>
          <h2><?= $result['intact'] ? 'Comprovante autêntico' : 'Comprovante encontrado, mas os dados divergem do registro original' ?></h2>
          <p><?= $result['intact'] ? 'Emitido pelo sistema e com integridade conferida (SHA-256).' : 'O código de integridade não confere. Procure o administrador da plataforma.' ?></p>
        </div>
      </div>
      <dl class="verify-facts">
        <div><dt>Comprovante</dt><dd><?= e($d['code']) ?></dd></div>
        <div><dt>Oferta</dt><dd><?= e($d['offer_code']) ?></dd></div>
        <div><dt>Recebimento confirmado em</dt><dd><?= fmt_dt($d['received_at']) ?></dd></div>
        <div><dt>Categoria</dt><dd><?= e($d['category']) ?></dd></div>
        <div><dt>Quantidade recebida</dt><dd><?= fmt_qty($d['quantity']) ?> <?= e($d['unit']) ?></dd></div>
        <?php if ($d['condition']): ?><div><dt>Condições no recebimento</dt><dd><?= $d['condition'] === 'CONFORME' ? 'Conforme' : 'Com ressalvas' ?></dd></div><?php endif; ?>
      </dl>
      <p class="small muted">Por privacidade (LGPD), esta página não mostra nomes, endereços nem contatos. Os participantes da doação veem o comprovante completo ao entrar no sistema.</p>
    <?php elseif ($result): ?>
      <div class="verify-result is-bad" role="alert"><span class="verify-icon" aria-hidden="true">!</span>
        <div><h2>Não foi possível confirmar</h2><p><?= e($result['reason']) ?></p></div></div>
    <?php endif; ?>

    <form method="get" class="verify-form">
      <input type="hidden" name="view" value="verificar">
      <div class="field"><label for="c">Código do comprovante</label><input id="c" name="c" placeholder="CMP-2026-000001" value="<?= e($code) ?>" required autocomplete="off"></div>
      <div class="field"><label for="h">Código de verificação</label><input id="h" name="h" placeholder="XXXX-XXXX-XXXX-XXXX" value="<?= e($short) ?>" required autocomplete="off"></div>
      <button class="button" type="submit">Verificar</button>
    </form>
    <p class="small muted">A verificação confirma a origem e a integridade do registro. Ela não certifica a qualidade sanitária do alimento.</p>
  </div>
</section>

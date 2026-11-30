<?php
/**
 * TELA: Comprovante de doação
 * Endereço: index.php?view=receipt&code=CMP-…
 * Quem acessa: doador e ONG da doação e administrador
 *
 * Comprovante imutável com participantes, quantidades, datas, código SHA-256 e QR Code para a
 * verificação pública. Pode ser impresso ou salvo em PDF. RF10.
 */
// RF10: comprovante. Acesso somente ao doador, à ONG da doação e ao administrador.
$c = fetch_one('SELECT c.*, d.name AS donor_name, d.code AS donor_code, d.document AS donor_doc, n.name AS ngo_name, n.code AS ngo_code, n.document AS ngo_doc,
        o.code AS offer_code, o.conservation, q.code AS request_code, cf.name AS confirmed_name
    FROM receipts c JOIN users d ON d.id = c.donor_id JOIN users n ON n.id = c.ngo_id JOIN offers o ON o.id = c.offer_id
    JOIN requests q ON q.id = c.request_id JOIN users cf ON cf.id = c.confirmed_by WHERE c.code = ?', [$_GET['code'] ?? '']);
$allowed = $c && ($me['role'] === 'ADMIN' || (int)$c['donor_id'] === (int)$me['id'] || (int)$c['ngo_id'] === (int)$me['id']);
if (!$allowed) {
    audit((int)$me['id'], 'ACESSO_NEGADO', 'receipt', $c ? (int)$c['id'] : null, null, $_GET['code'] ?? '', 'NEGADO');
    http_response_code($c ? 403 : 404);
}
// Conferência de integridade: recalcula o hash a partir dos dados gravados.
$valid = false;
if ($allowed) {
    $valid = hash_equals($c['hash'], receipt_hash($c));
    // QR Code de verificação pública (não leva dados pessoais: só o código e o código curto do SHA-256).
    require_once __DIR__ . '/../lib/qrcode.php';
    $short = receipt_short_code($c['hash']);
    $base = ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost:8000')
        . rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '/');
    $verifyUrl = $base . '/index.php?view=verificar&c=' . rawurlencode($c['code']) . '&h=' . str_replace('-', '', $short);
    $qrSvg = QrCodeM::svg($verifyUrl, 4);
}
?>
<main class="receipt-wrap" id="conteudo">
<?= render_flash($flash) ?>
<?php if (!$allowed): ?>
  <div class="empty-state"><span aria-hidden="true">⊘</span><h3>Comprovante indisponível</h3><p>Este comprovante não existe ou você não participou desta doação.</p><a class="button" href="index.php">Voltar ao painel</a></div>
<?php else: ?>
  <div class="receipt-toolbar no-print"><a class="button button-secondary compact" href="index.php?view=offer&amp;id=<?= $c['offer_id'] ?>">← Voltar à oferta</a><button class="button compact" type="button" onclick="window.print()">Imprimir / salvar PDF</button></div>
  <article class="receipt">
    <header><span class="brand"><span class="brand-mark">D</span><?= e(APP_NAME) ?></span><?= $valid ? '<span class="status status-concluida">' . icon('check') . ' Integridade conferida</span>' : '<span class="status status-cancelada">Dados divergentes do registro original</span>' ?></header>
    <div class="receipt-title"><span><?= icon('check') ?></span><h1>Comprovante de doação de alimentos</h1><p>Este documento registra a conclusão da doação abaixo, confirmada pela organização receptora.</p></div>
    <div class="receipt-code"><small>CÓDIGO DO COMPROVANTE</small><strong><?= e($c['code']) ?></strong><span class="small muted">Oferta <?= e($c['offer_code']) ?> · Solicitação <?= e($c['request_code']) ?></span></div>
    <section><h2>Participantes</h2>
      <div class="receipt-parties">
        <article><small>Doador</small><strong><?= e($c['donor_name']) ?></strong><span>ID <?= e($c['donor_code']) ?><?= $c['donor_doc'] ? ' · CNPJ ' . e($c['donor_doc']) : '' ?></span></article>
        <i aria-hidden="true">→</i>
        <article><small>Organização receptora</small><strong><?= e($c['ngo_name']) ?></strong><span>ID <?= e($c['ngo_code']) ?><?= $c['ngo_doc'] ? ' · CNPJ ' . e($c['ngo_doc']) : '' ?></span></article>
      </div></section>
    <section><h2>Alimento</h2><dl>
      <div><dt>Alimento</dt><dd><?= e($c['food_title']) ?></dd></div>
      <div><dt>Categoria e conservação</dt><dd><?= e($c['category']) ?> · <?= e(CONSERVATION[$c['conservation']]) ?></dd></div>
      <div><dt>Quantidade ofertada</dt><dd><?= fmt_qty($c['quantity_offered']) ?> <?= e($c['unit']) ?></dd></div>
      <div><dt>Quantidade recebida</dt><dd><?= fmt_qty($c['quantity_received']) ?> <?= e($c['unit']) ?></dd></div>
      <div><dt>Confirmado no sistema por</dt><dd><?= e($c['confirmed_name']) ?></dd></div>
      <?php if ($c['received_by_name']): ?><div><dt>Recebido fisicamente por</dt><dd><?= e($c['received_by_name']) ?></dd></div><?php endif; ?>
      <?php if ($c['condition_check']): ?><div><dt>Condições no recebimento</dt><dd><?= e(CONDITION_CHECK[$c['condition_check']] ?? $c['condition_check']) ?></dd></div><?php endif; ?>
      <?php if ($c['notes']): ?><div><dt>Observações</dt><dd><?= e($c['notes']) ?></dd></div><?php endif; ?>
    </dl></section>
    <section><h2>Etapas</h2><ol class="receipt-steps">
      <li><b>Publicada</b><span><?= fmt_dt($c['published_at']) ?></span></li>
      <li><b>Aprovada (reserva)</b><span><?= fmt_dt($c['approved_at']) ?></span></li>
      <li><b>Retirada</b><span><?= fmt_dt($c['picked_up_at']) ?></span></li>
      <li><b>Recebimento confirmado</b><span><?= fmt_dt($c['received_at']) ?></span></li>
    </ol></section>
    <section class="receipt-verify">
      <div class="receipt-qr" role="img" aria-label="QR Code para verificar este comprovante"><?= $qrSvg ?></div>
      <div><h2>Verificar autenticidade</h2>
        <p>Aponte a câmera para o QR Code ou acesse a página <a href="<?= e($verifyUrl) ?>">Verificar comprovante</a> e informe:</p>
        <p class="verify-codes"><span>Comprovante <strong><?= e($c['code']) ?></strong></span><span>Código de verificação <strong><?= e($short) ?></strong></span></p>
        <p class="small muted">A página pública confirma origem e integridade sem mostrar nomes, endereços ou contatos.</p></div>
    </section>
    <footer>Código de verificação (SHA-256): <code class="hash"><?= e($c['hash']) ?></code><br>Registro imutável gerado automaticamente pelo sistema <?= e(APP_NAME) ?>. A plataforma não certifica a qualidade sanitária do alimento; a avaliação cabe ao doador e à organização receptora (Lei nº 15.224/2025).</footer>
  </article>
<?php endif; ?>
</main>

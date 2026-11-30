<?php
/**
 * PONTO DE ENTRADA do Deméter (todas as páginas passam por aqui: index.php?view=NOME).
 *
 * 1. Carrega app.php (banco, sessão, CSRF e tratamento dos formulários).
 * 2. Escolhe a tela pelo parâmetro "view" e confere se o perfil logado pode abri-la (tabela $routes).
 * 3. Monta o layout: página pública, área logada com menu lateral ou comprovante para impressão.
 * 4. Inclui a tela em php/views/NOME.php e, no fim, o JavaScript mínimo da interface
 *    (menu do celular, janelas, carrossel, mostrar senha e confirmação de ações irreversíveis).
 */
ob_start(); // permite definir o código HTTP (403/404) dentro das telas
require __DIR__ . '/app.php';

$me = current_user();
$defaultView = $me ? 'home' : 'inicio';
$view = preg_replace('/[^a-z\-]/', '', $_GET['view'] ?? $defaultView);

// Quais telas cada perfil pode abrir (autorização também é verificada nos serviços).
$routes = [
    'inicio' => null, 'login' => null, 'register' => null, 'forgot' => null, 'privacy' => null, 'verificar' => null,
    'home' => ['DOADOR', 'ONG', 'ADMIN'],
    'offers' => ['ONG', 'ADMIN'],
    'my-offers' => ['DOADOR'],
    'offer-form' => ['DOADOR'],
    'offer' => ['DOADOR', 'ONG', 'ADMIN'],
    'requests' => ['DOADOR', 'ONG'],
    'history' => ['DOADOR', 'ONG', 'ADMIN'],
    'receipt' => ['DOADOR', 'ONG', 'ADMIN'],
    'notifications' => ['DOADOR', 'ONG', 'ADMIN'],
    'reports' => ['DOADOR', 'ONG', 'ADMIN'],
    'incidents' => ['DOADOR', 'ONG', 'ADMIN'],
    'incident' => ['DOADOR', 'ONG', 'ADMIN'],
    'admin-users' => ['ADMIN'],
    'admin-user-new' => ['ADMIN'],
    'audit' => ['ADMIN'],
    'profile' => ['DOADOR', 'ONG', 'ADMIN'],
];
if (!ALLOW_PUBLIC_REGISTRATION) unset($routes['register']);
if (!array_key_exists($view, $routes)) { http_response_code(404); $view = 'not-found'; }
elseif ($routes[$view] === null) { if ($me && !in_array($view, ['privacy', 'verificar'], true)) go('index.php'); }
else {
    if (!$me) { if ($view === 'home') go('index.php?view=inicio'); flash('Faça login para continuar.', 'error'); go('index.php?view=login'); }
    if ($me['must_change_password'] && $view !== 'profile') { flash('Defina uma nova senha para continuar.', 'error'); go('index.php?view=profile'); }
    if (!in_array($me['role'], $routes[$view], true)) {
        audit((int)$me['id'], 'ACESSO_NEGADO', 'tela', null, null, $view, 'NEGADO');
        http_response_code(403);
        $view = 'forbidden';
    }
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

// Exportação CSV do relatório (resposta sem layout).
if ($view === 'reports' && ($_GET['export'] ?? '') === 'csv') { require __DIR__ . '/views/reports.php'; exit; }

$titles = ['inicio' => 'Reserva planejada de alimentos', 'home' => 'Painel', 'offers' => 'Ofertas', 'my-offers' => 'Minhas ofertas',
    'offer-form' => 'Oferta', 'offer' => 'Oferta', 'requests' => 'Solicitações', 'history' => 'Histórico', 'notifications' => 'Notificações',
    'reports' => 'Relatórios', 'incidents' => 'Incidentes', 'incident' => 'Incidente', 'admin-users' => 'Contas', 'admin-user-new' => 'Nova conta',
    'audit' => 'Auditoria', 'profile' => 'Minha conta', 'login' => 'Entrar', 'register' => 'Cadastro', 'forgot' => 'Recuperar senha',
    'privacy' => 'Privacidade', 'verificar' => 'Verificar comprovante', 'receipt' => 'Comprovante', 'forbidden' => 'Acesso negado', 'not-found' => 'Página não encontrada'];
$publicLayout = !$me || in_array($view, ['inicio', 'login', 'register', 'forgot'], true);
$appLayout = $me && !$publicLayout && $view !== 'receipt';
?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="description" content="<?= e(APP_NAME . ' — ' . APP_TAGLINE) ?>">
<title><?= e(APP_NAME . ' | ' . ($titles[$view] ?? 'Página')) ?></title>
<link rel="stylesheet" href="style.css">
</head>
<body class="<?= $view === 'receipt' ? 'receipt-page' : '' ?>">
<a class="skip" href="#conteudo">Pular para o conteúdo</a>
<?php if ($appLayout):
    $unread = unread_count($me);
    $nav = [['home', 'house', 'Painel']];
    if ($me['role'] === 'DOADOR') { $nav[] = ['my-offers', 'package', 'Minhas ofertas']; $nav[] = ['requests', 'inbox', 'Solicitações']; }
    if ($me['role'] === 'ONG') { $nav[] = ['offers', 'search', 'Buscar ofertas']; $nav[] = ['requests', 'inbox', 'Minhas solicitações']; }
    if ($me['role'] === 'ADMIN') { $nav[] = ['offers', 'search', 'Ofertas']; $nav[] = ['admin-users', 'users', 'Contas']; $nav[] = ['audit', 'scroll-text', 'Auditoria']; }
    $nav[] = ['history', 'history', 'Histórico'];
    $nav[] = ['reports', 'chart-column', 'Relatórios'];
    $nav[] = ['incidents', 'triangle-alert', 'Incidentes'];
    $nav[] = ['notifications', 'bell', 'Notificações'];
    $nav[] = ['profile', 'circle-user', 'Minha conta'];
    $words = preg_split('/\s+/', trim(preg_replace('/\(.*?\)/', '', $me['name'])));
    $initials = mb_strtoupper(mb_substr($words[0] ?? 'D', 0, 1) . mb_substr($words[1] ?? '', 0, 1));
    $navActive = ['offer' => $me['role'] === 'DOADOR' ? 'my-offers' : 'offers', 'offer-form' => 'my-offers', 'incident' => 'incidents', 'admin-user-new' => 'admin-users'][$view] ?? $view;
?>
<div class="app-layout">
  <div class="mobile-bar">
    <button class="mobile-menu" type="button" aria-label="Abrir menu" aria-controls="sidebar" aria-expanded="false"><?= icon('menu') ?></button>
    <a class="brand" href="index.php"><span class="brand-mark">D</span><span><?= e(APP_NAME) ?></span></a>
    <a class="mobile-bell" href="index.php?view=notifications" aria-label="Notificações: <?= $unread ?> não lidas"><?= icon('bell') ?><?php if ($unread): ?><b><?= $unread ?></b><?php endif; ?></a>
  </div>
  <aside class="app-sidebar" id="sidebar">
    <a class="brand app-brand" href="index.php"><span class="brand-mark">D</span><span><?= e(APP_NAME) ?></span></a>
    <div class="sidebar-profile"><span class="avatar"><?= e($initials) ?></span><div><strong title="<?= e($me['name']) ?>"><?= e($me['name']) ?></strong><small><?= e(ROLES[$me['role']]) ?></small></div></div>
    <nav class="app-nav" aria-label="Principal">
      <?php foreach ($nav as [$v, $icon, $label]): ?>
        <a href="index.php?view=<?= $v ?>" <?= $navActive === $v ? 'aria-current="page"' : '' ?>><span aria-hidden="true"><?= icon($icon) ?></span><?= e($label) ?><?php if ($v === 'notifications' && $unread): ?><b aria-label="<?= $unread ?> não lidas"><?= $unread ?></b><?php endif; ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="sidebar-foot">
      <div class="sidebar-help"><strong>Privacidade</strong>Endereço e telefone só aparecem para a outra parte depois da aprovação. <a class="link" href="index.php?view=privacy">Saiba mais</a></div>
      <form method="post"><?= form_action('logout') ?><button class="logout-link" type="submit"><?= icon('log-out') ?> Sair da conta</button></form>
    </div>
  </aside>
  <button class="sidebar-backdrop" type="button" aria-label="Fechar menu"></button>
  <main class="app-main" id="conteudo">
    <?= render_flash($flash) ?>
    <?php
    if ($view === 'forbidden') {
        echo '<div class="empty-state"><span aria-hidden="true">⊘</span><h3>Acesso negado</h3><p>Seu perfil não tem permissão para acessar esta página.</p><a class="button" href="index.php">Voltar ao painel</a></div>';
    } elseif ($view === 'not-found') {
        echo '<div class="empty-state"><span aria-hidden="true">?</span><h3>Página não encontrada</h3><a class="button" href="index.php">Voltar ao painel</a></div>';
    } else {
        require __DIR__ . '/views/' . $view . '.php';
    }
    ?>
    <footer class="app-footer">
      <p><?= e(APP_NAME) ?> · TCC Etec Prof. Camargo Aranha · 2026 · <a href="index.php?view=privacy">Privacidade e LGPD</a></p>
      <p>O doador avalia o alimento e a ONG confere as condições no recebimento (Lei nº 15.224/2025, RDC Anvisa nº 216/2004). A plataforma não certifica a segurança sanitária.</p>
    </footer>
  </main>
</div>
<?php elseif ($view === 'receipt'): ?>
  <?php require __DIR__ . '/views/receipt.php'; ?>
<?php else: /* páginas públicas */ ?>
  <?php if ($view === 'not-found'): ?>
    <main class="page-shell" id="conteudo" style="padding:60px 0"><div class="empty-state"><span aria-hidden="true">?</span><h3>Página não encontrada</h3><a class="button" href="index.php">Ir para o início</a></div></main>
  <?php elseif (in_array($view, ['inicio', 'privacy', 'verificar'], true)): ?>
    <header class="site-header">
      <a class="brand" href="index.php?view=inicio"><span class="brand-mark">D</span><span><?= e(APP_NAME) ?></span></a>
      <nav class="desktop-nav" aria-label="Seções"><a href="index.php?view=inicio#inicio">Início</a><a href="index.php?view=inicio#como-funciona">Como funciona</a><a href="index.php?view=inicio#publicos">Participantes</a><a href="index.php?view=privacy">Privacidade</a></nav>
      <div class="header-actions"><a class="button button-ghost compact" href="index.php?view=login">Entrar</a><?php if (ALLOW_PUBLIC_REGISTRATION): ?><a class="button compact" href="index.php?view=register"><span class="only-wide">Solicitar cadastro</span><span class="only-narrow">Cadastro</span></a><?php endif; ?></div>
    </header>
    <main id="conteudo"><?php require __DIR__ . '/views/' . $view . '.php'; ?></main>
    <footer class="site-footer"><div class="page-shell footer-grid"><div><span class="brand brand-light"><span class="brand-mark">D</span><span><?= e(APP_NAME) ?></span></span><p>Tecnologia para reduzir o desperdício de alimentos e aproximar estabelecimentos e organizações sociais. O doador avalia o alimento e a ONG confere as condições no recebimento (Lei nº 15.224/2025).</p></div><p>TCC · Etec Prof. Camargo Aranha · 2026 · <a href="index.php?view=verificar">Verificar comprovante</a> · <a href="index.php?view=privacy">Privacidade e LGPD</a></p></div></footer>
  <?php else: ?>
    <main id="conteudo"><?php require __DIR__ . '/views/' . $view . '.php'; ?></main>
  <?php endif; ?>
<?php endif; ?>
<?php unset($_SESSION['old']); ?>
<script>
(function () {
  // Menu lateral no celular
  var sb = document.getElementById('sidebar'), bt = document.querySelector('.mobile-menu'), bd = document.querySelector('.sidebar-backdrop');
  // Abre/fecha o menu lateral no celular e atualiza o atributo de acessibilidade.
  function setMenu(open) { if (!sb || !bt) return; sb.classList.toggle('open', open); bd.classList.toggle('show', open); bt.setAttribute('aria-expanded', open ? 'true' : 'false'); }
  if (bt) bt.addEventListener('click', function () { setMenu(!sb.classList.contains('open')); });
  if (bd) bd.addEventListener('click', function () { setMenu(false); });
  document.addEventListener('keydown', function (ev) { if (ev.key === 'Escape' && sb && sb.classList.contains('open')) { setMenu(false); bt.focus(); } });
  // Janelas (dialog) abertas por botões data-modal
  document.querySelectorAll('[data-modal]').forEach(function (b) {
    b.addEventListener('click', function () { var d = document.getElementById(b.getAttribute('data-modal')); if (d && d.showModal) d.showModal(); });
  });
  document.querySelectorAll('dialog [data-close]').forEach(function (b) { b.addEventListener('click', function () { b.closest('dialog').close(); }); });
  document.querySelectorAll('dialog.modal').forEach(function (d) { d.addEventListener('click', function (ev) { if (ev.target === d) d.close(); }); });
  // Mostrar/ocultar senha
  document.querySelectorAll('.password-toggle').forEach(function (b) {
    b.addEventListener('click', function () { var i = b.parentNode.querySelector('input'); var show = i.type === 'password'; i.type = show ? 'text' : 'password'; b.classList.toggle('is-alt', show); b.setAttribute('aria-label', show ? 'Ocultar senha' : 'Mostrar senha'); });
  });
  // Carrossel das etapas (página inicial): indicadores, anterior/próxima, teclado e avanço automático pausável
  document.querySelectorAll('[data-carousel]').forEach(function (c) {
    var slides = c.querySelectorAll('.carousel-slide'), arts = c.querySelectorAll('.carousel-art'), dots = c.querySelectorAll('.carousel-dot');
    var orbits = c.querySelectorAll('[data-orbit]'), pause = c.querySelector('[data-pause]'), live = c.querySelector('.carousel-captions');
    var i = 0, stopped = window.matchMedia('(prefers-reduced-motion: reduce)').matches, inside = false;
    var ready = false;
    // Mostra a etapa n do carrossel (volta ao início depois da última).
    function show(n) {
      if (ready) c.classList.add('is-ready');
      i = (n + slides.length) % slides.length;
      slides.forEach(function (s, k) { s.hidden = k !== i; s.classList.toggle('is-active', k === i); });
      arts.forEach(function (a, k) { a.classList.toggle('is-active', k === i); });
      dots.forEach(function (d, k) { if (k === i) d.setAttribute('aria-current', 'true'); else d.removeAttribute('aria-current'); });
      orbits.forEach(function (o, k) { o.classList.toggle('is-lit', i === 2 || k === i); });
      c.setAttribute('data-active', String(i));
    }
    // Pausa ou retoma o avanço automático e troca o ícone do botão.
    function setStopped(v) {
      stopped = v;
      pause.classList.toggle('is-alt', stopped);
      pause.setAttribute('aria-label', stopped ? 'Retomar avanço automático' : 'Pausar avanço automático');
      live.setAttribute('aria-live', stopped ? 'polite' : 'off');
    }
    // Navegação manual (setas, indicadores, teclado): para o avanço automático.
    function manual(n) { setStopped(true); show(n); }
    c.querySelector('[data-prev]').addEventListener('click', function () { manual(i - 1); });
    c.querySelector('[data-next]').addEventListener('click', function () { manual(i + 1); });
    dots.forEach(function (d) { d.addEventListener('click', function () { manual(+d.getAttribute('data-go')); }); });
    pause.addEventListener('click', function () { setStopped(!stopped); });
    c.addEventListener('keydown', function (ev) {
      if (ev.key === 'ArrowLeft') { manual(i - 1); ev.preventDefault(); }
      if (ev.key === 'ArrowRight') { manual(i + 1); ev.preventDefault(); }
    });
    c.addEventListener('mouseenter', function () { inside = true; });
    c.addEventListener('mouseleave', function () { inside = false; });
    c.addEventListener('focusin', function () { inside = true; });
    c.addEventListener('focusout', function (ev) { inside = c.contains(ev.relatedTarget); });
    setInterval(function () { if (!stopped && !inside && !document.hidden) show(i + 1); }, 6000);
    setStopped(stopped); show(0); ready = true;
  });
  // Rótulos das colunas para a visualização em cartões no celular
  document.querySelectorAll('.table-scroll table').forEach(function (t) {
    var heads = Array.prototype.map.call(t.querySelectorAll('thead th'), function (th) { return th.textContent.trim(); });
    t.querySelectorAll('tbody tr').forEach(function (tr) { Array.prototype.forEach.call(tr.children, function (td, k) { if (!td.hasAttribute('data-label')) td.setAttribute('data-label', heads[k] || ''); }); });
  });
  // Confirmação antes de ações irreversíveis
  document.querySelectorAll('form[data-confirm]').forEach(function (f) { f.addEventListener('submit', function (ev) { if (!confirm(f.getAttribute('data-confirm'))) ev.preventDefault(); }); });
})();
</script>
</body>
</html>

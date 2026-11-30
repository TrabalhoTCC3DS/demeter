<?php
/**
 * TELA: Painel
 * Endereço: index.php?view=home
 * Quem acessa: doador, ONG e administrador (cada um vê o seu painel)
 *
 * Indicadores calculados do banco, pendências do perfil (solicitações a decidir, reservas, contas a
 * habilitar) e atalhos.
 */
$count = fn(string $sql, array $p = []) => (int)(fetch_one($sql, $p)['c'] ?? 0);
if ($me['role'] === 'DOADOR'):
    $stats = [
        ['package', 'Ofertas disponíveis', $count("SELECT COUNT(*) c FROM offers WHERE donor_id = ? AND status = 'DISPONIVEL'", [$me['id']])],
        ['clock', 'Reservadas / em retirada', $count("SELECT COUNT(*) c FROM offers WHERE donor_id = ? AND status IN ('RESERVADA','EM_RETIRADA','INCIDENTE')", [$me['id']]), 'blue'],
        ['inbox', 'Solicitações aguardando', $count("SELECT COUNT(*) c FROM requests r JOIN offers o ON o.id = r.offer_id WHERE o.donor_id = ? AND r.status = 'PENDENTE'", [$me['id']]), 'orange'],
        ['circle-check', 'Doações concluídas', $count("SELECT COUNT(*) c FROM receipts WHERE donor_id = ?", [$me['id']])],
    ];
    $pending = fetch_all("SELECT r.*, o.code AS offer_code, o.title, o.category, o.id AS offer_id, n.name AS ngo_name, rg.name AS ngo_region
        FROM requests r JOIN offers o ON o.id = r.offer_id JOIN users n ON n.id = r.ngo_id LEFT JOIN regions rg ON rg.id = n.region_id
        WHERE o.donor_id = ? AND r.status = 'PENDENTE' AND o.status = 'DISPONIVEL' ORDER BY r.created_at", [$me['id']]);
    $active = fetch_all("SELECT o.*, n.name AS ngo_name FROM offers o JOIN requests r ON r.offer_id = o.id AND r.status = 'APROVADA'
        JOIN users n ON n.id = r.ngo_id WHERE o.donor_id = ? AND o.status IN ('RESERVADA','EM_RETIRADA','INCIDENTE') ORDER BY o.pickup_end", [$me['id']]);
?>
<header class="page-header"><div><span class="eyebrow">Painel do doador</span><h1>Olá, <?= e($me['responsible']) ?>!</h1>
  <p>Publique excedentes próprios para consumo e acompanhe cada doação até o comprovante.</p></div>
  <a class="button" href="index.php?view=offer-form">+ Nova oferta</a></header>
<?php require __DIR__ . '/partials/stats.php'; ?>

<div class="section-head"><div><span class="eyebrow">Ação necessária</span><h2>Solicitações aguardando sua decisão</h2></div><a href="index.php?view=requests">Ver todas →</a></div>
<?php if (!$pending): ?><div class="empty-small">Nenhuma solicitação pendente no momento.</div><?php else: ?>
<div class="transaction-list"><?php foreach ($pending as $r): ?>
  <article class="transaction-card">
    <header><div><span class="code"><?= e($r['code']) ?> · <?= e($r['offer_code']) ?></span><h2><a href="index.php?view=offer&amp;id=<?= $r['offer_id'] ?>"><?= food_icon($r['category']) ?> <?= e($r['title']) ?></a></h2>
      <p><strong><?= e($r['ngo_name']) ?></strong> · <?= e($r['ngo_region'] ?? 'região não informada') ?> · <?= fmt_dt($r['created_at']) ?></p></div><?= badge('PENDENTE', REQUEST_STATUS) ?></header>
    <?php if ($r['message']): ?><p class="quote">“<?= e($r['message']) ?>”</p><?php endif; ?>
    <footer style="margin-top:14px"><span class="transaction-date">Ao aprovar, as demais solicitações desta oferta são encerradas.</span><?php require __DIR__ . '/partials/request_actions.php'; ?></footer>
  </article>
<?php endforeach; ?></div><?php endif; ?>

<div class="section-head"><div><span class="eyebrow">Em andamento</span><h2>Reservas e retiradas</h2></div></div>
<?php if (!$active): ?><div class="empty-small">Nenhuma reserva em andamento.</div><?php else: ?>
<div class="list"><?php foreach ($active as $o): ?>
  <a class="list-item" href="index.php?view=offer&amp;id=<?= $o['id'] ?>"><div><strong><?= food_icon($o['category']) ?> <?= e($o['title']) ?></strong><div class="meta"><?= e($o['code']) ?> · reservada para <?= e($o['ngo_name']) ?> · retirada até <?= fmt_dt($o['pickup_end']) ?></div><?= deadline_alert($o) ?></div><?= badge($o['status'], OFFER_STATUS) ?></a>
<?php endforeach; ?></div><?php endif; ?>

<div style="margin-top:26px"><?php require __DIR__ . '/partials/flow.php'; ?></div>
<section class="quick-grid">
  <a href="index.php?view=offer-form"><span>＋</span><strong>Publicar oferta</strong><small>Cadastrar um novo excedente</small></a>
  <a href="index.php?view=history"><span><?= icon('history') ?></span><strong>Histórico</strong><small>Doações e comprovantes</small></a>
  <a href="index.php?view=reports"><span><?= icon('chart-column') ?></span><strong>Relatórios</strong><small>Indicadores com dados reais</small></a>
</section>

<?php elseif ($me['role'] === 'ONG'):
    $available = search_offers($me, ['sort' => 'deadline']);
    $stats = [
        ['search', 'Ofertas disponíveis agora', count($available)],
        ['inbox', 'Solicitações pendentes', $count("SELECT COUNT(*) c FROM requests WHERE ngo_id = ? AND status = 'PENDENTE'", [$me['id']]), 'orange'],
        ['clock', 'Reservas aprovadas ativas', $count("SELECT COUNT(*) c FROM requests WHERE ngo_id = ? AND status = 'APROVADA'", [$me['id']]), 'blue'],
        ['circle-check', 'Doações recebidas', $count("SELECT COUNT(*) c FROM receipts WHERE ngo_id = ?", [$me['id']])],
    ];
    $active = fetch_all("SELECT o.*, d.name AS donor_name, r.code AS req_code FROM requests r JOIN offers o ON o.id = r.offer_id JOIN users d ON d.id = o.donor_id
        WHERE r.ngo_id = ? AND r.status = 'APROVADA' ORDER BY o.pickup_end", [$me['id']]);
?>
<header class="page-header"><div><span class="eyebrow">Painel da ONG</span><h1>Olá, <?= e($me['responsible']) ?>!</h1>
  <p>Encontre ofertas próximas, solicite a retirada e confirme o recebimento para gerar o comprovante.</p></div>
  <a class="button" href="index.php?view=offers"><?= icon('search') ?> Buscar ofertas</a></header>
<?php require __DIR__ . '/partials/stats.php'; ?>

<div class="section-head"><div><span class="eyebrow">Sua retirada</span><h2>Reservas aprovadas para você</h2></div><a href="index.php?view=requests">Minhas solicitações →</a></div>
<?php if (!$active): ?><div class="empty-small">Nenhuma reserva ativa no momento.</div><?php else: ?>
<div class="list"><?php foreach ($active as $o): ?>
  <a class="list-item" href="index.php?view=offer&amp;id=<?= $o['id'] ?>"><div><strong><?= food_icon($o['category']) ?> <?= e($o['title']) ?></strong><div class="meta"><?= e($o['code']) ?> · <?= e($o['donor_name']) ?> · retirada até <?= fmt_dt($o['pickup_end']) ?></div><?= deadline_alert($o) ?></div><?= badge($o['status'], OFFER_STATUS) ?></a>
<?php endforeach; ?></div><?php endif; ?>

<div class="section-head"><div><span class="eyebrow">Catálogo</span><h2>Prazos de retirada mais próximos</h2></div><a href="index.php?view=offers">Ver catálogo →</a></div>
<?php if (!$available): ?><div class="empty-small">Nenhuma oferta disponível no momento.</div><?php else: ?>
<section class="catalog-grid"><?php foreach (array_slice($available, 0, 3) as $o) require __DIR__ . '/partials/offer_card.php'; ?></section><?php endif; ?>
<div style="margin-top:26px"><?php require __DIR__ . '/partials/flow.php'; ?></div>

<?php else:
    $stats = [
        ['users', 'Contas aguardando habilitação', $count("SELECT COUNT(*) c FROM users WHERE status = 'PENDENTE'"), 'orange'],
        ['triangle-alert', 'Incidentes em aberto', $count("SELECT COUNT(*) c FROM incidents WHERE status <> 'RESOLVIDO'"), 'yellow'],
        ['search', 'Ofertas disponíveis', $count("SELECT COUNT(*) c FROM offers WHERE status = 'DISPONIVEL'")],
        ['circle-check', 'Doações concluídas', $count("SELECT COUNT(*) c FROM receipts")],
    ];
    $resets = fetch_all("SELECT p.*, u.name, u.email, u.id AS uid FROM password_reset_requests p JOIN users u ON u.id = p.user_id WHERE p.status = 'PENDENTE' ORDER BY p.id");
    $pendingUsers = fetch_all("SELECT * FROM users WHERE status = 'PENDENTE' ORDER BY created_at");
    $openInc = fetch_all("SELECT i.*, u.name AS reporter FROM incidents i JOIN users u ON u.id = i.reporter_id WHERE i.status <> 'RESOLVIDO' ORDER BY i.id");
?>
<header class="page-header"><div><span class="eyebrow">Administração</span><h1>Painel do administrador</h1><p>Habilite contas, trate incidentes e acompanhe a auditoria da plataforma.</p></div>
  <a class="button" href="index.php?view=admin-user-new">+ Criar conta</a></header>
<?php require __DIR__ . '/partials/stats.php'; ?>
<div class="grid2">
  <section><div class="section-head" style="margin-top:6px"><h2>Contas pendentes</h2><a href="index.php?view=admin-users&amp;status=PENDENTE">Ver contas →</a></div>
    <?php if (!$pendingUsers): ?><div class="empty-small">Nenhuma conta pendente.</div><?php endif; ?>
    <div class="list"><?php foreach ($pendingUsers as $u): ?><div class="list-item"><div><strong><?= e($u['name']) ?></strong><div class="meta"><?= e(ROLES[$u['role']]) ?> · <?= e($u['email']) ?></div></div>
      <form method="post"><?= form_action('admin_user_status') ?><input type="hidden" name="id" value="<?= $u['id'] ?>"><button class="button compact" name="status" value="ATIVO">Habilitar</button></form></div><?php endforeach; ?></div>
  </section>
  <section><div class="section-head" style="margin-top:6px"><h2>Incidentes em aberto</h2><a href="index.php?view=incidents">Ver incidentes →</a></div>
    <?php if (!$openInc): ?><div class="empty-small">Nenhum incidente em aberto.</div><?php endif; ?>
    <div class="list"><?php foreach ($openInc as $i): ?><a class="list-item" href="index.php?view=incident&amp;id=<?= $i['id'] ?>"><div><strong><?= e($i['code']) ?> · <?= e(INCIDENT_TYPES[$i['type']]) ?></strong><div class="meta">aberto por <?= e($i['reporter']) ?> em <?= fmt_dt($i['created_at']) ?></div></div><?= badge($i['status'], INCIDENT_STATUS) ?></a><?php endforeach; ?></div>
  </section>
</div>
<?php if ($resets): ?><div class="section-head"><h2>Pedidos de redefinição de senha</h2></div>
<div class="list"><?php foreach ($resets as $p): ?><div class="list-item"><div><strong><?= e($p['name']) ?></strong><div class="meta"><?= e($p['email']) ?> · pedido em <?= fmt_dt($p['created_at']) ?></div></div>
  <form method="post"><?= form_action('admin_reset_password') ?><input type="hidden" name="id" value="<?= $p['uid'] ?>"><button class="button compact">Gerar senha temporária</button></form></div><?php endforeach; ?></div>
<?php endif; ?>
<section class="quick-grid" style="margin-top:26px">
  <a href="index.php?view=offers"><span><?= icon('search') ?></span><strong>Moderar ofertas</strong><small>Todas as ofertas e situações</small></a>
  <a href="index.php?view=audit"><span><?= icon('scroll-text') ?></span><strong>Auditoria</strong><small>Eventos críticos e acessos negados</small></a>
  <a href="index.php?view=reports"><span><?= icon('chart-column') ?></span><strong>Relatórios</strong><small>Indicadores da plataforma</small></a>
</section>
<?php endif; ?>

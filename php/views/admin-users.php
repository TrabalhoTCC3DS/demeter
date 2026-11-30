<?php
/**
 * TELA: Contas
 * Endereço: index.php?view=admin-users
 * Quem acessa: administrador
 *
 * Lista contas com filtros; habilita, bloqueia e gera senha temporária. RF16, RN12.
 */
$status = $_GET['status'] ?? ''; $role = $_GET['role'] ?? ''; $q = trim($_GET['q'] ?? '');
$w = []; $p = [];
if (isset(USER_STATUS[$status])) { $w[] = 'u.status = ?'; $p[] = $status; }
if (isset(ROLES[$role])) { $w[] = 'u.role = ?'; $p[] = $role; }
if ($q !== '') { $w[] = '(u.name LIKE ? OR u.email LIKE ?)'; array_push($p, "%$q%", "%$q%"); }
$rows = fetch_all('SELECT u.*, r.name AS region, (SELECT COUNT(*) FROM password_reset_requests pr WHERE pr.user_id = u.id AND pr.status = \'PENDENTE\') AS reset_pending
    FROM users u LEFT JOIN regions r ON r.id = u.region_id' . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' ORDER BY u.id', $p);
?>
<header class="page-header"><div><span class="eyebrow">Administração</span><h1>Contas</h1><p>Analise os cadastros (CNPJ, endereço, responsável e declaração de boas práticas) antes de habilitar. A habilitação é um controle de acesso da plataforma e não equivale a fiscalização sanitária.</p></div>
  <a class="button" href="index.php?view=admin-user-new">+ Criar conta</a></header>
<nav class="tabs"><a href="index.php?view=admin-users" <?= $status === '' ? 'aria-current="page"' : '' ?>>Todas</a>
<?php foreach (USER_STATUS as $k => $l): ?><a href="index.php?view=admin-users&amp;status=<?= $k ?>" <?= $status === $k ? 'aria-current="page"' : '' ?>><?= $l ?></a><?php endforeach; ?></nav>
<form class="filter-bar" method="get"><input type="hidden" name="view" value="admin-users"><input type="hidden" name="status" value="<?= e($status) ?>">
  <div class="field wide search-field"><label for="q">Nome ou e-mail</label><span aria-hidden="true"><?= icon('search') ?></span><input id="q" name="q" value="<?= e($q) ?>"></div>
  <div class="field"><label for="role">Perfil</label><select id="role" name="role"><option value="">Todos</option><?php foreach (ROLES as $k => $l): ?><option value="<?= $k ?>" <?= $role === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
  <div class="actions"><button class="button compact">Filtrar</button></div></form>
<section class="table-card"><div class="table-scroll"><table><thead><tr><th>Conta</th><th>Perfil</th><th>E-mail</th><th>Região</th><th>Situação</th><th>Ações</th></tr></thead><tbody>
<?php foreach ($rows as $u): ?><tr>
  <td><strong><?= e($u['name']) ?></strong><small><?= e($u['code']) ?> · <?= e($u['responsible']) ?> · <?= e($u['phone']) ?></small>
    <?php if ($u['role'] !== 'ADMIN'): ?><small>CNPJ: <?= e($u['document'] ?: 'não informado') ?> · Declaração de boas práticas: <?= $u['good_practices_declared_at'] ? fmt_date($u['good_practices_declared_at']) : '<strong>não registrada</strong>' ?></small><?php endif; ?></td>
  <td><?= e(ROLES[$u['role']]) ?></td><td><?= e($u['email']) ?></td><td><?= e($u['region'] ?? '—') ?></td>
  <td><?= badge($u['status'], USER_STATUS) ?><?= $u['locked_until'] && $u['locked_until'] > now() ? ' <span class="status status-incidente">login travado</span>' : '' ?><?= $u['reset_pending'] ? ' <span class="status status-pendente">pediu nova senha</span>' : '' ?></td>
  <td><?php if ((int)$u['id'] !== (int)$me['id']): ?><div class="row-actions">
    <form method="post"><?= form_action('admin_user_status') ?><input type="hidden" name="id" value="<?= $u['id'] ?>">
      <?php if ($u['status'] !== 'ATIVO'): ?><button class="primary-mini" name="status" value="ATIVO"><?= $u['status'] === 'PENDENTE' ? 'Habilitar' : 'Desbloquear' ?></button>
      <?php else: ?><button class="danger" name="status" value="BLOQUEADO">Bloquear</button><?php endif; ?></form>
    <form method="post"><?= form_action('admin_reset_password') ?><input type="hidden" name="id" value="<?= $u['id'] ?>"><button>Gerar senha temporária</button></form>
  </div><?php else: ?><span class="small muted">sua conta</span><?php endif; ?></td></tr><?php endforeach; ?>
</tbody></table></div><?php if (!$rows): ?><div class="table-empty">Nenhuma conta encontrada.</div><?php endif; ?></section>

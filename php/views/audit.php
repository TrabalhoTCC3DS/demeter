<?php
/**
 * TELA: Auditoria
 * Endereço: index.php?view=audit
 * Quem acessa: administrador
 *
 * Lista os eventos críticos (quem, quando, o quê, resultado), com busca e filtro por resultado.
 * Os registros não podem ser alterados nem apagados (gatilhos no banco). RN06, RNF09.
 */
$q = trim($_GET['q'] ?? ''); $result = $_GET['result'] ?? '';
$w = []; $p = [];
if ($q !== '') { $w[] = '(a.action LIKE ? OR a.details LIKE ? OR u.name LIKE ? OR a.entity LIKE ?)'; array_push($p, "%$q%", "%$q%", "%$q%", "%$q%"); }
if (in_array($result, ['SUCESSO', 'FALHA', 'NEGADO'], true)) { $w[] = 'a.result = ?'; $p[] = $result; }
$rows = fetch_all('SELECT a.*, u.name AS actor, o.code AS offer_code FROM audit_log a LEFT JOIN users u ON u.id = a.actor_id LEFT JOIN offers o ON o.id = a.offer_id'
    . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' ORDER BY a.id DESC LIMIT 300', $p);
?>
<header class="page-header"><div><span class="eyebrow">Rastreabilidade</span><h1>Registro de auditoria</h1>
  <p>Eventos críticos com ator, data, entidade e resultado. O banco impede alteração ou exclusão destes registros. Exibindo os 300 mais recentes.</p></div></header>
<nav class="tabs"><?php foreach (['' => 'Todos', 'SUCESSO' => 'Sucesso', 'FALHA' => 'Falha', 'NEGADO' => 'Negado'] as $k => $l): ?><a href="index.php?view=audit&amp;result=<?= $k ?>&amp;q=<?= urlencode($q) ?>" <?= $result === $k ? 'aria-current="page"' : '' ?>><?= $l ?></a><?php endforeach; ?></nav>
<form class="filter-bar" method="get"><input type="hidden" name="view" value="audit"><input type="hidden" name="result" value="<?= e($result) ?>">
  <div class="field wide search-field"><label for="q">Ação, usuário ou detalhe</label><span aria-hidden="true"><?= icon('search') ?></span><input id="q" name="q" value="<?= e($q) ?>" placeholder="APROVADA, LOGIN, DOA-2026..."></div>
  <div class="actions"><button class="button compact">Pesquisar</button></div></form>
<section class="table-card"><div class="table-scroll"><table><thead><tr><th>#</th><th>Data</th><th>Ator</th><th>Ação</th><th>Entidade</th><th>Oferta</th><th>Resultado</th><th>Detalhes</th><th>IP</th></tr></thead><tbody>
<?php foreach ($rows as $a): ?><tr><td><?= $a['id'] ?></td><td><?= fmt_dt($a['created_at']) ?></td><td><?= e($a['actor'] ?? 'Sistema') ?></td><td><strong><?= e($a['action']) ?></strong><small><?= e(event_label($a['action']) !== $a['action'] ? event_label($a['action']) : '') ?></small></td>
  <td><?= e($a['entity']) ?><?= $a['entity_id'] ? ' #' . $a['entity_id'] : '' ?></td><td><?= $a['offer_code'] ? '<a href="index.php?view=offer&amp;id=' . $a['offer_id'] . '">' . e($a['offer_code']) . '</a>' : '—' ?></td>
  <td><span class="status status-<?= strtolower($a['result']) ?>"><?= e($a['result']) ?></span></td><td class="details"><?= e(mb_strimwidth((string)$a['details'], 0, 160, '…')) ?></td><td><?= e($a['ip']) ?></td></tr><?php endforeach; ?>
</tbody></table></div><?php if (!$rows): ?><div class="table-empty">Nenhum registro encontrado.</div><?php endif; ?></section>

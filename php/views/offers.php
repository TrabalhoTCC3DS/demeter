<?php
/**
 * TELA: Catálogo de ofertas
 * Endereço: index.php?view=offers
 * Quem acessa: ONG (busca e solicita) e administrador (moderação)
 *
 * Só ofertas disponíveis e dentro do prazo. Filtros por palavra, categoria, conservação, região,
 * distância, validade, unidade e quantidade. Os cartões mostram a região, nunca o endereço. RF03,
 * RF04, RN07.
 */
$f = array_map(fn($v) => is_string($v) ? trim($v) : '', $_GET);
if ($me['role'] === 'ONG'):
    $rows = search_offers($me, $f);
    $home = $me['region_id'] ? fetch_one('SELECT name FROM regions WHERE id = ?', [$me['region_id']]) : null;
    $filtered = count(array_filter(array_diff_key($f, ['view' => 1, 'sort' => 1]), fn($v) => $v !== ''));
?>
<header class="page-header"><div><span class="eyebrow">ONG receptora</span><h1>Catálogo de alimentos</h1>
  <p>Somente ofertas disponíveis e dentro do prazo de retirada aparecem aqui. O endereço completo é liberado após a aprovação.</p></div></header>
<form class="filter-bar" method="get" aria-label="Filtros de ofertas">
  <input type="hidden" name="view" value="offers">
  <div class="field wide search-field"><label for="q">Pesquisar</label><span aria-hidden="true"><?= icon('search') ?></span><input id="q" name="q" value="<?= e($f['q'] ?? '') ?>" placeholder="Alimento, categoria ou descrição"></div>
  <div class="field"><label for="category">Categoria</label><select id="category" name="category"><option value="">Todas as categorias</option>
    <?php foreach (CATEGORIES as $c): ?><option <?= ($f['category'] ?? '') === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select></div>
  <div class="field"><label for="conservation">Conservação</label><select id="conservation" name="conservation"><option value="">Toda conservação</option>
    <?php foreach (CONSERVATION as $k => $c): ?><option value="<?= $k ?>" <?= ($f['conservation'] ?? '') === $k ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select></div>
  <div class="field"><label for="region_id">Bairro ou cidade</label><select id="region_id" name="region_id"><option value="">Todas as regiões</option>
    <?= region_select_options($f['region_id'] ?? '') ?></select></div>
  <div class="field"><label for="max_km">Distância máxima</label><select id="max_km" name="max_km" <?= $home ? '' : 'disabled' ?>><option value="">Qualquer distância</option>
    <?php foreach ([2, 5, 10, 20, 50, 100] as $km): ?><option value="<?= $km ?>" <?= ($f['max_km'] ?? '') == $km ? 'selected' : '' ?>>até <?= $km ?> km</option><?php endforeach; ?></select></div>
  <div class="field"><label for="valid_until">Validade até pelo menos</label><input id="valid_until" type="date" name="valid_until" value="<?= e($f['valid_until'] ?? '') ?>"></div>
  <div class="field"><label for="unit">Unidade</label><select id="unit" name="unit"><option value="">Todas</option>
    <?php foreach (UNITS as $u): ?><option <?= ($f['unit'] ?? '') === $u ? 'selected' : '' ?>><?= e($u) ?></option><?php endforeach; ?></select></div>
  <div class="field"><label for="min_qty">Quantidade mínima</label><input id="min_qty" type="number" min="0" step="0.01" name="min_qty" value="<?= e($f['min_qty'] ?? '') ?>" placeholder="Ex.: 10"></div>
  <div class="field"><label for="sort">Ordenar por</label><select id="sort" name="sort">
    <?php foreach (['deadline' => 'Prazo mais próximo', 'distance' => 'Menor distância', 'recent' => 'Mais recentes'] as $k => $l): ?><option value="<?= $k ?>" <?= ($f['sort'] ?? 'deadline') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
  <div class="actions"><button class="button compact" type="submit">Filtrar</button><a class="button button-secondary compact" href="index.php?view=offers">Limpar filtros</a></div>
</form>
<div class="results-line"><span><strong><?= count($rows) ?> oferta(s)</strong> encontrada(s)<?= $filtered ? ' com os filtros aplicados' : '' ?></span>
  <span><?= $home ? icon('map-pin') . ' Distância aproximada em linha reta a partir do centro de ' . e($home['name']) . ' — sem GPS e sem mapa.' : 'Cadastre seu bairro em “Minha conta” para ver a distância aproximada.' ?></span></div>
<?php if (!$rows): ?><div class="empty-state"><span aria-hidden="true"><?= icon('search') ?></span><h3>Nenhuma oferta encontrada</h3><p>Altere os filtros ou aguarde novas ofertas dos doadores.</p></div>
<?php else: ?><section class="catalog-grid"><?php foreach ($rows as $o) require __DIR__ . '/partials/offer_card.php'; ?></section><?php endif; ?>

<?php else: /* Administrador: todas as ofertas */
    $where = []; $p = [];
    if (isset(OFFER_STATUS[$f['status'] ?? ''])) { $where[] = 'o.status = ?'; $p[] = $f['status']; }
    if (($f['q'] ?? '') !== '') { $where[] = '(o.code LIKE ? OR o.title LIKE ? OR d.name LIKE ?)'; array_push($p, "%{$f['q']}%", "%{$f['q']}%", "%{$f['q']}%"); }
    $rows = fetch_all('SELECT o.*, d.name AS donor_name, r.name AS region FROM offers o JOIN users d ON d.id = o.donor_id JOIN regions r ON r.id = o.region_id'
        . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY o.id DESC LIMIT 300', $p);
?>
<header class="page-header"><div><span class="eyebrow">Moderação</span><h1>Todas as ofertas</h1><p>Consulte qualquer oferta da plataforma. O acesso a dados restritos fica registrado na auditoria.</p></div></header>
<nav class="tabs" aria-label="Filtrar por situação"><a href="index.php?view=offers" <?= ($f['status'] ?? '') === '' ? 'aria-current="page"' : '' ?>>Todas</a>
<?php foreach (OFFER_STATUS as $k => $l): ?><a href="index.php?view=offers&amp;status=<?= $k ?>" <?= ($f['status'] ?? '') === $k ? 'aria-current="page"' : '' ?>><?= $l ?></a><?php endforeach; ?></nav>
<form class="filter-bar" method="get"><input type="hidden" name="view" value="offers"><input type="hidden" name="status" value="<?= e($f['status'] ?? '') ?>">
  <div class="field wide search-field"><label for="q">Código, alimento ou doador</label><span aria-hidden="true"><?= icon('search') ?></span><input id="q" name="q" value="<?= e($f['q'] ?? '') ?>"></div>
  <div class="actions"><button class="button compact">Pesquisar</button></div></form>
<section class="table-card"><div class="table-scroll"><table><thead><tr><th>Oferta</th><th>Doador</th><th>Região</th><th>Quantidade</th><th>Retirada até</th><th>Situação</th></tr></thead><tbody>
<?php foreach ($rows as $o): ?><tr><td><a href="index.php?view=offer&amp;id=<?= $o['id'] ?>"><strong><?= e($o['title']) ?></strong></a><small><?= e($o['code']) ?> · <?= e($o['category']) ?></small></td><td><?= e($o['donor_name']) ?></td><td><?= e($o['region']) ?></td>
  <td><?= fmt_qty($o['quantity']) ?> <?= e($o['unit']) ?></td><td><?= fmt_dt($o['pickup_end']) ?></td><td><?= badge($o['status'], OFFER_STATUS) ?></td></tr><?php endforeach; ?>
</tbody></table></div><?php if (!$rows): ?><div class="table-empty">Nenhuma oferta.</div><?php endif; ?></section>
<?php endif; ?>

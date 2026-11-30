<?php
/**
 * TELA: Relatórios e painel de impacto
 * Endereço: index.php?view=reports
 * Quem acessa: doador, ONG e administrador (cada um vê só o seu escopo)
 *
 * Indicadores do período calculados só com dados registrados, gráficos de doações concluídas por mês e
 * por categoria e exportação em CSV. RF15, RN08.
 */
$from = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['from'] ?? '') ? $_GET['from'] : date('Y-m-01');
$to = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['to'] ?? '') ? $_GET['to'] : date('Y-m-d');
if ($from > $to) [$from, $to] = [$to, $from];
$rep = build_report($me, $from, $to);

if (($_GET['export'] ?? '') === 'csv') {
    audit((int)$me['id'], 'RELATORIO_EXPORTADO', 'report', null, null, ['de' => $from, 'ate' => $to]);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="demeter-doacoes-' . $from . '-a-' . $to . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['comprovante', 'recebido_em', 'doador', 'ong', 'alimento', 'categoria', 'qtd_ofertada', 'qtd_recebida', 'unidade'], ';');
    foreach ($rep['receipts'] as $c) fputcsv($out, [$c['code'], $c['received_at'], $c['donor_name'], $c['ngo_name'], $c['food_title'], $c['category'],
        fmt_qty($c['quantity_offered']), fmt_qty($c['quantity_received']), $c['unit']], ';');
    fclose($out);
    return;
}
$scope = ['ADMIN' => 'toda a plataforma', 'DOADOR' => 'somente as suas ofertas', 'ONG' => 'somente as solicitações e recebimentos da sua organização'][$me['role']];
?>
<header class="page-header"><div><span class="eyebrow">Indicadores reais</span><h1>Relatórios</h1>
  <p>Calculados diretamente do banco de dados para <?= e($scope) ?>. Nenhum número é estimado.</p></div>
  <a class="button button-secondary" href="index.php?view=reports&amp;from=<?= e($from) ?>&amp;to=<?= e($to) ?>&amp;export=csv">⤓ Exportar CSV</a></header>
<form class="filter-bar" method="get"><input type="hidden" name="view" value="reports">
  <div class="field"><label for="from">De</label><input id="from" type="date" name="from" value="<?= e($from) ?>"></div>
  <div class="field"><label for="to">Até</label><input id="to" type="date" name="to" value="<?= e($to) ?>"></div>
  <div class="actions"><button class="button compact">Atualizar período</button></div>
</form>

<?php
// Painel de impacto: gráficos em SVG gerados aqui mesmo (sem bibliotecas), só com comprovantes emitidos.
$monthNames = ['01' => 'jan', '02' => 'fev', '03' => 'mar', '04' => 'abr', '05' => 'mai', '06' => 'jun', '07' => 'jul', '08' => 'ago', '09' => 'set', '10' => 'out', '11' => 'nov', '12' => 'dez'];
$mm = $rep['monthly_concluded']; $mMax = max(1, max($mm)); $mTotal = array_sum($mm);
$cat = $rep['received_by_category']; $cMax = max(1, $cat ? max(array_column($cat, 'n')) : 1);
$monthLabel = fn(string $ym): string => $monthNames[substr($ym, 5, 2)] . '/' . substr($ym, 2, 2);
?>
<div class="section-head"><div><span class="eyebrow">Painel de impacto</span><h2>O que já foi entregue</h2></div><span class="small muted">Somente doações com recebimento confirmado e comprovante emitido.</span></div>
<div class="grid2 impact-grid">
<section class="card"><h2>Doações concluídas por mês</h2>
  <p class="small muted">Últimos 6 meses até <?= fmt_date($to) ?> · total <?= $mTotal ?></p>
  <?php if ($mTotal): $W = 520; $H = 220; $left = 12; $base = 186; $top = 26; $slot = ($W - 2 * $left) / 6; $bw = min(46, $slot * 0.5); ?>
  <svg class="chart" viewBox="0 0 <?= $W ?> <?= $H ?>" role="img" aria-label="Doações concluídas por mês: <?= e(implode('; ', array_map(fn($k, $v) => $monthLabel($k) . ' ' . $v, array_keys($mm), $mm))) ?>">
    <line x1="<?= $left ?>" x2="<?= $W - $left ?>" y1="<?= $base ?>" y2="<?= $base ?>" class="chart-axis"/>
    <?php $i = 0; foreach ($mm as $ym => $n): $x = $left + $slot * $i + ($slot - $bw) / 2; $h = $n ? max(4, ($base - $top) * $n / $mMax) : 0; $y = $base - $h; $r = min(4, $h); ?>
      <g class="chart-bar"><title><?= $monthLabel($ym) ?>: <?= $n ?> doaç<?= $n === 1 ? 'ão concluída' : 'ões concluídas' ?></title>
        <rect x="<?= round($x - 6, 1) ?>" y="<?= $top - 8 ?>" width="<?= round($bw + 12, 1) ?>" height="<?= $base - $top + 8 ?>" class="chart-hit"/>
        <?php if ($h): ?><path d="M<?= round($x, 1) ?>,<?= $base ?>V<?= round($y + $r, 1) ?>q0,-<?= $r ?> <?= $r ?>,-<?= $r ?>h<?= round($bw - 2 * $r, 1) ?>q<?= $r ?>,0 <?= $r ?>,<?= $r ?>V<?= $base ?>z" class="chart-fill"/>
        <text x="<?= round($x + $bw / 2, 1) ?>" y="<?= round($y - 8, 1) ?>" class="chart-value"><?= $n ?></text><?php endif; ?>
        <text x="<?= round($x + $bw / 2, 1) ?>" y="<?= $base + 22 ?>" class="chart-label"><?= $monthLabel($ym) ?></text></g>
    <?php $i++; endforeach; ?>
  </svg>
  <?php else: ?><p class="chart-empty">Nenhuma doação concluída nos últimos 6 meses.</p><?php endif; ?>
  <details class="chart-data"><summary>Ver dados em tabela</summary><table><thead><tr><th>Mês</th><th>Doações concluídas</th></tr></thead><tbody>
    <?php foreach ($mm as $ym => $n): ?><tr><td><?= $monthLabel($ym) ?></td><td><?= $n ?></td></tr><?php endforeach; ?></tbody></table></details>
</section>
<section class="card"><h2>Recebido no período, por categoria</h2>
  <p class="small muted"><?= fmt_date($from) ?> a <?= fmt_date($to) ?> · barras = número de doações; quantidades por unidade, sem somar unidades diferentes</p>
  <?php if ($cat): ?><div class="hbars">
    <?php foreach ($cat as $row): ?>
      <div class="hbar" title="<?= e($row['category']) ?>: <?= $row['n'] ?> doação(ões), <?= fmt_qty($row['total']) ?> <?= e($row['unit']) ?>">
        <span class="hbar-label"><?= food_icon($row['category']) ?> <?= e($row['category']) ?></span>
        <span class="hbar-track"><span style="width:<?= max(4, round($row['n'] / $cMax * 100)) ?>%"></span></span>
        <span class="hbar-value"><strong><?= $row['n'] ?></strong> · <?= fmt_qty($row['total']) ?> <?= e($row['unit']) ?></span>
      </div>
    <?php endforeach; ?></div>
  <?php else: ?><p class="chart-empty">Nenhuma doação concluída no período.</p><?php endif; ?>
</section>
</div>

<?php if ($me['role'] !== 'ONG'): $s = $rep['offers_by_status'];
  $stats = [['package', 'Ofertas publicadas', $rep['published']], ['circle-check', 'Doações concluídas', $s['CONCLUIDA']], ['percent', 'Taxa de conclusão', fmt_pct($rep['completion_rate'])],
    ['timer', 'Taxa de expiração', fmt_pct($rep['expiration_rate']), 'yellow'], ['circle-x', 'Taxa de cancelamento', fmt_pct($rep['cancel_rate']), 'orange'],
    ['clock', 'Tempo médio até 1ª solicitação', fmt_hours($rep['avg_hours_first_request']), 'blue'], ['clock', 'Tempo médio até conclusão', fmt_hours($rep['avg_hours_conclusion']), 'blue'],
    ['hand-heart', 'ONGs com doação concluída', $rep['active_ngos']]];
  require __DIR__ . '/partials/stats.php'; ?>
<div class="grid2">
<section class="card"><h2>Ofertas publicadas no período, por situação atual</h2>
  <?php $max = max(1, max($s)); ?>
  <div class="bars"><?php foreach ($s as $k => $n): ?>
    <div class="bar-row"><span><?= OFFER_STATUS[$k] ?></span><span class="bar"><span style="width:<?= round($n / $max * 100) ?>%"></span></span><strong><?= $n ?></strong></div>
  <?php endforeach; ?></div></section>
<section class="card"><h2>Por categoria</h2>
  <div class="table-scroll"><table><thead><tr><th>Categoria</th><th>Publicadas</th><th>Concluídas</th><th>Expiradas</th><th>Canceladas</th></tr></thead><tbody>
  <?php foreach ($rep['by_category'] as $c): ?><tr><td><?= food_icon($c['category']) ?> <?= e($c['category']) ?></td><td><?= $c['published'] ?></td><td><?= $c['concluded'] ?></td><td><?= $c['expired'] ?></td><td><?= $c['cancelled'] ?></td></tr><?php endforeach; ?>
  </tbody></table><?php if (!$rep['by_category']): ?><p class="muted">Sem ofertas no período.</p><?php endif; ?></div></section>
</div>
<?php else: $s = $rep['requests_by_status'];
  $stats = [['inbox', 'Solicitações feitas', $rep['requests_total']], ['circle-check', 'Aprovadas', $s['APROVADA'] + $s['CONCLUIDA']], ['circle-x', 'Recusadas', $s['RECUSADA'], 'orange'],
    ['percent', 'Taxa de aprovação', fmt_pct($rep['approval_rate'])], ['hand-heart', 'Doações recebidas', $rep['concluded']], ['clock', 'Tempo médio publicação → recebimento', fmt_hours($rep['avg_hours_conclusion']), 'blue']];
  require __DIR__ . '/partials/stats.php'; ?>
<?php endif; ?>

<div class="grid2" style="margin-top:18px">
<section class="card"><h2>Quantidade recebida (por unidade)</h2>
  <p class="small muted">Unidades diferentes não são somadas entre si.</p>
  <div class="table-scroll"><table><thead><tr><th>Unidade</th><th>Total recebido</th><th>Doações</th></tr></thead><tbody>
  <?php foreach ($rep['quantity_by_unit'] as $q): ?><tr><td><?= e($q['unit']) ?></td><td><strong><?= fmt_qty($q['total']) ?></strong></td><td><?= $q['n'] ?></td></tr><?php endforeach; ?>
  </tbody></table><?php if (!$rep['quantity_by_unit']): ?><p class="muted">Nenhuma doação concluída no período.</p><?php endif; ?></div></section>
<section class="card"><h2><?= $me['role'] === 'ONG' ? 'Doadores' : 'Organizações atendidas' ?></h2>
  <div class="table-scroll"><table><thead><tr><th>Nome</th><th>Doações concluídas</th></tr></thead><tbody>
  <?php foreach ($rep['by_partner'] as $pp): ?><tr><td><?= e($pp['partner']) ?></td><td><?= $pp['n'] ?></td></tr><?php endforeach; ?>
  </tbody></table><?php if (!$rep['by_partner']): ?><p class="muted">Sem dados no período.</p><?php endif; ?></div></section>
</div>

<div class="section-head"><h2>Doações concluídas no período</h2></div>
<section class="table-card"><div class="table-scroll"><table><thead><tr><th>Comprovante</th><th>Recebido em</th><th>Doador</th><th>ONG</th><th>Alimento</th><th>Recebido</th></tr></thead><tbody>
<?php foreach ($rep['receipts'] as $c): ?><tr><td><a href="index.php?view=receipt&amp;code=<?= e($c['code']) ?>"><?= e($c['code']) ?></a></td><td><?= fmt_dt($c['received_at']) ?></td><td><?= e($c['donor_name']) ?></td><td><?= e($c['ngo_name']) ?></td><td><?= e($c['food_title']) ?></td><td><?= fmt_qty($c['quantity_received']) ?> <?= e($c['unit']) ?></td></tr><?php endforeach; ?>
</tbody></table></div><?php if (!$rep['receipts']): ?><div class="table-empty">Nenhuma doação concluída no período.</div><?php endif; ?></section>

<section class="card" style="margin-top:18px"><h2>Critérios de cálculo</h2><ul class="criteria">
  <li><strong>Período:</strong> <?= fmt_date($from) ?> a <?= fmt_date($to) ?>. Ofertas são contadas pela data de publicação; doações concluídas pela data de confirmação do recebimento.</li>
  <li><strong>Doação concluída:</strong> somente com confirmação de recebimento pela ONG e comprovante emitido. Ofertas canceladas ou expiradas nunca contam como doação (RN08).</li>
  <li><strong>Taxas:</strong> concluídas, expiradas ou canceladas ÷ ofertas publicadas no período × 100. “—” indica que não há base para cálculo.</li>
  <li><strong>Tempos médios:</strong> 1ª solicitação − publicação; confirmação do recebimento − publicação.</li>
  <li><strong>Quantidades:</strong> soma das quantidades confirmadas nos comprovantes, separada por unidade (sem conversão).</li>
  <li>Pessoas alcançadas não são estimadas pelo sistema.</li>
</ul></section>

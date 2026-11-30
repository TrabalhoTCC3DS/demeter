<?php
/**
 * TELA: Notificações
 * Endereço: index.php?view=notifications
 * Quem acessa: todos os perfis logados
 *
 * Avisos internos de cada etapa (solicitação, decisão, retirada, conclusão, prazos, incidentes). RF13.
 */
?>
<?php $rows = fetch_all('SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 200', [$me['id']]); $unread = unread_count($me); ?>
<header class="page-header"><div><span class="eyebrow">Avisos</span><h1>Notificações</h1><p>Solicitações, decisões, retiradas, conclusões, expirações e incidentes que envolvem você.</p></div>
<?php if ($unread): ?><form method="post"><?= form_action('read_all_notifications') ?><button class="button button-secondary">Marcar todas como lidas (<?= $unread ?>)</button></form><?php endif; ?></header>
<?php if (!$rows): ?><div class="empty-state"><span aria-hidden="true"><?= icon('bell') ?></span><h3>Nenhuma notificação</h3><p>Os avisos aparecerão aqui quando houver movimentação.</p></div><?php endif; ?>
<section class="timeline-cards">
<?php foreach ($rows as $n): ?>
  <article><span class="dot<?= $n['read_at'] ? '' : ' orange' ?>" aria-hidden="true"></span>
    <div class="list-item <?= $n['read_at'] ? 'read' : 'unread' ?>">
      <div><?= $n['read_at'] ? '' : '<span class="status status-pendente">Nova</span> ' ?><?= e($n['message']) ?><div class="meta"><?= fmt_dt($n['created_at']) ?></div></div>
      <form method="post"><?= form_action('read_notification') ?><input type="hidden" name="id" value="<?= $n['id'] ?>"><button class="button button-secondary compact"><?= $n['link'] ? 'Abrir' : 'Marcar como lida' ?></button></form>
    </div></article>
<?php endforeach; ?>
</section>

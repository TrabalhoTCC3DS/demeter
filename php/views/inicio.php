<?php
/**
 * TELA: Página inicial pública
 * Endereço: index.php?view=inicio
 * Quem acessa: visitantes (sem login)
 *
 * Apresenta o problema, o fluxo da doação num carrossel de três etapas, os públicos e os cuidados da
 * plataforma. Não mostra ofertas nem números inventados.
 */
?>
<section class="hero page-shell" id="inicio">
  <div class="hero-copy">
    <span class="eyebrow">Rede local de doação planejada de alimentos</span>
    <h1>Excedente de alimentos <em>chega a quem precisa.</em></h1>
    <p>Estabelecimentos publicam excedentes que declaram próprios para consumo, e ONGs habilitadas solicitam a retirada com reserva controlada, rastreabilidade e comprovante de recebimento.</p>
    <div class="hero-actions">
      <?php if (ALLOW_PUBLIC_REGISTRATION): ?>
      <a class="button" href="index.php?view=register&amp;tipo=DOADOR"><?= icon('heart') ?> Quero doar alimentos</a>
      <a class="button button-secondary" href="index.php?view=register&amp;tipo=ONG"><?= icon('hand-heart') ?> Sou uma ONG</a>
      <?php else: ?><a class="button" href="index.php?view=login">Entrar na plataforma</a><?php endif; ?>
    </div>
    <div class="trust-note"><span class="trust-icon"><?= icon('check') ?></span><span><strong>Cada etapa fica registrada.</strong><br>Reserva única por oferta, histórico imutável e endereço protegido até a aprovação.</span></div>
  </div>
  <div class="hero-visual hero-carousel" data-carousel role="region" aria-roledescription="carrossel" aria-label="Etapas de uma doação no Deméter">
    <div class="carousel-stage" aria-hidden="true">
      <span class="orbit orbit-left" data-orbit="0"><span>COMÉRCIO</span><strong>Doador</strong></span>
      <div class="food-halo">
        <div class="carousel-art is-active" data-art="0">
          <div class="food-box"><div class="food-row"><span class="food-chip c-wheat"><?= icon('croissant') ?></span><span class="food-chip c-orange"><?= icon('carrot') ?></span><span class="food-chip c-red"><?= icon('package-open') ?></span></div><div class="food-row second"><span class="food-chip c-green"><?= icon('apple') ?></span><span class="food-chip c-blue"><?= icon('milk') ?></span><span class="food-chip c-cream"><?= icon('wheat') ?></span></div><div class="box-front"><span><?= icon('heart') ?></span><?= e(mb_strtoupper(APP_NAME)) ?><br><small>DOAR TRANSFORMA</small></div></div>
        </div>
        <div class="carousel-art" data-art="1">
          <div class="art-card">
            <div class="art-search"><?= icon('search') ?> <span>Busca por categoria e bairro</span></div>
            <div class="art-offer"><span class="art-emoji"><?= icon('croissant') ?></span><div><strong>Pães do dia</strong><small>Bela Vista · bairro próximo</small></div></div>
            <div class="art-pill"><?= icon('check') ?> Reservada para a ONG</div>
          </div>
        </div>
        <div class="carousel-art" data-art="2">
          <div class="art-card art-receipt">
            <span class="art-seal"><?= icon('check') ?></span>
            <strong>Comprovante de doação</strong>
            <small>Recebimento confirmado pela ONG</small>
            <i></i><i></i><i class="short"></i>
            <small class="art-hash">Código de integridade SHA-256</small>
          </div>
        </div>
      </div>
      <span class="orbit orbit-right" data-orbit="1"><span>ONG</span><strong>Receptora</strong></span>
    </div>
    <div class="carousel-panel">
      <div class="carousel-captions" aria-live="polite">
        <?php foreach ([
            ['Comércio publica o excedente', 'O estabelecimento informa alimento, quantidade, validade, conservação e janela de retirada.'],
            ['ONG encontra e solicita a reserva', 'A ONG filtra por categoria, bairro e distância e solicita; ao aprovar, o doador reserva a oferta só para ela.'],
            ['Retirada confirmada e comprovante gerado', 'Depois da retirada, a ONG confirma o recebimento e o sistema emite o comprovante com código de integridade.'],
        ] as $i => [$t, $d]): ?>
        <div class="carousel-slide<?= $i === 0 ? ' is-active' : '' ?>" id="etapa-<?= $i + 1 ?>" role="group" aria-roledescription="etapa" aria-label="<?= $i + 1 ?> de 3: <?= e($t) ?>"<?= $i ? ' hidden' : '' ?>>
          <span class="eyebrow">Etapa <?= $i + 1 ?> de 3</span>
          <h2><?= e($t) ?></h2>
          <p><?= e($d) ?></p>
        </div>
        <?php endforeach; ?>
      </div>
      <div class="carousel-controls">
        <button type="button" class="carousel-arrow" data-prev aria-controls="etapa-1 etapa-2 etapa-3" aria-label="Etapa anterior"><?= icon('chevron-left') ?></button>
        <div class="carousel-dots" role="group" aria-label="Escolher etapa">
          <?php for ($i = 0; $i < 3; $i++): ?><button type="button" class="carousel-dot" data-go="<?= $i ?>" aria-controls="etapa-<?= $i + 1 ?>" aria-label="Ir para a etapa <?= $i + 1 ?>"<?= $i === 0 ? ' aria-current="true"' : '' ?>></button><?php endfor; ?>
        </div>
        <button type="button" class="carousel-arrow" data-next aria-controls="etapa-1 etapa-2 etapa-3" aria-label="Próxima etapa"><?= icon('chevron-right') ?></button>
        <button type="button" class="carousel-pause" data-pause aria-label="Pausar avanço automático"><?= icon('pause', 'ic-main') ?><?= icon('play', 'ic-alt') ?></button>
      </div>
    </div>
  </div>
</section>

<section class="steps-band page-shell" id="como-funciona">
  <div class="section-intro"><span class="eyebrow">Fluxo completo</span><h2>Como funciona</h2></div>
  <div class="steps-grid">
    <?php foreach ([
        ['01', 'Doador publica', 'Informa alimento, quantidade, validade, conservação e janela de retirada.'],
        ['02', 'ONG solicita', 'Busca por categoria, bairro e distância e pede a retirada da oferta.'],
        ['03', 'Doador aprova', 'A oferta fica reservada só para aquela ONG; o endereço é liberado.'],
        ['04', 'Recebimento confirmado', 'Após a retirada, a ONG confirma e o comprovante é emitido.'],
    ] as [$n, $t, $p]): ?>
      <article class="step-card"><span class="step-number"><?= $n ?></span><div><h3><?= $t ?></h3><p><?= $p ?></p></div></article>
    <?php endforeach; ?>
  </div>
</section>

<section class="dual-section page-shell" id="publicos">
  <article class="audience-card donor-card"><span class="audience-icon" aria-hidden="true"><?= icon('store') ?></span><span class="eyebrow">Para estabelecimentos</span>
    <h2>Doe o excedente com controle</h2>
    <p>Publique ofertas, escolha qual ONG atender, acompanhe a retirada e guarde o comprovante de cada doação.</p>
    <?php if (ALLOW_PUBLIC_REGISTRATION): ?><a href="index.php?view=register&amp;tipo=DOADOR">Solicitar cadastro como doador →</a><?php endif; ?></article>
  <article class="audience-card ong-card"><span class="audience-icon" aria-hidden="true"><?= icon('hand-heart') ?></span><span class="eyebrow">Para organizações</span>
    <h2>Encontre alimentos perto de você</h2>
    <p>Filtre ofertas disponíveis, solicite a retirada e confirme o recebimento para manter o histórico da organização.</p>
    <?php if (ALLOW_PUBLIC_REGISTRATION): ?><a href="index.php?view=register&amp;tipo=ONG">Solicitar cadastro como ONG →</a><?php endif; ?></article>
</section>

<section class="rules-band page-shell">
  <div><strong><?= icon('lock') ?> Dados protegidos</strong><p>Endereço completo e telefone só aparecem para a ONG aprovada, durante a retirada (LGPD).</p></div>
  <div><strong><?= icon('timer') ?> Ofertas com prazo</strong><p>Quando a janela de retirada termina, a oferta expira automaticamente e sai da busca.</p></div>
  <div><strong><?= icon('chart-column') ?> Indicadores reais</strong><p>Os relatórios usam somente doações concluídas e registradas no sistema — nenhum número estimado.</p></div>
  <div><strong><?= icon('badge-check') ?> Participantes habilitados</strong><p>Doadores e ONGs com CNPJ só acessam após análise do administrador da plataforma.</p></div>
  <div><strong><?= icon('triangle-alert') ?> Boas práticas</strong><p>Validade, conservação, armazenamento e transporte devem ser respeitados por quem doa e por quem recebe.</p></div>
  <div><strong><?= icon('info') ?> Sem certificação automática</strong><p>A plataforma registra as declarações do doador, mas não certifica a segurança sanitária dos alimentos.</p></div>
</section>

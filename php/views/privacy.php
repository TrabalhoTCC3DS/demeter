<?php
/**
 * TELA: Privacidade e LGPD
 * Endereço: index.php?view=privacy
 * Quem acessa: todos
 *
 * Explica quais dados são coletados, para quê, quem vê o endereço e o telefone e como pedir correção
 * ou exclusão. RNF02.
 */
?>
<div class="<?= $me ? '' : 'page-shell' ?>" style="<?= $me ? '' : 'padding:40px 0 60px' ?>">
<header class="page-header"><div><span class="eyebrow">LGPD</span><h1>Privacidade e proteção de dados</h1><p>Os dados são usados apenas para intermediar doações de alimentos entre estabelecimentos doadores e organizações receptoras.</p></div></header>
<div class="grid2">
  <section class="card prose"><h2>Quais dados coletamos</h2><ul>
    <li>Nome da instituição, pessoa responsável, e-mail, telefone, CNPJ (opcional), endereço institucional e bairro.</li>
    <li>Dados das ofertas, solicitações, retiradas e comprovantes.</li>
    <li>Registros de auditoria (ação, data, endereço IP) para segurança e rastreabilidade.</li></ul>
    <h2>Localização</h2><p>A distância é estimada entre os centros dos bairros cadastrados. Não usamos GPS nem mapa.</p>
    <h2>Beneficiários</h2><p>A plataforma não coleta nem publica dados de beneficiários finais.</p></section>
  <section class="card prose"><h2>Quem vê o quê</h2><ul>
    <li>Nas buscas, ONGs veem apenas o <strong>bairro</strong> e a distância aproximada da oferta — nunca o endereço completo ou telefone.</li>
    <li>Endereço de retirada e contato do doador ficam visíveis <strong>somente para a ONG aprovada</strong>, entre a aprovação e a conclusão.</li>
    <li>O contato da ONG aprovada fica visível apenas para o doador da oferta no mesmo período.</li>
    <li>Administradores podem consultar dados para tratar incidentes; cada consulta fica registrada na auditoria.</li></ul>
    <h2>Seus direitos</h2><p>Para correção ou exclusão de dados, abra um incidente do tipo “Dados pessoais (LGPD)” ou edite seus dados em “Minha conta”.</p></section>
</div>
<p style="margin-top:20px"><a class="button button-secondary" href="index.php">← Voltar</a></p>
</div>

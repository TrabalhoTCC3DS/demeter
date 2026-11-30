# Auditoria final de UX/UI — Deméter (7 out. 2026)

Escopo: sistema funcionalmente congelado. Nenhum módulo ou regra de negócio foi adicionado; foram corrigidos apenas
bugs e problemas de acabamento, e o conjunto decorativo da página inicial virou um carrossel funcional.

## Como foi feita

1. **Varredura automática** (`tests/ux_audit.py`): percorre todas as telas alcançáveis por link para visitante,
   doador, ONG e administrador, em 1366 px e 375 px (206 páginas), e verifica código HTTP de páginas e links,
   rolagem lateral, elementos fora da tela, elementos com cursor de clique que não são interativos, texto cortado,
   contraste (WCAG AA), controles sem nome, links vazios, erros de JavaScript, abertura e fechamento de todas as
   janelas (Esc, ×, Voltar/Cancelar, clique fora), foco visível pelo teclado (Tab) e menu do celular.
2. **Revisão visual** das capturas de todas as telas em computador e celular.
3. **Formulários:** envio vazio e com dados inválidos (login, cadastro, recuperação, oferta) para conferir mensagens.
4. **Teste no navegador** (`tests/ui_flow.py`): carrossel, links da página pública, cadastro desligado e fluxo completo.

## Problemas encontrados e corrigidos

| # | Tela | Problema | Correção |
|---|---|---|---|
| 1 | Página inicial | As bolinhas e a seta abaixo da caixa pareciam um carrossel, mas eram só decoração | Carrossel de 3 etapas (comércio publica → ONG encontra e solicita/reserva → retirada confirmada e comprovante), com 3 indicadores clicáveis, setas anterior/próxima, transição suave, estado ativo destacado, teclado (← →), avanço automático a cada 6 s que para ao interagir, ao passar o mouse ou com foco, botão pausar/retomar e respeito a “reduzir movimento” |
| 2 | Cabeçalho público | Botão “Cadastrar” aparecia mesmo com `ALLOW_PUBLIC_REGISTRATION = false` e levava a uma página inexistente | Exibido só quando o cadastro está ligado |
| 3 | Cadastro desligado | Um envio ao formulário de cadastro voltava para a rota inexistente | Volta ao login com a mensagem “O cadastro é feito pelo administrador da plataforma.” |
| 4 | Cabeçalho público (celular) | O botão “Entrar” ficava escondido: no celular não havia caminho da página inicial ao login | “Entrar” sempre visível |
| 5 | Cabeçalho público | Nome inconsistente: “Cadastrar” × “Solicitar cadastro” no restante do sistema | “Solicitar cadastro” (no celular, “Cadastro”, para caber) |
| 6 | Página inicial | Link “Solicitar cadastro como ONG →” invisível (verde sobre verde, contraste 1:1) | Cor clara no cartão verde |
| 7 | Página inicial | Textos “COMÉRCIO / Doador” nos círculos com espaçamento irregular | Alinhados; o círculo da etapa ativa fica destacado |
| 8 | Ilustração do carrossel | O desenho de busca parecia um campo de digitação | Faixa de texto sem aparência de campo |
| 9 | Relatórios (celular) | Rolagem lateral: página com 608 px numa tela de 375 px | Grade de uma coluna limitada à largura da tela |
| 10 | Tabelas no celular (contas, auditoria, ofertas, minhas ofertas, histórico, relatórios) | Colunas cortadas, exigindo rolagem lateral | Cada linha vira um cartão com o nome de cada coluna |
| 11 | Abas de filtro (celular) | Abas cortadas no meio (“Em ret…”) | Quebram para a linha seguinte |
| 12 | Painéis (faixa “Fluxo da doação”) | Etapas em caixas com aparência de botão, sem ação | Desenhadas como linha do tempo, sem aparência de botão |
| 13 | Login | Diagrama Doador → Reserva → ONG em caixas que pareciam botões | Círculos tracejados, claramente ilustrativos |
| 14 | Várias telas | Contraste abaixo do mínimo AA: contador de notificações (2,35:1), cabeçalhos de tabela (4,26:1), códigos DOA/SOL (3,64:1), rótulos do comprovante (4,36:1), divisor “ou” (3,13:1), “Sair da conta” (4,49:1) | Cores ajustadas; todos atendem ao mínimo AA |
| 15 | Menu lateral | Nome da organização cortado com reticências | Até duas linhas |
| 16 | Formulários | Campos de data/hora sem indicação de foco pelo teclado; contorno de foco dos campos muito fraco | Foco visível em todos os campos |
| 17 | Painéis e catálogo | Atalhos e cartões com transição que atrasava o contorno de foco | Transição restrita a borda/movimento |
| 18 | Menu do celular | Não fechava com Esc; com o menu fechado, os links escondidos continuavam recebendo foco pelo Tab | Fecha com Esc (foco volta ao botão ☰); menu fechado fica fora da navegação por teclado |
| 19 | Login | Envio vazio mostrava “E-mail ou senha incorretos.” | “Informe o e-mail e a senha.” |
| 20 | Estados vazios e cartões | Ícones decorativos lidos por leitor de tela | Marcados como decorativos (`aria-hidden`) |
| 21 | Painéis | “Ver todas →” / “Ver catálogo →” quebrando em duas linhas | Mantidos em uma linha |
| 22 | Teste automático | A checagem “sem números inventados” da página inicial acusava o código JavaScript do carrossel (`i + 1`) | A checagem passa a considerar só o conteúdo exibido |

## Verificado sem problemas

- Nenhum link quebrado; nenhum erro de JavaScript; nenhuma página com rolagem lateral (computador e celular).
- Todas as janelas (solicitar, recusar, desistir, cancelar, registrar incidente) abrem e fecham por Esc, ×,
  Voltar/Cancelar e clique fora, e cabem na tela do celular.
- Nenhum elemento com cursor de clique sem ação; todos os botões e links têm nome acessível.
- Estados vazios com mensagem e, quando cabe, ação (“+ Publicar oferta”, “Abrir catálogo”).
- Mensagens de erro do servidor aparecem no topo do formulário e os dados digitados são mantidos.
- Com `ALLOW_PUBLIC_REGISTRATION = false`: nenhum botão/link “Cadastrar”, “Solicitar cadastro”, “Quero doar
  alimentos” ou “Sou uma ONG”; a página inicial mostra “Entrar na plataforma”; `?view=register` responde 404.

## Resultado dos testes após as correções

| Teste | Resultado | Registro |
|---|---|---|
| `tests/e2e_test.py` | 136/136 verificações | `docs/evidencias/e2e_resultado.txt` |
| `tests/ui_flow.py` | 24/24 etapas (inclui 7 etapas novas: carrossel, links públicos, celular, cadastro desligado) | `docs/evidencias/ui_flow_resultado.txt` e `ui_flow_capturas/` |
| `tests/ux_audit.py` | 206 páginas, 0 problemas | `docs/evidencias/ux_audit_resultado.txt` |

## Limites desta auditoria

- Feita em Chromium (Linux); não foi testada em Safari/iPhone nem com leitor de tela real.
- Contraste medido sobre cores sólidas (textos sobre degradê ou imagem foram conferidos visualmente).
- O formato das datas nos campos (dd/mm/aaaa) depende do idioma do navegador do usuário.
- O ícone ◉ de notificações foi mantido (tem rótulo acessível “Notificações”); é uma escolha visual, não um defeito.

## Atualização — melhorias da apresentação final (17 nov. 2026)

Telas novas ou alteradas: verificação pública do comprovante (computador e celular), bloco de QR no comprovante,
painel de impacto nos relatórios e selos de prazo. Nova varredura: **210 páginas, 0 problemas**; `e2e_test.py`
**152/152**; `ui_flow.py` **26/26** (registros atualizados em `docs/evidencias/`). Os gráficos têm descrição
(`aria-label`), dica ao passar o mouse e “Ver dados em tabela”.

# Relatório de auditoria — revisão final do TCC Deméter

Data da revisão: 6–7 de outubro de 2026.
Artefatos auditados: sistema (PHP + SQLite), `Documentação.docx` (versão anterior), transcrição da entrevista com
profissional da área de alimentação e Manual de TCC das Etecs (CPS, 2022). O áudio da entrevista não foi publicado.

## 1. Situação encontrada

| Item | Documentação anterior | Sistema | Ação |
|---|---|---|---|
| Existência de código | Afirmava que não havia código (jul. 2026) | MVP completo em PHP + SQLite | Texto reescrito (Resumo, Abstract, cap. 4, 8, 11, 13) |
| Tecnologias | Node.js, Express, MySQL | PHP 8, SQLite, HTML/CSS/JS | Cap. 8 substituído pela arquitetura real |
| Requisitos | “Proposto”, “a validar”, “pendente” | Implementados e testados | Quadros de RF/RNF/RN com situação e evidência |
| Decisões pendentes | Nome, cadastro, ofertas públicas, localização, IDs, comprovante, responsável técnico | Já decididas no código | Seção 6.5 com decisões; itens da orientação marcados |
| Modelo de dados | Conceitual preliminar | 10 tabelas reais | Diagrama lógico gerado do `schema.sql` + quadro de tabelas |
| Protótipos | 3 telas com números ilustrativos | Telas implementadas | 17 figuras do sistema final (cap. 7–9) |
| Plano de testes | Apenas futuro | 126 verificações + fluxo em navegador | Cap. 10 com estratégia, execução e resultados |
| Resultados | “Esperados” | Técnicos comprovados; impacto não medido | Cap. 11 separa resultado técnico de impacto |
| Entrevista | Não existia | — | Metodologia (4.3), análise (5.3), Quadro 2, Apêndice D |
| Lei nº 15.224/2025 | Citada genericamente | — | Art. 14 (§ 1º), 15 e 16 conferidos no Planalto e incorporados |
| Manual técnico | Modelo a preencher | — | Apêndice C e `docs/MANUAL_TECNICO.md` com dados reais |

## 2. Alterações no sistema (escopo congelado: só ajustes simples e essenciais)

Motivadas pela entrevista e pela coerência com a documentação:

1. **Página pública:** removida a expressão “alimentos seguros”; agora “excedentes que declaram próprios para consumo”;
   avisos de participantes habilitados, boas práticas e ausência de certificação automática.
2. **Oferta:** novo campo **instruções de armazenamento e manipulação** (obrigatório para refrigerados, congelados,
   refeições prontas, laticínios e carnes); **data de produção** obrigatória para refeições prontas; declaração de
   elegibilidade passou a citar tempo/temperatura controlados e excluir sobras expostas, restos e alimentos servidos;
   aviso de que a plataforma não certifica a segurança sanitária.
3. **Página da oferta:** exibe as instruções de armazenamento e um alerta de boas práticas (validade, conservação,
   armazenamento, transporte).
4. **Confirmação do recebimento:** novos campos obrigatórios **nome de quem recebeu** e **condições conferidas**
   (conforme / com ressalvas); ressalva exige observação. Sem exigência de assinatura de nutricionista.
5. **Comprovante:** mostra quem recebeu e as condições; o código SHA-256 inclui esses campos quando presentes
   (comprovantes antigos continuam válidos).
6. **Cadastro/habilitação:** **CNPJ obrigatório** (14 dígitos) para doador e ONG e **declaração de boas práticas**
   (incluindo profissional habilitado quando exigido — Lei nº 15.224/2025, art. 14, § 1º); a lista de contas do
   administrador mostra CNPJ e data da declaração. Modelo “solicitação + habilitação pelo administrador” preservado.
7. **Configuração** `ALLOW_PUBLIC_REGISTRATION` para desativar a tela pública de cadastro, caso a orientação decida.
8. **Banco:** esquema versão 3 com migração automática da versão 2 (colunas `storage_instructions`,
   `received_by_name`, `condition_check`, `good_practices_declared_at`).
9. **Seed:** contas com CNPJ fictício e declaração; ofertas com instruções; comprovante de exemplo com quem recebeu.
10. **Testes:** +10 verificações (136 no total), teste de migração e fluxo em navegador atualizado; capturas em pt-BR.

Não foram adicionadas funcionalidades grandes, nem trocada a stack.

## 3. Alterações na documentação

Documento reconstruído conforme o Manual das Etecs (A4, Arial 12, 1,5, margens 3/3/2/2 cm, seções primárias em nova
página, paginação a partir da Introdução contada desde a folha de rosto, títulos sem número centralizados, legendas
acima e fonte abaixo das ilustrações, sistema autor-data, informação verbal em nota de rodapé). Sumário, lista de
ilustrações (17 figuras e 24 quadros) e numeração gerados por campos atualizáveis.

Referências: mantidas as 11 originais (conferidas); acrescentadas THE PHP GROUP (2026) e SQLITE (2026). Todas as
citações aparecem nas referências e vice-versa. A entrevista é citada como informação verbal, não como referência legal.

## 4. Entrevista: identificação

Não há nos arquivos fornecidos registro de autorização para divulgar o nome da entrevistada. Por isso o documento a
descreve apenas pelo perfil profissional declarado, e a transcrição (Apêndice D) substitui o nome dela e das empresas
por “[nome omitido]”. Com autorização por escrito, a equipe pode restaurar os nomes. A data exata da entrevista não
consta da transcrição e deve ser confirmada pela equipe.

## 5. Testes executados após as alterações

- `tests/e2e_test.py`: **136/136** verificações (execução de 7 out.; ver seção 8 para a atual) (inclui concorrência HTTP e 20 rodadas paralelas, expiração,
  permissões, privacidade, recebimento, comprovante, relatórios, admin, incidentes, auditoria, persistência e migração).
- `tests/ui_flow.py`: **24/24** etapas no Chromium (computador e celular), incluindo carrossel, links públicos e cadastro desligado.
- `tests/ux_audit.py`: auditoria de interface em 206 páginas (4 perfis × computador/celular), **0 problemas**.
- Registros: `docs/evidencias/e2e_resultado.txt`, `ui_flow_resultado.txt` e `ux_audit_resultado.txt`.

## 6. Auditoria final de UX/UI (7 out. 2026)

Escopo congelado: só correções de acabamento e o carrossel solicitado. Lista completa dos problemas encontrados e
corrigidos em `docs/AUDITORIA_UX.md`.

## 7. Revisão da apresentação e ajuste do TCC (13 out. 2026)

A apresentação passou a explicar, logo após o problema, que alimento pode entrar no fluxo. Para manter o TCC coerente
com ela, sem alterar o sistema:

- seção 1.5 (Delimitação): o recorte de alimentos elegíveis ficou explícito;
- seção 3.4 (Marco legal): novo parágrafo sobre como o projeto delimitou os alimentos a partir do art. 14 da
  Lei nº 15.224/2025 — excedente identificado antes do descarte e declarado próprio para consumo; ficam fora restos
  de prato, alimentos já servidos, sobras expostas e alimentos que perderam as condições adequadas;
- Quadro de decisões de projeto (6.5): nova linha “Alimentos elegíveis”;
- seção 4.3: a entrevista passa a citar o entrevistador (Felipe Fernandes), como já constava no Apêndice D.

Nenhum dado novo foi criado: todas as afirmações já estavam no TCC (seções 3.4, 5.3, Quadro 2 e Apêndice D) ou na
declaração de elegibilidade do sistema. O documento continua com 73 páginas.

## 8. Melhorias para a apresentação final (17 nov. 2026)

Com o escopo reaberto pela equipe, foram implementadas três melhorias, todas funcionais e testadas:

1. **QR Code + verificação pública do comprovante.** Novo `php/lib/qrcode.php` (gerador próprio, sem biblioteca externa),
   `receipt_short_code()` e `verify_receipt()` em `services.php`, tela `views/verificar.php` e link no rodapé.
   A verificação exige os dois códigos, recalcula o SHA-256, não exibe dados pessoais e registra cada consulta na
   auditoria. O QR gerado foi lido por decodificador (OpenCV) no teste de navegador.
2. **Painel de impacto** no topo dos relatórios: doações concluídas por mês (6 meses) e recebido por categoria, em
   SVG com tabela de dados acessível. Só dados registrados; unidades não são somadas entre si.
3. **Alertas de prazo:** selo “Retirada termina em…” (menos de 24 h; destacado com 3 h ou menos) em catálogo, oferta e
   painéis; notificação única para a ONG com reserva e para o doador com oferta sem solicitação quando faltam 3 h.

Sem mudança de schema (continua v3). Testes executados depois das alterações:

- `tests/e2e_test.py`: **149/149** verificações (13 novas: QR no comprovante, verificação correta/errada, ausência de
  dados pessoais, auditoria, acesso logado, painel igual ao banco para admin e ONG, alertas e não duplicação).
- `tests/ui_flow.py`: **26/26** etapas (novas: selo de prazo no catálogo; QR decodificado abre a verificação sem login
  no celular e código errado não confirma; painel com gráficos e tabela).
- `tests/ux_audit.py`: **210 páginas**, 0 problemas (inclui a nova tela pública).

Limitação registrada: o QR usa o endereço em que o sistema foi aberto; na demonstração em `localhost` não abre no
celular. A leitura com celular real ainda não foi testada pela equipe.

TCC atualizado para refletir as melhorias (agora com 74 páginas): Resumo e Abstract (QR Code e 149 verificações),
RF10, RF13 e RF15 no quadro de requisitos, novos parágrafos nas seções 9.5 e 9.6, Figuras 14 e 15 com capturas novas,
linha “Melhorias finais” (13) no Quadro 15, seções 10.1 e 10.3, limitações (4.8 e Conclusão) e quadro de situação.

Pacote `Demeter_Sistema_FINAL_v3.zip`: extraído numa pasta temporária e testado a partir da cópia extraída —
`e2e_test.py` 149/149, `ui_flow.py` 26/26, `ux_audit.py` 210 páginas e 0 problemas. Os scripts `.bat` (CRLF)
não puderam ser executados aqui (ambiente Linux); continuam pendentes de evidência no Windows/XAMPP.

## Atualização de 18 nov. 2026: ícones e regiões

- **Ícones:** emojis e símbolos de texto (⌂ ▤ ⌕ 🥖 🔒 📍 etc.) trocados por ícones SVG de traço (`php/lib/icons.php`,
  desenhos do projeto Lucide, licença ISC), embutidos no HTML. Categorias de alimento, menu, indicadores, avisos,
  botões de senha e do carrossel e a ilustração da página inicial usam o mesmo conjunto.
- **Regiões:** de 25 para 130 (capital por zona, com 31 bairros na Zona Leste; Grande SP; Baixada Santista; interior),
  com coluna `zone` e listas agrupadas (`<optgroup>`). Esquema versão 4; a migração mantém os IDs das regiões já usadas
  (testado com um banco real da versão 3: 7 ofertas preservadas). Distância máxima no filtro: até 100 km.
- **Testes:** `e2e_test.py` 152/152 (3 novas: regiões, grupos no filtro, migração das zonas), `ui_flow.py` 26/26,
  `ux_audit.py` 210 páginas e 0 problemas; versão no navegador: `html_flow.py` 17/17 e 104 páginas sem erro do PHP.
- **TCC atualizado (23 nov. 2026):** Figuras 5 a 17 refeitas com a interface nova; Resumo, Abstract, seções 9, 10 e
  conclusão com 152 verificações; 130 regiões (limitações, quadro de escopo, Quadro 12 e Apêndice C); esquema versão 4;
  versão ABRIR-DEMETER.html na implantação e no Apêndice C; Quadro 15 com 16 verificações em "Melhorias finais".
  O documento passou a ter 75 páginas (o Apêndice C cresceu; sumário ajustado). `docs/screenshots` também foi refeita.
- **Slides online:** demonstração dividida entre os seis integrantes (roteiro com e sem o Pedro) e números atualizados.

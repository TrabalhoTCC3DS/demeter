# Checklist final — TCC Deméter (2 dez. 2026)

Legenda: **Concluído** = feito · **Validado** = feito e conferido por teste/revisão · **Pendente** = falta fazer ·
**Depende do orientador** = exige decisão da orientação/professor de TCC.

## Sistema

| Item | Situação |
|---|---|
| Fluxo doador → oferta → ONG → solicitação → aprovação → retirada → confirmação → comprovante → histórico | Validado (152/152 e 26/26) |
| Segunda reserva / concorrência | Validado |
| Expiração automática | Validado |
| Permissões entre perfis e privacidade de endereço/contato | Validado |
| Administração (contas, senha temporária, incidentes, auditoria) | Validado |
| Relatórios só com dados reais e CSV | Validado |
| Notificações | Validado |
| Persistência após reinício e migração do banco antigo | Validado |
| Ajustes da entrevista (instruções, produção, quem recebeu, condições, CNPJ, declaração, alertas) | Validado |
| Auditoria de UX/UI: todas as telas, links, botões, janelas, foco, contraste e celular (`docs/AUDITORIA_UX.md`) | Validado (210 páginas, 0 problemas) |
| Carrossel funcional da página inicial (3 etapas, indicadores, setas, teclado, pausa) | Validado |
| Cadastro público desligável sem deixar links quebrados | Validado |
| QR Code no comprovante + verificação pública sem dados pessoais (QR lido por decodificador nos testes) | Validado |
| Painel de impacto com gráficos (valores conferidos com o banco nos testes) | Validado |
| Alertas de prazo de retirada (selo e notificação única) | Validado |
| Ler o QR com celular real | Não se aplica à demonstração no site: os dados ficam no navegador de quem apresenta (exigiria servidor com o sistema em PHP) |
| Execução no Windows com XAMPP registrada com evidência (print/vídeo) | Pendente (equipe) |
| Versionar o código no repositório do projeto | Concluído: https://github.com/TrabalhoTCC3DS/demeter (público) |
| Versão que roda no navegador (`ABRIR-DEMETER.html`), sem instalar nada | Validado (17/17 etapas e 104 páginas sem erro) |
| Publicar o sistema na internet (GitHub Pages: https://trabalhotcc3ds.github.io/demeter/) | Pendente (equipe): ativar em Settings → Pages e conferir |
| Código comentado e organizado em pastas, com README em cada pasta | Concluído |
| Testes com usuários reais, acessibilidade formal com leitor de tela/auditoria WCAG completa, desempenho, HTTPS, piloto | Pendente (fora do escopo desta entrega) |

## Documentação

| Item | Situação |
|---|---|
| Texto atualizado para PHP + SQLite e para o que foi implementado | Concluído |
| Resumo e Abstract reescritos (sem afirmar impacto não medido) | Concluído |
| Metodologia com a entrevista; seção 5.3 de validação; Apêndice D | Concluído |
| Requisitos com situação real; decisões pendentes resolvidas | Concluído |
| Modelo lógico do banco real; estados; arquitetura real | Concluído |
| Telas finais no lugar dos protótipos | Concluído |
| Testes: estratégia + execução + resultados | Concluído |
| Resultados técnicos separados de impacto esperado | Validado |
| Matriz de rastreabilidade, checklist e manual técnico atualizados | Concluído |
| Formatação do Manual das Etecs (margens, fonte, espaçamento, paginação, títulos, legendas) | Concluído |
| Referências conferidas (todas citadas e listadas) | Validado |
| Sobrenomes de Enzo e Giuseppe; grafia do nome do orientador (“Davi Villar”) (TCC, slides e README) | Pendente (equipe) |
| Nome do professor do componente de TCC na folha de rosto, se exigido | Depende do orientador |
| Autorização da entrevistada para divulgação | Concedida (informado pela equipe em 30 nov. 2026); o nome segue omitido no texto |
| Data exata da entrevista | Pendente (equipe) |
| Manter ou desativar a tela pública de cadastro | Depende do orientador |
| Responsável técnico (Lei nº 15.224/2025, art. 14, § 1º — aguarda regulamento) | Depende do orientador |
| Declaração do uso de IA conforme a Etec | Depende do orientador |
| Gerar o PDF final no Word com Arial instalada (o PDF entregue usa Liberation Sans, métrica idêntica) | Pendente (equipe) |
| Abrir o DOCX no Word e atualizar campos (Ctrl+A, F9) após qualquer edição | Pendente (equipe) |
| Revisão final de português e diário de bordo | Pendente (equipe) |
| Link do repositório e do site no TCC (RNF08, seção 8 e Apêndice B) | Concluído (2 dez. 2026) |
| Ícones da interface em SVG e 130 regiões; figuras do TCC refeitas | Concluído (23 nov. 2026) |
| Recorte de alimentos elegíveis explícito no TCC (seções 1.5 e 3.4, Quadro de decisões) | Concluído |
| Entrevistador identificado (Felipe Fernandes) também na seção 4.3 | Concluído |

## Apresentação

| Item | Situação |
|---|---|
| Slides no padrão de TCC (capa institucional, seções numeradas, fontes e referências), 12 slides, no máximo 5 min (Davi, Felipe, Giuseppe e Enzo) | Concluído |
| Roteiro e perguntas da banca no repositório (`docs/apresentacao/README.md`) | Concluído |
| Exportar os slides para PPTX/PDF e levar num pendrive (os slides online são privados) | Pendente (equipe) |
| Definir quem apresenta cada parte | Concluído: Davi (abertura e lei), Felipe (entrevista e requisitos), Giuseppe (software e demonstração), Enzo (resultados) |
| Ensaiar a demonstração de 55 s no site (Giuseppe) | Pendente (equipe) |
| Plano B da demonstração | `ABRIR-DEMETER.html` no pendrive (sem internet) e Figuras 14 e 15 do TCC; o vídeo antigo está desatualizado |
| Ensaio cronometrado e teste no computador/projetor da apresentação | Pendente (equipe) |

**Conclusão:** o sistema e a documentação estão coerentes entre si e prontos para revisão do orientador, mas o TCC
**não está 100% pronto**: restam os itens “Pendente” e “Depende do orientador” acima.

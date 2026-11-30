# `tests/` — testes automatizados

Cada script cria um **banco e um servidor próprios** (portas 8010, 8020, 8040…) e não altera o banco de demonstração.

```bash
pip install requests playwright opencv-python-headless
python -m playwright install chromium
```

| Script | O que verifica | Resultado registrado |
|---|---|---|
| `e2e_test.py` | Simula doador, ONG, admin e visitante por HTTP e confere a tela **e o banco**: fluxo completo, permissões, privacidade, concorrência (20 rodadas paralelas), expiração, incidentes, relatórios, QR, verificação pública, alertas, regiões e migração de bancos antigos. | 152/152 |
| `ui_flow.py [pasta]` | Clica na interface real no Chromium, em computador e celular: carrossel, links públicos, cadastro desligado, fluxo principal, leitura do QR Code e painel de impacto. Salva capturas na pasta. | 26/26 |
| `ux_audit.py` | Percorre todas as telas dos 4 perfis em 1366 px e 375 px: links quebrados, rolagem lateral, texto cortado, contraste, foco, janelas e menu do celular. | 210 páginas, 0 problemas |
| `screenshots.py URL pasta` | Tira as capturas de todas as telas usadas em `docs/screenshots`. | — |
| `html_flow.py ABRIR-DEMETER.html pasta` | O fluxo completo na versão que roda no navegador (sem servidor), com duas abas. | 17/17 |
| `html_crawl.py ABRIR-DEMETER.html` | Visita todas as páginas da versão no navegador procurando erros do PHP. | 104 páginas, 0 erros |

`apoio/` guarda arquivos usados pelos testes: `race_approve.php` (dispara aprovações simultâneas no teste de
concorrência) e `schema_v2.sql` (banco da versão antiga, para testar a migração).

Os registros da última execução estão em `docs/evidencias/`.

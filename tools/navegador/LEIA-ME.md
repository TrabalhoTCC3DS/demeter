# Versão no navegador (ABRIR-DEMETER.html)

`ABRIR-DEMETER.html` é o **mesmo código PHP** da pasta `php/` rodando dentro do navegador. O PHP 8.3 com SQLite
foi compilado para WebAssembly pelo projeto php-wasm (WordPress Playground). Não precisa instalar PHP nem
abrir servidor: basta dar dois cliques no arquivo.

## Como funciona
- O arquivo contém o PHP em WebAssembly (compactado), o código do Deméter e uma pequena "casca" em JavaScript
  (`src/shell.html`), que entrega cada clique e formulário ao PHP e mostra a página que ele devolve.
- O banco SQLite fica salvo no próprio navegador (IndexedDB). Ao fechar e abrir de novo, os dados continuam.
- Abas diferentes compartilham o mesmo banco e cada aba tem sua própria sessão. Dá para deixar o doador numa aba
  e a ONG em outra.
- O botão **⚙ Demonstração** (canto inferior direito) mostra a senha das contas de exemplo e permite
  **apagar os dados e recomeçar**.

## Limitações
- O QR Code do comprovante aponta para `http://localhost:8000/...`. A verificação funciona dentro do
  sistema (link e formulário), mas o QR lido por um celular não abre nada.
- Os dados ficam só neste navegador e neste computador; outro computador começa com os dados de exemplo.
- Testado no Chromium (base do Chrome e do Edge). Firefox e Safari não foram testados.

## Gerar o arquivo de novo (depois de mudar o código em `php/`)
Precisa de Node.js 20+ e internet para baixar as dependências:

    cd tools/navegador
    npm install
    npm run build

Teste automático (Python + Playwright): `python3 tests/html_flow.py ABRIR-DEMETER.html /tmp/capturas`

Licenças: php-wasm (GPL-2.0-or-later) e PHP (PHP License) são incluídos no arquivo gerado.

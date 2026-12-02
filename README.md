<div align="center">

# Deméter

**Doação planejada de alimentos entre comércios e ONGs**

Plataforma web desenvolvida como Trabalho de Conclusão de Curso<br>
Técnico em Desenvolvimento de Sistemas · Etec Prof. Camargo Aranha · 2026

`PHP 8` · `SQLite` · `HTML/CSS/JS` · sem framework, sem internet, sem instalar banco

</div>

---

O comércio tem excedente de alimento próprio para consumo; a ONG precisa dele; os dois não se encontram.
O Deméter liga as duas pontas com um fluxo **rastreável**: o doador publica, a ONG solicita, o doador aprova
(a oferta fica reservada para **uma única** ONG), a ONG confirma o recebimento e o sistema emite um
**comprovante** com código de integridade e QR Code.

> [!IMPORTANT]
> A plataforma **não certifica a segurança sanitária** dos alimentos. Ela registra o que o doador declara e
> a conferência feita pela ONG no recebimento. A habilitação de contas pelo administrador é controle de acesso,
> não fiscalização.

## Documentação do projeto

| Documento | Arquivo |
|---|---|
| **Documentação completa do TCC** (75 páginas) | [PDF](docs/tcc/TCC_Demeter_Final.pdf) · [Word](docs/tcc/TCC_Demeter_Final.docx) |
| Manual técnico (instalação, operação e solução de problemas) | [MANUAL_TECNICO.md](docs/MANUAL_TECNICO.md) |

## Sumário

- [Abrir o sistema em 10 segundos](#abrir-o-sistema-em-10-segundos)
- [Contas de demonstração](#contas-de-demonstração)
- [O que o sistema faz](#o-que-o-sistema-faz)
- [Como o código está organizado](#como-o-código-está-organizado)
- [Como uma requisição percorre o sistema](#como-uma-requisição-percorre-o-sistema)
- [Ciclo de vida de uma oferta](#ciclo-de-vida-de-uma-oferta)
- [Banco de dados](#banco-de-dados)
- [Instalação com PHP](#instalação-com-php)
- [Testes](#testes)
- [Documentação](#documentação)
- [Limitações](#limitações)
- [Equipe e créditos](#equipe-e-créditos)

## Abrir o sistema em 10 segundos

**Online:** https://trabalhotcc3ds.github.io/demeter/ (abre o sistema direto no navegador).

**No computador:** baixe o repositório e dê **dois cliques em [`ABRIR-DEMETER.html`](ABRIR-DEMETER.html)**. Pronto.

O arquivo contém o próprio código PHP do Deméter rodando **dentro do navegador** (PHP compilado para
WebAssembly). Não precisa instalar nada nem ter internet. Os dados ficam salvos no navegador, e o botão
**⚙ Demonstração** apaga tudo e recomeça. Testado no Chrome e no Edge.

> [!TIP]
> Para mostrar doador e ONG ao mesmo tempo, abra o arquivo em **duas abas da mesma janela**.
> Não use janela anônima: ela não enxerga os mesmos dados.

Prefere rodar com PHP de verdade? Veja [Instalação com PHP](#instalação-com-php).

## Contas de demonstração

Todas com a senha **`Demeter@2026`** (dados fictícios). A tela de login tem botões de acesso rápido.

| Perfil | E-mail |
|---|---|
| Doador | `doador@demeter.com` · `doador2@demeter.com` |
| ONG | `ong@demeter.com` · `ong2@demeter.com` |
| Administrador | `admin@demeter.com` |
| ONG aguardando habilitação | `pendente@demeter.com` (só entra depois que o admin habilitar) |

## O que o sistema faz

| Área | O que acontece |
|---|---|
| **Contas** | Três perfis: doador, ONG e administrador. Cadastro exige CNPJ e declaração de boas práticas e fica pendente até o admin habilitar. |
| **Ofertas** | Alimento, quantidade, conservação, validade, data de produção (refeições prontas), instruções de armazenamento (perecíveis), janela e endereço de retirada e declaração de elegibilidade (Lei nº 15.224/2025). |
| **Busca da ONG** | Filtros por palavra, categoria, conservação, região, distância, validade e quantidade. O cartão mostra só a região, **nunca o endereço**. |
| **Reserva única** | A aprovação é atômica: mesmo com duas aprovações ao mesmo tempo, só uma ONG fica com a oferta. |
| **Privacidade** | Endereço e telefone aparecem **só para a ONG aprovada**, da aprovação até a conclusão (LGPD). |
| **Recebimento e comprovante** | A ONG informa quantidade, quem recebeu e as condições conferidas. O comprovante é imutável, tem código SHA-256 e QR Code. |
| **Verificação pública** | Qualquer pessoa confere se um comprovante é autêntico, sem login e sem ver nomes ou endereços. |
| **Rastreabilidade** | Código público para cada registro (`DOA-2026-000001`, `SOL-…`, `CMP-…`), linha do tempo e auditoria que não pode ser alterada. |
| **Prazos** | Ofertas vencidas expiram sozinhas; selo "Retirada termina em…" e um aviso quando faltam 3 h. |
| **Relatórios** | Painel de impacto (doações concluídas por mês e por categoria) e indicadores calculados só com dados registrados, com exportação CSV. |
| **Regiões** | 130 bairros e cidades agrupados por zona: capital (31 bairros na Zona Leste), Grande SP, Baixada Santista e interior. |

## Como o código está organizado

```text
demeter/
├── ABRIR-DEMETER.html        ← abre o sistema no navegador, sem instalar nada
├── INICIAR-DEMETHER.bat      ← Windows: inicia com o PHP instalado (XAMPP)
├── INICIAR-PHP.bat           ← Windows: o que o INICIAR-DEMETHER.bat executa (acha o PHP, cria o banco, abre o servidor)
├── RESETAR-BANCO.bat         ← Windows: apaga e recria os dados de demonstração
├── iniciar.sh                ← Linux/macOS: inicia com o PHP instalado
│
├── php/                      ← A APLICAÇÃO (leia o php/README.md)
│   ├── index.php             ← ponto de entrada: rotas, permissão por perfil e layout
│   ├── app.php               ← sessão, CSRF, funções das telas e tratamento dos formulários
│   ├── services.php          ← REGRAS DE NEGÓCIO: toda mudança no banco passa por aqui
│   ├── config.php            ← configuração, listas fixas, regiões e criação/migração do banco
│   ├── schema.sql            ← tabelas, índices, restrições e gatilhos
│   ├── seed.php              ← dados de demonstração
│   ├── style.css             ← visual e responsividade
│   ├── lib/                  ← bibliotecas próprias: QR Code e ícones SVG
│   └── views/                ← uma tela por arquivo
│       └── partials/         ← pedaços reutilizados por várias telas
│
├── database/                 ← o arquivo demeter.sqlite é criado aqui (não vai para o Git)
├── tests/                    ← testes automatizados (leia o tests/README.md)
│   └── apoio/                ← arquivos auxiliares dos testes
├── tools/                    ← ferramentas: gerar o ABRIR-DEMETER.html e achar o PHP no Windows
└── docs/                     ← TCC, manual técnico, auditorias, capturas e evidências dos testes
```

Por onde começar a ler o código:

1. [`php/index.php`](php/index.php): veja como uma URL vira uma tela.
2. [`php/app.php`](php/app.php) → `handle_action()`: veja como cada botão de formulário vira uma ação.
3. [`php/services.php`](php/services.php): as regras. Comece por `create_offer()`, `approve_request()` e `confirm_receipt()`.
4. [`php/schema.sql`](php/schema.sql): as garantias que o próprio banco impõe.

Todo arquivo começa com um comentário dizendo o que faz, e toda função tem um comentário explicando o motivo,
com os requisitos do TCC (RF, RN, RNF) citados onde se aplicam.

## Como uma requisição percorre o sistema

```mermaid
flowchart LR
    B[Navegador] -- "GET index.php?view=offers" --> I[index.php<br/>rota + perfil]
    I --> V[views/offers.php<br/>monta o HTML]
    V -- "consultas" --> S
    B -- "POST de formulário<br/>(action + token CSRF)" --> A[app.php<br/>handle_action]
    A --> S[services.php<br/>regras + transação<br/>+ auditoria + avisos]
    S --> D[(SQLite<br/>índices únicos<br/>e gatilhos)]
    A -- "redireciona (PRG)" --> B
```

- **Leitura** (`GET`): `index.php` confere se o perfil pode abrir a tela e inclui o arquivo de `views/`.
- **Escrita** (`POST`): o formulário envia `action` e o token CSRF; `handle_action()` chama a regra em
  `services.php`, que valida perfil e situação, grava dentro de uma transação, registra a auditoria e notifica
  quem precisa. Depois o navegador é redirecionado, para que recarregar a página não repita a ação.

## Ciclo de vida de uma oferta

```mermaid
stateDiagram-v2
    [*] --> DISPONIVEL: doador publica
    DISPONIVEL --> RESERVADA: doador aprova uma ONG
    DISPONIVEL --> EXPIRADA: janela de retirada terminou
    DISPONIVEL --> CANCELADA: doador cancela
    RESERVADA --> EM_RETIRADA: retirada registrada
    RESERVADA --> DISPONIVEL: ONG desiste (ainda no prazo)
    RESERVADA --> EXPIRADA: prazo terminou
    RESERVADA --> CANCELADA: doador cancela
    RESERVADA --> INCIDENTE: incidente aberto
    EM_RETIRADA --> CONCLUIDA: ONG confirma o recebimento
    EM_RETIRADA --> INCIDENTE: incidente aberto
    INCIDENTE --> RESERVADA: admin retoma
    INCIDENTE --> EM_RETIRADA: admin retoma
    INCIDENTE --> CANCELADA: admin cancela
    CONCLUIDA --> [*]: comprovante emitido
```

Depois da retirada a oferta **não pode ser cancelada** (RN05): qualquer problema vira incidente, analisado
pelo administrador.

## Banco de dados

SQLite em um único arquivo (`database/demeter.sqlite`), criado sozinho no primeiro acesso. Dez tabelas:
`users`, `regions`, `offers`, `requests`, `receipts`, `audit_log`, `notifications`, `incidents`,
`password_reset_requests` e `counters`.

Garantias que estão **no próprio banco** e não só no PHP:

- **Uma reserva por oferta:** índice único impede duas solicitações aprovadas para a mesma oferta.
- **Auditoria e comprovantes imutáveis:** gatilhos bloqueiam `UPDATE` e `DELETE`.
- **Valores válidos:** `CHECK` em perfis, situações, quantidade maior que zero e datas (retirada antes da validade).
- **Senhas** guardadas com bcrypt (`password_hash`).
- **Migração automática:** bancos de versões anteriores são atualizados no primeiro acesso (versão atual: 4).

| Ação | Comando |
|---|---|
| Criar o banco com a demonstração (só se estiver vazio) | `php php/seed.php` |
| Apagar tudo e recriar a demonstração | `php php/seed.php --reset` (ou `RESETAR-BANCO.bat`) |
| Backup | copiar `database/demeter.sqlite` com o servidor parado |
| Usar outro arquivo | variável de ambiente `DEMETER_DB=/caminho/arquivo.sqlite` |

> [!NOTE]
> As ofertas de demonstração vencem em 1 a 7 dias. Antes de apresentar, rode o reset no mesmo dia.

## Instalação com PHP

Requisitos: **PHP 8.1 ou superior** com `pdo_sqlite` e `sqlite3` (testado com PHP 8.3 e SQLite 3.45).

**Windows:** instale o XAMPP em `C:\xampp`, extraia o projeto (ex.: `C:\Demeter`) e dê dois cliques em
`INICIAR-DEMETHER.bat`. Ele encontra o PHP, cria o banco e abre `http://localhost:8000`. Deixe a janela preta aberta.

<details>
<summary>Problemas comuns no Windows</summary>

- **"Parse error: unexpected '?'"** ou **"precisa do PHP 8.1"**: o computador tem um PHP antigo. Instale o XAMPP 8.2+
  ou baixe o PHP 8 (windows.php.net, "VS16 x64 Thread Safe", .zip), extraia e renomeie a pasta para `php8`
  ao lado do `INICIAR-DEMETHER.bat`.
- **"pdo_sqlite não está habilitada"**: em `C:\xampp\php\php.ini`, tire o `;` de `extension=pdo_sqlite` e `extension=sqlite3`.
- **Porta 8000 ocupada**: feche a outra janela do servidor ou rode `php -S localhost:8080 -t php`.

</details>

**Linux/macOS:** `./iniciar.sh`

**Manual (qualquer sistema):**

```bash
php php/seed.php
php -S localhost:8000 -t php
```

Para desligar a tela pública de cadastro, mude `ALLOW_PUBLIC_REGISTRATION` para `false` em `php/config.php`
(ou defina `DEMETER_PUBLIC_REGISTRATION=0`). As contas passam a ser criadas só pelo administrador.

## Testes

Os testes criam bancos próprios e **não mexem** no banco de demonstração. Detalhes em [`tests/README.md`](tests/README.md).

```bash
pip install requests playwright opencv-python-headless
python -m playwright install chromium
python3 tests/e2e_test.py      # 152 verificações por HTTP, conferindo também o banco
python3 tests/ui_flow.py       # 26 etapas clicando na interface real (computador e celular)
python3 tests/ux_audit.py      # auditoria de interface: 210 páginas, 4 perfis
```

| Conjunto | Resultado (18 nov. 2026) |
|---|---|
| `e2e_test.py` | **152/152** verificações, incluindo 20 rodadas de aprovações simultâneas com sempre uma única reserva |
| `ui_flow.py` | **26/26** etapas, com o QR do comprovante lido por um decodificador |
| `ux_audit.py` | **210 páginas, 0 problemas** (links, contraste, foco, janelas, celular) |
| `html_flow.py` | **17/17** etapas na versão `ABRIR-DEMETER.html` |

Os registros de execução estão em [`docs/evidencias/`](docs/evidencias/).

## Documentação

| Documento | Conteúdo |
|---|---|
| [`docs/tcc/TCC_Demeter_Final.pdf`](docs/tcc/TCC_Demeter_Final.pdf) | **O TCC completo** (75 páginas; também em [Word](docs/tcc/TCC_Demeter_Final.docx)) |
| [`docs/MANUAL_TECNICO.md`](docs/MANUAL_TECNICO.md) | Instalação, operação, backup e solução de problemas |
| [`docs/RELATORIO_AUDITORIA.md`](docs/RELATORIO_AUDITORIA.md) | O que foi revisado e corrigido em cada etapa |
| [`docs/AUDITORIA_UX.md`](docs/AUDITORIA_UX.md) | Problemas de interface encontrados e corrigidos |
| [`docs/CHECKLIST_FINAL.md`](docs/CHECKLIST_FINAL.md) | Checklist de entrega |
| [`docs/screenshots/`](docs/screenshots/) | Capturas de todas as telas, em computador e celular |

Base legal citada: Lei nº 15.224/2025 (Política Nacional de Combate à Perda e ao Desperdício de Alimentos),
LGPD (Lei nº 13.709/2018) e RDC Anvisa nº 216/2004.

## Limitações

- Testado em ambiente local, com dados fictícios. Não houve piloto com comércios e ONGs reais, então o impacto
  social (desperdício evitado, pessoas atendidas) ainda não foi medido.
- Notificações só dentro do sistema (sem e-mail). Nova senha é gerada pelo administrador.
- Distância aproximada pelo centro do bairro ou da cidade (sem GPS e sem mapa).
- CNPJ conferido só quanto ao formato.
- O servidor embutido do PHP serve para demonstração. Uso público exige servidor web com **HTTPS**.
- O QR Code aponta para o endereço em que o sistema foi aberto: em `localhost`, ele não abre no celular.
- O código SHA-256 mostra que o comprovante não foi alterado pelo sistema; não é assinatura digital com chave.

## Equipe e créditos

Pedro Henrique Melo dos Santos · Davi Almeida · Felipe Fernandes · Enzo da Cunha · Gabriel Correia · Giuseppe Carbone<br>
Orientador: Prof. Davi Villar · Etec Prof. Camargo Aranha · 2026

Componentes de terceiros:

- Ícones: [Lucide](https://lucide.dev) (licença ISC), copiados para `php/lib/icons.php`.
- QR Code: gerador próprio em `php/lib/qrcode.php`, baseado na estrutura da biblioteca de Project Nayuki (licença MIT).
- `ABRIR-DEMETER.html`: inclui o PHP compilado para WebAssembly pelo projeto
  [php-wasm / WordPress Playground](https://github.com/WordPress/wordpress-playground) (GPL-2.0-or-later) e o PHP (PHP License).

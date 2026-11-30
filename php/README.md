# `php/` — a aplicação

Tudo o que roda no servidor está aqui. Não há framework: cada arquivo tem um papel só.

```text
php/
├── index.php        ponto de entrada (toda página é index.php?view=NOME)
├── app.php          sessão, CSRF, funções das telas e tratamento dos formulários
├── services.php     regras de negócio (a única camada que altera o banco)
├── config.php       configuração, listas fixas, 130 regiões e criação/migração do banco
├── schema.sql       tabelas, índices, restrições e gatilhos
├── seed.php         dados de demonstração (php php/seed.php [--reset])
├── style.css        visual e responsividade
├── lib/
│   ├── qrcode.php   gerador de QR Code sem dependências (versões 1–10, correção M)
│   └── icons.php    ícones SVG (Lucide) e a função icon('nome')
└── views/           uma tela por arquivo
    └── partials/    pedaços usados por várias telas
```

## Quem chama quem

```mermaid
flowchart TD
    index[index.php] --> app[app.php]
    app --> services[services.php]
    app --> icons[lib/icons.php]
    services --> config[config.php]
    config --> schema[schema.sql]
    index --> views[views/*.php]
    views --> partials[views/partials/*.php]
    views -. "receipt.php" .-> qrcode[lib/qrcode.php]
    seed[seed.php] --> services
```

## Regra de ouro

**Tela não grava no banco.** As telas (`views/`) só consultam e montam HTML. Toda alteração chega por um
formulário `POST` com `action` e token CSRF, passa por `handle_action()` em `app.php` e é executada por uma função
de `services.php`. Essa função:

1. confere o perfil (`require_role`) e a situação atual do registro;
2. grava dentro de uma transação (`tx`), com `WHERE status = ...` para não sobrescrever mudança concorrente;
3. registra na auditoria (`audit`) e avisa os envolvidos (`notify`).

## `services.php` por seção

| Seção | Funções principais |
|---|---|
| Utilitários | `now`, `uuid4`, `next_code` (códigos DOA-/SOL-/CMP-), `tx` (transação), `audit`, `notify`, `fetch_one`, `fetch_all`, `require_role`, `distance_km` |
| Expiração e prazos | `expire_offers` (RN10), `deadline_reminders` (aviso único 3 h antes) |
| Contas | `register_user`, `authenticate` (bloqueio após 5 tentativas), `change_password`, `request_password_reset`, `admin_reset_password`, `admin_set_user_status`, `update_profile` |
| Ofertas | `validate_offer_data`, `create_offer`, `update_offer` (controle de versão), `cancel_offer` |
| Solicitações e recebimento | `request_offer`, `approve_request` (reserva atômica), `reject_request`, `cancel_request`, `register_pickup`, `confirm_receipt`, `receipt_hash`, `verify_receipt` |
| Incidentes | `can_view_offer`, `open_incident`, `admin_update_incident` |
| Notificações | `mark_notification_read`, `mark_all_notifications_read`, `unread_count` |
| Consultas e relatórios | `search_offers`, `offer_timeline`, `build_report` |

## Telas (`views/`)

| Arquivo | Endereço (`?view=`) | Quem acessa |
|---|---|---|
| `inicio.php` | `inicio` | visitante |
| `login.php` · `register.php` · `forgot.php` | `login` · `register` · `forgot` | visitante |
| `privacy.php` | `privacy` | todos |
| `verificar.php` | `verificar` | qualquer pessoa, sem login (QR Code) |
| `home.php` | `home` | doador, ONG e admin (cada um vê o seu painel) |
| `my-offers.php` · `offer-form.php` | `my-offers` · `offer-form` | doador |
| `offers.php` | `offers` | ONG (catálogo) e admin (moderação) |
| `offer.php` | `offer&id=N` | doador dono, ONGs autorizadas, admin |
| `requests.php` | `requests` | doador e ONG |
| `receipt.php` | `receipt&code=CMP-…` | participantes da doação e admin |
| `history.php` · `reports.php` · `notifications.php` | `history` · `reports` · `notifications` | perfis logados |
| `incidents.php` · `incident.php` | `incidents` · `incident&id=N` | envolvidos e admin |
| `admin-users.php` · `admin-user-new.php` · `audit.php` | `admin-users` · `admin-user-new` · `audit` | admin |
| `profile.php` | `profile` | perfis logados |

Quem pode abrir cada tela está na tabela `$routes` no topo de `index.php`. Cada arquivo de tela começa com um
comentário dizendo o que ela faz e quais requisitos do TCC atende.

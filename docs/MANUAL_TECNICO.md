# Manual técnico — Deméter

Versão de demonstração (esquema do banco versão 4). Conteúdo equivalente ao Apêndice C do TCC.

## 1. Introdução

O Deméter é uma aplicação web escrita em PHP, com banco de dados SQLite em arquivo único, executada pelo
servidor web embutido do PHP. Não requer MySQL, Node.js, Composer nem acesso à internet.

## 2. Requisitos

| Item | Versão | Observação |
|---|---|---|
| PHP | 8.1 ou superior (testado com 8.3.6) | Extensões `pdo_sqlite` e `sqlite3` habilitadas |
| SQLite | 3 (embutido no PHP; testado com 3.45.1) | — |
| Navegador | Chrome, Edge ou Firefox atuais | — |
| Windows | XAMPP em `C:\xampp` (recomendado) | Os scripts `.bat` encontram o PHP sozinhos |
| Testes (opcional) | Python 3.9+, `requests`, `playwright` | `python -m playwright install chromium` |

## 3. Instalação e inicialização

**Windows:** extraia o projeto (ex.: `C:\Demeter`) e execute `INICIAR-DEMETHER.bat`. O script:
1. procura um PHP 8.1+ na pasta `php8` do projeto, em `C:\xampp\php`, `D:\xampp\php` ou no PATH (ignora versões antigas);
2. verifica a extensão `pdo_sqlite`;
3. executa `php\seed.php` (cria o banco e a demonstração somente se estiver vazio);
4. abre `http://localhost:8000` e inicia o servidor. Mantenha a janela aberta.

**Linux/macOS:** `./iniciar.sh`

**Manual:**

```text
php php/seed.php
php -S localhost:8000 -t php
```

Se `pdo_sqlite` não estiver habilitada: remova o `;` de `extension=pdo_sqlite` e `extension=sqlite3`
no `php.ini` (XAMPP: `C:\xampp\php\php.ini`).

## 4. Banco de dados

| Ação | Comando / procedimento |
|---|---|
| Criar banco e demonstração (se vazio) | `php php/seed.php` |
| Apagar e recriar a demonstração | `php php/seed.php --reset` ou `RESETAR-BANCO.bat` |
| Backup | com o servidor parado, copiar `database/demeter.sqlite` |
| Restauração | com o servidor parado, substituir `database/demeter.sqlite` pela cópia |
| Usar outro arquivo | variável de ambiente `DEMETER_DB=caminho/arquivo.sqlite` |
| Atualizar banco da versão anterior | automático no primeiro acesso (`PRAGMA user_version` = 4) |

Tabelas: `users`, `regions`, `offers`, `requests`, `receipts`, `notifications`, `incidents`, `audit_log`,
`password_reset_requests`, `counters`. Auditoria e comprovantes são protegidos por gatilhos contra alteração e exclusão.

As ofertas de demonstração têm prazos relativos à data do seed (expiram em 1 a 7 dias): rode o reset no dia da apresentação.

## 5. Contas de demonstração (fictícias)

Senha de todas: `Demeter@2026`.

- Doadores: `doador@demeter.com`, `doador2@demeter.com`
- ONGs: `ong@demeter.com`, `ong2@demeter.com`
- Administrador: `admin@demeter.com`
- ONG pendente de habilitação: `pendente@demeter.com`

## 6. Operação

- **Doador:** publicar oferta; aprovar/recusar solicitações; registrar retirada; editar (antes da reserva) ou cancelar
  (antes da retirada); histórico, comprovantes e relatórios.
- **ONG:** buscar ofertas; solicitar; desistir antes da retirada; registrar retirada; confirmar recebimento
  (quantidade, nome de quem recebeu, condições); registrar incidentes.
- **Administrador:** habilitar/bloquear/criar contas (conferindo CNPJ e declaração de boas práticas); gerar senha
  temporária; tratar incidentes (retomar ou cancelar a doação); moderar ofertas; auditoria e relatórios.
- **Visitante (sem login):** `index.php?view=verificar` — confere um comprovante pelo QR Code ou digitando o código
  CMP e o código de verificação (16 primeiros caracteres hexadecimais do SHA-256). Mostra só código, oferta,
  categoria, quantidade, data e condições; nunca nomes, endereços ou contatos. Sucesso e falha vão para a auditoria
  (`COMPROVANTE_VERIFICADO`). Mesma mensagem para código inexistente ou que não confere.
- **Alertas de prazo:** a cada requisição, depois de `expire_offers()`, `deadline_reminders()` cria no máximo uma
  notificação por usuário/oferta (`PRAZO_RETIRADA` para a ONG com reserva, `PRAZO_OFERTA` para o doador sem
  solicitação pendente) quando faltam 3 h para o fim da janela de retirada. O selo visual aparece com menos de 24 h.
- **Painel de impacto:** `build_report()` devolve `monthly_concluded` (6 meses até a data final, por perfil) e
  `received_by_category`; os gráficos são SVG gerados no servidor, sem biblioteca externa.
- **Configuração:** `ALLOW_PUBLIC_REGISTRATION` em `php/config.php` liga/desliga a solicitação pública de cadastro
  (também pela variável de ambiente `DEMETER_PUBLIC_REGISTRATION=0`). Desligada, nenhum botão ou link de cadastro aparece.

## 7. Testes

```text
python3 tests/e2e_test.py          # 152 verificações (cria banco e servidor próprios na porta 8010)
python3 tests/ui_flow.py [pasta]   # Chromium (portas 8020/8021), 26 etapas: carrossel, links públicos,
                                   # cadastro desligado e fluxo principal, com capturas
python3 tests/ux_audit.py          # auditoria de interface (porta 8040): todas as telas, 4 perfis, 1366 e 375 px
python3 tests/screenshots.py http://127.0.0.1:8000 docs/screenshots   # capturas com o servidor de demonstração ativo
```

## 8. Solução de problemas

| Sintoma | Solução |
|---|---|
| “PHP não foi encontrado” | Instalar o XAMPP em `C:\xampp` ou adicionar o PHP ao PATH |
| “Parse error: unexpected '?'” ou “precisa do PHP 8.1” | PHP antigo no computador: instalar XAMPP 8.2+ ou extrair o PHP 8 (zip) na pasta `php8` do projeto |
| “pdo_sqlite não está habilitada” | Habilitar `pdo_sqlite` e `sqlite3` no `php.ini` |
| Página não abre | Manter a janela do servidor aberta; acessar `localhost:8000` |
| Porta 8000 ocupada | Fechar a outra janela ou usar `php -S localhost:8080 -t php` |
| Ofertas de demonstração sumiram | Expiraram: executar o reset |
| Conta bloqueada por tentativas | Aguardar 15 minutos ou desbloquear como administrador |

## 9. Segurança

- Senhas com `password_hash`; sessão `HttpOnly`/`SameSite=Lax`, regenerada no login, expira após 2 h de inatividade.
- Token CSRF em todos os formulários; consultas parametrizadas; saída escapada; `X-Frame-Options: DENY`.
- Bloqueio de 15 min após 5 senhas erradas; mensagem de login genérica.
- Autorização por perfil e por recurso em cada serviço; acessos negados vão para a auditoria.
- **Uso público exige** servidor web (Apache/Nginx) com HTTPS, cookies `Secure`, backup periódico, prazo de retenção
  de dados definido e troca/remoção das contas de demonstração.

## 10. Limitações

Notificações internas (sem e-mail); recuperação de senha mediada pelo administrador; distância aproximada por bairro
(130 bairros e cidades do estado de São Paulo, com coordenadas aproximadas do centro); CNPJ verificado só no formato; testes em ambiente local; a plataforma não certifica a
segurança sanitária dos alimentos. O QR Code usa o endereço em que o sistema foi aberto (em `localhost`, não abre no
celular); alertas de prazo são conferidos quando há acesso ao sistema, sem agendador nem e-mail. O gerador de QR
(`php/lib/qrcode.php`, sem dependências) cobre versões 1–10, correção M — suficiente para o link de verificação.

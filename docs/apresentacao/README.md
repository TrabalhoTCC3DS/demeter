# Apresentação do TCC — Deméter

Apresentação de **no máximo 5 minutos** (4 min 50 s planejados, 12 slides no padrão de TCC) com **Davi** (abertura e base legal), **Felipe** (entrevista e requisitos), **Giuseppe** (software e demonstração) e **Enzo** (resultados e conclusão).

- Site (o sistema rodando no navegador): https://trabalhotcc3ds.github.io/demeter/
- Sem internet: abrir [`ABRIR-DEMETER.html`](../../ABRIR-DEMETER.html)
- TCC completo: [`docs/tcc/TCC_Demeter_Final.pdf`](../tcc/TCC_Demeter_Final.pdf)

## Mensagem central

O Deméter **não contorna a lei: ele torna a doação possível dentro dela.**

1. **O problema não é falta de comida.** 24,2% dos lares brasileiros tinham algum grau de insegurança alimentar em 2024 (IBGE), e o PNUMA estimou 1,05 bilhão de toneladas de resíduos alimentares em 2022.
2. **A barreira era o medo, não a lei.** A Lei nº 15.224/2025 permite doar (art. 14) e protege quem doa de boa-fé: doador e intermediário só respondem se houver dolo (arts. 15 e 16).
3. **O Deméter organiza o resto.** Só entra o excedente declarado próprio para consumo, e o recebimento registra quem recebeu e em que condições.

## Quem fala o quê

| Tempo | Slide | Quem |
| --- | --- | --- |
| 0:00–0:10 | 1 · Capa | Davi |
| 0:10–0:30 | 2 · 1 Introdução | Davi |
| 0:30–0:55 | 3 · 2 Problema de pesquisa e objetivos | Davi |
| 0:55–1:20 | 4 · 3 Fundamentação: marco legal | Davi |
| 1:20–1:45 | 5 · 4 Validação com especialista | Felipe |
| 1:45–2:15 | 6 · 5 Desenvolvimento: requisitos e fluxo | Felipe |
| 2:15–2:40 | 7 · 6 Desenvolvimento: arquitetura | Giuseppe |
| 2:40–3:10 | 8 · 7 Desenvolvimento: segurança e banco | Giuseppe |
| 3:10–4:05 | Demonstração ao vivo no site (sem slide) | Giuseppe |
| 4:05–4:25 | 9 · 8 Resultados | Enzo |
| 4:25–4:45 | 10 · 9 Conclusão | Enzo |
| — | 11 · Referências (passa direto) | Enzo |
| 4:45–4:50 | 12 · Obrigado | Enzo |

## Slides e falas

O texto de cada slide e as notas de fala. O que está marcado "decorar" deve ser dito exatamente.

### Slide 1 · Desperdício de alimentos por comércios e sua relação com pessoas em vulnerabilidade social

**Na tela:**

> CENTRO PAULA SOUZA · ETEC PROF. CAMARGO ARANHA
> Ensino Médio Integrado ao Técnico em Desenvolvimento de Sistemas
> D
> Deméter
> Desperdício de alimentos por comércios e sua relação com pessoas em vulnerabilidade social
> Deméter, plataforma digital para intermediar doações
> Pedro Henrique Melo dos Santos · Davi Almeida · Felipe Fernandes · Enzo · Gabriel Correia · Giuseppe
> Orientador: Prof. Davi Villar · São Paulo · 2026

**Notas de fala:**

DAVI · 0:00–0:10 (10 s)

PRIMEIRA FRASE (decorar): "Boa tarde. Somos a equipe do Deméter, uma plataforma web que liga comércios que têm alimento sobrando a ONGs que precisam dele."

TRANSIÇÃO: avança direto para a introdução.

### Slide 2 · Comida existe, mas não chega a quem precisa

**Na tela:**

> 1 · Introdução
> Comida existe, mas não chega a quem precisa
> 24,2%
> dos domicílios brasileiros tinham algum grau de insegurança alimentar em 2024
> Fonte: IBGE (2025)
> 1,05 bi t
> de resíduos alimentares em 2022, em domicílios, serviços de alimentação e varejo
> Fonte: PNUMA (2024)
> Justificativa: o comércio tem excedente próprio para consumo, a ONG precisa dele, e falta um processo que conecte os dois com segurança e registro.
> Deméter · TCC · Etec Prof. Camargo Aranha · 2026
> Davi Almeida · 02

**Notas de fala:**

DAVI · 0:10–0:30 (20 s)

"Em 2024, 24,2% dos lares brasileiros tinham algum grau de insegurança alimentar, segundo o IBGE, e o PNUMA estimou 1,05 bilhão de toneladas de resíduos alimentares em 2022. Comida existe: o comércio tem o excedente e a ONG precisa dele, mas falta um processo que conecte os dois com segurança e registro."

TRANSIÇÃO: "Daí veio a nossa pergunta de pesquisa."

### Slide 3 · Como conectar, com segurança, privacidade e rastreabilidade, comércios com excedente e organizações que atendem pessoas em vulnerabilidade?

**Na tela:**

> 2 · Problema de pesquisa e objetivos
> Como conectar, com segurança, privacidade e rastreabilidade, comércios com excedente e organizações que atendem pessoas em vulnerabilidade?
> Objetivo geral
> Desenvolver uma plataforma com um processo rastreável e simples para registrar, solicitar, retirar e concluir doações.
> Metodologia
> Pesquisa aplicada, exploratória e descritiva: bibliografia e dados, legislação, entrevista com nutricionista e desenvolvimento incremental com testes.
> Deméter · TCC · Etec Prof. Camargo Aranha · 2026
> Davi Almeida · 03

**Notas de fala:**

DAVI · 0:30–0:55 (25 s)

Ler com calma (decorar): "Como uma plataforma digital pode conectar, com segurança, privacidade e rastreabilidade, comércios com excedente próprio para consumo e organizações que atendem pessoas em vulnerabilidade?"

"Nosso objetivo geral foi desenvolver um processo rastreável e simples para registrar, solicitar, retirar e concluir cada doação. A pesquisa é aplicada: usamos bibliografia e dados, estudamos a legislação, entrevistamos uma nutricionista e desenvolvemos o sistema em etapas, testando cada uma."

Objetivos específicos e hipótese: TCC, seções 2.2 e 1.4 (responder se perguntarem).

### Slide 4 · A lei permite doar e protege quem doa

**Na tela:**

> 3 · Fundamentação · Marco legal
> A lei permite doar e protege quem doa
> Permite · art. 14
> Doar alimento dentro da validade e com a segurança para consumo mantida.
> Protege · arts. 15 e 16
> Quem doa de boa-fé só responde se houver dolo.
> No Deméter
> Entra: excedente separado antes do descarte e declarado próprio para consumo.
> Fica fora: restos de prato e alimento servido ou exposto.
> Também orientam o projeto: LGPD (Lei nº 13.709/2018) e boas práticas da RDC Anvisa nº 216/2004.
> Fonte: BRASIL (2025); BRASIL (2018); ANVISA (2004)
> Deméter · TCC · Etec Prof. Camargo Aranha · 2026
> Davi Almeida · 04

**Notas de fala:**

DAVI · 0:55–1:20 (25 s)

PRIMEIRA FRASE (decorar): "A maior barreira para doar não era a lei: era o medo de ser responsabilizado."

"A Lei 15.224, de 2025, permite doar alimento dentro da validade e com a segurança mantida, e protege quem doa de boa-fé: o doador só responde se houver dolo. Por isso delimitamos o que entra: só o excedente separado antes do descarte e declarado próprio para consumo; restos de prato e alimento exposto ficam fora."

ÚLTIMA FRASE (decorar): "O Deméter não contorna a lei: ele torna a doação possível dentro dela."

NUNCA dizer "burlar". TRANSIÇÃO: "O Felipe validou isso com uma especialista."

### Slide 5 · O que a nutricionista apontou virou regra no sistema

**Na tela:**

> 4 · Validação com especialista
> O que a nutricionista apontou virou regra no sistema
> Achado da entrevista → Decisão de projeto
> “Sobra limpa”: não exposta, com tempo e temperatura controlados → Declaração de elegibilidade em cada oferta
> Perecíveis têm mais risco → Instruções de armazenamento obrigatórias
> Informar produção e validade → Validade sempre; produção em refeições prontas
> Registrar quem recebeu → Nome de quem recebeu e condições conferidas
> Só organizações legalizadas → CNPJ, boas práticas e habilitação pelo administrador
> Fonte: entrevista com nutricionista da área de gestão de serviços de alimentação, conduzida por Felipe Fernandes (2026). Informação verbal.
> Deméter · TCC · Etec Prof. Camargo Aranha · 2026
> Felipe Fernandes · 05

**Notas de fala:**

FELIPE · 1:20–1:45 (25 s)

PRIMEIRA FRASE (decorar): "Para levar a lei para a prática, eu entrevistei uma nutricionista que trabalha com gestão de serviços de alimentação, e ela mudou o sistema."

"Ela explicou a 'sobra limpa', que virou a declaração do doador em cada oferta. Perecíveis viraram instruções de armazenamento obrigatórias, produção e validade passaram a ser exigidas, o recebimento registra quem recebeu e em que condições, e só participam organizações com CNPJ e boas práticas."

Se perguntarem: é prática profissional; a obrigação legal vem da lei. (TCC, Quadro 2.)

### Slide 6 · Uma oferta, uma reserva, um comprovante

**Na tela:**

> 5 · Desenvolvimento · Requisitos e fluxo
> Uma oferta, uma reserva, um comprovante
> 1
> Doador publica
> validade, produção e conservação
> 2
> ONG solicita
> vê só a região, não o endereço
> 3
> Doador aprova
> reserva para uma única ONG
> 4
> ONG confirma
> quem recebeu e em que condições
> 5
> Comprovante
> código de integridade e QR Code
> 16
> requisitos funcionais
> 12
> regras de negócio
> 10
> requisitos não funcionais
> DOA-2026-000001
> código público de cada oferta, sem dados pessoais
> Deméter · TCC · Etec Prof. Camargo Aranha · 2026
> Felipe Fernandes · 06

**Notas de fala:**

FELIPE · 1:45–2:15 (30 s)

"Com essas regras levantamos 16 requisitos funcionais, 12 regras de negócio e 10 requisitos não funcionais, e o fluxo ficou assim: o doador publica; a ONG solicita; o doador aprova e a oferta fica reservada para uma única ONG; na entrega, a ONG confirma o recebimento e o sistema gera o comprovante. Cada oferta ganha um código, como DOA-2026-000001, sem dados pessoais."

ÚLTIMA FRASE (decorar): "Para o Deméter, uma doação é um registro rastreável da origem até quem recebeu."

TRANSIÇÃO: "O Giuseppe, responsável pelo software, explica como construímos." (Modelagem: TCC, Quadro 10 e Figuras 2 e 3.)

### Slide 7 · Simples de instalar, rígido nas regras

**Na tela:**

> 6 · Desenvolvimento · Arquitetura
> Simples de instalar, rígido nas regras
> PHP 8 e SQLite, sem framework: roda em qualquer computador, sem instalar servidor de banco.
> O mesmo código roda direto no navegador (WebAssembly) e está publicado em trabalhotcc3ds.github.io/demeter.
> As telas nunca alteram o banco: toda mudança passa pela camada de regras.
> Navegador
> HTML, CSS responsivo e JavaScript mínimo
> Telas e ações
> rotas por perfil, sessão segura e token CSRF
> Regras de negócio
> uma única camada: perfil, situação, transação e auditoria
> SQLite
> 10 tabelas, índices únicos e gatilhos
> Deméter · TCC · Etec Prof. Camargo Aranha · 2026
> Giuseppe · 07

**Notas de fala:**

GIUSEPPE · 2:15–2:40 (25 s)

"Eu fui responsável pelo software. Construímos em PHP 8 com banco SQLite, sem framework, para rodar em qualquer computador sem instalar um servidor de banco. O mesmo código também roda direto no navegador, compilado para WebAssembly, e é essa versão que está publicada no site."

ÚLTIMA FRASE (decorar): "As telas nunca alteram o banco: toda mudança passa por uma única camada de regras, que confere o perfil de quem está agindo."

Se perguntarem por que não Node/MySQL: era o plano inicial; trocamos pelo mais simples de instalar e demonstrar, sem perder as garantias. Uso público exigiria servidor com HTTPS.

### Slide 8 · As regras ficam garantidas no próprio banco

**Na tela:**

> 7 · Desenvolvimento · Segurança e banco de dados
> As regras ficam garantidas no próprio banco
> Reserva única
> aprovação atômica e índice único: duas ONGs nunca ficam com a mesma oferta
> Endereço protegido
> endereço e telefone só para a ONG aprovada, até a conclusão (LGPD)
> Auditoria imutável
> gatilhos do banco impedem alterar ou apagar registros e comprovantes
> Comprovante íntegro
> código SHA-256 e QR Code para verificação pública, sem dados pessoais
> Senhas com bcrypt · token CSRF em todo formulário · o sistema não certifica o alimento
> Deméter · TCC · Etec Prof. Camargo Aranha · 2026
> Giuseppe · 08

**Notas de fala:**

GIUSEPPE · 2:40–3:10 (30 s)

PRIMEIRA FRASE: "E as regras importantes ficam garantidas no próprio banco, não só na tela."

"Reserva única: a aprovação é atômica e um índice impede duas ONGs com a mesma oferta. Endereço e telefone só aparecem para a ONG aprovada, como pede a LGPD. A auditoria e os comprovantes não podem ser alterados nem apagados, e as senhas ficam criptografadas."

ÚLTIMA FRASE (decorar): "Agora vou mostrar isso funcionando no site."

DEPOIS DESTE SLIDE: trocar para o site e fazer a demonstração (3:10–4:05, 55 s; passo a passo no roteiro e nas notas do slide escondido "Demonstração"). Ao terminar, voltar aos slides: o Enzo assume.

### Slide 9 · Os testes confirmam o funcionamento técnico

**Na tela:**

> 8 · Resultados
> Os testes confirmam o funcionamento técnico
> 152
> verificações automáticas aprovadas
> 26
> etapas na interface real
> 210
> telas auditadas, 0 problemas
> 20
> rodadas simultâneas, sempre 1 reserva
> Comprovado
> Fluxo completo da oferta ao comprovante, reserva única, privacidade do endereço e relatórios só com dados registrados.
> Ainda não medido
> Impacto social (desperdício evitado, pessoas atendidas): exige piloto com usuários reais.
> Fonte: registros de execução em docs/evidencias (e2e_test.py, ui_flow.py, ux_audit.py), 18 nov. 2026; ambiente local, dados fictícios.
> Deméter · TCC · Etec Prof. Camargo Aranha · 2026
> Enzo · 09

**Notas de fala:**

ENZO · 4:05–4:25 (20 s)

"Nada foi declarado como funcionando sem teste: rodamos 152 verificações automáticas, 26 etapas clicando na interface real e uma auditoria de 210 telas. O mais importante é a concorrência: em 20 rodadas de aprovações simultâneas, sempre só uma ONG ficou com a oferta. O que ainda não medimos é o impacto social, que exige um piloto."

### Slide 10 · Dá para conectar comércio e ONG com rastreabilidade e privacidade

**Na tela:**

> 9 · Conclusão
> Dá para conectar comércio e ONG com rastreabilidade e privacidade
> Resposta ao problema
> Regras verificáveis tornam a doação rastreável: reserva única, endereço protegido e comprovante íntegro, sem certificar o alimento.
> A hipótese se confirma na parte técnica; a redução de tempo e de desperdício depende de piloto.
> Trabalhos futuros
> - Piloto com comércios e ONGs reais
> - Hospedagem com HTTPS
> - Avisos por e-mail
> - Testes de usabilidade e acessibilidade
> Deméter · TCC · Etec Prof. Camargo Aranha · 2026
> Enzo · 10

**Notas de fala:**

ENZO · 4:25–4:45 (20 s)

"Respondendo à pergunta de pesquisa: comprovamos que dá para conectar comércio e ONG com rastreabilidade e privacidade, com regras que o próprio sistema garante, sem certificar o alimento. A hipótese se confirma na parte técnica; a redução de tempo e de desperdício só um piloto vai mostrar."

ÚLTIMA FRASE (decorar): "Os próximos passos são esse piloto, a hospedagem com HTTPS e os avisos por e-mail."

Depois desta fala, avança pelo slide de referências sem comentar e vai ao "Obrigado".

### Slide 11 · Principais fontes citadas

**Na tela:**

> Referências
> Principais fontes citadas
> AGÊNCIA NACIONAL DE VIGILÂNCIA SANITÁRIA (ANVISA). Resolução RDC nº 216, de 15 de setembro de 2004. Brasília, DF: Anvisa, 2004.
> BRASIL. Lei nº 13.709, de 14 de agosto de 2018. Lei Geral de Proteção de Dados Pessoais (LGPD). Brasília, DF, 2018.
> BRASIL. Lei nº 15.224, de 30 de setembro de 2025. Institui a Política Nacional de Combate à Perda e ao Desperdício de Alimentos. Brasília, DF, 2025.
> INSTITUTO BRASILEIRO DE GEOGRAFIA E ESTATÍSTICA (IBGE). Mais de dois milhões de lares saem da insegurança alimentar em 2024. Agência de Notícias IBGE, Rio de Janeiro, 10 out. 2025.
> PROGRAMA DAS NAÇÕES UNIDAS PARA O MEIO AMBIENTE (PNUMA). Food Waste Index Report 2024. Nairobi: UNEP, 2024.
> CENTRO PAULA SOUZA. Manual para elaboração do Trabalho de Conclusão de Curso das Escolas Técnicas do Centro Paula Souza. São Paulo: CPS, 2022.
> Lista completa, com endereços e datas de acesso, nas Referências do TCC.
> Deméter · TCC · Etec Prof. Camargo Aranha · 2026
> Enzo · 11

**Notas de fala:**

ENZO · passa direto (0 s). Não ler. Se a banca pedir, a lista completa está no TCC (página 62).

### Slide 12 · Obrigado.

**Na tela:**

> D
> Deméter
> Obrigado.
> Doação com segurança jurídica e rastreabilidade, sem certificar o alimento.
> Perguntas?
> Site
> trabalhotcc3ds.github.io/demeter
> Código e TCC
> github.com/TrabalhoTCC3DS/demeter
> Davi Almeida · Enzo · Felipe Fernandes · Gabriel Correia · Giuseppe · Pedro Henrique Melo dos Santos · Orientador: Prof. Davi Villar

**Notas de fala:**

ENZO · 4:45–4:50 (5 s)

"Obrigado. O Deméter mostra que dá para doar com segurança jurídica e rastreabilidade, sem certificar o alimento. O site, o código e o TCC estão no GitHub. Estamos à disposição."

O slide fica na tela durante as perguntas. Respostas e quem responde: roteiro da apresentação (docs/apresentacao no GitHub).

### Reserva (escondido) · Demonstração

**Na tela:**

> Agora, ao vivo · 1 min
> Demonstração
> Uma doação do começo ao fim, no site publicado, com dados fictícios.
> - ONG vê a oferta: só a região e o prazo
> - Doador aprova: reserva única
> - Endereço liberado só para a ONG aprovada
> - Recebimento confirmado
> - Comprovante com QR Code e verificação
> - Painel de impacto

**Notas de fala:**

SLIDE ESCONDIDO (reserva). A demonstração acontece direto no site, sem este slide, logo depois do slide "Garantias". Roteiro da demonstração (GIUSEPPE, 3:10–4:05, 55 s, ele fala e clica):

PREPARO: abrir trabalhotcc3ds.github.io/demeter (sem internet: ABRIR-DEMETER.html) em DUAS ABAS da mesma janela, nunca anônima. Antes de entrar: ⚙ Demonstração → "Apagar dados e recomeçar"; aba 1 doador@demeter.com publica uma oferta com fim da retirada hoje; aba 2 ong@demeter.com SOLICITA essa oferta e fica na tela da oferta. Senha: Demeter@2026.

0:00–0:10 · Aba ONG: "A ONG vê só a região e o prazo; o endereço está oculto."
0:10–0:20 · Aba doador: "Aprovar e reservar". "A oferta fica reservada para uma única ONG."
0:20–0:35 · Aba ONG, recarregar: "Agora, e só para ela, aparecem endereço e telefone." → "Registrar retirada" → "Confirmar recebimento".
0:35–0:50 · Comprovante: "Comprovante com código de integridade e QR Code; qualquer pessoa confere em 'Verificar comprovante', sem login e sem ver nomes."
0:50–0:55 · Aba doador: "Relatórios". "O painel só conta doações concluídas."

SE TRAVAR: voltar ao slide e mostrar as Figuras 14 e 15 do TCC (comprovante e painel).

### Reserva (escondido) · Tudo que afirmamos foi executado e registrado

**Na tela:**

> Validação
> Tudo que afirmamos foi executado e registrado
> 152/152
> verificações automáticas
> fluxo, permissões, privacidade, concorrência, relatórios, QR, verificação pública, painel, alertas e regiões
> 26/26
> etapas no navegador
> interface real em computador e celular; QR lido por decodificador
> 210
> páginas auditadas
> 4 perfis, computador e celular: links, contraste, foco e janelas — 0 problemas
> Concorrência: aprovações simultâneas e 20 rodadas de processos paralelos resultaram sempre em uma única reserva.
> Execução em 18/11/2026 · registros em docs/evidencias (e2e_test.py, ui_flow.py, ux_audit.py) · ambiente local, dados fictícios

**Notas de fala:**

SLIDE ESCONDIDO (reserva). Usar se a banca pedir detalhes dos testes; os números principais estão no slide "Resultados e conclusão". Quem responde: Giuseppe.

"Nada foi declarado como funcionando sem teste. Rodamos 152 verificações automáticas, que conferem a tela e o banco; 26 etapas clicando na interface real, em computador e celular; e uma auditoria de 210 telas, sem nenhum problema."

ÚLTIMA FRASE (decorar): "O teste mais importante é o de concorrência: em 20 rodadas de aprovações simultâneas, sempre só uma ONG ficou com a oferta."

### Reserva (escondido) · Melhorias da versão final, todas testadas

**Na tela:**

> Versão final · O que melhoramos
> Melhorias da versão final, todas testadas
> QR Code
> no comprovante, gerado no próprio servidor, sem biblioteca externa
> Verificação pública
> sem login e sem nomes: confere origem e integridade (SHA-256)
> Painel de impacto
> gráficos por mês e por categoria, só com doações concluídas
> Alertas de prazo
> selo de prazo e um aviso quando faltam 3 h para a retirada
> 152/152 verificações · 26/26 etapas no navegador · 210 páginas auditadas · 130 bairros e cidades
> A verificação confirma que o registro é autêntico e íntegro — não a qualidade sanitária do alimento.

**Notas de fala:**

SLIDE ESCONDIDO (reserva). Usar se a banca perguntar o que mudou na versão final: QR Code com verificação pública, painel de impacto, alertas de prazo, 130 regiões e a versão que roda no navegador. Quem responde: Giuseppe.

## Perguntas prováveis da banca

| Pergunta | Resposta curta | Quem responde |
| --- | --- | --- |
| A lei permite mesmo doar sobra de alimento? | Sim: a Lei 15.224/2025, art. 14, permite doar alimento dentro da validade e com a segurança mantida. Restos de prato e alimento exposto ficam fora do Deméter. | Davi |
| E se alguém passar mal com o alimento doado? | Pelos arts. 15 e 16, doador e intermediário só respondem se houver dolo. A ONG confere no recebimento e qualquer problema vira incidente, analisado pelo administrador. | Davi |
| O sistema garante que o alimento é seguro? | Não. Registra a declaração do doador e a conferência da ONG; a avaliação continua com eles e com a fiscalização. | Davi |
| A lei exige profissional habilitado. Como fica? | O § 1º do art. 14 coloca a exigência na instituição receptora, conforme regulamento. Tratamos na habilitação da conta, por declaração. | Felipe |
| Por que confiar numa única entrevista? | Ela orientou as regras, mas é uma limitação que o TCC reconhece. O próximo passo é um piloto com comércios e ONGs reais. | Felipe |
| Quais são os estados de uma oferta? | Disponível, reservada, em retirada, concluída, expirada, cancelada e incidente. Depois da retirada não dá para cancelar: vira incidente (TCC, Figura 2). | Felipe |
| Duas ONGs podem ficar com a mesma oferta? | Não. A aprovação é atômica e um índice do banco impede duas reservas. Em 20 rodadas de aprovações simultâneas, sempre uma só. | Giuseppe |
| Quem vê o endereço do doador? | Só a ONG aprovada, da aprovação até a conclusão. Antes, aparece só a região (LGPD). | Giuseppe |
| Por que PHP e SQLite e não Node e MySQL? | Mais simples de instalar e demonstrar, sem perder as garantias (transações, índices únicos e gatilhos). Uso público real exigiria servidor com HTTPS. | Giuseppe |
| Como o site funciona sem servidor? | O mesmo código PHP foi compilado para WebAssembly e roda no navegador, com o banco salvo nele. Cada navegador tem seus próprios dados. | Giuseppe |
| O QR Code abre no celular? | Abre o site, mas os dados da demonstração ficam no navegador deste computador, então o celular não acha o comprovante. Com um servidor real, funcionaria. | Giuseppe |
| Como a distância é calculada? | Em linha reta, entre o centro aproximado de 130 bairros e cidades, sem GPS e sem mapa. | Giuseppe |
| Como sabem que funciona? | 152 verificações automáticas, 26 etapas na interface real e auditoria de 210 telas, com registro em `docs/evidencias`. | Enzo |
| Quanto desperdício o sistema evita? | Ainda não dá para dizer: depende de um piloto com usuários reais. Comprovamos o funcionamento técnico. | Enzo |
| O que deu mais trabalho? | Combinar a lei com a prática (o que pode ou não ser doado) e garantir a reserva única mesmo com acessos simultâneos. | Enzo |

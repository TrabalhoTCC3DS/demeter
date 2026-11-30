"""Teste ponta a ponta do Deméter via HTTP (como um navegador) + checagens no SQLite.

Uso (na raiz do projeto):  python3 tests/e2e_test.py
- Cria um banco de TESTE separado (database/test-e2e.sqlite), sobe o servidor PHP
  embutido na porta 8010, executa todos os cenários e imprime PASS/FAIL.
- Não altera o banco de demonstração.
Requer: PHP 8+ com pdo_sqlite, Python 3.9+ e o pacote `requests`.
"""
import os, re, sys, time, sqlite3, subprocess, threading, html
from datetime import datetime, timedelta
from zoneinfo import ZoneInfo
import requests

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
DB = os.path.join(ROOT, 'database', 'test-e2e.sqlite')
PORT = 8010
BASE = f'http://127.0.0.1:{PORT}/index.php'
PWD = 'Demeter@2026'
TZ = ZoneInfo('America/Sao_Paulo')
ENV = dict(os.environ, DEMETER_DB=DB)
results = []
server = None
php_errors = []


def scan(text, where):
    for m in re.finditer(r'<b>(Warning|Fatal error|Notice|Deprecated)</b>:[^\n]{0,200}', text):
        php_errors.append(f'{where}: {m.group(0)}')


def start_server():
    global server
    server = subprocess.Popen(['php', '-d', 'display_errors=1', '-d', 'error_reporting=E_ALL', '-S', f'127.0.0.1:{PORT}', '-t', os.path.join(ROOT, 'php')],
                              env=ENV, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
    for _ in range(50):
        try:
            requests.get(BASE + '?view=login', timeout=1); return
        except Exception:
            time.sleep(0.1)
    raise RuntimeError('servidor não iniciou')


def stop_server():
    server.terminate(); server.wait()


def check(name, cond, info=''):
    results.append((name, bool(cond), info))
    print(('PASS ' if cond else 'FAIL ') + name + ('' if cond else f'  -> {info}'))


def q(sql, params=()):
    con = sqlite3.connect(DB); con.row_factory = sqlite3.Row
    try:
        return [dict(r) for r in con.execute(sql, params).fetchall()]
    finally:
        con.close()


def one(sql, params=()):
    rows = q(sql, params)
    return rows[0] if rows else None


def dt(**kw):
    return (datetime.now(TZ) + timedelta(**kw)).strftime('%Y-%m-%dT%H:%M')


class Client:
    def __init__(self, email=None, password=PWD):
        self.s = requests.Session(); self.html = ''
        if email: self.login(email, password)

    def get(self, view='home', **params):
        r = self.s.get(BASE, params=dict(view=view, **params)); self.html = r.text; self.status = r.status_code
        scan(r.text, view)
        return r

    def csrf(self):
        m = re.search(r'name="csrf" value="([a-f0-9]+)"', self.html)
        if not m:
            self.get('home' if self.logged else 'login')
            m = re.search(r'name="csrf" value="([a-f0-9]+)"', self.html)
        return m.group(1)

    def post(self, action, **data):
        data.update(action=action, csrf=self.csrf())
        r = self.s.post(BASE, data=data, headers={'Referer': BASE + '?view=home'}); self.html = r.text; self.status = r.status_code
        scan(r.text, action)
        return r

    logged = False

    def login(self, email, password=PWD):
        self.logged = False
        self.get('login'); r = self.post('login', email=email, password=password)
        self.logged = 'view=login' not in r.url
        if self.logged and 'view=profile' not in r.url: self.get('home')
        return self.logged

    def flash(self):
        m = re.search(r'class="notice[^"]*"[^>]*>.*?<p>(.*?)</p>', self.html, re.S)
        return html.unescape(m.group(1)).strip() if m else ''

    def ok(self):
        return 'class="notice error"' not in self.html


def offer_form(**over):
    d = dict(title='Feijoada de teste', category='Refeições prontas', description='Feijoada preparada hoje, embalada.',
             quantity='20', unit='porções', conservation='REFRIGERADO', allergens='', prepared_at=dt(hours=-1),
             storage_instructions='Manter refrigerado entre 0 e 5 graus; reaquecer antes de servir.',
             expires_at=dt(days=2), pickup_start=dt(minutes=5), pickup_end=dt(days=1), pickup_address='Rua Teste, 999 - Vila Mariana',
             region_id=str(one("SELECT id FROM regions WHERE name='Vila Mariana'")['id']), eligibility='1')
    d.update(over); return d


def last_offer_id():
    return one('SELECT MAX(id) id FROM offers')['id']


# ------------------------------------------------------------------ preparação
for suf in ('', '-wal', '-shm'):
    if os.path.exists(DB + suf): os.remove(DB + suf)
out = subprocess.run(['php', os.path.join(ROOT, 'php', 'seed.php'), '--reset'], env=ENV, capture_output=True, text=True)
check('BANCO: seed cria banco e contas', out.returncode == 0 and os.path.exists(DB), out.stdout + out.stderr)
check('BANCO: schema versão 4 e tabelas criadas', one('PRAGMA user_version')['user_version'] == 4 and
      {'users', 'offers', 'requests', 'receipts', 'notifications', 'incidents', 'audit_log'} <= {r['name'] for r in q("SELECT name FROM sqlite_master WHERE type='table'")})
check('BANCO: senhas armazenadas com hash', all(r['password_hash'].startswith('$2y$') for r in q('SELECT password_hash FROM users')))
start_server()

# ------------------------------------------------------------------ autenticação
doador, ong, admin = Client('doador@demeter.com'), Client('ong@demeter.com'), Client('admin@demeter.com')
ong2, doador2 = Client('ong2@demeter.com'), Client('doador2@demeter.com')
check('LOGIN: doador', doador.logged and 'Painel do doador' in doador.html)
check('LOGIN: ONG', ong.logged and 'Painel da ONG' in ong.html)
check('LOGIN: administrador', admin.logged and 'Painel do administrador' in admin.html)
bad = Client(); bad.login('doador@demeter.com', 'errada123')
check('LOGIN: senha errada recusada com mensagem genérica', not bad.logged and 'E-mail ou senha incorretos' in bad.flash(), bad.flash())
bad2 = Client(); bad2.login('naoexiste@x.com', 'errada123')
check('LOGIN: e-mail inexistente tem a mesma mensagem (sem enumeração)', 'E-mail ou senha incorretos' in bad2.flash())
pend = Client(); pend.login('pendente@demeter.com')
check('LOGIN: conta pendente não entra', not pend.logged and 'aguarda habilitação' in pend.flash(), pend.flash())
anon = Client(); r = anon.get('my-offers')
check('AUTH: visitante sem login é redirecionado ao login', 'view=login' in r.url)
r = anon.s.get(BASE)
check('PÁGINA INICIAL: visitante vê a página pública sem números inventados', 'Como funciona' in r.text and 'Entrar' in r.text and not re.search(r'\+\s?\d', re.sub(r'<script.*?</script>', '', r.text, flags=re.S)))
r = doador.s.post(BASE, data={'action': 'create_offer', 'csrf': 'invalido', **offer_form()})
check('SEGURANÇA: POST sem token CSRF válido é rejeitado', 'formulário inválido' in r.text)

# ------------------------------------------------------------------ criação de oferta
n0 = one('SELECT COUNT(*) c FROM offers')['c']
doador.get('offer-form'); doador.post('create_offer', **offer_form(expires_at=dt(hours=-1)))
check('OFERTA: validade vencida é bloqueada', 'vencido' in doador.flash(), doador.flash())
doador.get('offer-form'); doador.post('create_offer', **offer_form(pickup_end=dt(days=3)))
check('OFERTA: retirada após o vencimento é bloqueada', 'antes do vencimento' in doador.flash(), doador.flash())
f = offer_form(); f.pop('eligibility'); doador.get('offer-form'); doador.post('create_offer', **f)
check('OFERTA: sem declaração de elegibilidade é bloqueada', 'Lei nº 15.224' in doador.flash(), doador.flash())
doador.get('offer-form'); doador.post('create_offer', **offer_form(prepared_at=''))
check('OFERTA: refeição preparada exige data de produção', 'data e a hora de produção' in doador.flash(), doador.flash())
doador.get('offer-form'); doador.post('create_offer', **offer_form(storage_instructions=''))
check('OFERTA: alimento refrigerado exige instruções de armazenamento', 'instruções de armazenamento' in doador.flash(), doador.flash())
check('OFERTA: tentativas inválidas não gravaram nada', one('SELECT COUNT(*) c FROM offers')['c'] == n0)
doador.get('offer-form'); doador.post('create_offer', **offer_form())
A = last_offer_id(); offA = one('SELECT * FROM offers WHERE id=?', (A,))
check('OFERTA: criada como DISPONIVEL com código e UUID', doador.ok() and offA['status'] == 'DISPONIVEL' and re.match(r'DOA-\d{4}-\d{6}', offA['code']) and len(offA['uuid']) == 36, doador.flash())
doador.get('my-offers'); check('OFERTA: aparece em "Minhas ofertas"', offA['code'] in doador.html)

# ------------------------------------------------------------------ busca e filtros
ong.get('offers', q='Feijoada'); check('BUSCA: palavra-chave encontra a oferta', offA['code'] in ong.html)
ong.get('offers', category='Refeições prontas'); check('BUSCA: filtro categoria inclui', offA['code'] in ong.html)
ong.get('offers', category='Bebidas'); check('BUSCA: filtro categoria exclui', offA['code'] not in ong.html)
ong.get('offers', conservation='CONGELADO'); check('BUSCA: filtro conservação', offA['code'] not in ong.html)
ong.get('offers', region_id=str(one("SELECT id FROM regions WHERE name='Itaquera'")['id'])); check('BUSCA: filtro bairro', offA['code'] not in ong.html)
ong.get('offers', max_km='5'); inc5 = offA['code'] in ong.html          # Liberdade -> Vila Mariana ~3,4 km
ong.get('offers', max_km='2'); exc2 = offA['code'] not in ong.html
check('BUSCA: filtro de distância (5 km inclui, 2 km exclui)', inc5 and exc2)
ong.get('offers', min_qty='50'); check('BUSCA: filtro quantidade mínima', offA['code'] not in ong.html)
ong.get('offers', valid_until=(datetime.now(TZ) + timedelta(days=10)).strftime('%Y-%m-%d')); check('BUSCA: filtro validade', offA['code'] not in ong.html)
ong.get('offers'); check('PRIVACIDADE: catálogo não mostra endereço completo', 'Rua Teste, 999' not in ong.html and offA['code'] in ong.html)
ong.get('offer', id=A); check('PRIVACIDADE: detalhe antes da aprovação não mostra endereço/telefone', 'Rua Teste, 999' not in ong.html and '98888-1001' not in ong.html)

# ------------------------------------------------------------------ solicitação
ong.post('request_offer', id=A, message='Retiramos amanhã')
reqA = one('SELECT * FROM requests WHERE offer_id=? AND ngo_id=(SELECT id FROM users WHERE email=?)', (A, 'ong@demeter.com'))
check('SOLICITAÇÃO: ONG solicita (PENDENTE)', reqA and reqA['status'] == 'PENDENTE', ong.flash())
ong.get('offer', id=A); ong.post('request_offer', id=A)
check('SOLICITAÇÃO: duplicada é bloqueada', 'já possui' in ong.flash(), ong.flash())
ong2.get('offer', id=A); ong2.post('request_offer', id=A)
reqA2 = one('SELECT * FROM requests WHERE offer_id=? AND ngo_id=(SELECT id FROM users WHERE email=?)', (A, 'ong2@demeter.com'))
check('SOLICITAÇÃO: segunda ONG também solicita', reqA2 and reqA2['status'] == 'PENDENTE')
check('NOTIFICAÇÃO: doador avisado das solicitações', one("SELECT COUNT(*) c FROM notifications WHERE user_id=? AND type='NOVA_SOLICITACAO' AND message LIKE ?", (offA['donor_id'], f"%{offA['code']}%"))['c'] == 2)

# ------------------------------------------------------------------ permissões
ong.post('approve_request', id=reqA['id']); check('PERMISSÃO: ONG não pode aprovar', 'permissão' in ong.flash() and one('SELECT status FROM requests WHERE id=?', (reqA['id'],))['status'] == 'PENDENTE', ong.flash())
doador2.post('approve_request', id=reqA['id']); check('PERMISSÃO: outro doador não aprova oferta alheia', 'não encontrada' in doador2.flash(), doador2.flash())
doador2.post('cancel_offer', id=A, reason='teste indevido'); check('PERMISSÃO: outro doador não cancela oferta alheia', one('SELECT status FROM offers WHERE id=?', (A,))['status'] == 'DISPONIVEL')
ong.get('my-offers'); check('PERMISSÃO: ONG não abre tela do doador (403)', ong.status == 403)
doador.get('admin-users'); check('PERMISSÃO: doador não abre administração (403)', doador.status == 403)
doador.get('audit'); check('PERMISSÃO: doador não abre auditoria (403)', doador.status == 403)
ong.get('offer-form'); check('PERMISSÃO: ONG não cria oferta (403)', ong.status == 403)
ong.post('create_offer', **offer_form()); check('PERMISSÃO: ONG não cria oferta via POST', 'permissão' in ong.flash())

# ------------------------------------------------------------------ aprovação, dupla aprovação, reserva
doador.get('offer', id=A); doador.post('approve_request', id=reqA['id'])
check('APROVAÇÃO: oferta fica RESERVADA', one('SELECT status FROM offers WHERE id=?', (A,))['status'] == 'RESERVADA', doador.flash())
check('APROVAÇÃO: solicitação APROVADA', one('SELECT status FROM requests WHERE id=?', (reqA['id'],))['status'] == 'APROVADA')
check('APROVAÇÃO: outras pendentes ENCERRADAS', one('SELECT status FROM requests WHERE id=?', (reqA2['id'],))['status'] == 'ENCERRADA')
doador.post('approve_request', id=reqA2['id'])
check('DUPLA APROVAÇÃO: segunda aprovação falha de forma controlada', 'notice error' in doador.html and one("SELECT COUNT(*) c FROM requests WHERE offer_id=? AND status='APROVADA'", (A,))['c'] == 1, doador.flash())
check('DUPLA APROVAÇÃO: falha registrada na auditoria', one("SELECT COUNT(*) c FROM audit_log WHERE action='SOLICITACAO_APROVADA' AND result='FALHA' AND entity_id=?", (reqA2['id'],))['c'] >= 1)
ong.get('offers'); check('RESERVA: oferta reservada some do catálogo', offA['code'] not in ong.html)
ong2.get('offer', id=A); ong2.post('request_offer', id=A); check('RESERVA: nova solicitação em oferta reservada é bloqueada', 'não está mais disponível' in ong2.flash(), ong2.flash())
check('NOTIFICAÇÃO: ONG aprovada e ONG encerrada notificadas',
      one("SELECT COUNT(*) c FROM notifications WHERE type='SOLICITACAO_APROVADA' AND message LIKE ?", (f"%{reqA['code']}%",))['c'] == 1 and
      one("SELECT COUNT(*) c FROM notifications WHERE type='SOLICITACAO_ENCERRADA' AND message LIKE ?", (f"%{reqA2['code']}%",))['c'] == 1)

# ------------------------------------------------------------------ proteção de dados após aprovação
ong.get('offer', id=A); check('PRIVACIDADE: ONG aprovada vê endereço e telefone do doador', 'Rua Teste, 999' in ong.html and '98888-1001' in ong.html)
ong2.get('offer', id=A); check('PRIVACIDADE: ONG não aprovada não vê endereço/telefone', 'Rua Teste, 999' not in ong2.html and '98888-1001' not in ong2.html)
doador.get('offer', id=A); check('PRIVACIDADE: doador vê contato da ONG aprovada', '97777-2001' in doador.html)
doador2.get('offer', id=A); check('PRIVACIDADE: outro doador não acessa a oferta (403)', doador2.status == 403 and 'Rua Teste' not in doador2.html)
admin.get('offer', id=A); check('AUDITORIA: consulta do admin a dados restritos é registrada', one("SELECT COUNT(*) c FROM audit_log WHERE action='ADMIN_VISUALIZOU_DADOS_RESTRITOS' AND entity_id=?", (A,))['c'] >= 1)

# ------------------------------------------------------------------ edição/cancelamento conforme regras
doador.get('offer-form', id=A); check('EDIÇÃO: bloqueada após reserva (tela)', 'não pode mais ser editada' in doador.html)
doador.post('update_offer', id=A, version=str(one('SELECT version FROM offers WHERE id=?', (A,))['version']), **offer_form(title='Mudado'))
check('EDIÇÃO: bloqueada após reserva (POST)', 'Só é possível editar' in doador.flash() and one('SELECT title FROM offers WHERE id=?', (A,))['title'] == 'Feijoada de teste')

# ------------------------------------------------------------------ retirada e confirmação
ong.post('confirm_receipt', id=A, quantity_received='20', received_by_name='Ana Souza', condition_check='CONFORME'); check('RETIRADA: confirmar antes da retirada é bloqueado', 'Registre a retirada' in ong.flash(), ong.flash())
ong2.post('register_pickup', id=A); check('PERMISSÃO: ONG não aprovada não registra retirada', one('SELECT status FROM offers WHERE id=?', (A,))['status'] == 'RESERVADA')
doador.get('offer', id=A); doador.post('register_pickup', id=A)
check('RETIRADA: doador registra (EM_RETIRADA)', one('SELECT status FROM offers WHERE id=?', (A,))['status'] == 'EM_RETIRADA', doador.flash())
doador.post('cancel_offer', id=A, reason='quero cancelar'); check('CANCELAMENTO: proibido após a retirada (RN05)', 'após a retirada' in doador.flash(), doador.flash())
ong2.post('confirm_receipt', id=A, quantity_received='20', received_by_name='Ana Souza', condition_check='CONFORME'); check('PERMISSÃO: outra ONG não confirma recebimento', 'Somente a ONG' in ong2.flash(), ong2.flash())
ong.get('offer', id=A); check('BOAS PRÁTICAS: oferta mostra instruções de armazenamento e aviso de não certificação', 'Manter refrigerado entre 0 e 5 graus' in ong.html and 'não certifica a segurança sanitária' in ong.html)
ong.post('confirm_receipt', id=A, quantity_received='20', notes='', received_by_name='', condition_check='CONFORME')
check('RECEBIMENTO: exige nome de quem recebeu', 'nome de quem recebeu' in ong.flash(), ong.flash())
ong.post('confirm_receipt', id=A, quantity_received='20', notes='', received_by_name='Ana Souza', condition_check='')
check('RECEBIMENTO: exige registro das condições conferidas', 'condições do alimento' in ong.flash(), ong.flash())
ong.post('confirm_receipt', id=A, quantity_received='20', notes='', received_by_name='Ana Souza', condition_check='RESSALVA')
check('RECEBIMENTO: ressalva exige observação', 'ressalvas' in ong.flash(), ong.flash())
ong.post('confirm_receipt', id=A, quantity_received='18', notes='', received_by_name='Ana Souza', condition_check='CONFORME')
check('CONFIRMAÇÃO: quantidade menor exige observação', 'divergência' in ong.flash(), ong.flash())
ong.post('confirm_receipt', id=A, quantity_received='25', notes='', received_by_name='Ana Souza', condition_check='CONFORME')
check('CONFIRMAÇÃO: quantidade acima da ofertada é bloqueada', 'no máximo' in ong.flash(), ong.flash())
ong.post('confirm_receipt', id=A, quantity_received='18', notes='Duas porções vieram abertas e foram descartadas.', received_by_name='Ana Souza', condition_check='RESSALVA')
rc = one('SELECT * FROM receipts WHERE offer_id=?', (A,))
check('CONCLUSÃO: oferta CONCLUIDA e comprovante emitido', one('SELECT status FROM offers WHERE id=?', (A,))['status'] == 'CONCLUIDA' and rc and rc['quantity_received'] == 18, ong.flash())
check('RECEBIMENTO: nome de quem recebeu e condições gravados no comprovante', rc['received_by_name'] == 'Ana Souza' and rc['condition_check'] == 'RESSALVA')
check('COMPROVANTE: tela abre após confirmação', 'Comprovante' in ong.html and rc['code'] in ong.html and 'Integridade conferida' in ong.html)
doador.get('receipt', code=rc['code']); check('COMPROVANTE: doador acessa', doador.status == 200 and '18 porções' in doador.html and 'Integridade conferida' in doador.html)
admin.get('receipt', code=rc['code']); check('COMPROVANTE: admin acessa', admin.status == 200 and rc['code'] in admin.html)
ong2.get('receipt', code=rc['code']); check('COMPROVANTE: ONG não participante é bloqueada (403)', ong2.status == 403 and 'Feijoada' not in ong2.html)
doador2.get('receipt', code=rc['code']); check('COMPROVANTE: outro doador é bloqueado (403)', doador2.status == 403)
try:
    con = sqlite3.connect(DB); con.execute('UPDATE receipts SET quantity_received=999 WHERE id=?', (rc['id'],)); con.commit(); tampered = True
except sqlite3.DatabaseError:
    tampered = False
finally:
    con.close()
check('COMPROVANTE: banco impede alteração do comprovante', not tampered)
ong.get('offer', id=A); check('PRIVACIDADE: endereço deixa de aparecer para a ONG após a conclusão', 'Rua Teste, 999' not in ong.html)
check('NOTIFICAÇÃO: retirada e conclusão notificadas', one("SELECT COUNT(*) c FROM notifications WHERE type='RETIRADA_REGISTRADA' AND message LIKE ?", (f"%{offA['code']}%",))['c'] == 1 and
      one("SELECT COUNT(*) c FROM notifications WHERE type='DOACAO_CONCLUIDA' AND message LIKE ?", (f"%{rc['code']}%",))['c'] == 2)

# ------------------------------------------------------------------ histórico e notificações
ong.get('history'); check('HISTÓRICO: ONG vê a doação com comprovante', offA['code'] in ong.html and rc['code'] in ong.html)
doador.get('history'); check('HISTÓRICO: doador vê a doação', offA['code'] in doador.html and rc['code'] in doador.html)
ong2.get('history'); check('HISTÓRICO: ONG encerrada vê situação mas não o comprovante alheio', offA['code'] in ong2.html and rc['code'] not in ong2.html)
doador.get('offer', id=A); check('HISTÓRICO: linha do tempo completa na oferta', all(t in doador.html for t in ['Oferta publicada', 'Solicitação enviada', 'Solicitação aprovada', 'Retirada registrada', 'Recebimento confirmado']))
doador.get('notifications'); unread_before = one("SELECT COUNT(*) c FROM notifications WHERE user_id=? AND read_at IS NULL", (offA['donor_id'],))['c']
check('NOTIFICAÇÕES: listadas na tela com contador', 'Doação' in doador.html or 'confirmou o recebimento' in doador.html)
doador.post('read_all_notifications'); check('NOTIFICAÇÕES: marcar todas como lidas', unread_before > 0 and one("SELECT COUNT(*) c FROM notifications WHERE user_id=? AND read_at IS NULL", (offA['donor_id'],))['c'] == 0)

# ------------------------------------------------------------------ recusa
doador.get('offer-form'); doador.post('create_offer', **offer_form(title='Pão de queijo congelado', category='Panificação', conservation='CONGELADO', unit='kg', quantity='8'))
B = last_offer_id(); ong2.get('offer', id=B); ong2.post('request_offer', id=B)
reqB = one('SELECT * FROM requests WHERE offer_id=?', (B,))
doador.get('offer', id=B); doador.post('reject_request', id=reqB['id'], reason='Já combinado com outra entidade da região')
check('RECUSA: solicitação RECUSADA e oferta continua DISPONIVEL', one('SELECT status FROM requests WHERE id=?', (reqB['id'],))['status'] == 'RECUSADA' and one('SELECT status FROM offers WHERE id=?', (B,))['status'] == 'DISPONIVEL')
check('RECUSA: ONG notificada com motivo', one("SELECT COUNT(*) c FROM notifications WHERE type='SOLICITACAO_RECUSADA' AND message LIKE '%outra entidade%'")['c'] == 1)
doador.post('approve_request', id=reqB['id']); check('RECUSA: solicitação recusada não pode ser aprovada depois', 'já foi decidida' in doador.flash() and one('SELECT status FROM offers WHERE id=?', (B,))['status'] == 'DISPONIVEL')

# ------------------------------------------------------------------ edição e cancelamento permitidos
v = one('SELECT version FROM offers WHERE id=?', (B,))['version']
doador.get('offer-form', id=B); doador.post('update_offer', id=B, version=str(v), **offer_form(title='Pão de queijo congelado (editado)', category='Panificação', conservation='CONGELADO', unit='kg', quantity='10'))
check('EDIÇÃO: permitida enquanto disponível', one('SELECT title, quantity FROM offers WHERE id=?', (B,)) == {'title': 'Pão de queijo congelado (editado)', 'quantity': 10.0}, doador.flash())
doador.post('update_offer', id=B, version=str(v), **offer_form(title='Versão velha'))
check('EDIÇÃO: versão desatualizada é rejeitada (controle otimista)', 'alterada por outra operação' in doador.flash(), doador.flash())
doador.post('cancel_offer', id=B, reason='Produto foi usado internamente')
check('CANCELAMENTO: oferta disponível cancelada com motivo', one('SELECT status, cancel_reason FROM offers WHERE id=?', (B,))['status'] == 'CANCELADA')
ong.get('offers'); check('CANCELAMENTO: cancelada não aparece no catálogo', 'Pão de queijo' not in ong.html)

# ------------------------------------------------------------------ desistência da ONG após aprovação
doador.get('offer-form'); doador.post('create_offer', **offer_form(title='Salada de frutas'))
C = last_offer_id(); ong.get('offer', id=C); ong.post('request_offer', id=C); reqC = one('SELECT * FROM requests WHERE offer_id=?', (C,))
doador.get('offer', id=C); doador.post('approve_request', id=reqC['id'])
ong.get('offer', id=C); ong.post('cancel_request', id=reqC['id'], reason='Sem veículo disponível')
check('DESISTÊNCIA: reserva desfeita e oferta volta a DISPONIVEL', one('SELECT status FROM offers WHERE id=?', (C,))['status'] == 'DISPONIVEL' and one('SELECT status FROM requests WHERE id=?', (reqC['id'],))['status'] == 'CANCELADA', ong.flash())

# ------------------------------------------------------------------ concorrência real (requisições HTTP simultâneas)
doador.get('offer-form'); doador.post('create_offer', **offer_form(title='Lote concorrente'))
D = last_offer_id()
ong.get('offer', id=D); ong.post('request_offer', id=D); ong2.get('offer', id=D); ong2.post('request_offer', id=D)
reqs = [r['id'] for r in q('SELECT id FROM requests WHERE offer_id=? ORDER BY id', (D,))]
d_a, d_b = Client('doador@demeter.com'), Client('doador@demeter.com')   # duas sessões do doador (ex.: dois funcionários)
for c in (d_a, d_b): c.get('offer', id=D)
tokens = [d_a.csrf(), d_b.csrf()]
barrier = threading.Barrier(2); outs = []
def fire(c, tok, rid):
    barrier.wait(); outs.append(c.s.post(BASE, data={'action': 'approve_request', 'id': rid, 'csrf': tok}, headers={'Referer': BASE}).text)
ts = [threading.Thread(target=fire, args=(d_a, tokens[0], reqs[0])), threading.Thread(target=fire, args=(d_b, tokens[1], reqs[1]))]
[t.start() for t in ts]; [t.join() for t in ts]
approved = one("SELECT COUNT(*) c FROM requests WHERE offer_id=? AND status='APROVADA'", (D,))['c']
check('CONCORRÊNCIA: duas aprovações simultâneas via HTTP → só uma reserva', approved == 1 and sum('notice error' in o for o in outs) == 1, f'aprovadas={approved}')

# concorrência em processos PHP separados chamando a regra diretamente (20 rodadas)
script = os.path.join(ROOT, 'tests', 'apoio', 'race_approve.php')
fails = 0
for i in range(20):
    out = subprocess.run(['php', script, 'prepare'], env=ENV, capture_output=True, text=True).stdout.split()
    off, r1, r2 = out
    procs = [subprocess.Popen(['php', script, 'approve', r, str(time.time() + 0.6)], env=ENV, stdout=subprocess.PIPE, text=True) for r in (r1, r2)]
    res = [p.communicate()[0].strip() for p in procs]
    n = one("SELECT COUNT(*) c FROM requests WHERE offer_id=? AND status='APROVADA'", (int(off),))['c']
    if n != 1 or sorted(res) != ['FALHA', 'OK']: fails += 1
check('CONCORRÊNCIA: 20 rodadas de processos paralelos → sempre exatamente 1 aprovação', fails == 0, f'rodadas com erro: {fails}')

# ------------------------------------------------------------------ expiração
doador.get('offer-form'); doador.post('create_offer', **offer_form(title='Quentinhas que vão expirar'))
E = last_offer_id(); ong.get('offer', id=E); ong.post('request_offer', id=E)
con = sqlite3.connect(DB)
con.execute("UPDATE offers SET pickup_start=datetime(pickup_start,'-3 days'), pickup_end=? WHERE id=?", ((datetime.now(TZ) - timedelta(minutes=1)).strftime('%Y-%m-%d %H:%M:%S'), E)); con.commit(); con.close()
ong.get('offers')
check('EXPIRAÇÃO: oferta vencida vira EXPIRADA automaticamente', one('SELECT status FROM offers WHERE id=?', (E,))['status'] == 'EXPIRADA')
check('EXPIRAÇÃO: não aparece nos resultados disponíveis', 'Quentinhas que vão expirar' not in ong.html)
check('EXPIRAÇÃO: solicitação pendente encerrada e envolvidos notificados', one('SELECT status FROM requests WHERE offer_id=?', (E,))['status'] == 'ENCERRADA' and
      one("SELECT COUNT(*) c FROM notifications WHERE type='OFERTA_EXPIRADA' AND link LIKE ?", (f'%id={E}',))['c'] == 2)
ong.get('offer', id=E); ong.post('request_offer', id=E); check('EXPIRAÇÃO: não aceita nova solicitação', 'não está mais disponível' in ong.flash() or 'notice error' in ong.html)

# ------------------------------------------------------------------ incidentes
doador.get('offer-form'); doador.post('create_offer', **offer_form(title='Lote com incidente'))
F = last_offer_id(); ong.get('offer', id=F); ong.post('request_offer', id=F); reqF = one('SELECT * FROM requests WHERE offer_id=?', (F,))
doador.get('offer', id=F); doador.post('approve_request', id=reqF['id'])
ong.get('offer', id=F); ong.post('open_incident', offer_id=F, type='LOGISTICO', description='Endereço de retirada estava fechado no horário combinado.')
inc = one('SELECT * FROM incidents WHERE offer_id=?', (F,))
check('INCIDENTE: aberto pela ONG suspende a oferta (INCIDENTE)', inc and one('SELECT status FROM offers WHERE id=?', (F,))['status'] == 'INCIDENTE', ong.flash())
check('INCIDENTE: administradores notificados', one("SELECT COUNT(*) c FROM notifications WHERE type='INCIDENTE_ABERTO' AND message LIKE ?", (f"%{inc['code']}%",))['c'] >= 2)
doador.post('register_pickup', id=F); check('INCIDENTE: fluxo bloqueado enquanto suspenso', one('SELECT status FROM offers WHERE id=?', (F,))['status'] == 'INCIDENTE')
ong2.get('incident', id=inc['id']); check('INCIDENTE: terceiro não visualiza (403)', ong2.status == 403)
admin.get('incident', id=inc['id']); admin.post('update_incident', id=inc['id'], status='EM_ANALISE', resolution='Contatando o doador', outcome='SEM_ALTERACAO')
check('INCIDENTE: admin coloca em análise', one('SELECT status FROM incidents WHERE id=?', (inc['id'],))['status'] == 'EM_ANALISE', admin.flash())
admin.post('update_incident', id=inc['id'], status='RESOLVIDO', resolution='Novo horário combinado entre as partes.', outcome='RETOMAR')
check('INCIDENTE: resolvido com retomada → volta a RESERVADA', one('SELECT status FROM offers WHERE id=?', (F,))['status'] == 'RESERVADA' and one('SELECT status FROM incidents WHERE id=?', (inc['id'],))['status'] == 'RESOLVIDO', admin.flash())
doador.get('offer', id=F); doador.post('register_pickup', id=F)
ong.get('offer', id=F); ong.post('open_incident', offer_id=F, type='SANITARIO', description='Alimento chegou com temperatura inadequada, não foi aceito.')
inc2 = one('SELECT * FROM incidents WHERE offer_id=? ORDER BY id DESC', (F,))
admin.get('incident', id=inc2['id']); admin.post('update_incident', id=inc2['id'], status='RESOLVIDO', resolution='Doação cancelada por risco sanitário.', outcome='CANCELAR_OFERTA')
check('INCIDENTE: após retirada, resolução cancela a doação', one('SELECT status FROM offers WHERE id=?', (F,))['status'] == 'CANCELADA' and one('SELECT status FROM requests WHERE id=?', (reqF['id'],))['status'] == 'ENCERRADA')
doador.post('open_incident', type='CADASTRAL', description='Preciso atualizar o CNPJ cadastrado.')
check('INCIDENTE: incidente geral sem oferta', one("SELECT COUNT(*) c FROM incidents WHERE offer_id IS NULL AND type='CADASTRAL'")['c'] == 1)
ong.post('update_incident', id=inc2['id'], status='RESOLVIDO', resolution='x', outcome='RETOMAR'); check('PERMISSÃO: ONG não trata incidentes', 'permissão' in ong.flash())

# ------------------------------------------------------------------ relatório
admin.get('reports', **{'from': '2000-01-01', 'to': '2100-12-31'})
real_concl = one('SELECT COUNT(*) c FROM receipts')['c']; real_pub = one('SELECT COUNT(*) c FROM offers')['c']
real_canc = one("SELECT COUNT(*) c FROM offers WHERE status='CANCELADA'")['c']
m_pub = re.search(r'<small>Ofertas publicadas</small><strong>(\d+)</strong>', admin.html); m_con = re.search(r'<small>Doações concluídas</small><strong>(\d+)</strong>', admin.html)
check('RELATÓRIO: números batem com o banco', m_pub and int(m_pub.group(1)) == real_pub and m_con and int(m_con.group(1)) == real_concl, f'{m_pub and m_pub.group(1)}/{real_pub} {m_con and m_con.group(1)}/{real_concl}')
check('RELATÓRIO: canceladas não contam como concluídas', real_canc >= 2 and int(m_con.group(1)) == real_concl and real_concl == one("SELECT COUNT(*) c FROM offers WHERE status='CONCLUIDA'")['c'])
n_concl_offers = one("SELECT COUNT(*) c FROM offers WHERE status='CONCLUIDA'")['c']
exp = f"{n_concl_offers / real_pub * 100:.1f}".replace('.', ',') + '%'
check('RELATÓRIO: taxa de conclusão calculada corretamente', exp in admin.html, exp)
r = admin.s.get(BASE, params={'view': 'reports', 'from': '2000-01-01', 'to': '2100-12-31', 'export': 'csv'})
check('RELATÓRIO: exportação CSV com comprovantes reais', r.headers.get('Content-Type', '').startswith('text/csv') and rc['code'] in r.text and r.text.count('CMP-') == real_concl)
doador2.get('reports', **{'from': '2000-01-01', 'to': '2100-12-31'})
check('RELATÓRIO: doador vê somente os próprios dados', 'Feijoada' not in doador2.html and 'Bolos e salgados' in doador2.html)
ong.get('reports', **{'from': '2000-01-01', 'to': '2100-12-31'}); check('RELATÓRIO: ONG vê suas solicitações', 'Solicitações feitas' in ong.html and 'Feijoada' in ong.html)
admin.get('reports', **{'from': '1990-01-01', 'to': '1990-01-31'}); check('RELATÓRIO: período sem dados mostra zero/—, sem números inventados', '<small>Ofertas publicadas</small><strong>0</strong>' in admin.html and '<small>Taxa de conclusão</small><strong>—</strong>' in admin.html)

# ------------------------------------------------------------------ administração de contas
anon = Client(); anon.get('register')
reg = dict(role='ONG', name='ONG Nova de Teste', responsible='Fulana', phone='(11) 95555-0000', document='', region_id='1', address='Rua Nova, 1 - Centro', email='nova@teste.com', password='Senha1234', privacy='1', good_practices='1')
anon.post('register', **reg); check('CADASTRO: CNPJ obrigatório para ONG/doador', 'CNPJ' in anon.flash() and not one("SELECT id FROM users WHERE email='nova@teste.com'"), anon.flash())
reg['document'] = '00.000.000/0009-09'; reg.pop('good_practices'); anon.get('register'); anon.post('register', **reg)
check('CADASTRO: declaração de boas práticas obrigatória', 'boas práticas' in anon.flash() and not one("SELECT id FROM users WHERE email='nova@teste.com'"), anon.flash())
reg['good_practices'] = '1'; anon.get('register'); anon.post('register', **reg)
newu = one("SELECT * FROM users WHERE email='nova@teste.com'")
check('CADASTRO: autocadastro fica PENDENTE com CNPJ e declaração registrados', newu and newu['status'] == 'PENDENTE' and newu['document'] and newu['good_practices_declared_at'], anon.flash())
x = Client(); x.login('nova@teste.com', 'Senha1234'); check('CADASTRO: pendente não acessa', not x.logged)
admin.get('admin-users'); admin.post('admin_user_status', id=newu['id'], status='ATIVO')
x = Client(); check('ADMIN: habilita conta e ela passa a entrar', x.login('nova@teste.com', 'Senha1234'))
admin.post('admin_user_status', id=newu['id'], status='BLOQUEADO'); x.get('home')
check('ADMIN: bloqueio derruba a sessão ativa imediatamente', 'view=inicio' in x.s.get(BASE + '?view=home').url)
x2 = Client(); x2.login('nova@teste.com', 'Senha1234'); check('ADMIN: conta bloqueada não entra', not x2.logged and 'bloqueada' in x2.flash())
admin.post('admin_user_status', id=one("SELECT id FROM users WHERE email='admin@demeter.com'")['id'], status='BLOQUEADO'); check('ADMIN: não bloqueia a si mesmo', 'própria conta' in admin.flash())
admin.post('admin_reset_password', id=newu['id']); admin.post('admin_user_status', id=newu['id'], status='ATIVO')
admin.get('admin-users')
admin.post('admin_reset_password', id=newu['id']); m = re.search(r'(Tmp\d{6}x)', admin.html)
y = Client(); y.login('nova@teste.com', m.group(1) if m else 'x')
check('ADMIN: senha temporária funciona e exige troca', m and y.logged and 'Defina uma nova senha' in y.html)
r = y.get('offers'); check('ADMIN: com senha temporária, outras telas redirecionam para troca', 'view=profile' in r.url and 'Alterar senha' in y.html)
y.post('change_password', current_password=m.group(1), new_password='NovaSenha99'); z = Client()
check('SENHA: troca de senha funciona', z.login('nova@teste.com', 'NovaSenha99'))
admin.get('admin-user-new'); admin.post('admin_create_user', role='DOADOR', name='Mercado Criado Pelo Admin', responsible='Pedro', phone='(11) 94444-0000', document='00.000.000/0010-10', good_practices='1', region_id='2', address='Rua Admin, 50', email='mercado@teste.com', password='Inicial123')
w = Client(); check('ADMIN: cria conta ativa (troca de senha obrigatória)', w.login('mercado@teste.com', 'Inicial123') and 'Defina uma nova senha' in w.html)
fz = Client(); fz.get('forgot'); fz.post('forgot', email='ong@demeter.com')
check('SENHA: "esqueci minha senha" gera pedido para o admin', one("SELECT COUNT(*) c FROM password_reset_requests WHERE status='PENDENTE'")['c'] == 1 and 'Se o e-mail estiver cadastrado' in fz.flash())
lock = Client()
for _ in range(5): lock.login('doador2@demeter.com', 'errada000')
lock.login('doador2@demeter.com'); check('SEGURANÇA: bloqueio temporário após 5 tentativas', not lock.logged and 'Muitas tentativas' in lock.flash(), lock.flash())
admin.post('admin_user_status', id=one("SELECT id FROM users WHERE email='doador2@demeter.com'")['id'], status='ATIVO')
check('ADMIN: desbloqueio libera o login', Client('doador2@demeter.com').logged)

# ------------------------------------------------------------------ melhorias: QR, verificação pública, painel de impacto, alertas de prazo
full_hash = one('SELECT hash FROM receipts WHERE code=?', (rc['code'],))['hash']; short = full_hash[:16].upper()
doador.get('receipt', code=rc['code'])
check('QR: comprovante traz QR Code e o link de verificação', 'class="receipt-qr"' in doador.html and '<svg' in doador.html and f"view=verificar&amp;c={rc['code']}&amp;h={short}" in doador.html)
pub = Client(); pub.get('verificar', c=rc['code'], h=short)
names = [r['name'] for r in q('SELECT name FROM users WHERE id IN (?, ?)', (rc['donor_id'], rc['ngo_id']))]
check('VERIFICAÇÃO: visitante confirma comprovante autêntico sem login', pub.status == 200 and 'Comprovante autêntico' in pub.html and rc['code'] in pub.html)
check('VERIFICAÇÃO: página pública não mostra nomes, endereço nem quem recebeu (LGPD)', all(n not in pub.html for n in names) and 'Rua Teste' not in pub.html and 'Ana Souza' not in pub.html)
pub.get('verificar', c=rc['code'], h='0' * 16)
check('VERIFICAÇÃO: código de verificação errado não confirma nem revela dados', 'Não foi possível confirmar' in pub.html and 'Comprovante autêntico' not in pub.html and 'Quantidade recebida' not in pub.html)
check('VERIFICAÇÃO: consultas ficam na auditoria (sucesso e falha)', one("SELECT COUNT(*) c FROM audit_log WHERE action='COMPROVANTE_VERIFICADO' AND result='SUCESSO'")['c'] >= 1 and one("SELECT COUNT(*) c FROM audit_log WHERE action='COMPROVANTE_VERIFICADO' AND result='FALHA'")['c'] >= 1)
doador.get('verificar', c=rc['code'], h=short); check('VERIFICAÇÃO: usuário logado também consegue verificar', doador.status == 200 and 'Comprovante autêntico' in doador.html)
win_start = (datetime.now(TZ).replace(day=1) - timedelta(days=150)).replace(day=1).strftime('%Y-%m-01')
today = datetime.now(TZ).strftime('%Y-%m-%d')
def impact_ok(client, where_sql, params):
    client.get('reports', **{'from': '2000-01-01', 'to': today})
    m = re.search(r'Últimos 6 meses até [^·]+· total (\d+)', client.html)
    db_total = one(f"SELECT COUNT(*) c FROM receipts WHERE received_at >= ? {where_sql}", (win_start + ' 00:00:00', *params))['c']
    cats = q(f"SELECT category, COUNT(*) n FROM receipts WHERE 1=1 {where_sql} GROUP BY category", params)
    cats_ok = all(html.escape(c['category']) in client.html for c in cats)
    return bool(m) and int(m.group(1)) == db_total and cats_ok, (m.group(1) if m else None, db_total)
ok_admin, info = impact_ok(admin, '', ())
check('IMPACTO: painel do admin bate com os comprovantes do banco', 'Painel de impacto' in admin.html and ok_admin, info)
ok_ong, info = impact_ok(ong2, 'AND ngo_id = (SELECT id FROM users WHERE email=?)', ('ong2@demeter.com',))
check('IMPACTO: ONG vê só os próprios recebimentos no painel', ok_ong, info)
doador.get('offer-form'); doador.post('create_offer', **offer_form(title='Pão de forma (prazo curto)', pickup_end=dt(hours=2)))
P = last_offer_id()
ong.get('offers'); check('ALERTA: catálogo mostra "Retirada termina em" para janela curta', 'Retirada termina em' in ong.html)
ong.get('offer', id=P); ong.post('request_offer', id=P)
rqP = one('SELECT id FROM requests WHERE offer_id=? AND status=?', (P, 'PENDENTE'))
doador.get('offer', id=P); doador.post('approve_request', id=rqP['id'])
ong.get('home'); ong.get('home'); ong.get('offer', id=P)
ong_id = one("SELECT id FROM users WHERE email='ong@demeter.com'")['id']
check('ALERTA: ONG com reserva recebe um único aviso de prazo de retirada', one("SELECT COUNT(*) c FROM notifications WHERE user_id=? AND type='PRAZO_RETIRADA' AND link=?", (ong_id, f'index.php?view=offer&id={P}'))['c'] == 1)
check('ALERTA: página da oferta reservada mostra o prazo', 'Retirada termina em' in ong.html)
doador.get('offer-form'); doador.post('create_offer', **offer_form(title='Bolo sem procura', pickup_end=dt(hours=1)))
P2 = last_offer_id(); doador.get('home'); doador.get('home')
donor_id = one("SELECT id FROM users WHERE email='doador@demeter.com'")['id']
check('ALERTA: doador é avisado uma vez de oferta sem solicitação perto do fim', one("SELECT COUNT(*) c FROM notifications WHERE user_id=? AND type='PRAZO_OFERTA' AND link=?", (donor_id, f'index.php?view=offer&id={P2}'))['c'] == 1)
check('ALERTA: oferta com janela longa não gera aviso', one("SELECT COUNT(*) c FROM notifications WHERE type IN ('PRAZO_RETIRADA','PRAZO_OFERTA') AND link LIKE ?", (f'index.php?view=offer&id={A}',))['c'] == 0)

# ------------------------------------------------------------------ auditoria
admin.get('audit'); check('AUDITORIA: tela lista eventos', 'SOLICITACAO_APROVADA' in admin.html and 'RECEBIMENTO_CONFIRMADO' in admin.html)
admin.get('audit', result='NEGADO'); check('AUDITORIA: registra acessos negados', 'ACESSO_NEGADO' in admin.html)
try:
    con = sqlite3.connect(DB); con.execute('DELETE FROM audit_log'); con.commit(); deleted = True
except sqlite3.DatabaseError:
    deleted = False
finally:
    con.close()
check('AUDITORIA: registros não podem ser apagados (RN06)', not deleted and one('SELECT COUNT(*) c FROM audit_log')['c'] > 50)

# ------------------------------------------------------------------ migração de banco antigo (versão 2 -> 3)
mig = DB + '.mig'
for suf in ('', '-wal', '-shm'):
    if os.path.exists(mig + suf): os.remove(mig + suf)
con = sqlite3.connect(mig)
with open(os.path.join(ROOT, 'tests', 'apoio', 'schema_v2.sql'), encoding='utf-8') as fh: con.executescript(fh.read())
con.execute("INSERT INTO users (uuid, code, name, responsible, email, password_hash, role, status, created_at, updated_at) VALUES ('u','USR-1','Antigo','X','a@a.com','h','ONG','ATIVO','2026-01-01','2026-01-01')")
con.commit(); con.close()
out = subprocess.run(['php', '-r', 'require "php/services.php"; setup_database(); echo db()->query("PRAGMA user_version")->fetchColumn();'], cwd=ROOT, env=dict(ENV, DEMETER_DB=mig), capture_output=True, text=True)
con = sqlite3.connect(mig); cols = {r[1] for r in con.execute('PRAGMA table_info(receipts)')} | {r[1] for r in con.execute('PRAGMA table_info(offers)')} | {r[1] for r in con.execute('PRAGMA table_info(users)')}
kept = con.execute("SELECT COUNT(*) FROM users WHERE email='a@a.com'").fetchone()[0]; con.close()
check('MIGRAÇÃO: banco da versão anterior é atualizado sem perder dados', out.stdout.strip() == '4' and {'storage_instructions', 'received_by_name', 'condition_check', 'good_practices_declared_at'} <= cols and kept == 1, out.stdout + out.stderr)
con = sqlite3.connect(mig); zl = con.execute("SELECT COUNT(*) FROM regions WHERE zone='Zona Leste'").fetchone()[0]; nz = con.execute('SELECT COUNT(*) FROM regions WHERE zone IS NULL').fetchone()[0]; con.close()
check('MIGRAÇÃO: regiões novas (Zona Leste, Grande SP) entram e as antigas ganham zona', zl >= 30 and nz == 0, f'zl={zl} sem_zona={nz}')
for suf in ('', '-wal', '-shm'):
    if os.path.exists(mig + suf): os.remove(mig + suf)

# ------------------------------------------------------------------ persistência após reinício
before = (one('SELECT COUNT(*) c FROM offers')['c'], one('SELECT COUNT(*) c FROM receipts')['c'], one('SELECT COUNT(*) c FROM audit_log')['c'])
stop_server(); start_server()
again = Client('ong@demeter.com'); again.get('history')
check('PERSISTÊNCIA: dados mantidos após reiniciar o servidor', again.logged and rc['code'] in again.html and
      (one('SELECT COUNT(*) c FROM offers')['c'], one('SELECT COUNT(*) c FROM receipts')['c']) == before[:2])
out = subprocess.run(['php', os.path.join(ROOT, 'php', 'seed.php')], env=ENV, capture_output=True, text=True)
check('REGIÕES: 130 bairros/cidades agrupados por zona (capital, Grande SP, litoral e interior)', one('SELECT COUNT(*) c FROM regions')['c'] == 130 and one("SELECT COUNT(*) c FROM regions WHERE name IN ('Guaianases','Cidade Tiradentes','Guarulhos','Santo André','Osasco')")['c'] == 5)
ong.get('offers'); check('REGIÕES: filtro mostra as zonas em grupos', '<optgroup label="Zona Leste">' in ong.html and '<optgroup label="Grande SP — ABC">' in ong.html)
check('PERSISTÊNCIA: rodar o seed de novo não apaga dados', 'já possui dados' in out.stdout and one('SELECT COUNT(*) c FROM offers')['c'] == before[0])

check('QUALIDADE: nenhuma mensagem de erro/aviso do PHP nas páginas', not php_errors, '; '.join(php_errors[:5]))
stop_server()
passed = sum(1 for _, ok, _ in results if ok)
print(f'\nRESULTADO: {passed}/{len(results)} verificações passaram')
for suf in ('', '-wal', '-shm'):
    if os.path.exists(DB + suf): os.remove(DB + suf)
sys.exit(0 if passed == len(results) else 1)

"""Teste de interface no navegador (Playwright/Chromium): executa o fluxo principal clicando nos botões reais.
Uso: python3 tests/ui_flow.py [pasta_para_screenshots]
Cria um banco de teste separado (database/test-ui.sqlite) e sobe o servidor na porta 8020."""
import os, sys, subprocess, time, re
from datetime import datetime, timedelta
from zoneinfo import ZoneInfo
import requests
from playwright.sync_api import sync_playwright, expect

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
DB = os.path.join(ROOT, 'database', 'test-ui.sqlite')
OUT = sys.argv[1] if len(sys.argv) > 1 else os.path.join(ROOT, 'tests', 'screenshots')
os.makedirs(OUT, exist_ok=True)
ENV = dict(os.environ, DEMETER_DB=DB)
BASE = 'http://127.0.0.1:8020/index.php'
TZ = ZoneInfo('America/Sao_Paulo')
subprocess.run(['php', os.path.join(ROOT, 'php', 'seed.php'), '--reset'], env=ENV, check=True, capture_output=True)
srv = subprocess.Popen(['php', '-S', '127.0.0.1:8020', '-t', os.path.join(ROOT, 'php')], env=ENV, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
for _ in range(50):
    try: requests.get(BASE, timeout=1); break
    except Exception: time.sleep(0.1)

steps = []
def step(name): steps.append(name); print('OK  ', name)
def dt(**kw): return (datetime.now(TZ) + timedelta(**kw)).strftime('%Y-%m-%dT%H:%M')

try:
    with sync_playwright() as p:
        b = p.chromium.launch(args=['--lang=pt-BR'], env={**os.environ, 'LANG': 'pt_BR.UTF-8', 'LANGUAGE': 'pt_BR'})
        def login(ctx, email):
            pg = ctx.new_page(); pg.goto(BASE + '?view=login')
            pg.fill('#email', email); pg.fill('#password', 'Demeter@2026'); pg.locator('#password').press('Enter')
            expect(pg.locator('.app-main')).to_be_visible(); return pg
        # ---------- Página pública: carrossel de etapas e links principais ----------
        def no_overflow(pg): return pg.evaluate('document.documentElement.scrollWidth <= window.innerWidth')
        def active(pg): return pg.evaluate("[...document.querySelectorAll('.carousel-slide')].findIndex(s => !s.hidden)")
        def check_slide(pg, i):
            assert active(pg) == i, (active(pg), i)
            expect(pg.locator(f'.carousel-dot[data-go="{i}"]')).to_have_attribute('aria-current', 'true')
            assert pg.locator('.carousel-dot[aria-current="true"]').count() == 1
            expect(pg.locator(f'#etapa-{i + 1}')).to_be_visible(); expect(pg.locator(f'.carousel-art[data-art="{i}"]')).to_have_class(re.compile('is-active'))
        pub = b.new_page(viewport={'width': 1280, 'height': 900}); pub.goto(BASE)
        expect(pub.locator('h1')).to_contain_text('Excedente de alimentos'); check_slide(pub, 0)
        expect(pub.locator('#etapa-1')).to_contain_text('Comércio publica o excedente')
        pub.wait_for_timeout(6600); check_slide(pub, 1); step('carrossel avança sozinho para a etapa 2 (sem interação)')
        pub.click('[data-next]'); check_slide(pub, 2); expect(pub.locator('#etapa-3')).to_contain_text('comprovante')
        pub.click('[data-next]'); check_slide(pub, 0); pub.click('[data-prev]'); check_slide(pub, 2)
        pub.click('.carousel-dot[data-go="1"]'); check_slide(pub, 1); expect(pub.locator('#etapa-2')).to_contain_text('ONG encontra e solicita')
        pub.click('.carousel-dot[data-go="0"]'); check_slide(pub, 0); step('carrossel: setas anterior/próxima e 3 indicadores respondem ao clique')
        pub.locator('[data-next]').focus(); pub.keyboard.press('ArrowRight'); check_slide(pub, 1); pub.keyboard.press('ArrowLeft'); check_slide(pub, 0)
        pub.keyboard.press('Enter'); check_slide(pub, 1); step('carrossel: teclado (setas e Enter)')
        expect(pub.locator('[data-pause]')).to_have_attribute('aria-label', 'Retomar avanço automático')
        pub.wait_for_timeout(6600); check_slide(pub, 1)
        pub.click('[data-pause]'); expect(pub.locator('[data-pause]')).to_have_attribute('aria-label', 'Pausar avanço automático')
        pub.mouse.move(5, 5); pub.wait_for_timeout(6600); check_slide(pub, 2); step('carrossel: interação para o avanço automático; botão retoma')
        pub.screenshot(path=f'{OUT}/00-inicio-carrossel.png')
        for label, url, expected in [('Entrar', 'view=login', 'Entrar na sua conta'), ('Solicitar cadastro', 'view=register', 'Solicitar cadastro'),
                                     ('Privacidade', 'view=privacy', 'Privacidade')]:
            pub.goto(BASE); pub.locator('.site-header').get_by_role('link', name=label).click(); assert url in pub.url, pub.url
            expect(pub.locator('main')).to_contain_text(expected)
        pub.goto(BASE); pub.click('text=Quero doar alimentos'); expect(pub.locator('input[name=role][value=DOADOR]')).to_be_checked()
        pub.goto(BASE); pub.click('.hero-actions >> text=Sou uma ONG'); expect(pub.locator('input[name=role][value=ONG]')).to_be_checked()
        pub.click('text=Já tenho uma conta'); pub.click('text=Esqueci minha senha'); expect(pub.locator('h2')).to_contain_text('Esqueci minha senha')
        pub.click('text=Voltar ao login'); pub.click('text=Solicitar cadastro'); assert 'view=register' in pub.url
        pub.goto(BASE); pub.click('.desktop-nav >> text=Como funciona'); expect(pub.locator('#como-funciona')).to_be_in_viewport()
        hrefs = set(pub.eval_on_selector_all('a[href]', 'els => els.map(a => a.href)'))
        pub.goto(BASE + '?view=login'); hrefs |= set(pub.eval_on_selector_all('a[href]', 'els => els.map(a => a.href)'))
        for h in hrefs: assert requests.get(h, timeout=5).status_code == 200, h
        step(f'links da página pública funcionam ({len(hrefs)} endereços, todos 200)')
        mob = b.new_page(viewport={'width': 390, 'height': 844}); mob.goto(BASE)
        expect(mob.locator('.site-header').get_by_role('link', name='Entrar')).to_be_visible()
        expect(mob.locator('.site-header').get_by_role('link', name='Cadastro')).to_be_visible()
        mob.click('.carousel-dot[data-go="2"]'); check_slide(mob, 2)
        mob.click('[data-prev]'); check_slide(mob, 1); assert no_overflow(mob)
        box = mob.locator('[data-next]').bounding_box(); assert box['width'] >= 40 and box['height'] >= 40
        mob.screenshot(path=f'{OUT}/00b-inicio-carrossel-celular.png', full_page=True); step('carrossel e cabeçalho funcionam no celular (390px), sem rolagem lateral')
        mob.close(); pub.close()
        # Cadastro público desligado: nenhum link para a rota e rota inexistente
        env2 = dict(ENV, DEMETER_PUBLIC_REGISTRATION='0')
        srv2 = subprocess.Popen(['php', '-S', '127.0.0.1:8021', '-t', os.path.join(ROOT, 'php')], env=env2, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
        try:
            B2 = 'http://127.0.0.1:8021/index.php'
            for _ in range(50):
                try: requests.get(B2, timeout=1); break
                except Exception: time.sleep(0.1)
            off = b.new_page(viewport={'width': 1280, 'height': 900})
            for v in ('inicio', 'login', 'forgot', 'privacy'):
                off.goto(f'{B2}?view={v}')
                assert off.locator('a[href*="view=register"]').count() == 0, v
                assert off.get_by_text(re.compile('Cadastrar|Solicitar cadastro|Quero doar|Sou uma ONG')).count() == 0, v
            r = off.goto(f'{B2}?view=register'); assert r.status == 404
            off.goto(f'{B2}?view=inicio'); off.click('.hero-actions >> text=Entrar na plataforma'); assert 'view=login' in off.url
            sess = requests.Session(); tok = re.search(r'name="csrf" value="([^"]+)"', sess.get(f'{B2}?view=login').text).group(1)
            r = sess.post(B2, data={'csrf': tok, 'action': 'register', 'name': 'X'}, allow_redirects=False)
            assert r.status_code in (302, 303) and 'view=login' in r.headers['Location'], r.headers
            assert 'cadastro é feito pelo administrador' in sess.get(B2 + r.headers['Location'].split('index.php')[-1]).text
            off.close(); step('ALLOW_PUBLIC_REGISTRATION=false: nenhum botão/link de cadastro e rota inexistente (404)')
        finally:
            srv2.terminate(); srv2.wait()

        d_ctx, o_ctx = b.new_context(viewport={'width': 1280, 'height': 900}), b.new_context(viewport={'width': 390, 'height': 844})
        doador = login(d_ctx, 'doador@demeter.com'); step('doador entra (desktop)')
        ong = login(o_ctx, 'ong@demeter.com'); step('ONG entra (celular 390px)')

        doador.click('text=+ Nova oferta')
        doador.fill('#title', 'Lasanha de legumes (teste UI)'); doador.select_option('#category', 'Refeições prontas')
        doador.fill('#description', 'Lasanha assada hoje, porcionada.'); doador.fill('#quantity', '12'); doador.select_option('#unit', 'porções')
        doador.select_option('#conservation', 'REFRIGERADO'); doador.fill('#expires_at', dt(days=2))
        doador.fill('#prepared_at', dt(hours=-1)); doador.fill('#storage_instructions', 'Manter refrigerado; reaquecer até ferver antes de servir.')
        doador.fill('#pickup_start', dt(minutes=5)); doador.fill('#pickup_end', dt(days=1))
        doador.check('input[name=eligibility]'); doador.screenshot(path=f'{OUT}/01-doador-nova-oferta.png', full_page=True)
        doador.click('button:has-text("Publicar oferta")')
        expect(doador.locator('.notice')).to_contain_text('Oferta publicada'); code = re.search(r'DOA-\d{4}-\d{6}', doador.content()).group(0)
        step(f'doador publica oferta pelo formulário ({code})')

        expect(ong.locator('#sidebar')).not_to_be_in_viewport()
        ong.click('.mobile-menu'); expect(ong.locator('#sidebar')).to_be_in_viewport(); step('menu lateral abre no celular e fecha com Esc')
        ong.keyboard.press('Escape'); expect(ong.locator('#sidebar')).not_to_be_in_viewport(); ong.click('.mobile-menu')
        ong.click('#sidebar >> text=Buscar ofertas'); ong.fill('#q', 'Lasanha'); ong.click('button:has-text("Filtrar")')
        expect(ong.locator('.food-card')).to_have_count(1); assert 'Rua Exemplo das Flores' not in ong.content()
        ong.screenshot(path=f'{OUT}/02-ong-busca-celular.png', full_page=True); step('ONG encontra a oferta pela busca (sem endereço exposto)')
        expect(ong.locator('.food-card .deadline')).to_contain_text('Retirada termina em'); step('catálogo mostra alerta de prazo da retirada (janela termina em menos de 24 h)')
        ong.click('.food-card >> text=Ver detalhes e solicitar'); ong.click('button:has-text("Solicitar retirada")')
        expect(ong.locator('#dlg-request')).to_be_visible(); ong.fill('#message', 'Retiramos às 15h.')
        ong.screenshot(path=f'{OUT}/02b-ong-janela-solicitacao.png'); ong.click('button:has-text("Enviar solicitação")')
        expect(ong.locator('.notice')).to_contain_text('Solicitação enviada'); step('ONG solicita a retirada')

        doador.goto(BASE); expect(doador.locator('.app-nav b')).to_be_visible(); step('doador vê contador de notificações')
        cestas = doador.locator('.transaction-card', has_text='Cestas de hortifrúti')
        cestas.locator('button:has-text("Recusar")').click(); dlg = doador.locator('dialog[open]')
        expect(dlg).to_be_visible(); dlg.locator('textarea').fill('Já combinado com outra entidade'); dlg.locator('button:has-text("Confirmar recusa")').click()
        expect(doador.locator('.notice')).to_contain_text('Solicitação recusada'); step('doador recusa outra solicitação pela janela (modal)')
        doador.goto(BASE); doador.click('a:has-text("Lasanha de legumes (teste UI)")')
        doador.screenshot(path=f'{OUT}/03-doador-decide.png', full_page=True)
        doador.click('button:has-text("Aprovar e reservar")'); expect(doador.locator('.status-big')).to_contain_text('Reservada')
        step('doador aprova → oferta reservada')

        ong.reload(); expect(ong.locator('.restricted')).to_contain_text('Rua Exemplo das Flores')
        ong.screenshot(path=f'{OUT}/04-ong-reserva-endereco-liberado.png', full_page=True); step('endereço e contato liberados para a ONG aprovada')
        ong.click('button:has-text("Registrar retirada realizada")'); expect(ong.locator('.status-big')).to_contain_text('Em retirada'); step('ONG registra a retirada')
        ong.fill('#qr', '12'); ong.select_option('#condition_check', 'CONFORME'); assert ong.input_value('#received_by_name'); ong.screenshot(path=f'{OUT}/04b-ong-confirmacao-recebimento.png', full_page=True); ong.click('button:has-text("Confirmar recebimento")')
        expect(ong.locator('.receipt')).to_contain_text('Integridade conferida'); ong.screenshot(path=f'{OUT}/05-comprovante-celular.png', full_page=True)
        step('ONG confirma recebimento → comprovante emitido')

        doador.reload(); expect(doador.locator('.status-big')).to_contain_text('Concluída')
        doador.click('text=Ver comprovante'); doador.screenshot(path=f'{OUT}/06-comprovante-desktop.png', full_page=True); step('doador abre o comprovante')
        qr_png = f'{OUT}/06b-qr-comprovante.png'; doador.locator('.receipt-qr svg').screenshot(path=qr_png)
        import cv2
        img = cv2.imread(qr_png); img = cv2.copyMakeBorder(img, 40, 40, 40, 40, cv2.BORDER_CONSTANT, value=(255, 255, 255))
        url, *_ = cv2.QRCodeDetector().detectAndDecode(img)
        if not url: url = cv2.wechat_qrcode_WeChatQRCode().detectAndDecode(img)[0][0]
        assert re.search(r'view=verificar&c=CMP-\d{4}-\d{6}&h=[0-9A-F]{16}$', url), url
        v_ctx = b.new_context(viewport={'width': 390, 'height': 844}); vis = v_ctx.new_page(); vis.goto(url)
        expect(vis.locator('.verify-result')).to_contain_text('Comprovante autêntico'); assert 'Rua Exemplo das Flores' not in vis.content()
        assert vis.evaluate('document.documentElement.scrollWidth <= window.innerWidth'); vis.screenshot(path=f'{OUT}/06c-verificacao-publica-celular.png', full_page=True)
        vis.fill('#h', '0000000000000000'); vis.click('button:has-text("Verificar")'); expect(vis.locator('.verify-result')).to_contain_text('Não foi possível confirmar')
        v_ctx.close(); step('QR do comprovante decodificado abre a verificação pública sem login; código errado não confirma')
        doador.goto(BASE + '?view=history'); assert code in doador.content(); step('histórico mostra a doação')
        doador.goto(BASE + '?view=reports'); expect(doador.locator('main')).to_contain_text('Painel de impacto')
        assert doador.locator('.chart-fill').count() >= 1; doador.locator('details.chart-data summary').first.click(); expect(doador.locator('details.chart-data table').first).to_be_visible()
        doador.screenshot(path=f'{OUT}/07-relatorio.png', full_page=True); step('relatório abre com painel de impacto (gráficos e tabela de dados)')

        a_ctx = b.new_context(viewport={'width': 1280, 'height': 900}); adm = login(a_ctx, 'admin@demeter.com')
        adm.screenshot(path=f'{OUT}/08-admin-painel.png', full_page=True)
        adm.click('button:has-text("Habilitar")'); expect(adm.locator('.notice')).to_contain_text('Situação da conta atualizada'); step('admin habilita conta pendente')
        adm.goto(BASE + '?view=audit'); adm.screenshot(path=f'{OUT}/09-auditoria.png', full_page=True); step('admin abre auditoria')
        b.close()
    print(f'\nUI: {len(steps)} etapas concluídas sem erro')
finally:
    srv.terminate(); srv.wait()
    for s in ('', '-wal', '-shm'):
        if os.path.exists(DB + s): os.remove(DB + s)

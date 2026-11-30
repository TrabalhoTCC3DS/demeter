import re, sys, os
from datetime import datetime, timedelta
from zoneinfo import ZoneInfo
from playwright.sync_api import sync_playwright, expect
HTML = 'file://' + os.path.abspath(sys.argv[1]); OUT = sys.argv[2]; os.makedirs(OUT, exist_ok=True)
TZ = ZoneInfo('America/Sao_Paulo')
def dt(**kw): return (datetime.now(TZ) + timedelta(**kw)).strftime('%Y-%m-%dT%H:%M')
n = 0
def step(s):
    global n; n += 1; print('OK  ', s, flush=True)
errors = []
with sync_playwright() as p:
    b = p.chromium.launch()
    ctx = b.new_context(viewport={'width': 1280, 'height': 900}, accept_downloads=True)
    def open_tab(w=1280, h=900):
        pg = ctx.new_page(); pg.set_viewport_size({'width': w, 'height': h})
        pg.on('pageerror', lambda e: errors.append(str(e)))
        pg.goto(HTML); pg.wait_for_selector('#app', state='visible', timeout=60000); return pg
    F = lambda pg: pg.frame_locator('#app')
    def html(pg): return pg.frame_locator('#app').locator('html').inner_html()
    def login(pg, email):
        f = F(pg); f.locator('#email, a:has-text("Entrar"):visible').first.wait_for()
        if not f.locator('#email').count(): f.locator('a:has-text("Entrar"):visible').first.click()
        f.locator('#email').fill(email); f.locator('#password').fill('Demeter@2026'); f.locator('#password').press('Enter')
        expect(f.locator('.app-main')).to_be_visible()
    pub = open_tab(); f = F(pub)
    expect(f.locator('h1')).to_contain_text('Excedente de alimentos'); step('abre o arquivo HTML direto do disco (file://), sem servidor')
    f.locator('[data-next]').click(); assert f.locator('.carousel-slide:not([hidden])').count() == 1; step('JavaScript da página (carrossel) funciona')
    f.locator('.desktop-nav >> text=Privacidade').click(); expect(f.locator('main')).to_contain_text('Privacidade'); assert '#' in pub.url and 'view=privacy' in pub.url
    pub.go_back(); expect(f.locator('h1')).to_contain_text('Excedente'); step('links internos e botão Voltar do navegador funcionam')
    login(pub, 'doador@demeter.com'); doador = pub; step('doador entra (login + sessão + redirecionamento)')
    ong = open_tab(390, 844); login(ong, 'ong@demeter.com'); step('ONG entra em outra aba (celular 390px), sessão separada')
    fd = F(doador)
    fd.locator('text=+ Nova oferta').click()
    fd.locator('#title').fill('Lasanha de legumes (teste HTML)'); fd.locator('#category').select_option('Refeições prontas')
    fd.locator('#description').fill('Lasanha assada hoje.'); fd.locator('#quantity').fill('12'); fd.locator('#unit').select_option('porções')
    fd.locator('#conservation').select_option('REFRIGERADO'); fd.locator('#expires_at').fill(dt(days=2)); fd.locator('#prepared_at').fill(dt(hours=-1))
    fd.locator('#storage_instructions').fill('Manter refrigerado.'); fd.locator('#pickup_start').fill(dt(minutes=5)); fd.locator('#pickup_end').fill(dt(hours=20))
    fd.locator('input[name=eligibility]').check(); fd.locator('button:has-text("Publicar oferta")').click()
    expect(fd.locator('.notice')).to_contain_text('Oferta publicada'); code = re.search(r'DOA-\d{4}-\d{6}', html(doador)).group(0); step(f'doador publica oferta ({code})')
    fo = F(ong); fo.locator('.mobile-menu').click(); fo.locator('#sidebar >> text=Buscar ofertas').click()
    fo.locator('#q').fill('Lasanha'); fo.locator('button:has-text("Filtrar")').click()
    expect(fo.locator('.food-card')).to_have_count(1); expect(fo.locator('.food-card .deadline')).to_contain_text('Retirada termina em')
    step('ONG (outra aba) vê a oferta nova: abas sincronizadas; selo de prazo aparece')
    fo.locator('.food-card >> text=Ver detalhes e solicitar').click(); fo.locator('button:has-text("Solicitar retirada")').click()
    expect(fo.locator('#dlg-request')).to_be_visible(); fo.locator('#message').fill('Retiramos às 15h.'); fo.locator('button:has-text("Enviar solicitação")').click()
    expect(fo.locator('.notice')).to_contain_text('Solicitação enviada'); step('ONG solicita (janela modal + formulário POST)')
    fd.locator('a.brand:visible').first.click(); fd.locator('a:has-text("Lasanha de legumes (teste HTML)")').first.click()
    fd.locator('button:has-text("Aprovar e reservar"):visible').first.click(); expect(fd.locator('.status-big')).to_contain_text('Reservada'); step('doador aprova → reservada')
    ong.reload(); ong.wait_for_selector('#app', state='visible', timeout=60000); fo = F(ong)
    expect(fo.locator('.restricted')).to_contain_text('Rua Exemplo das Flores'); step('recarregar a aba mantém a página, a sessão e os dados')
    fo.locator('button:has-text("Registrar retirada realizada")').click(); expect(fo.locator('.status-big')).to_contain_text('Em retirada')
    fo.locator('#qr').fill('12'); fo.locator('#condition_check').select_option('CONFORME'); fo.locator('button:has-text("Confirmar recebimento")').click()
    expect(fo.locator('.receipt')).to_contain_text('Integridade conferida'); step('ONG registra retirada e confirma → comprovante')
    doador.reload(); doador.wait_for_selector('#app', state='visible', timeout=60000); fd = F(doador)
    expect(fd.locator('.status-big')).to_contain_text('Concluída'); fd.locator('text=Ver comprovante').click()
    expect(fd.locator('.receipt-qr svg')).to_be_visible(); doador.screenshot(path=f'{OUT}/comprovante.png'); step('doador vê comprovante com QR')
    link = fd.locator('a[href*="view=verificar"]').first
    href = link.get_attribute('href') if link.count() else None
    cmp = re.search(r'CMP-\d{4}-\d{6}', html(doador)).group(0); short = re.search(r'[0-9A-F]{4}-[0-9A-F]{4}-[0-9A-F]{4}-[0-9A-F]{4}', html(doador)).group(0)
    vis = open_tab(390, 844); fv = F(vis); fv.locator('text=Verificar comprovante').first.click()
    fv.locator('#c').fill(cmp); fv.locator('#h').fill(short); fv.locator('button:has-text("Verificar")').click()
    expect(fv.locator('.verify-result')).to_contain_text('Comprovante autêntico'); vis.screenshot(path=f'{OUT}/verificar.png')
    fv.locator('#h').fill('0000000000000000'); fv.locator('button:has-text("Verificar")').click(); expect(fv.locator('.verify-result')).to_contain_text('Não foi possível'); vis.close()
    step('verificação pública (formulário GET) confirma o código certo e recusa o errado')
    fd.locator('text=Voltar à oferta').click(); fd.locator('a:has-text("Relatórios"):visible').first.click(); expect(fd.locator('main')).to_contain_text('Painel de impacto')
    assert fd.locator('.chart-fill').count() >= 1; doador.screenshot(path=f'{OUT}/relatorio.png', full_page=True); step('relatórios com painel de impacto')
    csv = fd.locator('a[href*="csv"], button:has-text("CSV"), a:has-text("CSV")').first
    if csv.count():
        with doador.expect_download() as d: csv.click()
        path = d.value.path(); txt = open(path, encoding='utf-8-sig', errors='replace').read(); assert code in txt or len(txt) > 50, txt[:200]
        step(f'exportação CSV baixa o arquivo ({d.value.suggested_filename})')
    fd.locator('form:has(input[value=logout]) button, button:has-text("Sair")').first.click(); expect(fd.locator('h1, h2').first).to_be_visible()
    login(doador, 'admin@demeter.com'); fa = F(doador)
    fa.locator('button:has-text("Habilitar")').first.click(); expect(fa.locator('.notice')).to_contain_text('Situação da conta atualizada')
    fa.locator('a:has-text("Auditoria"):visible').first.click(); expect(fa.locator('main')).to_contain_text('COMPROVANTE_VERIFICADO'); step('admin habilita conta e vê a auditoria (inclui as verificações)')
    doador.on('dialog', lambda d: d.accept())
    doador.click('#btn-tools'); doador.click('#btn-reset'); doador.wait_for_selector('#app', state='visible', timeout=60000)
    login(doador, 'doador@demeter.com'); assert 'teste HTML' not in html(doador); step('botão "Apagar dados e recomeçar" volta aos dados de exemplo')
    b.close()
print('erros de JS:', errors)
print(f'\nHTML: {n} etapas concluídas')

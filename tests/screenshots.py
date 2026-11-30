"""Captura telas principais (desktop e celular) para conferência visual.
Uso: python3 tests/screenshots.py http://127.0.0.1:8000 pasta_saida"""
import sys, os
from playwright.sync_api import sync_playwright
BASE, OUT = sys.argv[1], sys.argv[2]
os.makedirs(OUT, exist_ok=True)
PAGES = {
    'publico': [],
    'doador': ['home', 'my-offers', 'offer&id=2', 'offer-form', 'requests', 'reports', 'history', 'receipt&code=CMP-2026-000001'],
    'ong': ['home', 'offers', 'offer&id=1', 'requests', 'notifications', 'profile'],
    'admin': ['home', 'admin-users', 'audit', 'incidents', 'offer&id=6', 'reports'],
}
with sync_playwright() as p:
    b = p.chromium.launch(args=['--lang=pt-BR'], env={**os.environ, 'LANG': 'pt_BR.UTF-8', 'LANGUAGE': 'pt_BR'})
    for vp_name, vp in [('desk', {'width': 1366, 'height': 900}), ('mob', {'width': 390, 'height': 844})]:
        ctx = b.new_context(viewport=vp)
        pg = ctx.new_page()
        for v in ['inicio', 'login', 'register']:
            pg.goto(BASE + '/index.php?view=' + v); pg.screenshot(path=f'{OUT}/{vp_name}-publico-{v}.png', full_page=True)
        for who, views in PAGES.items():
            if not views: continue
            ctx.clear_cookies()
            pg.goto(BASE + '/index.php?view=login')
            pg.fill('#email', f'{who}@demeter.com'); pg.fill('#password', 'Demeter@2026'); pg.click('button:has-text("Entrar") >> nth=0')
            for v in views:
                pg.goto(BASE + '/index.php?view=' + v)
                pg.screenshot(path=f'{OUT}/{vp_name}-{who}-{v.replace("&id=", "-").replace("&code=", "-")}.png', full_page=True)
        ctx.close()
    b.close()
print('ok')

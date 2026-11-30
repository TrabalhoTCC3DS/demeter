import re, sys, os
from playwright.sync_api import sync_playwright, expect
HTML = 'file://' + os.path.abspath(sys.argv[1])
bad, total = [], 0
with sync_playwright() as p:
    b = p.chromium.launch()
    for email in (None, 'doador@demeter.com', 'ong@demeter.com', 'admin@demeter.com'):
        ctx = b.new_context(viewport={'width': 1280, 'height': 900}); pg = ctx.new_page()
        pg.goto(HTML); pg.wait_for_selector('#app', state='visible', timeout=60000); f = pg.frame_locator('#app')
        if email:
            pg.evaluate("DemeterApp.go('GET','/index.php?view=login')"); f.locator('#email').fill(email); f.locator('#password').fill('Demeter@2026'); f.locator('#password').press('Enter')
            expect(f.locator('.app-main')).to_be_visible()
        seen, queue = set(), ['/index.php']
        while queue and len(seen) < 80:
            u = queue.pop(0)
            if u in seen or 'logout' in u or 'csv' in u: continue
            seen.add(u)
            pg.evaluate("""async u => { const fr = document.getElementById('app'); const loaded = new Promise(r => fr.addEventListener('load', r, { once: true })); await DemeterApp.go('GET', u); await loaded; }""", u)
            h = pg.frame_locator('#app').locator('html').inner_html(); total += 1
            for m in re.finditer(r'(Warning|Fatal error|Notice|Deprecated|Uncaught)</b>?:[^<]{0,160}|<h1>Erro</h1>', h): bad.append((email, u, m.group(0)))
            for href in re.findall(r'href="(index\.php[^"#]*)"', h):
                href = '/' + href.replace('&amp;', '&')
                if href not in seen and href not in queue: queue.append(href)
        print(email or 'público', len(seen), 'páginas'); ctx.close()
    b.close()
print('total', total, 'problemas', len(bad)); [print(x) for x in bad[:20]]

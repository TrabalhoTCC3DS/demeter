"""Auditoria automática de interface (UX/UI) em todas as telas alcançáveis por link, para cada perfil,
em computador (1366 px) e celular (375 px). Verifica: código HTTP de cada página e link, rolagem lateral,
elementos que saem da tela, elementos com cursor de clique que não são interativos, texto cortado, contraste
(WCAG AA), botões/links sem nome, links vazios, erros de JavaScript, janelas (abrir e fechar por Esc, ×,
botão Voltar/Cancelar e clique fora), foco visível pelo teclado e menu lateral do celular.
Uso: python3 tests/ux_audit.py   (cria banco e servidor próprios na porta 8040; termina com código 1 se houver problema)"""
import os, sys, re, json, subprocess, time, urllib.parse
import requests
from playwright.sync_api import sync_playwright

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
DB = os.path.join(ROOT, 'database', 'test-ux.sqlite')
ENV = dict(os.environ, DEMETER_DB=DB)
BASE = 'http://127.0.0.1:8040'
ROLES = {'visitante': None, 'DOADOR': 'doador@demeter.com', 'ONG': 'ong@demeter.com', 'ADMIN': 'admin@demeter.com'}
VIEWPORTS = {'computador': (1366, 800), 'celular': (375, 740)}
CHECK_JS = r"""
() => {
 const res = {overflow: null, wide: [], pointer: [], clipped: [], contrast: [], noname: [], badlinks: [], btns: []};
 const W = window.innerWidth;
 if (document.documentElement.scrollWidth > W + 1) res.overflow = document.documentElement.scrollWidth;
 const vis = el => { const r = el.getBoundingClientRect(); const s = getComputedStyle(el); return r.width>0 && r.height>0 && s.visibility!=='hidden' && s.display!=='none' && !el.closest('dialog:not([open])'); };
 const desc = el => (el.tagName.toLowerCase() + (el.id?'#'+el.id:'') + (el.className && typeof el.className==='string' ? '.'+el.className.trim().split(/\s+/).join('.') : '') + ' "' + (el.innerText||el.value||el.getAttribute('aria-label')||'').trim().slice(0,40).replace(/\s+/g,' ') + '"');
 const inter = 'a[href],button,input,select,textarea,label,summary,[role=button],[role=tab],[tabindex]';
 for (const el of document.querySelectorAll('body *')) {
   if (!vis(el)) continue;
   const s = getComputedStyle(el); const r = el.getBoundingClientRect();
   // ancestor scroll container?
   let scroller = false; for (let p = el.parentElement; p; p = p.parentElement) { const ps = getComputedStyle(p); if (/(auto|scroll)/.test(ps.overflowX)) { scroller = true; break; } }
   if (r.right > W + 1 && !scroller && !el.closest('[aria-hidden=true]')) res.wide.push(desc(el) + ' right=' + Math.round(r.right));
   if (s.cursor === 'pointer' && !el.matches(inter) && !el.closest(inter)) res.pointer.push(desc(el));
   if ((s.overflow==='hidden'||s.textOverflow==='ellipsis'||s.overflowX==='hidden') && el.scrollWidth > el.clientWidth + 2 && el.children.length===0 && el.innerText.trim()) res.clipped.push(desc(el));
   if (el.matches('button,a[href],[role=button]') && !(el.innerText||'').trim() && !el.getAttribute('aria-label') && !el.getAttribute('title') && !el.querySelector('img[alt]')) res.noname.push(desc(el));
   if (el.matches('a') && (!el.getAttribute('href') || el.getAttribute('href')==='#')) res.badlinks.push(desc(el));
   if (el.matches('button[type=button]')) res.btns.push(desc(el) + (el.dataset.modal?' modal='+el.dataset.modal:'') + (el.hasAttribute('data-close')?' close':''));
   // contrast on elements having direct text
   const direct = [...el.childNodes].some(n => n.nodeType===3 && n.textContent.trim());
   if (direct && !el.closest('[aria-hidden=true]')) {
     const parse = c => { const m = c.match(/rgba?\(([^)]+)\)/); if (!m) return null; const p = m[1].split(',').map(parseFloat); return [p[0],p[1],p[2],p.length>3?p[3]:1]; };
     let fg = parse(s.color); let bg = null, img = false;
     for (let p = el; p; p = p.parentElement) { const ps = getComputedStyle(p); if (ps.backgroundImage !== 'none') { img = true; break; } const b = parse(ps.backgroundColor); if (b && b[3] > 0.5) { bg = b; break; } }
     if (!img) { bg = bg || [255,255,255,1];
       const L = c => { const f = v => { v/=255; return v<=0.03928? v/12.92 : Math.pow((v+0.055)/1.055,2.4); }; return 0.2126*f(c[0])+0.7152*f(c[1])+0.0722*f(c[2]); };
       const mix = fg[3]<1 ? [0,1,2].map(i=>fg[i]*fg[3]+bg[i]*(1-fg[3])) : fg;
       const a = L(mix), b = L(bg); const ratio = (Math.max(a,b)+0.05)/(Math.min(a,b)+0.05);
       const size = parseFloat(s.fontSize), bold = parseInt(s.fontWeight)>=700; const large = size>=24 || (bold && size>=18.66);
       if (ratio < (large?3:4.5)) res.contrast.push(desc(el) + ' ' + ratio.toFixed(2) + ' fs=' + size);
     }
   }
 }
 res.links = [...document.querySelectorAll('a[href]')].map(a => a.href);
 return res;
}
"""

FOCUS_JS = """() => { const el = document.activeElement; if (!el || el === document.body) return null; const s = getComputedStyle(el), r = el.getBoundingClientRect();
  return {d: el.tagName + '.' + el.className + ' ' + (el.innerText || el.getAttribute('aria-label') || '').trim().slice(0, 30),
          ok: (s.outlineStyle !== 'none' && parseFloat(s.outlineWidth) > 0) || s.boxShadow !== 'none', vis: r.width > 0 && r.height > 0}; }"""

def main():
    subprocess.run(['php', os.path.join(ROOT, 'php', 'seed.php'), '--reset'], env=ENV, check=True, capture_output=True)
    srv = subprocess.Popen(['php', '-S', '127.0.0.1:8040', '-t', os.path.join(ROOT, 'php')], env=ENV, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
    for _ in range(50):
        try: requests.get(BASE, timeout=1); break
        except Exception: time.sleep(0.1)
    problems, pages_seen, links_checked = [], 0, set()
    try:
        with sync_playwright() as p:
            b = p.chromium.launch()
            for role, email in ROLES.items():
                for vp, (w, h) in VIEWPORTS.items():
                    ctx = b.new_context(viewport={'width': w, 'height': h}); page = ctx.new_page()
                    errors = []
                    page.on('pageerror', lambda e: errors.append(str(e)))
                    page.on('console', lambda m: m.type == 'error' and errors.append(m.text))
                    if email:
                        page.goto(BASE + '/index.php?view=login'); page.fill('#email', email); page.fill('#password', 'Demeter@2026')
                        page.locator('#password').press('Enter'); page.wait_for_load_state()
                    queue = [BASE + '/index.php'] if email else [BASE + '/index.php?view=inicio', BASE + '/index.php?view=login', BASE + '/index.php?view=privacy']
                    seen = set()
                    while queue and len(seen) < 80:
                        url = re.sub(r'#.*', '', queue.pop(0))
                        if url in seen: continue
                        seen.add(url); pages_seen += 1
                        resp = page.goto(url); page.wait_for_load_state()
                        where = f'{role}/{vp} {url.replace(BASE, "")}'
                        if not resp or resp.status != 200: problems.append(f'{where}: HTTP {resp.status if resp else "?"}')
                        r = page.evaluate(CHECK_JS)
                        if r['overflow']: problems.append(f'{where}: rolagem lateral ({r["overflow"]}px)')
                        for key, label in [('wide', 'sai da tela'), ('pointer', 'parece clicável e não é'), ('clipped', 'texto cortado'),
                                           ('contrast', 'contraste insuficiente'), ('noname', 'controle sem nome'), ('badlinks', 'link vazio')]:
                            for x in r[key][:5]: problems.append(f'{where}: {label}: {x}')
                        for e in errors: problems.append(f'{where}: erro JS: {e}')
                        errors.clear()
                        for l in r['links']:
                            u = urllib.parse.urlparse(l)
                            if u.netloc != urllib.parse.urlparse(BASE).netloc: continue
                            if 'export=' in u.query:
                                if l not in links_checked:
                                    links_checked.add(l); st = page.request.get(l).status
                                    if st != 200: problems.append(f'{where}: link {l} -> HTTP {st}')
                                continue
                            k = re.sub(r'#.*', '', l)
                            if k not in seen and k not in queue: queue.append(k)
                        # janelas (dialog): abrir e fechar de todas as formas
                        for mid in page.eval_on_selector_all('[data-modal]', 'els => els.filter(e => e.offsetParent).map(e => e.dataset.modal)'):
                            btn = page.locator(f'[data-modal="{mid}"]').first
                            for how in ('Esc', '×', 'Voltar/Cancelar', 'clique fora'):
                                btn.click()
                                if not page.evaluate(f'document.getElementById("{mid}").open'): problems.append(f'{where}: janela {mid} não abre'); break
                                dlg = page.locator(f'#{mid}')
                                if how == 'Esc': page.keyboard.press('Escape')
                                elif how == '×': dlg.locator('header [data-close]').click()
                                elif how == 'Voltar/Cancelar': dlg.locator('.modal-actions [data-close]').click()
                                else: page.mouse.click(3, 3)
                                page.wait_for_timeout(80)
                                if page.evaluate(f'document.getElementById("{mid}").open'): problems.append(f'{where}: janela {mid} não fecha com {how}')
                        # foco visível pelo teclado
                        page.focus('body'); bad = set()
                        for _ in range(40):
                            page.keyboard.press('Tab'); f = page.evaluate(FOCUS_JS)
                            if f and f['vis'] and not f['ok']: bad.add(f['d'])
                        for d in bad: problems.append(f'{where}: sem indicação de foco: {d}')
                    if email and vp == 'celular':
                        page.goto(BASE + '/index.php'); sb = page.locator('#sidebar')
                        page.click('.mobile-menu'); page.wait_for_timeout(350)
                        if sb.bounding_box()['x'] < 0: problems.append(f'{role}: menu do celular não abre')
                        page.mouse.click(w - 10, h // 2); page.wait_for_timeout(350)
                        if sb.is_visible(): problems.append(f'{role}: menu do celular não fecha ao tocar fora')
                        page.click('.mobile-menu'); page.wait_for_timeout(350); page.keyboard.press('Escape'); page.wait_for_timeout(350)
                        if sb.is_visible(): problems.append(f'{role}: menu do celular não fecha com Esc')
                    ctx.close()
            b.close()
    finally:
        srv.terminate(); srv.wait()
        for s in ('', '-wal', '-shm'):
            if os.path.exists(DB + s): os.remove(DB + s)
    uniq = sorted(set(problems))
    for x in uniq: print('PROBLEMA', x)
    print(f'\nUX: {pages_seen} páginas visitadas (4 perfis × computador/celular); {len(uniq)} problema(s) encontrado(s)')
    sys.exit(1 if uniq else 0)

if __name__ == '__main__':
    main()

# Verifikasi preview ID dan EN

## Perintah uji

Dari PowerShell di root proyek, dengan Python Playwright dan Chromium lokal yang sama:

```powershell
$v = (Resolve-Path 'docs/preview/verification.md').Path
$t = Join-Path $env:LOCALAPPDATA 'Temp/kilo'
Push-Location $t
try { python -B -c "import re,sys; from pathlib import Path; doc=Path(sys.argv[1]); exec(re.search(r'^\x60{3}python\n(.*?)^\x60{3}$',doc.read_text(encoding='utf-8'),re.M|re.S)[1])" $v } finally { Pop-Location }
```

Blok Python berikut adalah pengujian yang dijalankan, bukan contoh hasil. `doc` adalah path absolut laporan. PNG diambil sebelum interaksi, pada skala 1 piksel per CSS px, dengan seluruh tinggi dokumen.

```python
import os, json
from collections import Counter
from playwright.sync_api import sync_playwright

root = doc.parent
out = root / 'evidence'
origin = 'http://127.0.0.1'
pages = {'id': 'index.html', 'en': 'en.html'}
assets = {origin+'/'+n: root/n for n in [*pages.values(), 'landing.css']}
exe = Path(os.environ['LOCALAPPDATA']) / 'ms-playwright/chromium_headless_shell-1254/chrome-headless-shell-win64/chrome-headless-shell.exe'
with sync_playwright() as pw:
    browser = pw.chromium.launch(executable_path=str(exe), args=['--disable-background-networking', '--no-proxy-server', '--host-resolver-rules=MAP * ~NOTFOUND'])
    print('Chromium', browser.version)
    for w,h in [(1440,900),(768,1024),(390,844),(320,568)]:
        for lang, name in pages.items():
            mobile = w <= 390
            ctx = browser.new_context(viewport={'width':w,'height':h}, device_scale_factor=1, is_mobile=mobile, has_touch=mobile, service_workers='block')
            pg = ctx.new_page()
            pg.set_default_timeout(5000)
            requests, blocked, errors, failed = [], [], [], []
            def route(r):
                path = assets.get(r.request.url)
                if path is None:
                    blocked.append(r.request.url)
                    r.abort()
                else:
                    r.fulfill(path=str(path), content_type=('text/css' if path.suffix=='.css' else 'text/html')+'; charset=utf-8')
            ctx.route('**/*', route)
            ctx.on('response', lambda r: requests.append((r.status,r.url.split('/')[-1])))
            ctx.on('requestfailed', lambda r: failed.append(r.url))
            pg.on('console', lambda m: errors.append((m.type,m.text)) if m.type in ('warning','error') else None)
            pg.on('pageerror', lambda e: errors.append(('pageerror',str(e))))
            url = origin+'/'+name
            pg.goto(url)
            metrics = pg.evaluate('''() => ({width:document.documentElement.clientWidth,
              scrollWidth:document.documentElement.scrollWidth,height:document.documentElement.scrollHeight,
              table:[document.querySelector('table').getBoundingClientRect().left,document.querySelector('table').getBoundingClientRect().right],
              rows:document.querySelectorAll('tbody tr').length})''')
            out.mkdir(exist_ok=True)
            pg.screenshot(path=str(out/f'{lang}-{w}x{h}.png'),full_page=True)
            def info():
                return [pg.locator('html').get_attribute('lang'),pg.locator('nav [aria-current=page]').get_attribute('lang'),pg.title(),pg.locator('h1').inner_text()]
            initial = info()
            def focus():
                return pg.evaluate('''() => {const e=document.activeElement,r=e.getBoundingClientRect(),s=getComputedStyle(e);
                  return [e.id || e.getAttribute('href'),s.outlineWidth,s.outlineStyle,[r.top,r.bottom],location.hash]}''')
            pg.keyboard.press('Tab')
            skip = focus()
            pg.keyboard.press('Enter')
            main = focus()
            pg.goto('about:blank')
            pg.goto(url)
            tabs = []
            for _ in range(4):
                pg.keyboard.press('Tab')
                tabs.append(focus())
            pg.keyboard.press('Enter')
            preview = focus()
            pg.keyboard.press('Tab')
            footer = focus()
            pg.keyboard.press('Enter')
            top = focus()
            activate = 'tap' if mobile else 'click'
            getattr(pg.locator('.button'),activate)()
            pointer = focus()
            other = 'en' if lang=='id' else 'id'
            getattr(pg.locator(f'nav a[lang={other}]'),activate)()
            pg.wait_for_url(origin+'/'+pages[other],wait_until='load')
            switched = info()
            result = dict(lang=lang,w=w,metrics=metrics,initial=initial,switched=switched,skip=skip,main=main,tabs=tabs,preview=preview,footer=footer,top=top,pointer=pointer,responses=dict(Counter(map(str,requests))),blocked=blocked,failed=failed,errors=errors)
            print(json.dumps(result,ensure_ascii=True))
            ctx.close()
    browser.close()
```

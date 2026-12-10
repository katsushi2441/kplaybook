"""手元の画面を撮って確かめる（試験用・2026-12-11）。python scripts/screens.py <base_url> <email> <password>"""
import sys
from playwright.sync_api import sync_playwright
base, email, pw = sys.argv[1:4]
pages = ['/admin', '/admin/playbooks', '/admin/playbooks/1', '/admin/playbooks/1/edit', '/admin/playbooks/create', '/admin/runs', '/admin/runs/1', '/admin/playbook-suggestions', '/admin/mcp-logs']
with sync_playwright() as p:
    b = p.chromium.launch()
    for w, tag in [(1280, 'pc'), (390, 'sp')]:
        pg = b.new_page(viewport={'width': w, 'height': 900})
        pg.goto(base + '/admin/login'); pg.fill('input[type=email]', email); pg.fill('input[type=password]', pw); pg.click('button[type=submit]'); pg.wait_for_url('**/admin')
        for u in pages:
            r = pg.goto(base + u); pg.wait_for_timeout(800)
            sw = pg.evaluate('document.documentElement.scrollWidth')
            err = pg.locator('text=/Exception|Internal Server Error/').count()
            print(tag, u, r.status, 'scrollWidth', sw, 'ERR' if err else '')
            name = u.strip('/').replace('/', '_') or 'top'
            pg.screenshot(path=f'outputs/screens/{tag}_{name}.png', full_page=True)
    b.close()

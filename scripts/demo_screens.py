#!/usr/bin/env python3
"""デモの説明ページに載せる画面と OGP 画像を作る（2026-12-11）。見本データを入れ直した直後に動かす。
  python scripts/demo_screens.py <base_url> <デモのパスワード>  → demo/img/playbook.png・run.png・og.png（deploy_demo.sh が demo-img/ に送る）"""
import io, os, sys, urllib.request
from playwright.sync_api import sync_playwright
from PIL import Image, ImageDraw, ImageFont
BASE = sys.argv[1].rstrip('/'); PW = sys.argv[2]
ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__))); OUT = os.path.join(ROOT, 'demo', 'img'); os.makedirs(OUT, exist_ok=True)
with sync_playwright() as p:
    b = p.chromium.launch()
    ctx = b.new_context(viewport={'width': 1400, 'height': 1000}, locale='ja-JP'); pg = ctx.new_page()
    pg.goto(BASE + '/admin/login'); pg.wait_for_load_state('networkidle')
    pg.fill('input[type=email]', 'demo@example.com'); pg.fill('input[type=password]', PW); pg.click('button[type=submit]'); pg.wait_for_url('**/admin', timeout=30000)
    hide = 'body > div[style*="fef3c7"]{display:none!important}'
    for path, text, name, h in (('/admin/playbooks', '見積依頼に返信する', 'playbook.png', 1100), ('/admin/runs', 'みずほ工業さま', 'run.png', 1000)):
        pg.goto(BASE + path); pg.wait_for_load_state('networkidle')
        pg.get_by_text(text).first.click(); pg.wait_for_load_state('networkidle'); pg.wait_for_timeout(1200)
        pg.set_viewport_size({'width': 1400, 'height': h}); pg.add_style_tag(content=hide)
        pg.screenshot(path=os.path.join(OUT, name)); print(name, pg.url)
    b.close()
# OGP: 探される言葉（作業手順書・業務マニュアル）を一番大きく。マスコットは縦横比を変えずに置く
W, H = 1200, 630
F = lambda s, bold=True: ImageFont.truetype('/usr/share/fonts/opentype/noto/NotoSansCJK-%s.ttc' % ('Bold' if bold else 'Regular'), s)
im = Image.new('RGB', (W, H), (255, 255, 255)); d = ImageDraw.Draw(im)
d.rectangle([0, 0, W, 14], fill=(10, 154, 143))
d.text((70, 66), 'Kurage AI 手順書', font=F(40), fill=(15, 118, 110))
d.text((66, 140), '作業手順書・', font=F(100), fill=(17, 24, 39))
d.text((66, 262), '業務マニュアルを版で管理', font=F(64), fill=(17, 24, 39))
d.text((70, 400), 'AIも人も、1行ずつ「済み・まだ・対象外」を記録', font=F(34, False), fill=(55, 65, 81))
d.text((70, 452), '★の行では止まって人の確認を待つ', font=F(34, False), fill=(55, 65, 81))
d.text((70, 560), '株式会社エクスブリッジ', font=F(26, False), fill=(75, 85, 99))
m = Image.open(io.BytesIO(urllib.request.urlopen(urllib.request.Request('https://kurage.exbridge.jp/images/kurage_mascot_simple_v2.png', headers={'User-Agent': 'Mozilla/5.0'}), timeout=30).read())).convert('RGBA')
m.thumbnail((230, 230)); im.paste(m, (W - m.width - 50, H - m.height - 40), m)
im.save(os.path.join(OUT, 'og.png')); print(sorted(os.listdir(OUT)))

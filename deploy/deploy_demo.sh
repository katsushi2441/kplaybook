#!/usr/bin/env bash
# Kurage AI 手順書 の公開デモを proto.exbridge.jp/kplaybook/ に置く（2026-12-11・kplaybook と同じ型）。
#   本体: ~/kplaybook_demo_app（公開フォルダの外。本番の ~/kplaybook_app とは別）
#   入口: ~/web/proto_exbridge_jp/kplaybook/（public/ の中身＋ demo/img → demo-img/）
# データは架空の会社「くらげ商事」。毎時 kdeck のゴール kplaybook-demo-reset が `kplaybook:demo-seed --fresh` で元に戻す。
# デモのログインは1つ（demo@example.com）。パスワード（公開する）は aixec/.env の KPLAYBOOK_DEMO_PASSWORD。
# AI の入口（HTTP の /mcp）は合言葉を空にして閉じる。
set -euo pipefail
cd "$(dirname "$0")/../app"
set -a; . /home/kojima/work/aixec/.env; set +a
: "${KPLAYBOOK_DEMO_PASSWORD:?aixec/.env に KPLAYBOOK_DEMO_PASSWORD が無い}"
export SSHPASS="$HETEML_SSH_PASS"
SSH="sshpass -e ssh -o StrictHostKeyChecking=no -p $HETEML_SSH_PORT"
DEST="$HETEML_SSH_USER@$HETEML_SSH_HOST"
PHP=/home/users/1/exbridge/bin/php
rsync -az --delete -e "$SSH" \
  --exclude '.env' --exclude 'storage/app/*' --exclude 'storage/logs/*' --exclude 'storage/framework/sessions/*' --exclude 'storage/framework/cache/data/*' \
  --exclude 'storage/framework/views/*' --exclude 'database/*.sqlite' --exclude 'database/*.sqlite.new' --exclude 'node_modules' --exclude 'tests' --exclude '.git' \
  ./ "$DEST:kplaybook_demo_app/"
TMP=$(mktemp -d); cp -a public/. "$TMP/"
sed -i "s#__DIR__.'/../#__DIR__.'/../../../kplaybook_demo_app/#g" "$TMP/index.php"
# デモの説明ページ（/kplaybook/）は検索に載せる。管理画面（/kplaybook/admin…）だけ noindex
python3 - "$TMP/.htaccess" <<'PY'
import sys
p = sys.argv[1]; s = open(p).read()
s = s.replace('  Header always set X-Robots-Tag "noindex, nofollow"\n',
              '  <If "%{THE_REQUEST} =~ m#^[A-Z]+ /kplaybook/(admin|livewire)#">\n    Header always set X-Robots-Tag "noindex, nofollow"\n  </If>\n')
assert '/kplaybook/(admin|livewire)#' in s
open(p, 'w').write(s)
PY
mkdir -p "$TMP/demo-img"; cp -a ../demo/img/. "$TMP/demo-img/" 2>/dev/null || true
rsync -az -e "$SSH" "$TMP/" "$DEST:web/proto_exbridge_jp/kplaybook/"
rm -rf "$TMP"
$SSH "$DEST" bash -s <<REMOTE
set -e
cd ~/kplaybook_demo_app
mkdir -p storage/app/private storage/logs storage/framework/sessions storage/framework/cache/data storage/framework/views bootstrap/cache
if [ ! -f .env ]; then
  cat > .env <<ENV
APP_NAME="Kurage AI 手順書"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://proto.exbridge.jp/kplaybook
APP_TIMEZONE=Asia/Tokyo
APP_LOCALE=ja
APP_FALLBACK_LOCALE=ja
LOG_CHANNEL=single
LOG_LEVEL=warning
DB_CONNECTION=sqlite
SESSION_DRIVER=file
SESSION_PATH=/kplaybook
CACHE_STORE=file
QUEUE_CONNECTION=sync
MAIL_MAILER=log
KPLAYBOOK_DEMO=1
KPLAYBOOK_DEMO_EMAIL=demo@example.com
KPLAYBOOK_ADMIN_EMAILS=
KPLAYBOOK_MCP_TOKEN=
ENV
  $PHP artisan key:generate --force >/dev/null
fi
grep -q '^APP_KEY=base64:' .env || { $PHP artisan config:clear >/dev/null; $PHP artisan key:generate --force >/dev/null; }
grep -v -E '^(KPLAYBOOK_DEMO_PASSWORD|KPLAYBOOK_STORE_URL)=' .env > .env.tmp
printf 'KPLAYBOOK_DEMO_PASSWORD=%s\nKPLAYBOOK_STORE_URL="%s"\n' '${KPLAYBOOK_DEMO_PASSWORD}' '${KPLAYBOOK_STORE_URL:-https://kappstore.exbridge.jp/app.php?id=cf0922731d0f12f3#ref=kplaybook-demo}' >> .env.tmp
mv .env.tmp .env; chmod 600 .env
touch database/database.sqlite
$PHP artisan migrate --force >/dev/null
$PHP artisan optimize >/dev/null
$PHP artisan kplaybook:demo-seed --fresh
REMOTE
code=$(curl -s -o /dev/null -w '%{http_code}' https://proto.exbridge.jp/kplaybook/)
echo "published: https://proto.exbridge.jp/kplaybook/ (HTTP $code)"

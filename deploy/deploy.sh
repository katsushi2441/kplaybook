#!/usr/bin/env bash
# Kurage AI 手順書（Kurage Playbook） を heteml に置く。
#   本体: ~/kplaybook_app（公開フォルダの外）
#   入口: ~/web/exbridge_jp/kplaybook/（public/ の中身。index.php だけ本体の場所を指すように書き換える）
# .env・storage の中身・データベースは送らない（サーバー側のものを使う）。
# --delete で消さないよう、データベースの控え・取り込んだファイル・起動用の控え（bootstrap/cache）も外す。
set -euo pipefail
cd "$(dirname "$0")/../app"
set -a; . /home/kojima/work/aixec/.env; set +a
export SSHPASS="$HETEML_SSH_PASS"
SSH="sshpass -e ssh -o StrictHostKeyChecking=no -p $HETEML_SSH_PORT"
DEST="$HETEML_SSH_USER@$HETEML_SSH_HOST"
rsync -az --delete -e "$SSH" \
  --exclude '.env' --exclude 'storage/logs/*' --exclude 'storage/framework/sessions/*' --exclude 'storage/framework/cache/data/*' \
  --exclude 'storage/framework/views/*' --exclude 'database/*.sqlite' --exclude 'database/*.sqlite.*' \
  --exclude 'storage/app/*' --exclude 'storage/import' --exclude 'bootstrap/cache/*' --exclude 'node_modules' --exclude 'tests' --exclude '.git' \
  ./ "$DEST:kplaybook_app/"
# 入口（public の中身）。index.php は本体を ../../../kplaybook_app から読む
TMP=$(mktemp -d); cp -a public/. "$TMP/"
sed -i "s#__DIR__.'/../#__DIR__.'/../../../kplaybook_app/#g" "$TMP/index.php"
rsync -az -e "$SSH" "$TMP/" "$DEST:web/exbridge_jp/kplaybook/"
rm -rf "$TMP"
echo "deployed"

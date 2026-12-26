# Kurage AI 手順書（Kurage Playbook）

業務の手順書を版つきで管理し、人も AI も **1行ずつ記録しながら** 進めるためのシステムです。
Kurage AI Mail の手順書（プラグイン kaimail_playbook）を、メールに限らない仕事全般に広げたものです。

- 手順書は「当たる場面」「やること（確かめること・当たるとき・★止まる）」「止まるところ」でできています。形は Kurage AI Mail の手順書の JSON と同じで、そのまま読み込めます。
- 直すと版が1つ上がり、**直した理由**とその版の全文が残ります。手順書は消さずに「使わない」にします。
- 作業1回ごとに「記録」ができ、行ごとに **済み・まだ・対象外** と、何を見て確かめたか（対象外なら理由）が残ります。記録は、始めたときの版の行で見ます。
- ★の行は、人の確認を得てからでないと済みにできません。「未確認」「承認待ち」のように、確認を得ていないと読める文でも済みになりません。
- ★の行が「まだ」のあいだは、うしろの行も済みにできません（当てはまらない★は、理由を書いて対象外にします）。
- AI（MCP）にできるのは **読む・記録する・直す案を出す** だけです。手順書を書き換える道具はありません。

## 画面

Laravel 13 + Filament 5。`/admin` に、手順書・記録・直す案・AIの操作記録があります。
管理画面に入れるのは `.env` の `KPLAYBOOK_ADMIN_EMAILS` に書いたメールアドレスだけです。

## MCP の道具

| 道具 | すること |
|---|---|
| playbook_list | 手順書の一覧（当たる場面つき） |
| playbook_get | 手順書の全文（番号つき） |
| playbook_check | 1行に しるしを付ける（run が無ければ記録を作る） |
| playbook_runs / playbook_run | 記録の一覧・中身 |
| playbook_suggest | 直す案を出す（書き換えはしない） |

入口は2つ:

- SSH: `php artisan kplaybook:mcp-call`（手元の `mcp/kplaybook_mcp_ssh.php` が SSH で呼ぶ）
  `claude mcp add kplaybook -s user -- php /path/to/kplaybook/mcp/kplaybook_mcp_ssh.php`
- HTTP: `POST /mcp`（`Authorization: Bearer <KPLAYBOOK_MCP_TOKEN>`）

## 置き方

```bash
cd app
composer install --no-dev
cp .env.example .env          # APP_URL・KPLAYBOOK_ADMIN_EMAILS を書く
php artisan key:generate
touch database/database.sqlite && php artisan migrate --force
php artisan kplaybook:import ../playbooks          # 手順書の JSON を読み込む（フォルダかファイル）
php artisan tinker --execute='App\Models\User::create(["name"=>"…","email"=>"…","password"=>"…"]);'
```

当社の置き方は `deploy/deploy.sh`（本体は公開フォルダの外、入口は public の中身だけ）。

## フォルダ

- `app/` 本体（Laravel）
- `playbooks/` 当社の手順書（JSON）
- `mcp/` SSH の MCP 中継
- `deploy/` 配置
- `scripts/screens.py` 画面の撮影（確認用）

MIT License（株式会社エクスブリッジ）

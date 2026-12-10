# Kurage AI 手順書の置き方

## 要るもの

- PHP 8.3 以上（拡張: pdo_sqlite・mbstring・intl・fileinfo・openssl）
- Apache（.htaccess と mod_rewrite が使えること）。データベースは SQLite（ファイル1つ）
- SSH で入れること（最初の設定でコマンドを動かす。AI から SSH でつなぐときにも使う）

## 置く

1. `app/` を、公開フォルダの**外**に置く（例: `~/kplaybook_app`）。データベースがこの中に入るので、ブラウザから直接見える場所に置かない
2. `app/public/` の中身を、公開フォルダの中の好きな場所に置く（例: `~/web/example.co.jp/kplaybook/`）
3. 置いた `index.php` の中の `__DIR__.'/../` を、1 の場所を指すように直す（例: `__DIR__.'/../../../kplaybook_app/`。3か所）
4. 部品を入れる（zip の配布物には入っている）: `composer install --no-dev --optimize-autoloader`、`php artisan filament:assets`

## 設定する

```sh
cd ~/kplaybook_app
cp .env.example .env          # APP_URL を公開する URL に、SESSION_PATH をその道筋（例 /kplaybook）に直す
                              # KPLAYBOOK_ADMIN_EMAILS に画面に入る人のメールを書く（カンマ区切り）
php artisan key:generate
touch database/database.sqlite
php artisan migrate --force
php artisan kplaybook:make-admin admin@example.co.jp "山田 太郎"
php artisan optimize
```

`.env` は 600 にする（`chmod 600 .env`）。

## 使い始める

1. 表示されたパスワードで `<公開する URL>/admin` に入り、右上の名前の「プロフィール」からパスワードを変える
2. 「手順書」→「手順書を作る」で1本書く。見本が要るときは `database/demo/` の JSON（架空の会社の5本）を「JSON を読み込む」に貼るか、`php artisan kplaybook:import database/demo` で読み込む
3. 「記録」→「作業を始める」で手順書を選び、1行ずつしるしを付けてみる

手順書の書き方:

- 「やること」は1行に1つの作業。「確かめること」には、何を見れば済みと言えるかを書く
- 毎回はやらない行は「当たるとき」に条件を書く（当たらなければ対象外にする）
- お客様へ送る前・お金が動く前など、人の確認が要る行は「★ 止まって人の確認を待つ」をつける

## AI からつなぐ（任意）

MCP に対応した AI（Claude Code など）から、手順書を読み、1行ずつ記録し、直す案を出せます。手順書を書き換える道具はありません。

- **SSH でつなぐ（勧める）**: AI を動かすパソコンから、このサーバーに SSH で入って `php artisan kplaybook:mcp-call` を動かします。Claude Code なら、SSH で入れるようにしたうえで
  ```sh
  claude mcp add kplaybook -s user -- ssh -p <ポート> <ユーザー>@<サーバー> "cd ~/kplaybook_app && php artisan kplaybook:mcp-call"
  ```
  パスワードで入るサーバーなら、配布物の `mcp/kplaybook_mcp_ssh.php`（接続先とパスワードを手元の .env から読む中継）も使えます。
- **HTTP でつなぐ**: `.env` の `KPLAYBOOK_MCP_TOKEN` に長い合言葉を書き、`POST <公開する URL>/mcp` に `Authorization: Bearer <合言葉>` で JSON-RPC を送ります。空にしておけば HTTP の入口は閉じたままです。

AI が呼んだ道具は、断られたものも含めて「AIの操作記録」に残ります。

## 控えを取る

`database/database.sqlite` を、毎日ほかの場所に写す。手順書だけなら、各手順書の「JSON で書き出す」でも控えられる。

## 新しい版に替える

`app/` を上書きする（`.env`・`database/*.sqlite` は残す）→ `php artisan migrate --force` → `php artisan optimize`。

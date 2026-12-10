@php
    $url = 'https://proto.exbridge.jp/kplaybook/';
    $title = '業務マニュアル・作業手順書を版で管理し、AIが1行ずつ記録｜Kurage AI 手順書 デモ';
    $desc = '業務マニュアル・作業手順書を、直した理由つきの版で管理し、作業のたびに1行ずつ「済み・まだ・対象外」と何を見て確かめたかを残すシステムです。AI（Claude Code などの MCP 対応のAI）は手順書を読み、1行ずつ記録し、直す案を出せますが、手順書を書き換えることはできません。人の確認が要る行（★）では止まります。PHPとSQLiteのレンタルサーバーで動き、データは自社のサーバーに置けます。架空の会社のデータで実物を触れるデモです。';
    $share = "【Kurage AI 手順書】業務マニュアル・作業手順書を版で管理し、作業のたびに1行ずつ記録するシステムです。AIは手順書を読んで記録し、直す案を出せますが、書き換えはできません。人の確認が要る行では止まります。\n".$url;
    $store = config('kplaybook.store_url', 'https://kappstore.exbridge.jp/');
@endphp
<!doctype html>
<html lang="ja">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $title }}</title>
<meta name="robots" content="index,follow,max-image-preview:large">
<meta name="description" content="{{ $desc }}">
<link rel="canonical" href="{{ $url }}">
<meta property="og:type" content="website">
<meta property="og:site_name" content="Kurage AI 手順書">
<meta property="og:title" content="{{ $title }}">
<meta property="og:description" content="{{ $desc }}">
<meta property="og:url" content="{{ $url }}">
<meta property="og:image" content="{{ $url }}demo-img/og.png">
<meta property="og:locale" content="ja_JP">
<meta name="twitter:card" content="summary_large_image">
<link rel="icon" href="https://exbridge.jp/images/logo-mark-128.png">
<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'SoftwareApplication', 'name' => 'Kurage AI 手順書（Kurage Playbook）', 'applicationCategory' => 'BusinessApplication', 'operatingSystem' => 'PHP が動くサーバー', 'description' => $desc, 'url' => $url, 'image' => $url.'demo-img/og.png', 'inLanguage' => 'ja', 'publisher' => ['@type' => 'Organization', 'name' => '株式会社エクスブリッジ', 'url' => 'https://exbridge.jp/']], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
<script>(function(){var s=document.createElement("script");s.src="https://kurage.exbridge.jp/simpletrack.php?url="+encodeURIComponent(location.href)+"&ref="+encodeURIComponent(document.referrer);s.async=true;document.head.appendChild(s)})();</script>
<style>
:root{--ink:#1f2937;--sub:#4b5563;--line:#e5e7eb;--acc:#d97706;--teal:#0f766e;--bg:#fafaf9}
*{box-sizing:border-box}
body{margin:0;background:var(--bg);color:var(--ink);font-family:-apple-system,"Segoe UI","Hiragino Sans","Noto Sans JP",Meiryo,sans-serif;line-height:1.8}
a{color:var(--teal)}
header.top{background:#fff;border-bottom:1px solid var(--line)}
.wrap{max-width:1040px;margin:0 auto;padding:0 16px}
header.top .wrap{display:flex;align-items:center;gap:10px;height:58px}
header.top img{width:32px;height:32px}
header.top a.brand{font-weight:700;color:var(--ink);text-decoration:none;font-size:17px}
header.top .by{margin-left:auto;font-size:12.5px;color:var(--sub)}
.hero{background:#fff;border-bottom:1px solid var(--line)}
.hero .wrap{display:grid;grid-template-columns:1fr 200px;gap:24px;align-items:center;padding:34px 16px 30px}
.hero h1{font-size:clamp(23px,4vw,34px);line-height:1.35;margin:0 0 12px}
.hero p{margin:0;color:var(--sub);font-size:15.5px}
.hero img.mascot{width:100%;max-width:200px;height:auto;object-fit:contain}
.share{display:flex;flex-wrap:wrap;gap:8px;padding:12px 0}
.share a,.share button{font:inherit;font-size:13px;border:1px solid var(--line);background:#fff;border-radius:999px;padding:5px 14px;color:var(--ink);text-decoration:none;cursor:pointer}
.login{background:#fff;border:2px solid var(--acc);border-radius:12px;padding:18px 20px;margin:8px 0 26px;display:grid;grid-template-columns:1fr auto;gap:16px;align-items:center}
.login h2{margin:0 0 4px;font-size:18px}
.login dl{display:grid;grid-template-columns:auto 1fr;gap:2px 12px;margin:8px 0 0;font-size:14.5px}
.login dt{color:var(--sub)} .login dd{margin:0;font-family:ui-monospace,Menlo,monospace;word-break:break-all}
.btn{display:inline-block;background:var(--acc);color:#fff;font-weight:700;border-radius:8px;padding:12px 22px;text-decoration:none;white-space:nowrap}
section.s{margin:0 0 34px}
section.s h2{font-size:21px;margin:0 0 12px;padding-left:10px;border-left:5px solid var(--acc);line-height:1.4}
.shot{background:#fff;border:1px solid var(--line);border-radius:10px;padding:8px;margin:12px 0}
.shot img{width:100%;height:auto;display:block;border-radius:6px}
.shot figcaption{font-size:13px;color:var(--sub);padding:6px 4px 0}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(300px,100%),1fr));gap:14px}
.card{background:#fff;border:1px solid var(--line);border-radius:10px;padding:14px 16px}
.card h3{margin:0 0 6px;font-size:16px}
.card p{margin:0;font-size:14.5px;color:var(--sub)}
.flow{display:flex;flex-wrap:wrap;gap:6px;margin:6px 0 4px;padding:0;list-style:none}
.flow li{background:#fff;border:1px solid var(--line);border-radius:8px;padding:4px 10px;font-size:13.5px}
.flow li b{font-weight:600;color:var(--teal)}
ol.steps{padding-left:1.3em;margin:0} ol.steps li{margin:0 0 6px}
.note{font-size:13.5px;color:var(--sub)}
footer{border-top:1px solid var(--line);background:#fff;font-size:13px;color:var(--sub);padding:18px 0;margin-top:20px}
@media (max-width:720px){header.top .by{display:none}header.top a.brand{white-space:nowrap}.hero .wrap{grid-template-columns:1fr}.hero img.mascot{max-width:120px}.login{grid-template-columns:1fr}}

.tbl{width:100%;border-collapse:collapse;background:#fff;font-size:14.5px}
.tbl td{border:1px solid var(--line);padding:8px 10px;vertical-align:top}
.tbl td:first-child{white-space:nowrap;font-weight:600;width:8em}
</style>
</head>
<body>
<header class="top"><div class="wrap">
  <img src="https://exbridge.jp/images/logo-mark-128.png" alt="エクスブリッジ" width="32" height="32">
  <a class="brand" href="{{ $url }}">Kurage AI 手順書</a>
  <span class="by">株式会社エクスブリッジ（名古屋）</span>
</div></header>

<div class="hero"><div class="wrap">
  <div>
    <h1>業務マニュアル・作業手順書を版で管理し、AIも人も1行ずつ記録する</h1>
    <p>Kurage AI 手順書（Kurage Playbook）は、仕事の手順書を「当たる場面」「やること」「確かめること」で書き、直すたびに理由つきの版を残すシステムです。作業のたびに記録ができ、行ごとに「済み・まだ・対象外」と、何を見て確かめたかが残ります。AI は手順書を読み、1行ずつ記録し、直す案を出せますが、手順書を書き換えることはできません。</p>
  </div>
  <img class="mascot" src="https://kurage.exbridge.jp/images/kurage_mascot_simple_v2.png" alt="Kurage のマスコット" width="200" height="200">
</div></div>

<main class="wrap">
  <div class="share">
    <a href="https://x.com/intent/post?text={{ rawurlencode($share) }}" target="_blank" rel="noopener">Xで共有</a>
    <button type="button" data-copy="{{ $share }}" onclick="navigator.clipboard.writeText(this.dataset.copy).then(()=>{this.textContent='コピーしました'})">紹介文とURLをコピー</button>
  </div>

  <div class="login">
    <div>
      <h2>デモを触る</h2>
      <div class="note">架空の会社「くらげ商事」の手順書5本と、その記録が入っています。人・お客様・注文番号・金額はすべて作りものです。中身は1時間ごとに元に戻ります。</div>
      <dl>
        <dt>メール</dt><dd>{{ config('kplaybook.demo_email') }}</dd>
        <dt>パスワード</dt><dd>{{ config('kplaybook.demo_password') }}</dd>
      </dl>
    </div>
    <a class="btn" href="{{ url('/admin') }}">デモを開く</a>
  </div>

  <section class="s">
    <h2>手順書：やることと、何を見れば済みと言えるか</h2>
    <p>1行ごとに「やること」と「確かめること」を書きます。毎回はやらない行には「当たるとき」を、人の確認が要る行には ★ を付けます。直すと版が1つ上がり、だれが・なぜ直したかと、その版の全文が残ります。</p>
    <figure class="shot"><img src="demo-img/playbook.png" alt="見積依頼に返信する手順書の画面。記号・第2版・区分と、当たるとき・頼まれ方・当たらないとき・進めずに聞くとき、番号つきのやることと確かめること、★の行、下に版の記録" width="1400" height="1100"><figcaption>手順書の画面。AI が読むのと同じ全文が出ます。下の「版の記録」で、前の版の全文と直した理由を見られます。</figcaption></figure>
  </section>

  <section class="s">
    <h2>記録：どの行が済みで、何が残っているか</h2>
    <p>作業を始めると記録ができます。1行やるたびに、済み・対象外としるしを付け、何を見て確かめたか（対象外なら理由）を書きます。何も書かずに済みにはできません。★の行は、人の確認を得たと書かないと済みにできません。</p>
    <figure class="shot"><img src="demo-img/run.png" alt="記録の画面。手順書と版、状態（まだ残っている）、行の数（済み・対象外・まだ）、行ごとのやること・状態・確かめたこと・日時とだれ" width="1400" height="1000"><figcaption>AI が見積を作っている途中の記録。4行目まで進み、★の5行目で人の確認を待っています。</figcaption></figure>
  </section>

  <section class="s">
    <h2>できること</h2>
    <div class="grid">
      <div class="card"><h3>手順書を版で管理する</h3><p>直すときは理由が必須です。版ごとの全文が残るので、いつ・なぜ手順が変わったかをあとから追えます。手順書は消さずに「使わない」にします。</p></div>
      <div class="card"><h3>1行ずつ記録する</h3><p>行ごとに済み・まだ・対象外と、確かめたこと・時刻・だれが残ります。記録は始めたときの版の行で見るので、あとで手順書を直しても記録は崩れません。</p></div>
      <div class="card"><h3>★の行で止まる</h3><p>お客様へのメールを送る前、請求書を出す前など、人の確認が要る行に★を付けます。AI も人も、確認を得たと書かないと先へ進めません。</p></div>
      <div class="card"><h3>AI は読む・記録する・案を出すだけ</h3><p>MCP に対応した AI（Claude Code など）が、手順書の一覧と全文を読み、1行ずつ記録します。手順書を書き換える道具はありません。直したほうがよいと気づいたら「直す案」を出し、人が読んで決めます。</p></div>
      <div class="card"><h3>AI がしたことが全部残る</h3><p>AI が呼んだ道具・中身・結果（断られたものも）を「AIの操作記録」に残します。だれが・いつ・何をしたかを、人の作業と同じように見られます。</p></div>
      <div class="card"><h3>JSON で読み込む・書き出す</h3><p>手順書は JSON で書き出せ、貼り付けて読み込めます。Kurage AI Mail の手順書と同じ形です。</p></div>
      <div class="card"><h3>レンタルサーバーで動く</h3><p>Laravel と Filament（どちらも MIT ライセンス）で作っています。PHP 8.3 と SQLite が使えれば動き、手順書も記録も自社のサーバーに置けます。AI からは SSH か、合言葉で守った HTTP でつなぎます。</p></div>
    </div>
  </section>

  <section class="s">
    <h2>AI が使う道具（MCP）</h2>
    <table class="tbl">
      <tr><td>playbook_list</td><td>手順書の一覧（当たる場面つき）。作業を始める前に、当たる手順書を選ぶ</td></tr>
      <tr><td>playbook_get</td><td>手順書の全文（番号つき）</td></tr>
      <tr><td>playbook_check</td><td>1行にしるしを付ける（記録が無ければ作る）</td></tr>
      <tr><td>playbook_runs</td><td>記録の一覧（まだ残っているものだけにも絞れる）</td></tr>
      <tr><td>playbook_run</td><td>1つの記録の中身</td></tr>
      <tr><td>playbook_suggest</td><td>直す案を出す（書き換えはしない）</td></tr>
    </table>
    <p class="note">公開デモでは AI の入口は閉じています。デモの「AIの操作記録」には、見本の記録が入っています。</p>
  </section>

  <section class="s">
    <h2>デモで試せること</h2>
    <ol class="steps">
      <li>「手順書」で「見積依頼に返信する」を開き、全文と下の「版の記録」（第1版と第2版の違い・直した理由）を見る</li>
      <li>「記録」で「みずほ工業さま 安全靴 20足の見積」を開き、「行にしるしを付ける」で★の5行目を済みにしてみる（確認したと書かないと断られる）</li>
      <li>「記録」の「作業を始める」で手順書を選び、自分で1件記録してみる</li>
      <li>手順書の「直す」で行を足し、理由を書いて保存する（版が1つ上がる）</li>
      <li>「直す案」で、AI が出した案を読み、返事をする</li>
    </ol>
  </section>

  <section class="s">
    <h2>関連するページ</h2>
    <ul>
      <li><a href="{{ $store }}">Kurage AI 手順書の販売ページ（Kurage App Store・ソースコード一式）</a></li>
      <li><a href="https://proto.exbridge.jp/korderdesk/#ref=kplaybook-demo">Kurage Order Desk のデモ（見積から出荷まで、いま誰待ちかが分かる受発注システム）</a></li>
      <li><a href="https://proto.exbridge.jp/kexpense/#ref=kplaybook-demo">Kurage 経費精算のデモ（申請・承認・経理の確認・仕訳CSV）</a></li>
    </ul>
  </section>
</main>
<footer><div class="wrap">Kurage AI 手順書 ・ 株式会社エクスブリッジ（名古屋） ・ <a href="https://exbridge.jp/#ref=kplaybook-demo">exbridge.jp</a></div></footer>
</body>
</html>

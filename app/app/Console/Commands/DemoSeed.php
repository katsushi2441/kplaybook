<?php

namespace App\Console\Commands;

use App\Models\McpLog;
use App\Models\Playbook;
use App\Models\PlaybookCheck;
use App\Models\PlaybookRun;
use App\Models\PlaybookSuggestion;
use App\Models\PlaybookVersion;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * 公開デモの見本を入れる（2026-12-11）。架空の会社「くらげ商事」の手順書5本と、記録・直す案。
 * 人・お客様・注文番号はすべて作りもの。日付は「動かした日」から数えるので、いつ作り直しても同じ形になる。
 *   php artisan kplaybook:demo-seed          … 手順書が1本も無いときだけ入れる
 *   php artisan kplaybook:demo-seed --fresh  … 手順書・記録・案・AIの操作記録・利用者を消してから入れ直す（デモの初期化・毎時）
 * 最後の行に JSON（{"playbooks":5,"runs":4,...}）を書く（毎時の初期化のジョブが読む）。
 */
class DemoSeed extends Command
{
    protected $signature = 'kplaybook:demo-seed {--fresh : 消してから入れ直す}';

    protected $description = '架空の会社「くらげ商事」の手順書・記録・直す案の見本を入れる';

    public function handle(): int
    {
        if (! config('kplaybook.demo')) {
            $this->error('KPLAYBOOK_DEMO=1 のときだけ動きます（本番のデータを消さないため）');
            return self::FAILURE;
        }
        if (! $this->option('fresh') && Playbook::exists()) {
            $this->line('手順書があるので何もしません（入れ直すなら --fresh）');
            return self::SUCCESS;
        }
        $dir = database_path('demo');
        $now = Carbon::now()->startOfMinute();
        $at = fn (string $s) => $now->copy()->modify($s);

        DB::transaction(function () use ($dir, $at, $now) {
            PlaybookCheck::query()->delete();
            PlaybookRun::query()->delete();
            PlaybookSuggestion::query()->delete();
            PlaybookVersion::query()->delete();
            Playbook::query()->delete();
            McpLog::query()->delete();
            User::query()->delete();
            User::create(['name' => 'デモの担当者', 'email' => config('kplaybook.demo_email'), 'password' => config('kplaybook.demo_password')]);

            $load = fn (string $id) => json_decode(file_get_contents($dir.'/'.$id.'.json'), true);
            $put = function (string $id, string $when, string $by, string $reason, ?array $data = null) use ($load, $at) {
                Carbon::setTestNow($at($when));
                $p = Playbook::saveVersion(Playbook::where('slug', $id)->first(), $data ?? $load($id), $reason, $by);
                Carbon::setTestNow();
                return $p;
            };
            foreach (['ship-notice', 'month-end-invoice', 'new-member-account', 'web-inquiry'] as $id) {
                $put($id, '-40 days', '総務 山田', '最初の版');
            }
            // 見積の手順書は2版（有効期限の書き忘れがあって直した）
            $q = $load('quote-reply');
            $q1 = $q; $q1['steps'][3]['do'] = '見積書を作る（税別・税込を書く）';
            $put('quote-reply', '-40 days', '総務 山田', '最初の版', $q1);
            $put('quote-reply', '-9 days', '営業 鈴木', '有効期限の無い見積書を出して、半年後に同じ値段を求められた。有効期限30日を書く、を足した');

            $ai = 'AI（Claude Code）';
            $run = function (string $id, string $title, string $ref, string $by, string $start, array $marks) use ($at) {
                $p = Playbook::where('slug', $id)->first();
                Carbon::setTestNow($at($start));
                $r = PlaybookRun::create(['playbook_id' => $p->id, 'version' => $p->version, 'title' => $title, 'ref' => $ref, 'by' => $by, 'status' => 'open', 'created_at' => $at($start)]);
                foreach ($marks as [$step, $state, $note, $who, $when]) {
                    Carbon::setTestNow($at($when));
                    $r->mark($step, $state, $note, $who);
                }
                Carbon::setTestNow();
                return $r;
            };
            $run('ship-notice', '注文 #10234 事務用いす 2脚の出荷', '仕入先の出荷連絡のメール', $ai, '-3 days 10:05', [
                [1, 'done', '仕入先のメールと受注 #10234 で、品番 OC-220・数量2 が一致', $ai, '-3 days 10:06'],
                [2, 'done', '追跡ページで「荷物受付」と出ている（送り状 4410-2231-8876）', $ai, '-3 days 10:07'],
                [3, 'done', '出荷日・送り状番号を仕入先のメールから写し、見比べて一致', $ai, '-3 days 10:08'],
                [4, 'done', '担当の田中さんが全文を見て「送って」と確認', '営業 田中', '-3 days 10:21'],
                [5, 'done', '送信済みに 10:22 の1通（本文 412字）', $ai, '-3 days 10:22'],
                [6, 'done', '受注の一覧で #10234 が出荷済み', $ai, '-3 days 10:23'],
            ]);
            $run('quote-reply', 'みずほ工業さま 安全靴 20足の見積', 'みずほ工業さまの見積依頼のメール', $ai, '-50 minutes', [
                [1, 'done', '型番 SF-77 26.0cm が価格表（2026年10月版）にある', $ai, '-49 minutes'],
                [2, 'done', '仕切 4,180円 × 式 → 売価 6,050円（税別）・利益率 31%（下限 20%）', $ai, '-48 minutes'],
                [3, 'na', '在庫表に 26.0cm が 34足あるので、仕入先への確認は要らない', $ai, '-48 minutes'],
                [4, 'done', '見積書 Q-2026-0412：6,050円×20足＝121,000円（税別）・133,100円（税込）・有効期限30日。式の売価と一致', $ai, '-46 minutes'],
            ]);
            $run('web-inquiry', '問い合わせ #882（ホームページ制作のご案内）', 'フォーム #882', $ai, '-1 days 15:30', [
                [1, 'done', 'ホームページ制作会社からの売り込み。こちらへの質問は無い', $ai, '-1 days 15:31'],
                [2, 'done', '売り込みと判断（「弊社サービスのご案内」・質問なし）', $ai, '-1 days 15:31'],
                [3, 'na', '売り込みなので返事をしない', $ai, '-1 days 15:31'],
                [4, 'na', '売り込みなので返事をしない', $ai, '-1 days 15:31'],
                [5, 'na', '売り込みなので返事をしない', $ai, '-1 days 15:31'],
            ]);
            $run('month-end-invoice', '11月分の請求書', '11月の出荷済み一覧', '経理 佐藤', '-2 days 9:00', [
                [1, 'done', '11月の出荷済み 38件・お客様 21社。受注の一覧の件数と合う', '経理 佐藤', '-2 days 9:40'],
                [2, 'done', '掛け売り 12社に絞った。カード払いの4社は外した', '経理 佐藤', '-2 days 10:05'],
                [3, 'done', '請求書 12通。合計 2,318,400円が書き出した注文の合計と一致', '経理 佐藤', '-2 days 11:30'],
            ]);

            Carbon::setTestNow($at('-3 days 10:30'));
            PlaybookSuggestion::create(['playbook_id' => Playbook::where('slug', 'ship-notice')->value('id'), 'by' => $ai, 'status' => 'open',
                'title' => '送り状番号があとから届くときの行を足す',
                'body' => "仕入先が「出荷日だけ先にお知らせ、送り状番号は後ほど」と書いてくることがあります（#10234 の前の #10198 がそうでした）。\n今の手順書では、送り状番号が無いと2行目が「まだ」のまま残り、記録が閉じません。\n案: 2行目の当たるときを「送り状番号があるとき」のままにし、6行目のあとに「送り状番号が届いたら、お客様にもう一度知らせる（当たるとき: 出荷日だけ先に知らせたとき）」を足す。"]);
            Carbon::setTestNow($at('-10 days'));
            PlaybookSuggestion::create(['playbook_id' => Playbook::where('slug', 'quote-reply')->value('id'), 'by' => $ai, 'status' => 'applied',
                'title' => '見積書に有効期限を書く', 'answer' => '第2版で「有効期限30日」を足した（営業 鈴木）',
                'body' => '過去の見積書に有効期限の無いものがあり、半年後に同じ値段を求められています。4行目に「有効期限30日」を足す案です。']);
            Carbon::setTestNow();

            foreach ([['playbook_list', ['q' => '出荷'], '1件', '-3 days 10:04'], ['playbook_get', ['playbook' => 'ship-notice'], 'ship-notice v1', '-3 days 10:05'],
                ['playbook_check', ['run' => 1, 'step' => 4, 'state' => 'done'], '★の行です。人の確認を得てから…', '-3 days 10:09', false],
                ['playbook_suggest', ['playbook' => 'ship-notice'], '案 #1', '-3 days 10:30'], ['playbook_get', ['playbook' => 'quote-reply'], 'quote-reply v2', '-50 minutes']] as $l) {
                McpLog::forceCreate(['tool' => $l[0], 'arguments' => $l[1], 'ok' => $l[4] ?? true, 'message' => $l[2], 'client' => 'Claude Code', 'ip' => 'demo', 'created_at' => $at($l[3]), 'updated_at' => $at($l[3])]);
            }
        });

        $out = ['playbooks' => Playbook::count(), 'versions' => PlaybookVersion::count(), 'runs' => PlaybookRun::count(), 'suggestions' => PlaybookSuggestion::count(), 'at' => $now->toDateTimeString()];
        $this->line(json_encode($out, JSON_UNESCAPED_UNICODE));
        return self::SUCCESS;
    }
}

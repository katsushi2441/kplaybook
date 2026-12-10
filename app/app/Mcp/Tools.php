<?php

namespace App\Mcp;

use App\Models\Playbook;
use App\Models\PlaybookRun;
use App\Models\PlaybookSuggestion;
use RuntimeException;

/**
 * MCP の道具（2026-12-11）。AI ができるのは、ここにある操作だけ。
 * 読む（手順書・記録）・記録する（1行ずつのしるし）・直す案を出す、の3つ。
 * 手順書の中身を書き換える道具はない（書き換えるのは人。管理画面で、理由を書いて）。
 */
class Tools
{
    public static function definitions(): array
    {
        $o = fn (array $props = [], array $req = []) => ['type' => 'object', 'properties' => (object) $props, 'required' => $req];
        $int = fn (string $d) => ['type' => 'integer', 'description' => $d];
        $str = fn (string $d) => ['type' => 'string', 'description' => $d];
        $bool = fn (string $d) => ['type' => 'boolean', 'description' => $d];
        return [
            ['name' => 'playbook_list', 'description' => '手順書の一覧（記号・題名・分類・版・当たる場面）。作業を始める前にこれを読み、当たる手順書を選ぶ。当たるものが無い・2つに当たるときは、選ばずに利用者に聞く。',
                'inputSchema' => $o(['q' => $str('題名・記号・当たる場面の言葉の一部'), 'category' => $str('分類')])],
            ['name' => 'playbook_get', 'description' => '手順書の全文（番号つきの「やること」「確かめること」「当たるとき」、★は止まって人の確認を待つ行）。',
                'inputSchema' => $o(['playbook' => $str('手順書の記号（slug）か id')], ['playbook'])],
            ['name' => 'playbook_check', 'description' => '1行やったら記録する。run を渡さないと新しい記録を作る（そのときは title に何の件かを書く）。済み（done）は何を見て確かめたかを note に、対象外（na）は理由を note に書く。★の行は人の確認を得てから済みにする。',
                'inputSchema' => $o([
                    'playbook' => $str('手順書の記号か id（新しい記録を作るとき）'), 'run' => $int('記録の番号（2行目から）'),
                    'step' => $int('行の番号'), 'state' => ['type' => 'string', 'enum' => array_keys(Playbook::STATES), 'description' => 'done=済み（既定）・todo=まだ・na=対象外'],
                    'note' => $str('何を見て確かめたか／対象外の理由'), 'title' => $str('何の件か（新しい記録を作るとき）'), 'ref' => $str('手がかり（URL・メールの UID・ファイル名など）')], ['step'])],
            ['name' => 'playbook_runs', 'description' => '記録の一覧（新しい順）。まだ残っている行のある記録だけにも絞れる。',
                'inputSchema' => $o(['open_only' => $bool('まだ残っているものだけ'), 'playbook' => $str('手順書の記号か id'), 'limit' => $int('最大件数（既定 30）')])],
            ['name' => 'playbook_run', 'description' => '1つの記録の中身（行ごとの済み・まだ・対象外と、そのときの note）。',
                'inputSchema' => $o(['run' => $int('記録の番号')], ['run'])],
            ['name' => 'playbook_suggest', 'description' => '手順書を直す案を出す（書き換えはしない）。人が管理画面で読み、直すかを決める。',
                'inputSchema' => $o(['playbook' => $str('手順書の記号か id（新しい手順書の案なら空）'), 'title' => $str('案のひとこと'), 'body' => $str('どこをどう直すか・なぜか')], ['title', 'body'])],
        ];
    }

    private static function find(string $key): Playbook
    {
        $p = ctype_digit($key) ? Playbook::find((int) $key) : Playbook::where('slug', $key)->first();
        if (! $p) { throw new RuntimeException('その手順書はありません: '.$key.'（playbook_list で記号を確かめてください）'); }
        if (! $p->active) { throw new RuntimeException('この手順書は使わない設定です: '.$p->slug); }
        return $p;
    }

    private static function runBrief(PlaybookRun $r): array
    {
        return ['run' => $r->id, 'playbook' => $r->playbook->slug, 'version' => $r->version, 'title' => $r->title, 'ref' => $r->ref,
            'status' => PlaybookRun::STATUSES[$r->status] ?? $r->status, 'progress' => $r->progressLabel(), 'by' => $r->by,
            'updated_at' => $r->updated_at?->format('Y-m-d H:i'), 'url' => $r->url()];
    }

    public static function call(string $name, array $a, string $client): array
    {
        $by = 'AI（'.$client.'）';
        switch ($name) {
            case 'playbook_list':
                $q = Playbook::where('active', true)->orderBy('category')->orderBy('slug');
                if (($c = trim((string) ($a['category'] ?? ''))) !== '') { $q->where('category', $c); }
                $rows = $q->get();
                if (($w = trim((string) ($a['q'] ?? ''))) !== '') {
                    $rows = $rows->filter(fn ($p) => mb_stripos($p->slug.' '.$p->title.' '.json_encode($p->match, JSON_UNESCAPED_UNICODE), $w) !== false);
                }
                $list = $rows->values()->map(fn ($p) => ['playbook' => $p->slug, 'title' => $p->title, 'category' => $p->category, 'version' => $p->version,
                    'match' => $p->match, 'steps' => count($p->steps ?? [])])->all();
                return [['playbooks' => $list], count($list).'件'];

            case 'playbook_get':
                $p = self::find((string) ($a['playbook'] ?? ''));
                return [['playbook' => $p->slug, 'version' => $p->version, 'text' => Playbook::render($p->snapshot(), $p->version), 'url' => $p->url()], $p->slug.' v'.$p->version];

            case 'playbook_check':
                $step = (int) ($a['step'] ?? 0);
                $state = (string) ($a['state'] ?? 'done');
                if (! empty($a['run'])) {
                    $r = PlaybookRun::find((int) $a['run']);
                    if (! $r) { throw new RuntimeException('その記録はありません: #'.$a['run']); }
                    if (! empty($a['playbook']) && ! in_array((string) $a['playbook'], [$r->playbook->slug, (string) $r->playbook_id], true)) {
                        throw new RuntimeException('記録 #'.$r->id.' は '.$r->playbook->slug.' の記録です');
                    }
                } else {
                    $p = self::find((string) ($a['playbook'] ?? ''));
                    $title = trim((string) ($a['title'] ?? ''));
                    if ($title === '') { throw new RuntimeException('新しい記録を作るときは、title に何の件かを書いてください'); }
                    $r = PlaybookRun::create(['playbook_id' => $p->id, 'version' => $p->version, 'title' => $title,
                        'ref' => trim((string) ($a['ref'] ?? '')) ?: null, 'by' => $by, 'status' => 'open']);
                }
                $r->mark($step, $state, $a['note'] ?? null, $by);
                $b = self::runBrief($r->fresh());
                $b['remaining'] = array_values(array_map(fn ($s) => $s['n'].'. '.$s['do'].($s['stop'] ? '（★止まる）' : ''),
                    array_filter($r->stepStates(), fn ($s) => $s['state'] === 'todo')));
                return [$b, '#'.$r->id.' '.$step.'行目 '.$state];

            case 'playbook_runs':
                $q = PlaybookRun::with('playbook')->orderByDesc('updated_at');
                if (! empty($a['open_only'])) { $q->where('status', 'open'); }
                if (! empty($a['playbook'])) { $q->where('playbook_id', self::find((string) $a['playbook'])->id); }
                $list = $q->limit(max(1, min(200, (int) ($a['limit'] ?? 30))))->get()->map(fn ($r) => self::runBrief($r))->all();
                return [['runs' => $list], count($list).'件'];

            case 'playbook_run':
                $r = PlaybookRun::with('playbook')->find((int) ($a['run'] ?? 0));
                if (! $r) { throw new RuntimeException('その記録はありません: #'.($a['run'] ?? '')); }
                return [self::runBrief($r) + ['steps' => $r->stepStates()], '#'.$r->id];

            case 'playbook_suggest':
                $pid = null;
                if (! empty($a['playbook'])) { $pid = self::find((string) $a['playbook'])->id; }
                $t = trim((string) ($a['title'] ?? '')); $body = trim((string) ($a['body'] ?? ''));
                if ($t === '' || $body === '') { throw new RuntimeException('title と body を書いてください'); }
                $s = PlaybookSuggestion::create(['playbook_id' => $pid, 'title' => $t, 'body' => $body, 'by' => $by, 'status' => 'open']);
                return [['suggestion' => $s->id, 'status' => '未対応（人が読んで決めます）', 'url' => rtrim(config('app.url'), '/').'/admin/playbook-suggestions/'.$s->id], '案 #'.$s->id];
        }
        throw new RuntimeException('その道具はありません: '.$name.'（手順書を書き換える道具はありません。直す案は playbook_suggest で）');
    }
}

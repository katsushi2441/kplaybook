<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use RuntimeException;

/**
 * 1回の作業の記録（2026-12-11）。
 * 行の今の状態は、その行の最後のしるし。しるしの無い行は「まだ」。
 * 当たる条件（when）のある行は、しるしが無ければ「まだ（当たるか未判断）」として残す（勝手に対象外にしない）。
 */
class PlaybookRun extends Model
{
    protected $guarded = [];

    public const STATUSES = ['open' => 'まだ残っている', 'done' => '全部済み', 'closed' => '閉じた'];

    public function playbook(): BelongsTo { return $this->belongsTo(Playbook::class); }

    public function checks(): HasMany { return $this->hasMany(PlaybookCheck::class, 'run_id')->orderBy('id'); }

    /** 始めたときの版の全文（手順書をあとで直しても、記録はこの版の行で見る） */
    public function snapshot(): array
    {
        $v = PlaybookVersion::where('playbook_id', $this->playbook_id)->where('version', $this->version)->first();
        return $v ? $v->snapshot : $this->playbook->snapshot();
    }

    /** 行ごとの今の状態: [[n, do, check, when, stop, state, note, by, at], ...] */
    public function stepStates(): array
    {
        $last = [];
        foreach ($this->checks as $c) { $last[$c->step] = $c; }
        $out = [];
        foreach ($this->snapshot()['steps'] as $i => $s) {
            $n = $i + 1; $c = $last[$n] ?? null;
            $out[] = ['n' => $n, 'do' => $s['do'], 'check' => $s['check'], 'when' => $s['when'], 'stop' => $s['stop'],
                'state' => $c?->state ?? 'todo', 'note' => $c?->note, 'by' => $c?->by, 'at' => $c?->at?->format('Y-m-d H:i')];
        }
        return $out;
    }

    public function counts(): array
    {
        $n = ['done' => 0, 'todo' => 0, 'na' => 0];
        foreach ($this->stepStates() as $s) { $n[$s['state']]++; }
        return $n;
    }

    public function progressLabel(): string
    {
        $c = $this->counts(); $all = array_sum($c);
        return '済み '.$c['done'].'・対象外 '.$c['na'].'・まだ '.$c['todo'].'（全'.$all.'行）';
    }

    /**
     * 行にしるしを付ける。★の行（止まる）を「済み」にするのは、人の確認を得たあと（note に誰の確認かを書く）。
     */
    public function mark(int $step, string $state, ?string $note, ?string $by): PlaybookCheck
    {
        if ($this->status === 'closed') { throw new RuntimeException('この記録は閉じています（#'.$this->id.'）'); }
        $steps = $this->snapshot()['steps'];
        if ($step < 1 || $step > count($steps)) { throw new RuntimeException('その行はありません: '.$step.'（この手順書は '.count($steps).' 行）'); }
        if (! isset(Playbook::STATES[$state])) { throw new RuntimeException('state は done・todo・na のどれか: '.$state); }
        $note = trim((string) $note);
        if ($state === 'done' && $note === '') { throw new RuntimeException('済みにするときは、何を見て確かめたかを note に書いてください'); }
        if ($state === 'na' && $note === '') { throw new RuntimeException('対象外にするときは、理由を note に書いてください'); }
        if ($state === 'done' && $steps[$step - 1]['stop'] && ! preg_match('/確認|了承|OK|ok|送って|承認/u', $note)) {
            throw new RuntimeException('★の行です。人の確認を得てから、誰がどう確認したかを note に書いて済みにしてください（例「利用者が『送って』と確認」）');
        }
        $c = PlaybookCheck::create(['run_id' => $this->id, 'step' => $step, 'state' => $state, 'note' => $note ?: null, 'by' => $by, 'at' => now()]);
        $this->load('checks');
        $this->status = $this->counts()['todo'] === 0 ? 'done' : 'open';
        $this->touch();
        $this->save();
        return $c;
    }

    public function url(): string { return rtrim(config('app.url'), '/').'/admin/runs/'.$this->id; }
}

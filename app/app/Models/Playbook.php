<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * 手順書（2026-12-11）。形は Kurage AI Mail の手順書と同じ。
 * 直すときは必ず saveVersion() を通す（版を1つ上げ、直したあとの全文と理由を残す）。
 */
class Playbook extends Model
{
    protected $guarded = [];

    protected $casts = ['match' => 'array', 'steps' => 'array', 'stops' => 'array', 'active' => 'boolean'];

    public const MATCH_KEYS = [
        'when' => '当たるとき（どんな仕事・どんなメールか）',
        'say' => '頼まれ方（短い指示の言葉）',
        'not' => '当たらないとき',
        'ask' => '進めずに聞くとき',
    ];

    public const STATES = ['done' => '済み', 'todo' => 'まだ', 'na' => '対象外'];

    public function versions(): HasMany { return $this->hasMany(PlaybookVersion::class)->orderByDesc('version'); }

    public function runs(): HasMany { return $this->hasMany(PlaybookRun::class)->latest('updated_at'); }

    public function suggestions(): HasMany { return $this->hasMany(PlaybookSuggestion::class)->latest(); }

    /** 版に残す全文（Kurage AI Mail の手順書と同じ形で書き出せる） */
    public function snapshot(): array
    {
        return [
            'id' => $this->slug, 'title' => $this->title, 'category' => $this->category, 'note' => $this->note,
            'match' => self::normMatch($this->match), 'steps' => self::normSteps($this->steps), 'stops' => array_values(array_filter((array) $this->stops, 'strlen')),
        ];
    }

    public static function normMatch($m): array
    {
        $m = (array) $m;
        // Kurage AI Mail の手順書は「mail」に当たるメールを書く。こちらでは「when」にまとめる
        if (isset($m['mail']) && ! isset($m['when'])) { $m['when'] = $m['mail']; }
        $out = [];
        foreach (array_keys(self::MATCH_KEYS) as $k) {
            $out[$k] = array_values(array_filter(array_map(fn ($s) => trim((string) $s), (array) ($m[$k] ?? [])), 'strlen'));
        }
        return $out;
    }

    public static function normSteps($steps): array
    {
        $out = [];
        foreach ((array) $steps as $s) {
            $s = (array) $s;
            $do = trim((string) ($s['do'] ?? ''));
            if ($do === '') { continue; }
            $out[] = ['do' => $do, 'check' => trim((string) ($s['check'] ?? '')), 'when' => trim((string) ($s['when'] ?? '')), 'stop' => (bool) ($s['stop'] ?? false)];
        }
        return $out;
    }

    /**
     * 中身を直して版を1つ上げる（作るときも使う。そのときは版 1）。
     * $data は snapshot() と同じ形（id・title・category・note・match・steps・stops）。理由は必須。
     */
    public static function saveVersion(?Playbook $p, array $data, string $reason, ?string $by): Playbook
    {
        $reason = trim($reason);
        if ($reason === '') { throw new RuntimeException('直した理由を書いてください（版の記録に残します）'); }
        $slug = trim((string) ($data['id'] ?? $data['slug'] ?? ''));
        if (! preg_match('/^[a-z0-9][a-z0-9-]{1,63}$/', $slug)) { throw new RuntimeException('記号は英小文字・数字・ハイフン（2〜64字）で書いてください: '.$slug); }
        $steps = self::normSteps($data['steps'] ?? []);
        if (! $steps) { throw new RuntimeException('やることの行が1つもありません'); }
        return DB::transaction(function () use ($p, $data, $reason, $by, $slug, $steps) {
            $p = $p ?? new Playbook(['version' => 0]);
            $p->fill([
                'slug' => $slug, 'title' => trim((string) ($data['title'] ?? $slug)), 'category' => trim((string) ($data['category'] ?? '')) ?: 'その他',
                'note' => trim((string) ($data['note'] ?? '')) ?: null, 'match' => self::normMatch($data['match'] ?? []), 'steps' => $steps,
                'stops' => array_values(array_filter(array_map(fn ($s) => trim((string) $s), (array) ($data['stops'] ?? [])), 'strlen')),
                'updated_by' => $by,
            ]);
            $p->version = (int) $p->version + 1;
            $p->save();
            PlaybookVersion::create(['playbook_id' => $p->id, 'version' => $p->version, 'snapshot' => $p->snapshot(), 'reason' => $reason, 'by' => $by, 'created_at' => now()]);
            return $p;
        });
    }

    /** 画面・AI に見せる本文（行の番号つき）。版を指定すると、その版の全文で作る */
    public static function render(array $s, int $version): string
    {
        $L = [];
        $L[] = '# '.$s['title'].'（'.$s['id'].'・第'.$version.'版・区分 '.$s['category'].'）';
        if (! empty($s['note'])) { $L[] = $s['note']; }
        foreach (self::MATCH_KEYS as $k => $label) {
            if (! empty($s['match'][$k])) {
                $L[] = '## '.$label;
                foreach ($s['match'][$k] as $x) { $L[] = '- '.$x; }
            }
        }
        $L[] = '## やること（★は止まって人の確認を待つ行）';
        foreach ($s['steps'] as $i => $st) {
            $L[] = ($i + 1).'. '.($st['stop'] ? '★ ' : '').$st['do'].($st['when'] !== '' ? '（当たるとき: '.$st['when'].'）' : '');
            if ($st['check'] !== '') { $L[] = '   確かめること: '.$st['check']; }
        }
        if (! empty($s['stops'])) {
            $L[] = '## 止まるところ';
            foreach ($s['stops'] as $x) { $L[] = '- '.$x; }
        }
        return implode("\n", $L);
    }

    public function url(): string { return rtrim(config('app.url'), '/').'/admin/playbooks/'.$this->id; }
}

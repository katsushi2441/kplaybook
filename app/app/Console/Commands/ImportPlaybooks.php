<?php

namespace App\Console\Commands;

use App\Models\Playbook;
use Illuminate\Console\Command;

/**
 * 手順書の JSON（Kurage AI Mail の手順書と同じ形）を読み込む（2026-12-11）。
 * 同じ記号があれば、中身が変わったときだけ版を上げて置き換える。
 */
class ImportPlaybooks extends Command
{
    protected $signature = 'kplaybook:import {path : JSON ファイルか、JSON の入ったフォルダ} {--reason=JSON から読み込んだ : 版の記録に残す理由} {--by=import}';

    protected $description = '手順書の JSON を読み込む';

    public function handle(): int
    {
        $path = (string) $this->argument('path');
        $files = is_dir($path) ? glob(rtrim($path, '/').'/*.json') : [$path];
        $n = 0; $same = 0;
        foreach ($files as $f) {
            $j = json_decode((string) @file_get_contents($f), true);
            if (! is_array($j)) { $this->error('読めません: '.$f); return self::FAILURE; }
            foreach (array_is_list($j) ? $j : (isset($j['playbooks']) ? $j['playbooks'] : [$j]) as $it) {
                $slug = (string) ($it['id'] ?? $it['slug'] ?? '');
                $p = Playbook::where('slug', $slug)->first();
                if ($p) {
                    $tmp = new Playbook(['slug' => $slug, 'title' => trim((string) ($it['title'] ?? $slug)), 'category' => trim((string) ($it['category'] ?? '')) ?: 'その他',
                        'note' => trim((string) ($it['note'] ?? '')) ?: null, 'match' => $it['match'] ?? [], 'steps' => Playbook::normSteps($it['steps'] ?? []), 'stops' => $it['stops'] ?? []]);
                    if ($tmp->snapshot() == $p->snapshot()) { $same++; $this->line('変わりなし: '.$slug.'（第'.$p->version.'版）'); continue; }
                }
                $p = Playbook::saveVersion($p, $it, (string) $this->option('reason'), (string) $this->option('by'));
                $n++;
                $this->info('読み込み: '.$slug.' → 第'.$p->version.'版（'.count($p->steps).'行）');
            }
        }
        $this->line("版を上げた {$n}・変わりなし {$same}");
        return self::SUCCESS;
    }
}

<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Playbooks\PlaybookResource;
use App\Filament\Resources\Runs\RunResource;
use App\Filament\Resources\Suggestions\SuggestionResource;
use App\Models\Playbook;
use App\Models\PlaybookRun;
use App\Models\PlaybookSuggestion;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** ダッシュボードの数字（2026-12-11） */
class PlaybookStats extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        return [
            Stat::make('使っている手順書', (string) Playbook::where('active', true)->count())->url(PlaybookResource::getUrl('index')),
            Stat::make('まだ残っている記録', (string) PlaybookRun::where('status', 'open')->count())->description('「まだ」の行がある作業')->color('warning')
                ->url(RunResource::getUrl('index', ['filters' => ['open' => ['isActive' => true]]])),
            Stat::make('この7日で済んだ作業', (string) PlaybookRun::where('status', 'done')->where('updated_at', '>=', now()->subDays(7))->count())->color('success'),
            Stat::make('未対応の直す案', (string) PlaybookSuggestion::where('status', 'open')->count())->color('danger')->url(SuggestionResource::getUrl('index')),
        ];
    }
}

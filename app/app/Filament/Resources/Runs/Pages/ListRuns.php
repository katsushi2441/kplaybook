<?php

namespace App\Filament\Resources\Runs\Pages;

use App\Filament\Resources\Runs\RunResource;
use App\Models\Playbook;
use App\Models\PlaybookRun;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\ListRecords;

class ListRuns extends ListRecords
{
    protected static string $resource = RunResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // 人が作業を始めるとき（AI は playbook_check で始める）
            Action::make('start')->label('作業を始める')->icon('heroicon-o-play')
                ->schema([
                    Select::make('playbook_id')->label('手順書')->required()->searchable()
                        ->options(fn () => Playbook::where('active', true)->orderBy('category')->get()->mapWithKeys(fn ($p) => [$p->id => '['.$p->category.'] '.$p->title])->all()),
                    TextInput::make('title')->label('何の件か')->required(),
                    TextInput::make('ref')->label('手がかり（URL・ファイル名など）'),
                ])
                ->action(function (array $data) {
                    $p = Playbook::findOrFail($data['playbook_id']);
                    $r = PlaybookRun::create(['playbook_id' => $p->id, 'version' => $p->version, 'title' => $data['title'], 'ref' => $data['ref'] ?: null,
                        'by' => auth()->user()?->name, 'status' => 'open']);
                    $this->redirect(RunResource::getUrl('view', ['record' => $r]));
                }),
        ];
    }
}

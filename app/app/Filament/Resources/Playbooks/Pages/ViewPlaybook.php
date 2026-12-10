<?php

namespace App\Filament\Resources\Playbooks\Pages;

use App\Filament\Resources\Playbooks\PlaybookResource;
use App\Models\Playbook;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewPlaybook extends ViewRecord
{
    protected static string $resource = PlaybookResource::class;

    public function getTitle(): string { return $this->record->title; }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()->label('直す'),
            // Kurage AI Mail の手順書と同じ形の JSON で書き出す
            Action::make('export')->label('JSON で書き出す')->icon('heroicon-o-arrow-down-tray')->color('gray')
                ->action(fn () => response()->streamDownload(function () {
                    echo json_encode($this->record->snapshot(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT)."\n";
                }, $this->record->slug.'.json', ['Content-Type' => 'application/json'])),
        ];
    }
}

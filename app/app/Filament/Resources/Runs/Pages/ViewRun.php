<?php

namespace App\Filament\Resources\Runs\Pages;

use App\Filament\Resources\Runs\RunResource;
use Filament\Resources\Pages\ViewRecord;

class ViewRun extends ViewRecord
{
    protected static string $resource = RunResource::class;

    public function getTitle(): string { return $this->record->title; }

    protected function getHeaderActions(): array
    {
        $reload = fn () => $this->redirect(RunResource::getUrl('view', ['record' => $this->record]), navigate: false);
        return [RunResource::markAction()->after($reload), RunResource::closeAction()->after($reload)];
    }
}

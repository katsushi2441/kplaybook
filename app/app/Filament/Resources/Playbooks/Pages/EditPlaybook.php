<?php

namespace App\Filament\Resources\Playbooks\Pages;

use App\Filament\Resources\Playbooks\PlaybookResource;
use App\Models\Playbook;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/** 保存すると版が1つ上がる（理由は必須） */
class EditPlaybook extends EditRecord
{
    protected static string $resource = PlaybookResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return PlaybookResource::toForm($this->record);
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        if (Playbook::where('slug', $data['slug'])->where('id', '!=', $record->id)->exists()) {
            throw ValidationException::withMessages(['data.slug' => 'この記号の手順書はもうあります']);
        }
        /** @var Playbook $record */
        $record = Playbook::saveVersion($record, PlaybookResource::toData($data), (string) $data['reason'], auth()->user()?->name);
        $record->forceFill(['active' => (bool) ($data['active'] ?? true)])->save();
        return $record;
    }

    protected function getRedirectUrl(): string
    {
        return PlaybookResource::getUrl('view', ['record' => $this->record]);
    }
}

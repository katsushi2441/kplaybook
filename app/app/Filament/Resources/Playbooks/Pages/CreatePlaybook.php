<?php

namespace App\Filament\Resources\Playbooks\Pages;

use App\Filament\Resources\Playbooks\PlaybookResource;
use App\Models\Playbook;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class CreatePlaybook extends CreateRecord
{
    protected static string $resource = PlaybookResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        if (Playbook::where('slug', $data['slug'])->exists()) {
            throw ValidationException::withMessages(['data.slug' => 'この記号の手順書はもうあります']);
        }
        $p = Playbook::saveVersion(null, PlaybookResource::toData($data), (string) $data['reason'], auth()->user()?->name);
        $p->forceFill(['active' => (bool) ($data['active'] ?? true)])->save();
        return $p;
    }

    protected function getRedirectUrl(): string
    {
        return PlaybookResource::getUrl('view', ['record' => $this->record]);
    }
}

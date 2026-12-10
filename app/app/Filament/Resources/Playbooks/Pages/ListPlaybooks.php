<?php

namespace App\Filament\Resources\Playbooks\Pages;

use App\Filament\Resources\Playbooks\PlaybookResource;
use App\Models\Playbook;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListPlaybooks extends ListRecords
{
    protected static string $resource = PlaybookResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Kurage AI Mail の手順書（JSON）を貼って読み込む。同じ記号があれば版を上げて置き換える
            Action::make('import')->label('JSON を読み込む')->icon('heroicon-o-arrow-up-tray')->color('gray')
                ->schema([
                    Textarea::make('json')->label('手順書の JSON（1つ、または配列）')->rows(14)->required(),
                    TextInput::make('reason')->label('理由（版の記録に残る）')->required()->default('JSON から読み込んだ'),
                ])
                ->action(function (array $data) {
                    $j = json_decode((string) $data['json'], true);
                    if (! is_array($j)) {
                        Notification::make()->title('JSON として読めません')->danger()->send();
                        return;
                    }
                    $items = array_is_list($j) ? $j : (isset($j['playbooks']) ? $j['playbooks'] : [$j]);
                    $n = 0;
                    try {
                        foreach ($items as $it) {
                            $slug = (string) ($it['id'] ?? $it['slug'] ?? '');
                            Playbook::saveVersion(Playbook::where('slug', $slug)->first(), (array) $it, (string) $data['reason'], auth()->user()?->name);
                            $n++;
                        }
                    } catch (\Throwable $e) {
                        Notification::make()->title($n.'件読み込んだところで止まりました')->body($e->getMessage())->danger()->send();
                        return;
                    }
                    Notification::make()->title($n.'件読み込みました')->success()->send();
                }),
            CreateAction::make()->label('手順書を作る'),
        ];
    }
}

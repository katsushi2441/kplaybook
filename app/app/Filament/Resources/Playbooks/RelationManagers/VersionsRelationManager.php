<?php

namespace App\Filament\Resources\Playbooks\RelationManagers;

use App\Models\Playbook;
use App\Models\PlaybookVersion;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

/** 版の記録（いつ・だれが・なぜ直したか。その版の全文も見られる） */
class VersionsRelationManager extends RelationManager
{
    protected static string $relationship = 'versions';

    protected static ?string $title = '版の記録';

    public function isReadOnly(): bool { return true; }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('version')->label('版')->formatStateUsing(fn ($state) => '第'.$state.'版'),
                TextColumn::make('created_at')->label('日時')->dateTime('Y-m-d H:i'),
                TextColumn::make('reason')->label('理由')->wrap(),
                TextColumn::make('by')->label('だれ')->placeholder('—'),
            ])
            ->recordActions([
                Action::make('show')->label('この版の全文')->icon('heroicon-o-document-text')->modalSubmitAction(false)->modalCancelActionLabel('閉じる')
                    ->modalContent(fn (PlaybookVersion $record) => new HtmlString('<pre style="white-space:pre-wrap;font-family:inherit;font-size:13px;line-height:1.7">'
                        .e(Playbook::render($record->snapshot, $record->version)).'</pre>')),
            ])
            ->defaultSort('version', 'desc')
            ->paginated([25, 50]);
    }
}

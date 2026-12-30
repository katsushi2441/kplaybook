<?php

namespace App\Filament\Resources\Suggestions;

use App\Filament\Resources\Playbooks\PlaybookResource;
use App\Models\PlaybookSuggestion;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

/** 直す案（AI や人が出す。手順書を直すかは人が決める）（2026-12-11） */
class SuggestionResource extends Resource
{
    protected static ?string $model = PlaybookSuggestion::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLightBulb;

    protected static ?string $modelLabel = '直す案';

    protected static ?string $pluralModelLabel = '直す案';

    protected static ?string $navigationLabel = '直す案';

    protected static ?int $navigationSort = 30;

    protected static ?string $slug = 'playbook-suggestions';

    public static function canCreate(): bool { return false; }

    public static function canEdit($record): bool { return false; }

    public static function canDelete($record): bool { return false; }

    public static function getNavigationBadge(): ?string
    {
        $n = PlaybookSuggestion::where('status', 'open')->count();
        return $n ? (string) $n : null;
    }

    public static function answerAction(): Action
    {
        return Action::make('answer')->label('返事をする')->icon('heroicon-o-chat-bubble-left-right')->color('primary')
            ->schema([
                Select::make('status')->label('どうしたか')->options(PlaybookSuggestion::STATUSES)->required()->default(fn (PlaybookSuggestion $record) => $record->status),
                Textarea::make('answer')->label('ひとこと（直した版・直さない理由など）')->rows(3)->default(fn (PlaybookSuggestion $record) => $record->answer),
            ])
            ->action(fn (PlaybookSuggestion $record, array $data) => $record->forceFill(['status' => $data['status'], 'answer' => $data['answer'] ?: null])->save());
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(4)->components([
            TextEntry::make('playbook.title')->label('手順書')->placeholder('（新しい手順書の案）')->columnSpan(2)
                ->url(fn (PlaybookSuggestion $r) => $r->playbook ? PlaybookResource::getUrl('edit', ['record' => $r->playbook]) : null),
            TextEntry::make('status')->label('状態')->badge()->formatStateUsing(fn ($state) => PlaybookSuggestion::STATUSES[$state] ?? $state),
            TextEntry::make('by')->label('出した')->placeholder('—'),
            TextEntry::make('body')->label('案')->columnSpanFull()   // 改行を残すのは本文だけにする（外側に付けると、画面の部品の字下げまで1行目に出る）
                ->formatStateUsing(fn ($state) => new HtmlString('<div style="white-space:pre-wrap">'.e($state).'</div>')),
            TextEntry::make('answer')->label('返事')->placeholder('—')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('status')->label('状態')->badge()->formatStateUsing(fn ($state) => PlaybookSuggestion::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => ['open' => 'warning', 'applied' => 'success'][$state] ?? 'gray'),
                TextColumn::make('title')->label('案')->weight('bold')->wrap()->searchable(['title', 'body'])
                    ->description(fn (PlaybookSuggestion $r) => $r->playbook?->title ?? '（新しい手順書の案）'),
                TextColumn::make('by')->label('出した'),
                TextColumn::make('created_at')->label('日時')->dateTime('m-d H:i')->sortable(),
            ])
            ->filters([SelectFilter::make('status')->label('状態')->options(PlaybookSuggestion::STATUSES)->default('open')])
            ->defaultSort('created_at', 'desc')
            ->recordActions([ViewAction::make(), self::answerAction()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSuggestions::route('/'),
            'view' => Pages\ViewSuggestion::route('/{record}'),
        ];
    }
}

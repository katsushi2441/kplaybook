<?php

namespace App\Filament\Resources\Runs;

use App\Models\Playbook;
use App\Models\PlaybookRun;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

/** 記録（1回の作業ごとに、どの行が済み・まだ・対象外か）（2026-12-11） */
class RunResource extends Resource
{
    protected static ?string $model = PlaybookRun::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static ?string $modelLabel = '記録';

    protected static ?string $pluralModelLabel = '記録';

    protected static ?string $navigationLabel = '記録';

    protected static ?int $navigationSort = 20;

    protected static ?string $slug = 'runs';

    public static function canCreate(): bool { return false; }   // 記録は作業を始めたときにできる（AI の playbook_check・画面の「始める」）

    public static function canEdit($record): bool { return false; }

    public static function canDelete($record): bool { return false; }

    public static function getNavigationBadge(): ?string
    {
        $n = PlaybookRun::where('status', 'open')->count();
        return $n ? (string) $n : null;
    }

    public static function stepsTable(PlaybookRun $r): HtmlString
    {
        $color = ['done' => '#047857', 'todo' => '#b45309', 'na' => '#64748b'];
        $h = '<table style="width:100%;font-size:13px;border-collapse:collapse">';
        $h .= '<tr style="background:#f1f5f9"><th style="padding:6px;text-align:left;width:2.5em">行</th><th style="padding:6px;text-align:left">やること</th><th style="padding:6px;text-align:left;width:5em">状態</th><th style="padding:6px;text-align:left">確かめたこと・理由</th></tr>';
        foreach ($r->stepStates() as $s) {
            $h .= '<tr style="border-bottom:1px solid #e5e7eb;vertical-align:top">'
                .'<td style="padding:6px">'.$s['n'].'</td>'
                .'<td style="padding:6px">'.($s['stop'] ? '<b style="color:#b91c1c">★</b> ' : '').e($s['do'])
                .($s['when'] !== '' ? '<div style="color:#64748b;font-size:12px">当たるとき: '.e($s['when']).'</div>' : '')
                .($s['check'] !== '' ? '<div style="color:#475569;font-size:12px">確かめること: '.e($s['check']).'</div>' : '').'</td>'
                .'<td style="padding:6px;font-weight:700;color:'.$color[$s['state']].'">'.Playbook::STATES[$s['state']].'</td>'
                .'<td style="padding:6px">'.e((string) $s['note']).($s['at'] ? '<div style="color:#64748b;font-size:11.5px">'.e($s['at'].' '.$s['by']).'</div>' : '').'</td></tr>';
        }
        return new HtmlString($h.'</table>');
    }

    /** 画面から1行にしるしを付ける（人がやった行） */
    public static function markAction(): Action
    {
        return Action::make('mark')->label('行にしるしを付ける')->icon('heroicon-o-check-circle')->color('primary')
            ->visible(fn (PlaybookRun $record) => $record->status !== 'closed')
            ->schema([
                Select::make('step')->label('行')->required()
                    ->options(fn (PlaybookRun $record) => collect($record->stepStates())->mapWithKeys(fn ($s) => [$s['n'] => $s['n'].'. '.($s['stop'] ? '★ ' : '').mb_strimwidth($s['do'], 0, 70, '…').'（'.Playbook::STATES[$s['state']].'）'])->all()),
                Select::make('state')->label('状態')->options(Playbook::STATES)->default('done')->required(),
                TextInput::make('note')->label('何を見て確かめたか／対象外の理由'),
            ])
            ->action(function (PlaybookRun $record, array $data) {
                try {
                    $record->mark((int) $data['step'], $data['state'], $data['note'] ?? null, auth()->user()?->name);
                } catch (\Throwable $e) {
                    Notification::make()->title('付けられませんでした')->body($e->getMessage())->danger()->send();
                }
            });
    }

    public static function closeAction(): Action
    {
        return Action::make('close')->label('閉じる')->icon('heroicon-o-archive-box')->color('gray')->requiresConfirmation()
            ->modalDescription('「まだ」の行が残っていても、この記録をやめて閉じます（記録は残ります）。')
            ->visible(fn (PlaybookRun $record) => $record->status === 'open')
            ->action(fn (PlaybookRun $record) => $record->forceFill(['status' => 'closed'])->save());
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(4)->components([
            TextEntry::make('playbook.title')->label('手順書')->columnSpan(2)
                ->formatStateUsing(fn ($state, PlaybookRun $r) => $state.'（'.$r->playbook->slug.'・第'.$r->version.'版）'),
            TextEntry::make('status')->label('状態')->badge()->formatStateUsing(fn ($state) => PlaybookRun::STATUSES[$state] ?? $state)
                ->color(fn ($state) => ['open' => 'warning', 'done' => 'success'][$state] ?? 'gray'),
            TextEntry::make('progress')->label('行')->state(fn (PlaybookRun $r) => $r->progressLabel()),
            TextEntry::make('ref')->label('手がかり')->placeholder('—')->columnSpan(2)->copyable(),
            TextEntry::make('by')->label('始めた')->placeholder('—'),
            TextEntry::make('created_at')->label('始めた日時')->dateTime('Y-m-d H:i'),
            TextEntry::make('steps')->label('行ごとの記録')->columnSpanFull()->state(fn (PlaybookRun $r) => self::stepsTable($r)),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('status')->label('状態')->badge()->formatStateUsing(fn ($state) => PlaybookRun::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => ['open' => 'warning', 'done' => 'success'][$state] ?? 'gray'),
                TextColumn::make('title')->label('何の件か')->searchable(['title', 'ref'])->weight('bold')->wrap()
                    ->description(fn (PlaybookRun $r) => $r->playbook->title.'（第'.$r->version.'版）'),
                TextColumn::make('progress')->label('行')->state(fn (PlaybookRun $r) => $r->progressLabel()),
                TextColumn::make('by')->label('始めた')->toggleable(),
                TextColumn::make('updated_at')->label('最後の記録')->dateTime('m-d H:i')->sortable(),
            ])
            ->filters([
                Filter::make('open')->label('まだ残っているものだけ')->query(fn (Builder $query) => $query->where('status', 'open')),
                SelectFilter::make('playbook_id')->label('手順書')->options(fn () => Playbook::orderBy('title')->pluck('title', 'id')->all()),
            ])
            ->defaultSort('updated_at', 'desc')
            ->recordActions([ViewAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRuns::route('/'),
            'view' => Pages\ViewRun::route('/{record}'),
        ];
    }
}

<?php

namespace App\Filament\Resources\Playbooks;

use App\Filament\Resources\Playbooks\RelationManagers\VersionsRelationManager;
use App\Models\Playbook;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

/** 手順書（2026-12-11）。直すと版が1つ上がり、理由と全文が残る */
class PlaybookResource extends Resource
{
    protected static ?string $model = Playbook::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?string $modelLabel = '手順書';

    protected static ?string $pluralModelLabel = '手順書';

    protected static ?string $navigationLabel = '手順書';

    protected static ?int $navigationSort = 10;

    protected static ?string $slug = 'playbooks';

    protected static ?string $recordTitleAttribute = 'title';

    public static function canDelete($record): bool { return false; }   // 消さずに「使わない」にする

    /** フォームの「1行に1つ」の欄 ←→ 配列 */
    public static function lines(?string $s): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\r?\n/', (string) $s)), 'strlen'));
    }

    /** 画面の入力（match_when などの欄）を snapshot の形にする */
    public static function toData(array $d): array
    {
        $match = [];
        foreach (array_keys(Playbook::MATCH_KEYS) as $k) { $match[$k] = self::lines($d['match_'.$k] ?? ''); }
        return ['id' => $d['slug'] ?? '', 'title' => $d['title'] ?? '', 'category' => $d['category'] ?? '', 'note' => $d['note'] ?? '',
            'match' => $match, 'steps' => array_values((array) ($d['steps'] ?? [])), 'stops' => self::lines($d['stops_text'] ?? '')];
    }

    /** レコード → 画面の入力 */
    public static function toForm(Playbook $p): array
    {
        $s = $p->snapshot();
        $f = ['slug' => $s['id'], 'title' => $s['title'], 'category' => $s['category'], 'note' => $s['note'], 'active' => $p->active,
            'steps' => $s['steps'], 'stops_text' => implode("\n", $s['stops'])];
        foreach ($s['match'] as $k => $v) { $f['match_'.$k] = implode("\n", $v); }
        return $f;
    }

    public static function form(Schema $schema): Schema
    {
        $match = [];
        foreach (Playbook::MATCH_KEYS as $k => $label) {
            $match[] = Textarea::make('match_'.$k)->label($label)->rows(3)->helperText('1行に1つ');
        }
        return $schema->components([
            Section::make('手順書')->columns(3)->schema([
                TextInput::make('title')->label('題名')->required()->columnSpan(2)->placeholder('PV（紹介動画）を作る'),
                TextInput::make('slug')->label('記号（英小文字・数字・ハイフン）')->required()->regex('/^[a-z0-9][a-z0-9-]{1,63}$/')->placeholder('pv-make')
                    ->helperText('AI はこの記号で手順書を呼ぶ'),
                TextInput::make('category')->label('区分')->placeholder('動画・公開・メール など'),
                Toggle::make('active')->label('使う')->default(true)->inline(false)->helperText('外すと AI の一覧に出なくなる（記録は残る）'),
                Textarea::make('note')->label('前置き')->rows(2)->columnSpanFull(),
            ]),
            Section::make('当たる場面')->columns(2)->schema($match),
            Section::make('やること（上から順に）')->schema([
                Repeater::make('steps')->label('やること')->hiddenLabel()->columns(6)->reorderable()->addActionLabel('行を足す')->minItems(1)->schema([
                    Textarea::make('do')->label('やること')->required()->rows(2)->columnSpan(3),
                    Textarea::make('check')->label('確かめること（何を見れば済みと言えるか）')->rows(2)->columnSpan(3),
                    TextInput::make('when')->label('当たるとき（空なら毎回）')->columnSpan(4),
                    Toggle::make('stop')->label('★ 止まって人の確認を待つ')->inline(false)->columnSpan(2),
                ]),
            ]),
            Section::make('止まるところ')->schema([
                Textarea::make('stops_text')->label('この場面では止まって人に聞く（1行に1つ）')->rows(3),
            ]),
            Section::make('直した理由')->schema([
                TextInput::make('reason')->label('理由（版の記録に残る）')->required()->placeholder('H3 で新しく作るのは1本だけ、に直した'),
            ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(4)->components([
            TextEntry::make('slug')->label('記号')->copyable(),
            TextEntry::make('version')->label('版')->formatStateUsing(fn ($state) => '第'.$state.'版'),
            TextEntry::make('category')->label('区分'),
            TextEntry::make('active')->label('使う')->formatStateUsing(fn ($state) => $state ? '使う' : '使わない')->badge()->color(fn ($state) => $state ? 'success' : 'gray'),
            TextEntry::make('text')->label('全文（AI が読むのと同じ）')->columnSpanFull()
                ->state(fn (Playbook $r) => new HtmlString('<pre style="white-space:pre-wrap;font-family:inherit;font-size:13.5px;line-height:1.75;margin:0">'.e(Playbook::render($r->snapshot(), $r->version)).'</pre>')),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('category')->label('区分')->badge()->sortable(),
                TextColumn::make('title')->label('題名')->searchable(['title', 'slug'])->weight('bold')->wrap()
                    ->description(fn (Playbook $r) => $r->slug),
                TextColumn::make('steps')->label('行')->state(fn (Playbook $r) => count($r->steps ?? [])),
                TextColumn::make('version')->label('版')->formatStateUsing(fn ($state) => '第'.$state.'版'),
                TextColumn::make('runs_count')->label('記録')->counts('runs'),
                IconColumn::make('active')->label('使う')->boolean(),
                TextColumn::make('updated_at')->label('最後に直した')->dateTime('Y-m-d H:i')->sortable()
                    ->description(fn (Playbook $r) => $r->updated_by),
            ])
            ->filters([SelectFilter::make('category')->label('区分')->options(fn () => Playbook::query()->distinct()->pluck('category', 'category')->all())])
            ->defaultSort('category')
            ->recordActions([ViewAction::make(), EditAction::make()->label('直す')]);
    }

    public static function getRelations(): array
    {
        return [VersionsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPlaybooks::route('/'),
            'create' => Pages\CreatePlaybook::route('/create'),
            'view' => Pages\ViewPlaybook::route('/{record}'),
            'edit' => Pages\EditPlaybook::route('/{record}/edit'),
        ];
    }
}

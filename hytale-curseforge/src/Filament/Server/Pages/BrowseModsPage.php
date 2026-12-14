<?php

namespace Jensz12\HytaleCurseForge\Filament\Server\Pages;

use App\Traits\Filament\BlockAccessInConflict;
use Exception;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Number;
use Jensz12\HytaleCurseForge\Services\CurseForgeService;
use Jensz12\HytaleCurseForge\Filament\Server\Concerns\InteractsWithMods;

class BrowseModsPage extends Page implements HasTable
{
    use BlockAccessInConflict;
    use InteractsWithMods;
    use InteractsWithTable;

    protected static string|\BackedEnum|null $navigationIcon = 'tabler-packages';

    protected static ?string $slug = 'hytale-mods';

    protected static ?int $navigationSort = 30;

    public static function canAccess(): bool
    {
        return parent::canAccess() && static::canAccessMods();
    }

    public static function getNavigationLabel(): string
    {
        return trans('hytale-curseforge::strings.navigation.browse');
    }

    public function getTitle(): string
    {
        return trans('hytale-curseforge::strings.titles.browse');
    }

    /**
     * @throws Exception
     */
    public function table(Table $table): Table
    {
        return $table
            ->records(function (?string $search, int $page, int $recordsPerPage, ?array $filters) {
                $category = $filters['category']['value'] ?? null;

                $response = $this->curseForge()->searchMods(
                    $page,
                    $recordsPerPage,
                    $search,
                    $filters['sort']['value'] ?? null,
                    $category ? (int) $category : null,
                );

                return new LengthAwarePaginator(collect($response['data'])->keyBy('mod_id')->all(), $response['total'], $recordsPerPage, $page);
            })
            ->searchable()
            ->searchPlaceholder(trans('hytale-curseforge::strings.page.search'))
            ->paginated([12, 24, 48])
            ->defaultPaginationPageOption(24)
            ->contentGrid(['md' => 2, 'xl' => 3])
            ->columns([
                Split::make([
                    ImageColumn::make('logo')
                        ->imageSize(64)
                        ->grow(false),
                    Stack::make([
                        TextColumn::make('name')
                            ->weight(FontWeight::Bold)
                            ->description(fn (array $record) => trans('hytale-curseforge::strings.page.by_author', ['author' => $record['author']])),
                        TextColumn::make('summary')
                            ->color('gray')
                            ->limit(110)
                            ->wrap(),
                        Split::make([
                            TextColumn::make('downloads')
                                ->icon('tabler-download')
                                ->formatStateUsing(fn ($state) => Number::abbreviate((int) $state, maxPrecision: 1))
                                ->color('gray')
                                ->grow(false),
                            TextColumn::make('date_modified')
                                ->icon('tabler-calendar')
                                ->formatStateUsing(fn ($state) => $this->formatDate($state))
                                ->color('gray')
                                ->grow(false),
                            TextColumn::make('status')
                                ->state(function (array $record) {
                                    $installed = $this->getInstalledMod((int) $record['mod_id']);

                                    if (!$installed) {
                                        return null;
                                    }

                                    return $installed['update_available']
                                        ? trans('hytale-curseforge::strings.page.update_available')
                                        : trans('hytale-curseforge::strings.actions.installed');
                                })
                                ->badge()
                                ->color(fn ($state) => $state === trans('hytale-curseforge::strings.actions.installed') ? 'success' : 'warning')
                                ->grow(false),
                        ]),
                    ])->space(2),
                ]),
            ])
            ->filters([
                SelectFilter::make('sort')
                    ->label(trans('hytale-curseforge::strings.page.sort'))
                    ->placeholder(trans('hytale-curseforge::strings.sort.relevance'))
                    ->options(collect(array_keys(CurseForgeService::SORTS))
                        ->mapWithKeys(fn ($sort) => [$sort => trans("hytale-curseforge::strings.sort.$sort")])
                        ->all()),
                SelectFilter::make('category')
                    ->label(trans('hytale-curseforge::strings.table.categories'))
                    ->options(fn () => $this->curseForge()->getCategories())
                    ->searchable(),
            ], FiltersLayout::AboveContent)
            ->deferFilters(false)
            ->filtersFormColumns(2)
            ->recordUrl(null)
            ->recordActions([
                $this->makeDetailsAction(fn (array $record) => $record),
                Action::make('install')
                    ->label(trans('hytale-curseforge::strings.actions.install'))
                    ->icon('tabler-download')
                    ->color('success')
                    ->button()
                    ->size('sm')
                    ->visible(fn (array $record) => $record['allow_distribution'] && !$this->getInstalledMod((int) $record['mod_id']))
                    ->action(fn (array $record) => $this->installModFile($record)),
                Action::make('update')
                    ->label(trans('hytale-curseforge::strings.actions.update'))
                    ->icon('tabler-refresh')
                    ->color('warning')
                    ->button()
                    ->size('sm')
                    ->visible(fn (array $record) => $record['allow_distribution'] && ($this->getInstalledMod((int) $record['mod_id'])['update_available'] ?? false))
                    ->action(fn (array $record) => $this->installModFile($record)),
                Action::make('manual_download')
                    ->label(trans('hytale-curseforge::strings.actions.manual_download'))
                    ->icon('tabler-external-link')
                    ->color('gray')
                    ->button()
                    ->size('sm')
                    ->tooltip(trans('hytale-curseforge::strings.page.distribution_disabled_hint'))
                    ->visible(fn (array $record) => !$record['allow_distribution'] && !$this->getInstalledMod((int) $record['mod_id']))
                    ->url(fn (array $record) => $record['url'], true),
            ])
            ->emptyStateHeading(trans('hytale-curseforge::strings.page.no_results'))
            ->emptyStateIcon('tabler-packages');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('installed')
                ->label(trans('hytale-curseforge::strings.navigation.installed'))
                ->icon('tabler-checklist')
                ->color('gray')
                ->url(fn () => InstalledModsPage::getUrl()),
        ];
    }

    public function content(Schema $schema): Schema
    {
        if (!$this->curseForge()->isConfigured()) {
            return $schema->components([
                Section::make(trans('hytale-curseforge::strings.page.not_configured'))
                    ->description(trans('hytale-curseforge::strings.page.not_configured_body'))
                    ->icon('tabler-key')
                    ->iconColor('warning'),
            ]);
        }

        return $schema->components([
            EmbeddedTable::make(),
        ]);
    }
}

<?php

namespace Jensz12\HytaleCurseForge\Filament\Server\Pages;

use App\Enums\SubuserPermission;
use App\Filament\Server\Resources\Files\Pages\ListFiles;
use App\Traits\Filament\BlockAccessInConflict;
use Exception;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Number;
use Jensz12\HytaleCurseForge\Filament\Server\Concerns\InteractsWithMods;

class InstalledModsPage extends Page implements HasTable
{
    use BlockAccessInConflict;
    use InteractsWithMods;
    use InteractsWithTable;

    protected static string|\BackedEnum|null $navigationIcon = 'tabler-checklist';

    protected static ?string $slug = 'hytale-mods/installed';

    protected static ?int $navigationSort = 31;

    public static function canAccess(): bool
    {
        return parent::canAccess() && static::canAccessMods();
    }

    public static function getNavigationLabel(): string
    {
        return trans('hytale-curseforge::strings.navigation.installed');
    }

    public function getTitle(): string
    {
        return trans('hytale-curseforge::strings.titles.installed');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function getUpdatableMods(): array
    {
        return array_values(array_filter(
            $this->getInstalledMods(),
            fn (array $installed) => $installed['update_available'] && $installed['allow_distribution'] && $installed['mod'],
        ));
    }

    /**
     * @throws Exception
     */
    public function table(Table $table): Table
    {
        return $table
            ->records(function (?string $search, int $page, int $recordsPerPage, ?array $filters) {
                $mods = collect($this->getInstalledMods());

                if ($search) {
                    $needle = strtolower($search);
                    $mods = $mods->filter(fn (array $mod) => str_contains(strtolower($mod['name']), $needle) || str_contains(strtolower($mod['filename']), $needle));
                }

                $mods = match ($filters['status']['value'] ?? null) {
                    'updates' => $mods->where('update_available', true),
                    'up_to_date' => $mods->where('identified', true)->where('update_available', false),
                    'unknown' => $mods->where('identified', false),
                    default => $mods,
                };

                return new LengthAwarePaginator(
                    $mods->forPage($page, $recordsPerPage)->keyBy('key')->all(),
                    $mods->count(),
                    $recordsPerPage,
                    $page,
                );
            })
            ->searchable()
            ->paginated([25, 50, 100])
            ->columns([
                ImageColumn::make('logo')
                    ->label('')
                    ->imageSize(40)
                    ->defaultImageUrl(null),
                TextColumn::make('name')
                    ->label(trans('hytale-curseforge::strings.table.name'))
                    ->weight(FontWeight::Bold)
                    ->description(fn (array $record) => $record['filename']),
                TextColumn::make('installed_version')
                    ->label(trans('hytale-curseforge::strings.table.version'))
                    ->placeholder(trans('hytale-curseforge::strings.page.not_on_curseforge'))
                    ->badge()
                    ->color('gray'),
                TextColumn::make('latest_version')
                    ->label(trans('hytale-curseforge::strings.table.latest_version'))
                    ->state(fn (array $record) => $record['update_available'] ? ($record['latest_file']['displayName'] ?? null) : null)
                    ->placeholder(fn (array $record) => $record['identified'] ? trans('hytale-curseforge::strings.page.up_to_date') : '')
                    ->badge()
                    ->color('warning'),
                TextColumn::make('size')
                    ->label(trans('hytale-curseforge::strings.table.size'))
                    ->formatStateUsing(fn ($state) => Number::fileSize((int) $state, 1))
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(trans('hytale-curseforge::strings.page.status'))
                    ->options([
                        'updates' => trans('hytale-curseforge::strings.page.update_available'),
                        'up_to_date' => trans('hytale-curseforge::strings.page.up_to_date'),
                        'unknown' => trans('hytale-curseforge::strings.page.not_on_curseforge'),
                    ]),
            ])
            ->deferFilters(false)
            ->recordUrl(null)
            ->recordActions([
                $this->makeDetailsAction(fn (array $record) => $record['mod']),
                Action::make('update')
                    ->iconButton()
                    ->icon('tabler-refresh')
                    ->color('warning')
                    ->tooltip(trans('hytale-curseforge::strings.actions.update'))
                    ->visible(fn (array $record) => $record['update_available'] && $record['allow_distribution'])
                    ->requiresConfirmation()
                    ->modalHeading(trans('hytale-curseforge::strings.modals.update_heading'))
                    ->modalDescription(fn (array $record) => trans('hytale-curseforge::strings.modals.update_description', [
                        'name' => $record['name'],
                        'old_version' => $record['installed_version'],
                        'new_version' => $record['latest_file']['displayName'] ?? '',
                    ]))
                    ->action(fn (array $record) => $this->installModFile($record['mod'], $record['latest_file'])),
                Action::make('manual_update')
                    ->iconButton()
                    ->icon('tabler-external-link')
                    ->color('warning')
                    ->tooltip(trans('hytale-curseforge::strings.page.distribution_disabled_hint'))
                    ->visible(fn (array $record) => $record['update_available'] && !$record['allow_distribution'] && $record['url'])
                    ->url(fn (array $record) => $record['url'], true),
                Action::make('delete')
                    ->iconButton()
                    ->icon('tabler-trash')
                    ->color('danger')
                    ->tooltip(trans('hytale-curseforge::strings.actions.uninstall'))
                    ->authorize(fn () => user()?->can(SubuserPermission::FileDelete, $this->getServer()))
                    ->requiresConfirmation()
                    ->modalHeading(trans('hytale-curseforge::strings.modals.uninstall_heading'))
                    ->modalDescription(fn (array $record) => trans('hytale-curseforge::strings.modals.uninstall_description', ['name' => $record['name'], 'file' => $record['filename']]))
                    ->action(function (array $record) {
                        try {
                            $this->modFolder()->delete($this->getServer(), $record['filename']);

                            Notification::make()
                                ->title(trans('hytale-curseforge::strings.notifications.uninstall_success'))
                                ->body(trans('hytale-curseforge::strings.notifications.uninstall_success_body', ['name' => $record['name']]))
                                ->success()
                                ->send();
                        } catch (Exception $exception) {
                            report($exception);

                            Notification::make()
                                ->title(trans('hytale-curseforge::strings.notifications.uninstall_failed'))
                                ->body(trans('hytale-curseforge::strings.notifications.uninstall_failed_body'))
                                ->danger()
                                ->send();
                        }

                        $this->forgetInstalledMods();
                    }),
            ])
            ->emptyStateHeading(trans('hytale-curseforge::strings.page.none_installed'))
            ->emptyStateIcon('tabler-packages');
    }

    protected function getHeaderActions(): array
    {
        $folder = null;

        try {
            $folder = $this->modFolder()->getModsFolder();
        } catch (Exception) {
        }

        return array_filter([
            Action::make('update_all')
                ->label(fn () => trans('hytale-curseforge::strings.actions.update_all', ['count' => count($this->getUpdatableMods())]))
                ->icon('tabler-refresh')
                ->color('warning')
                ->visible(fn () => count($this->getUpdatableMods()) > 0)
                ->requiresConfirmation()
                ->modalHeading(trans('hytale-curseforge::strings.modals.update_all_heading'))
                ->modalDescription(fn () => implode(', ', array_column($this->getUpdatableMods(), 'name')))
                ->action(function () {
                    foreach ($this->getUpdatableMods() as $installed) {
                        $this->installModFile($installed['mod'], $installed['latest_file']);
                        // re-read the folder so the next update sees the current files
                        $this->installedMods = null;
                    }
                }),
            Action::make('browse')
                ->label(trans('hytale-curseforge::strings.navigation.browse'))
                ->icon('tabler-packages')
                ->color('gray')
                ->url(fn () => BrowseModsPage::getUrl()),
            $folder ? Action::make('open_folder')
                ->tooltip(trans('hytale-curseforge::strings.page.open_folder', ['folder' => $folder]))
                ->icon('tabler-folder-open')
                ->iconButton()
                ->color('gray')
                ->url(fn () => ListFiles::getUrl(['path' => $folder]), true) : null,
        ]);
    }

    public function content(Schema $schema): Schema
    {
        $components = [];

        if (!$this->curseForge()->isConfigured()) {
            $components[] = Section::make(trans('hytale-curseforge::strings.page.not_configured'))
                ->description(trans('hytale-curseforge::strings.page.not_configured_body'))
                ->icon('tabler-key')
                ->iconColor('warning');
        }

        $components[] = EmbeddedTable::make();

        return $schema->components($components);
    }
}

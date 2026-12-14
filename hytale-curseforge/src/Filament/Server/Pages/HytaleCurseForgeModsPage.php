<?php

namespace Jensz12\HytaleCurseForge\Filament\Server\Pages;

use App\Enums\SubuserPermission;
use App\Filament\Server\Resources\Files\Pages\ListFiles;
use App\Models\Server;
use App\Traits\Filament\BlockAccessInConflict;
use Exception;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Resources\Concerns\HasTabs;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Jensz12\HytaleCurseForge\Facades\HytaleCurseForge;
use Jensz12\HytaleCurseForge\Services\HytaleCurseForgeService;

/**
 * @phpstan-import-type InstalledMod from HytaleCurseForgeService
 */
class HytaleCurseForgeModsPage extends Page implements HasTable
{
    use BlockAccessInConflict;
    use HasTabs;
    use InteractsWithTable;

    protected const PAGE_SIZE = 20;

    /** @var array<int, InstalledMod>|null */
    protected ?array $installedModsMetadata = null;

    /** @var array<int, array<int, array<string, mixed>>> files by mod id */
    protected array $filesCache = [];

    protected static string|\BackedEnum|null $navigationIcon = 'tabler-packages';

    protected static ?string $slug = 'curseforge';

    protected static ?int $navigationSort = 30;

    public static function canAccess(): bool
    {
        /** @var Server|null $server */
        $server = Filament::getTenant();

        return parent::canAccess()
            && $server
            && HytaleCurseForge::isHytaleServer($server)
            && user()?->can(SubuserPermission::FileCreate, $server);
    }

    public static function getNavigationLabel(): string
    {
        return trans('hytale-curseforge::strings.navigation');
    }

    public static function getModelLabel(): string
    {
        return static::getNavigationLabel();
    }

    public static function getPluralModelLabel(): string
    {
        return static::getNavigationLabel();
    }

    public function getTitle(): string
    {
        return trans('hytale-curseforge::strings.title');
    }

    public function mount(): void
    {
        $this->loadDefaultActiveTab();
    }

    /** @return array<string, Tab> */
    public function getTabs(): array
    {
        return [
            'all' => Tab::make(trans('hytale-curseforge::strings.page.view_all')),
            'installed' => Tab::make(trans('hytale-curseforge::strings.page.view_installed')),
        ];
    }

    protected function getServer(): Server
    {
        /** @var Server $server */
        $server = Filament::getTenant();

        return $server;
    }

    /** @return array<int, InstalledMod> */
    protected function getInstalledModsMetadata(): array
    {
        return $this->installedModsMetadata ??= HytaleCurseForge::getInstalledModsMetadata($this->getServer());
    }

    /** @return InstalledMod|null */
    protected function getInstalledMod(int $modId): ?array
    {
        foreach ($this->getInstalledModsMetadata() as $mod) {
            if ($mod['mod_id'] === $modId) {
                return $mod;
            }
        }

        return null;
    }

    /** @return array<int, array<string, mixed>> */
    protected function getFiles(int $modId): array
    {
        return $this->filesCache[$modId] ??= HytaleCurseForge::getModFiles($modId);
    }

    /** @return array<string, mixed>|null */
    protected function getLatestFile(int $modId): ?array
    {
        return $this->getFiles($modId)[0] ?? null;
    }

    /**
     * Load the files of every installed mod on the page in one go, since each row needs them to choose its actions.
     *
     * @param  array<int, int>  $modIds
     */
    protected function primeFilesCache(array $modIds): void
    {
        $modIds = array_values(array_diff(array_unique($modIds), array_keys($this->filesCache)));

        if (count($modIds) < 2) {
            return;
        }

        $this->filesCache += HytaleCurseForge::getModFilesBulk($modIds);
    }

    protected function forgetInstalledState(): void
    {
        $this->installedModsMetadata = null;
        $this->filesCache = [];

        $this->js('$wire.$refresh()');
    }

    /** @param  array<string, mixed>  $record */
    protected function isUpdateAvailable(array $record): bool
    {
        $installed = $this->getInstalledMod((int) $record['mod_id']);
        $latest = $this->getLatestFile((int) $record['mod_id']);

        return $installed && $latest && (int) $latest['id'] !== $installed['file_id'];
    }

    /**
     * @param  array<string, mixed>  $mod
     * @param  array<string, mixed>  $file
     *
     * @throws Exception
     */
    protected function installFile(array $mod, array $file): void
    {
        $server = $this->getServer();
        $folder = HytaleCurseForge::getModsFolder();
        $installed = $this->getInstalledMod((int) $mod['mod_id']);

        $url = HytaleCurseForge::getDownloadUrl($file);
        if (!$url) {
            throw new Exception('This file has no download url');
        }

        $newFilename = HytaleCurseForge::validateFilename((string) ($file['fileName'] ?? ''));
        $oldFilename = $installed ? HytaleCurseForge::validateFilename($installed['filename']) : null;

        HytaleCurseForge::downloadFile($server, $url, $folder, $newFilename);

        if (!HytaleCurseForge::saveModMetadata($server, $mod, $file, $newFilename)) {
            if ($oldFilename !== $newFilename) {
                try {
                    HytaleCurseForge::deleteFile($server, $folder, $newFilename);
                } catch (Exception $exception) {
                    report($exception);
                }
            }

            throw new Exception('Failed to save mod metadata');
        }

        // Two versions of one mod in the folder would both be loaded.
        if ($oldFilename && $oldFilename !== $newFilename) {
            try {
                HytaleCurseForge::deleteFile($server, $folder, $oldFilename);
            } catch (Exception $exception) {
                report($exception);
            }
        }
    }

    /**
     * Tell the user about required mods that are not installed yet.
     *
     * @param  array<string, mixed>  $mod
     * @param  array<string, mixed>  $file
     */
    protected function warnAboutMissingDependencies(array $mod, array $file): void
    {
        $installedIds = array_column($this->getInstalledModsMetadata(), 'mod_id');
        $missing = array_values(array_diff(HytaleCurseForge::getRequiredDependencyIds($file), $installedIds));

        if (empty($missing)) {
            return;
        }

        $mods = HytaleCurseForge::getModsByIds($missing);
        $names = array_map(fn (int $id) => $mods[$id]['name'] ?? "#$id", $missing);

        Notification::make()
            ->title(trans('hytale-curseforge::strings.notifications.dependencies_missing'))
            ->body(trans('hytale-curseforge::strings.notifications.dependencies_missing_body', [
                'name' => $mod['name'],
                'dependencies' => implode(', ', $names),
            ]))
            ->warning()
            ->persistent()
            ->send();
    }

    /**
     * @param  array<string, mixed>  $record
     * @param  array<string, mixed>|null  $file  null = latest file
     */
    protected function runInstall(array $record, ?array $file, bool $isUpdate): void
    {
        $prefix = $isUpdate ? 'update' : 'install';

        try {
            $file ??= HytaleCurseForge::getModFiles((int) $record['mod_id'])[0] ?? null;

            if (!$file) {
                throw new Exception('No files found for this mod');
            }

            if (!HytaleCurseForge::getDownloadUrl($file)) {
                Notification::make()
                    ->title(trans('hytale-curseforge::strings.notifications.distribution_disabled'))
                    ->body(trans('hytale-curseforge::strings.notifications.distribution_disabled_body', ['name' => $record['name']]))
                    ->warning()
                    ->send();

                return;
            }

            $this->installFile($record, $file);

            $this->forgetInstalledState();

            Notification::make()
                ->title(trans("hytale-curseforge::strings.notifications.{$prefix}_success"))
                ->body(trans("hytale-curseforge::strings.notifications.{$prefix}_success_body", [
                    'name' => $record['name'],
                    'version' => $file['displayName'] ?? $file['fileName'] ?? '',
                ]).' '.trans('hytale-curseforge::strings.page.restart_hint'))
                ->success()
                ->send();

            $this->warnAboutMissingDependencies($record, $file);
        } catch (Exception $exception) {
            report($exception);

            $this->forgetInstalledState();

            Notification::make()
                ->title(trans("hytale-curseforge::strings.notifications.{$prefix}_failed"))
                ->body(trans("hytale-curseforge::strings.notifications.{$prefix}_failed_body"))
                ->danger()
                ->send();
        }
    }

    protected function releaseTypeLabel(int $type): string
    {
        return match ($type) {
            1 => trans('hytale-curseforge::strings.version.release'),
            2 => trans('hytale-curseforge::strings.version.beta'),
            3 => trans('hytale-curseforge::strings.version.alpha'),
            default => trans('hytale-curseforge::strings.page.unknown'),
        };
    }

    /**
     * @throws Exception
     */
    public function table(Table $table): Table
    {
        return $table
            ->records(function (?string $search, int $page) {
                if (!HytaleCurseForge::isConfigured()) {
                    return new LengthAwarePaginator([], 0, self::PAGE_SIZE, $page);
                }

                if ($this->activeTab === 'installed') {
                    $installedMods = $this->getInstalledModsMetadata();

                    if ($search) {
                        $needle = strtolower($search);
                        $installedMods = array_values(array_filter($installedMods, fn (array $mod) => str_contains(strtolower($mod['mod_name']), $needle) || str_contains(strtolower($mod['mod_slug']), $needle)));
                    }

                    usort($installedMods, fn (array $a, array $b) => strcasecmp($a['mod_name'], $b['mod_name']));

                    $mods = HytaleCurseForge::getInstalledModsFromCurseForge($installedMods, $page);

                    $this->primeFilesCache(array_column($mods, 'mod_id'));

                    return new LengthAwarePaginator($mods, count($installedMods), self::PAGE_SIZE, $page);
                }

                $response = HytaleCurseForge::searchMods($page, $search);

                $installedIds = array_column($this->getInstalledModsMetadata(), 'mod_id');
                $this->primeFilesCache(array_values(array_intersect(array_column($response['data'], 'mod_id'), $installedIds)));

                return new LengthAwarePaginator($response['data'], $response['total'], self::PAGE_SIZE, $page);
            })
            ->paginated([self::PAGE_SIZE])
            ->columns([
                ImageColumn::make('logo')
                    ->label(''),
                TextColumn::make('name')
                    ->label(trans('hytale-curseforge::strings.table.name'))
                    ->searchable()
                    ->description(fn (array $record) => str($record['summary'] ?? '')->limit(120)->toString()),
                TextColumn::make('author')
                    ->label(trans('hytale-curseforge::strings.table.author'))
                    ->url(fn (array $record) => $record['author_url'] ?? null, true)
                    ->toggleable(),
                TextColumn::make('downloads')
                    ->label(trans('hytale-curseforge::strings.table.downloads'))
                    ->icon('tabler-download')
                    ->numeric()
                    ->toggleable(),
                TextColumn::make('date_modified')
                    ->label(trans('hytale-curseforge::strings.table.date_modified'))
                    ->icon('tabler-calendar')
                    ->formatStateUsing(fn ($state) => $state ? Carbon::parse($state, 'UTC')->diffForHumans() : '')
                    ->tooltip(fn ($state) => $state ? Carbon::parse($state, 'UTC')->timezone(user()->timezone ?? 'UTC')->format($table->getDefaultDateTimeDisplayFormat()) : '')
                    ->toggleable(),
            ])
            ->recordUrl(fn (array $record) => empty($record['unavailable']) ? ($record['url'] ?? null) : null, true)
            ->recordActions([
                Action::make('versions')
                    ->iconButton()
                    ->icon('tabler-list')
                    ->color('info')
                    ->tooltip(trans('hytale-curseforge::strings.actions.versions'))
                    ->visible(fn (array $record) => empty($record['unavailable']))
                    ->modalHeading(fn (array $record) => $record['name'])
                    ->modalSubmitAction(false)
                    ->schema(function (array $record) {
                        $installed = $this->getInstalledMod((int) $record['mod_id']);

                        $sections = [];

                        foreach ($this->getFiles((int) $record['mod_id']) as $index => $file) {
                            $isInstalled = $installed && $installed['file_id'] === (int) $file['id'];
                            $canDownload = HytaleCurseForge::getDownloadUrl($file) !== null;
                            $releaseType = (int) ($file['releaseType'] ?? 0);

                            $components = [
                                TextEntry::make("type_$index")
                                    ->label(trans('hytale-curseforge::strings.version.type'))
                                    ->state($this->releaseTypeLabel($releaseType))
                                    ->badge()
                                    ->color(match ($releaseType) {
                                        1 => 'success',
                                        2 => 'warning',
                                        3 => 'danger',
                                        default => 'gray',
                                    }),
                                TextEntry::make("released_$index")
                                    ->label(trans('hytale-curseforge::strings.version.released'))
                                    ->state(isset($file['fileDate']) ? Carbon::parse($file['fileDate'], 'UTC')->diffForHumans() : ''),
                                TextEntry::make("file_$index")
                                    ->label(trans('hytale-curseforge::strings.version.file'))
                                    ->state($file['fileName'] ?? ''),
                            ];

                            if (!empty($file['gameVersions'])) {
                                $components[] = TextEntry::make("game_versions_$index")
                                    ->label(trans('hytale-curseforge::strings.version.game_versions'))
                                    ->state(implode(', ', $file['gameVersions']));
                            }

                            if ($isInstalled) {
                                $headerAction = Action::make("installed_$index")
                                    ->label(trans('hytale-curseforge::strings.actions.installed'))
                                    ->icon('tabler-check')
                                    ->color('success')
                                    ->disabled();
                            } elseif (!$canDownload) {
                                $headerAction = Action::make("manual_$index")
                                    ->label(trans('hytale-curseforge::strings.actions.manual_download'))
                                    ->icon('tabler-external-link')
                                    ->color('gray')
                                    ->url($record['url'] ?? null, true);
                            } else {
                                $headerAction = Action::make("install_$index")
                                    ->label(trans('hytale-curseforge::strings.actions.install'))
                                    ->icon('tabler-download')
                                    ->action(fn () => $this->runInstall($record, $file, $installed !== null));
                            }

                            $section = Section::make($file['displayName'] ?? $file['fileName'] ?? '')
                                ->headerActions([$headerAction])
                                ->schema($components)
                                ->columns(2)
                                ->collapsible()
                                ->collapsed($index > 0 && !$isInstalled);

                            if ($isInstalled) {
                                $section->icon('tabler-check')->iconColor('success');
                            }

                            $sections[] = $section;
                        }

                        return $sections;
                    }),
                Action::make('install_latest')
                    ->iconButton()
                    ->icon('tabler-download')
                    ->color('success')
                    ->tooltip(trans('hytale-curseforge::strings.actions.install_latest'))
                    ->visible(fn (array $record) => empty($record['unavailable']) && ($record['allow_distribution'] ?? true) && !$this->getInstalledMod((int) $record['mod_id']))
                    ->action(fn (array $record) => $this->runInstall($record, null, false)),
                Action::make('manual_download')
                    ->iconButton()
                    ->icon('tabler-external-link')
                    ->color('gray')
                    ->tooltip(trans('hytale-curseforge::strings.actions.manual_download'))
                    ->visible(fn (array $record) => empty($record['unavailable']) && !($record['allow_distribution'] ?? true) && !$this->getInstalledMod((int) $record['mod_id']))
                    ->url(fn (array $record) => $record['url'] ?? null, true),
                Action::make('update')
                    ->iconButton()
                    ->icon('tabler-refresh')
                    ->color('warning')
                    ->tooltip(trans('hytale-curseforge::strings.actions.update'))
                    ->visible(fn (array $record) => $this->isUpdateAvailable($record))
                    ->requiresConfirmation()
                    ->modalHeading(trans('hytale-curseforge::strings.modals.update_heading'))
                    ->modalDescription(fn (array $record) => trans('hytale-curseforge::strings.modals.update_description', [
                        'old_version' => $this->getInstalledMod((int) $record['mod_id'])['file_name'] ?? trans('hytale-curseforge::strings.page.unknown'),
                        'new_version' => $this->getLatestFile((int) $record['mod_id'])['displayName'] ?? trans('hytale-curseforge::strings.page.unknown'),
                    ]))
                    ->action(fn (array $record) => $this->runInstall($record, null, true)),
                Action::make('installed')
                    ->iconButton()
                    ->icon('tabler-check')
                    ->color('success')
                    ->tooltip(trans('hytale-curseforge::strings.actions.installed'))
                    ->disabled()
                    ->visible(fn (array $record) => $this->getInstalledMod((int) $record['mod_id']) && !$this->isUpdateAvailable($record)),
                Action::make('uninstall')
                    ->iconButton()
                    ->icon('tabler-trash')
                    ->color('danger')
                    ->tooltip(trans('hytale-curseforge::strings.actions.uninstall'))
                    ->visible(fn (array $record) => $this->getInstalledMod((int) $record['mod_id']) !== null)
                    ->authorize(fn () => user()?->can(SubuserPermission::FileDelete, $this->getServer()))
                    ->requiresConfirmation()
                    ->modalHeading(trans('hytale-curseforge::strings.modals.uninstall_heading'))
                    ->modalDescription(fn (array $record) => trans('hytale-curseforge::strings.modals.uninstall_description', ['name' => $record['name']]))
                    ->action(function (array $record) {
                        $server = $this->getServer();

                        try {
                            $installed = $this->getInstalledMod((int) $record['mod_id']);

                            if (!$installed) {
                                throw new Exception('Mod not found in metadata');
                            }

                            $folder = HytaleCurseForge::getModsFolder();
                            $filename = HytaleCurseForge::validateFilename($installed['filename']);

                            // The file may already have been removed by hand.
                            if (HytaleCurseForge::fileExists($server, $folder, $filename)) {
                                HytaleCurseForge::deleteFile($server, $folder, $filename);
                            }

                            $removed = HytaleCurseForge::removeModMetadata($server, (int) $record['mod_id']);

                            $this->forgetInstalledState();

                            if (!$removed) {
                                Log::warning('Failed to remove CurseForge mod metadata after deleting its file', [
                                    'mod_id' => $record['mod_id'],
                                    'server_id' => $server->id,
                                ]);

                                Notification::make()
                                    ->title(trans('hytale-curseforge::strings.notifications.uninstall_partial'))
                                    ->body(trans('hytale-curseforge::strings.notifications.uninstall_partial_body', ['name' => $record['name']]))
                                    ->warning()
                                    ->send();

                                return;
                            }

                            Notification::make()
                                ->title(trans('hytale-curseforge::strings.notifications.uninstall_success'))
                                ->body(trans('hytale-curseforge::strings.notifications.uninstall_success_body', ['name' => $record['name']]))
                                ->success()
                                ->send();
                        } catch (Exception $exception) {
                            report($exception);

                            $this->forgetInstalledState();

                            Notification::make()
                                ->title(trans('hytale-curseforge::strings.notifications.uninstall_failed'))
                                ->body(trans('hytale-curseforge::strings.notifications.uninstall_failed_body'))
                                ->danger()
                                ->send();
                        }
                    }),
            ]);
    }

    protected function getHeaderActions(): array
    {
        try {
            $folder = HytaleCurseForge::getModsFolder();
        } catch (Exception) {
            return [];
        }

        return [
            Action::make('open_folder')
                ->tooltip(trans('hytale-curseforge::strings.page.open_folder', ['folder' => $folder]))
                ->icon('tabler-folder-open')
                ->url(fn () => ListFiles::getUrl(['path' => $folder]), true),
        ];
    }

    public function content(Schema $schema): Schema
    {
        $server = $this->getServer();

        if (!HytaleCurseForge::isConfigured()) {
            return $schema->components([
                Section::make(trans('hytale-curseforge::strings.page.not_configured'))
                    ->description(trans('hytale-curseforge::strings.page.not_configured_body'))
                    ->icon('tabler-key')
                    ->iconColor('warning'),
            ]);
        }

        $components = [];

        if (!HytaleCurseForge::getGameId() || !HytaleCurseForge::getModsClassId()) {
            $components[] = Section::make(trans('hytale-curseforge::strings.page.lookup_failed'))
                ->description(trans('hytale-curseforge::strings.page.lookup_failed_body'))
                ->icon('tabler-alert-triangle')
                ->iconColor('danger');
        }

        $components[] = Grid::make()
            ->schema([
                TextEntry::make('mods_folder')
                    ->label(trans('hytale-curseforge::strings.page.mods_folder'))
                    ->state(function () {
                        try {
                            return HytaleCurseForge::getModsFolder();
                        } catch (Exception) {
                            return trans('hytale-curseforge::strings.page.unknown');
                        }
                    })
                    ->badge(),
                TextEntry::make('installed')
                    ->label(trans('hytale-curseforge::strings.page.installed'))
                    ->state(function () use ($server) {
                        try {
                            return collect(HytaleCurseForge::listFolder($server, HytaleCurseForge::getModsFolder()))
                                ->filter(fn ($file) => is_array($file) && str($file['name'] ?? '')->lower()->endsWith(['.jar', '.zip']))
                                ->count();
                        } catch (Exception $exception) {
                            report($exception);

                            return trans('hytale-curseforge::strings.page.unknown');
                        }
                    })
                    ->badge(),
            ]);

        $components[] = $this->getTabsContentComponent();
        $components[] = EmbeddedTable::make();

        return $schema->components($components);
    }
}

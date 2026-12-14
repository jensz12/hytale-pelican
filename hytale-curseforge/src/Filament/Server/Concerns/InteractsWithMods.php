<?php

namespace Jensz12\HytaleCurseForge\Filament\Server\Concerns;

use App\Enums\SubuserPermission;
use App\Models\Server;
use Exception;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Flex;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Enums\Width;
use Illuminate\Support\Carbon;
use Jensz12\HytaleCurseForge\Services\CurseForgeService;
use Jensz12\HytaleCurseForge\Services\ModFolderService;

trait InteractsWithMods
{
    /** @var array<int, array<string, mixed>>|null */
    protected ?array $installedMods = null;

    public static function canAccessMods(): bool
    {
        /** @var Server|null $server */
        $server = Filament::getTenant();

        return $server
            && app(ModFolderService::class)->isHytaleServer($server)
            && (bool) user()?->can(SubuserPermission::FileCreate, $server);
    }

    protected function getServer(): Server
    {
        /** @var Server $server */
        $server = Filament::getTenant();

        return $server;
    }

    protected function curseForge(): CurseForgeService
    {
        return app(CurseForgeService::class);
    }

    protected function modFolder(): ModFolderService
    {
        return app(ModFolderService::class);
    }

    /**
     * Mod files on the server, matched to CurseForge. Read once per request.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function getInstalledMods(): array
    {
        if ($this->installedMods === null) {
            try {
                $this->installedMods = $this->modFolder()->getInstalledMods($this->getServer());
            } catch (Exception $exception) {
                report($exception);

                $this->installedMods = [];
            }
        }

        return $this->installedMods;
    }

    /** @return array<string, mixed>|null */
    protected function getInstalledMod(int $modId): ?array
    {
        foreach ($this->getInstalledMods() as $installed) {
            if ($installed['mod_id'] === $modId) {
                return $installed;
            }
        }

        return null;
    }

    protected function forgetInstalledMods(): void
    {
        $this->installedMods = null;

        $this->js('$wire.$refresh()');
    }

    protected function formatDate(?string $date): string
    {
        return $date ? Carbon::parse($date, 'UTC')->diffForHumans() : '';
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
     * Install a CurseForge file, replacing the installed version of the same mod.
     *
     * @param  array<string, mixed>  $mod  normalized mod
     * @param  array<string, mixed>|null  $file  null = latest file
     */
    protected function installModFile(array $mod, ?array $file = null): void
    {
        $installed = $this->getInstalledMod((int) $mod['mod_id']);
        $isUpdate = $installed !== null;
        $prefix = $isUpdate ? 'update' : 'install';

        try {
            $file ??= $this->curseForge()->getFiles((int) $mod['mod_id'])[0] ?? null;

            if (!$file) {
                throw new Exception('No files found for this mod');
            }

            if (!$this->curseForge()->getDownloadUrl($file)) {
                Notification::make()
                    ->title(trans('hytale-curseforge::strings.notifications.distribution_disabled'))
                    ->body(trans('hytale-curseforge::strings.notifications.distribution_disabled_body', ['name' => $mod['name']]))
                    ->warning()
                    ->send();

                return;
            }

            $this->modFolder()->install($this->getServer(), $file, $installed['filename'] ?? null);

            Notification::make()
                ->title(trans("hytale-curseforge::strings.notifications.{$prefix}_success"))
                ->body(trans("hytale-curseforge::strings.notifications.{$prefix}_success_body", [
                    'name' => $mod['name'],
                    'version' => $file['displayName'] ?? $file['fileName'] ?? '',
                ]).' '.trans('hytale-curseforge::strings.page.restart_hint'))
                ->success()
                ->send();

            $this->warnAboutMissingDependencies($mod, $file);
        } catch (Exception $exception) {
            report($exception);

            Notification::make()
                ->title(trans("hytale-curseforge::strings.notifications.{$prefix}_failed"))
                ->body(trans("hytale-curseforge::strings.notifications.{$prefix}_failed_body"))
                ->danger()
                ->send();
        }

        $this->forgetInstalledMods();
    }

    /**
     * @param  array<string, mixed>  $mod
     * @param  array<string, mixed>  $file
     */
    protected function warnAboutMissingDependencies(array $mod, array $file): void
    {
        $installedIds = array_filter(array_column($this->getInstalledMods(), 'mod_id'));
        $missing = array_values(array_diff($this->curseForge()->getRequiredDependencyIds($file), $installedIds));

        if (empty($missing)) {
            return;
        }

        $mods = $this->curseForge()->getMods($missing);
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
     * The mod details slide-over: description, screenshots and every version with its own install button.
     *
     * @param  callable(array<string, mixed>): ?array<string, mixed>  $getMod  gets the normalized mod from a table record
     */
    protected function makeDetailsAction(callable $getMod): Action
    {
        return Action::make('details')
            ->iconButton()
            ->icon('tabler-info-circle')
            ->color('gray')
            ->tooltip(trans('hytale-curseforge::strings.actions.details'))
            ->visible(fn (array $record) => $getMod($record) !== null)
            ->slideOver()
            ->modalWidth(Width::FourExtraLarge)
            ->modalHeading(fn (array $record) => $getMod($record)['name'] ?? '')
            ->modalDescription(fn (array $record) => $getMod($record)['summary'] ?? '')
            ->modalIcon(null)
            ->modalSubmitAction(false)
            ->modalCancelActionLabel(trans('hytale-curseforge::strings.actions.close'))
            ->schema(function (array $record) use ($getMod) {
                /** @var array<string, mixed> $mod */
                $mod = $getMod($record);

                return [
                    Flex::make([
                        ImageEntry::make('logo')
                            ->hiddenLabel()
                            ->state($mod['logo'])
                            ->imageSize(96)
                            ->grow(false)
                            ->visible(filled($mod['logo'])),
                        Grid::make(['default' => 2, 'md' => 4])
                            ->schema([
                                TextEntry::make('author')
                                    ->label(trans('hytale-curseforge::strings.table.author'))
                                    ->state($mod['author'])
                                    ->url($mod['author_url'], true),
                                TextEntry::make('downloads')
                                    ->label(trans('hytale-curseforge::strings.table.downloads'))
                                    ->state($mod['downloads'])
                                    ->numeric(),
                                TextEntry::make('created')
                                    ->label(trans('hytale-curseforge::strings.table.date_created'))
                                    ->state($this->formatDate($mod['date_created'])),
                                TextEntry::make('updated')
                                    ->label(trans('hytale-curseforge::strings.table.date_modified'))
                                    ->state($this->formatDate($mod['date_modified'])),
                                TextEntry::make('categories')
                                    ->label(trans('hytale-curseforge::strings.table.categories'))
                                    ->state($mod['categories'])
                                    ->badge()
                                    ->columnSpanFull()
                                    ->visible(!empty($mod['categories'])),
                            ]),
                    ])->from('md'),
                    Tabs::make()
                        ->tabs([
                            Tab::make(trans('hytale-curseforge::strings.details.description'))
                                ->schema([
                                    // html() sanitizes the description before it is shown
                                    TextEntry::make('description')
                                        ->hiddenLabel()
                                        ->state(fn () => $this->curseForge()->getDescription((int) $mod['mod_id']))
                                        ->html()
                                        ->prose(),
                                ]),
                            Tab::make(trans('hytale-curseforge::strings.details.gallery'))
                                ->visible(!empty($mod['screenshots']))
                                ->schema([
                                    ImageEntry::make('screenshots')
                                        ->hiddenLabel()
                                        ->state($mod['screenshots'])
                                        ->imageHeight(180)
                                        ->url(fn ($state) => is_string($state) ? $state : null, true),
                                ]),
                            Tab::make(trans('hytale-curseforge::strings.details.versions'))
                                ->schema(fn () => $this->makeVersionSections($mod)),
                        ]),
                ];
            })
            ->extraModalFooterActions(fn (array $record) => array_filter([
                filled($getMod($record)['url'] ?? null)
                    ? Action::make('open_curseforge')
                        ->label(trans('hytale-curseforge::strings.actions.open_curseforge'))
                        ->icon('tabler-external-link')
                        ->color('gray')
                        ->url($getMod($record)['url'], true)
                    : null,
            ]));
    }

    /**
     * @param  array<string, mixed>  $mod
     * @return array<int, Section>
     */
    protected function makeVersionSections(array $mod): array
    {
        $installed = $this->getInstalledMod((int) $mod['mod_id']);

        $sections = [];

        foreach ($this->curseForge()->getFiles((int) $mod['mod_id']) as $index => $file) {
            $isInstalled = $installed && $installed['installed_file_id'] === (int) $file['id'];
            $releaseType = (int) ($file['releaseType'] ?? 0);

            if ($isInstalled) {
                $action = Action::make("installed_$index")
                    ->label(trans('hytale-curseforge::strings.actions.installed'))
                    ->icon('tabler-check')
                    ->color('success')
                    ->disabled();
            } elseif (!$this->curseForge()->getDownloadUrl($file)) {
                $action = Action::make("manual_$index")
                    ->label(trans('hytale-curseforge::strings.actions.manual_download'))
                    ->icon('tabler-external-link')
                    ->color('gray')
                    ->url($mod['url'], true);
            } else {
                $action = Action::make("install_$index")
                    ->label(trans('hytale-curseforge::strings.actions.install'))
                    ->icon('tabler-download')
                    ->action(fn () => $this->installModFile($mod, $file));
            }

            $section = Section::make($file['displayName'] ?? $file['fileName'] ?? '')
                ->description(trans('hytale-curseforge::strings.version.summary', [
                    'type' => $this->releaseTypeLabel($releaseType),
                    'date' => $this->formatDate($file['fileDate'] ?? null),
                ]))
                ->headerActions([$action])
                ->schema(array_filter([
                    TextEntry::make("file_$index")
                        ->label(trans('hytale-curseforge::strings.version.file'))
                        ->state($file['fileName'] ?? ''),
                    TextEntry::make("downloads_$index")
                        ->label(trans('hytale-curseforge::strings.table.downloads'))
                        ->state($file['downloadCount'] ?? 0)
                        ->numeric(),
                    !empty($file['gameVersions'])
                        ? TextEntry::make("game_versions_$index")
                            ->label(trans('hytale-curseforge::strings.version.game_versions'))
                            ->state($file['gameVersions'])
                            ->badge()
                        : null,
                ]))
                ->columns(3)
                ->compact()
                ->collapsible()
                ->collapsed();

            if ($isInstalled) {
                $section->icon('tabler-check')->iconColor('success');
            }

            $sections[] = $section;
        }

        if (empty($sections)) {
            return [
                Section::make(trans('hytale-curseforge::strings.version.none')),
            ];
        }

        return $sections;
    }
}

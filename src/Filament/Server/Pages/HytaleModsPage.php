<?php

namespace Jensz12\HytaleCurseForge\Filament\Server\Pages;

use App\Enums\SubuserPermission;
use App\Filament\Server\Resources\Files\Pages\ListFiles;
use App\Models\Server;
use App\Traits\Filament\BlockAccessInConflict;
use Exception;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Carbon;
use Illuminate\Support\Number;
use Illuminate\Support\Str;
use Jensz12\HytaleCurseForge\Exceptions\NodeRefusedDownloadException;
use Jensz12\HytaleCurseForge\Services\CurseForgeService;
use Jensz12\HytaleCurseForge\Services\ModFolderService;
use Livewire\Attributes\Locked;

/**
 * One page to browse CurseForge's Hytale mods, install a chosen version and manage the mods on the server.
 */
class HytaleModsPage extends Page
{
    use BlockAccessInConflict;

    protected const PAGE_SIZE = 24;

    /** Stops a runaway dependency chain. */
    protected const MAX_DEPENDENCIES = 20;

    protected static string|\BackedEnum|null $navigationIcon = 'tabler-packages';

    protected static ?string $slug = 'hytale-mods';

    protected static ?int $navigationSort = 30;

    protected string $view = 'hytale-curseforge::pages.hytale-mods';

    // ─── Browse state ──────────────────────────────────────────────────────

    public string $search = '';

    public string $sort = 'popularity';

    /** @var array<int, int> */
    public array $categories = [];

    /** @var array<int, array<string, mixed>> */
    #[Locked]
    public array $items = [];

    #[Locked]
    public int $loadedPages = 0;

    #[Locked]
    public int $total = 0;

    #[Locked]
    public bool $ready = false;

    // ─── Installed mods ────────────────────────────────────────────────────

    /** @var array<int, array<string, mixed>> */
    #[Locked]
    public array $installed = [];

    #[Locked]
    public bool $installedReady = false;

    #[Locked]
    public bool $installedError = false;

    // ─── Install drawer ────────────────────────────────────────────────────

    public bool $drawerOpen = false;

    /** @var array<string, mixed>|null */
    #[Locked]
    public ?array $drawerMod = null;

    /** @var array<int, array<string, mixed>> */
    #[Locked]
    public array $drawerFiles = [];

    public ?string $drawerFileId = null;

    /** Install the required mods the chosen file is missing, too. */
    public bool $withDependencies = true;

    /**
     * Mods installed during this request, so one run never installs a dependency twice.
     *
     * @var array<int, true>
     */
    protected array $installedThisRequest = [];

    // ─── Details modal ─────────────────────────────────────────────────────

    public bool $infoOpen = false;

    /** @var array<string, mixed>|null */
    #[Locked]
    public ?array $infoMod = null;

    public string $infoTab = 'description';

    #[Locked]
    public string $infoHtml = '';

    public static function canAccess(): bool
    {
        /** @var Server|null $server */
        $server = Filament::getTenant();

        return parent::canAccess()
            && $server
            && app(ModFolderService::class)->isHytaleServer($server)
            && (bool) user()?->can(SubuserPermission::FileCreate, $server);
    }

    public static function getNavigationLabel(): string
    {
        return trans('hytale-curseforge::strings.navigation.mods');
    }

    public function getTitle(): string
    {
        return trans('hytale-curseforge::strings.titles.mods');
    }

    protected function curseForge(): CurseForgeService
    {
        return app(CurseForgeService::class);
    }

    protected function modFolder(): ModFolderService
    {
        return app(ModFolderService::class);
    }

    protected function getServer(): Server
    {
        /** @var Server $server */
        $server = Filament::getTenant();

        return $server;
    }

    // ─── Data for the view ─────────────────────────────────────────────────

    public function isConfigured(): bool
    {
        return $this->curseForge()->isConfigured();
    }

    public function canDelete(): bool
    {
        return (bool) user()?->can(SubuserPermission::FileDelete, $this->getServer());
    }

    public function getModsFolderLabel(): string
    {
        try {
            return '/'.$this->modFolder()->getModsFolder();
        } catch (Exception) {
            return '?';
        }
    }

    public function getFilesUrl(): ?string
    {
        try {
            return ListFiles::getUrl(['path' => $this->modFolder()->getModsFolder()]);
        } catch (Exception) {
            return null;
        }
    }

    /** @return array<string, string> */
    public function getSortOptions(): array
    {
        return collect(array_keys(CurseForgeService::SORTS))
            ->mapWithKeys(fn (string $sort) => [$sort => trans("hytale-curseforge::strings.sort.$sort")])
            ->all();
    }

    /** @return array<int, string> */
    public function getCategoryOptions(): array
    {
        return $this->curseForge()->getCategories();
    }

    public function hasMore(): bool
    {
        return count($this->items) < $this->total;
    }

    /** @return array<string, mixed>|null */
    public function installedFor(int $modId): ?array
    {
        foreach ($this->installed as $installed) {
            if ($installed['mod_id'] === $modId) {
                return $installed;
            }
        }

        return null;
    }

    /** @return array<int, array<string, mixed>> */
    public function updatableMods(): array
    {
        return array_values(array_filter($this->installed, fn (array $mod) => $mod['update_available'] && $mod['allow_distribution']));
    }

    public function formatNumber(int $number): string
    {
        return Number::abbreviate($number, maxPrecision: 1);
    }

    public function formatSize(int $bytes): string
    {
        return Number::fileSize($bytes, 1);
    }

    public function formatDate(?string $date): string
    {
        return $date ? Carbon::parse($date, 'UTC')->diffForHumans() : '';
    }

    public function releaseTypeLabel(int $type): string
    {
        return match ($type) {
            1 => trans('hytale-curseforge::strings.version.release'),
            2 => trans('hytale-curseforge::strings.version.beta'),
            3 => trans('hytale-curseforge::strings.version.alpha'),
            default => trans('hytale-curseforge::strings.page.unknown'),
        };
    }

    /** @param  array<string, mixed>  $file */
    public function isDownloadable(array $file): bool
    {
        return $this->curseForge()->getDownloadUrl($file) !== null;
    }

    /** @return array<string, mixed>|null */
    public function selectedDrawerFile(): ?array
    {
        foreach ($this->drawerFiles as $file) {
            if ((string) $file['id'] === (string) $this->drawerFileId) {
                return $file;
            }
        }

        return null;
    }

    /**
     * Required mods of the chosen file, with whether each is installed.
     *
     * @return array<int, array{name: string, installed: bool}>
     */
    public function selectedFileDependencies(): array
    {
        $file = $this->selectedDrawerFile();
        if (!$file) {
            return [];
        }

        $ids = $this->curseForge()->getRequiredDependencyIds($file);
        if (empty($ids)) {
            return [];
        }

        $mods = $this->curseForge()->getMods($ids);
        $installedIds = array_filter(array_column($this->installed, 'mod_id'));

        return array_map(fn (int $id) => [
            'name' => $mods[$id]['name'] ?? "#$id",
            'installed' => in_array($id, $installedIds, true),
        ], $ids);
    }

    // ─── Loading ───────────────────────────────────────────────────────────

    public function loadPage(): void
    {
        $this->loadResults();
        $this->loadInstalled();
    }

    protected function loadResults(bool $append = false): void
    {
        $page = $append ? $this->loadedPages + 1 : 1;

        $response = $this->curseForge()->searchMods(
            $page,
            self::PAGE_SIZE,
            trim($this->search) ?: null,
            $this->sort === 'relevance' ? null : $this->sort,
            array_slice(array_map('intval', $this->categories), 0, 10),
        );

        $this->items = $append ? array_merge($this->items, $response['data']) : $response['data'];
        $this->total = $response['total'];
        $this->loadedPages = $page;
        $this->ready = true;
    }

    public function loadInstalled(): void
    {
        try {
            $this->installed = $this->modFolder()->getInstalledMods($this->getServer());
            $this->installedError = false;
        } catch (Exception $exception) {
            report($exception);

            $this->installed = [];
            $this->installedError = true;
        }

        $this->installedReady = true;
    }

    public function searchMods(): void
    {
        // a search reads best by relevance, an empty box by popularity
        if (trim($this->search) !== '' && $this->sort === 'popularity') {
            $this->sort = 'relevance';
        } elseif (trim($this->search) === '' && $this->sort === 'relevance') {
            $this->sort = 'popularity';
        }

        $this->loadResults();
    }

    public function setSort(string $sort): void
    {
        if ($sort !== 'relevance' && !array_key_exists($sort, CurseForgeService::SORTS)) {
            return;
        }

        $this->sort = $sort;
        $this->loadResults();
    }

    public function toggleCategory(int $categoryId): void
    {
        $this->categories = in_array($categoryId, $this->categories, true)
            ? array_values(array_diff($this->categories, [$categoryId]))
            : array_slice([...$this->categories, $categoryId], 0, 10);

        $this->loadResults();
    }

    public function clearFilters(): void
    {
        $this->categories = [];
        $this->loadResults();
    }

    public function loadMore(): void
    {
        if ($this->hasMore()) {
            $this->loadResults(append: true);
        }
    }

    // ─── Details modal ─────────────────────────────────────────────────────

    /** @return array<string, mixed>|null */
    protected function findMod(int $modId): ?array
    {
        foreach ($this->items as $item) {
            if ($item['mod_id'] === $modId) {
                return $item;
            }
        }

        return $this->installedFor($modId)['mod'] ?? $this->curseForge()->getMod($modId);
    }

    public function openInfo(int $modId, string $tab = 'description'): void
    {
        $mod = $this->findMod($modId);
        if (!$mod) {
            return;
        }

        $this->infoMod = $mod;
        $this->infoTab = $tab === 'gallery' ? 'gallery' : 'description';
        // sanitized here so the view can print it as html
        $this->infoHtml = Str::sanitizeHtml($this->curseForge()->getDescription($modId));
        $this->infoOpen = true;
    }

    public function closeInfo(): void
    {
        $this->infoOpen = false;
    }

    // ─── Install drawer ────────────────────────────────────────────────────

    public function openInstall(int $modId): void
    {
        $mod = $this->findMod($modId);
        if (!$mod) {
            return;
        }

        $this->infoOpen = false;
        $this->drawerMod = $mod;
        $this->drawerFiles = $this->curseForge()->getFiles($modId);

        $downloadable = array_values(array_filter($this->drawerFiles, fn (array $file) => $this->curseForge()->getDownloadUrl($file) !== null));
        $this->drawerFileId = isset($downloadable[0]['id']) ? (string) $downloadable[0]['id'] : null;

        $this->drawerOpen = true;
    }

    public function closeDrawer(): void
    {
        $this->drawerOpen = false;
    }

    public function installSelected(): void
    {
        $file = $this->selectedDrawerFile();

        if (!$this->drawerMod || !$file) {
            return;
        }

        $this->install($this->drawerMod, $file, withDependencies: $this->withDependencies);
        $this->drawerOpen = false;
    }

    // ─── Installed mods ────────────────────────────────────────────────────

    /** @return array<string, mixed>|null */
    protected function findInstalledFile(string $filename): ?array
    {
        foreach ($this->installed as $installed) {
            if ($installed['filename'] === $filename) {
                return $installed;
            }
        }

        return null;
    }

    public function updateInstalled(string $filename): void
    {
        $installed = $this->findInstalledFile($filename);

        if (!$installed || !$installed['mod'] || !$installed['latest_file']) {
            return;
        }

        $this->install($installed['mod'], $installed['latest_file']);
    }

    public function updateAll(): void
    {
        foreach ($this->updatableMods() as $installed) {
            $this->install($installed['mod'], $installed['latest_file'], refresh: false);
        }

        $this->loadInstalled();
    }

    public function removeInstalled(string $filename): void
    {
        abort_unless($this->canDelete(), 403);

        $installed = $this->findInstalledFile($filename);
        if (!$installed) {
            return;
        }

        try {
            $this->modFolder()->delete($this->getServer(), $installed['filename']);

            Notification::make()
                ->title(trans('hytale-curseforge::strings.notifications.uninstall_success'))
                ->body(trans('hytale-curseforge::strings.notifications.uninstall_success_body', ['name' => $installed['name']]))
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

        $this->loadInstalled();
    }

    /**
     * Download a file into the mods folder, replacing the installed version of the same mod.
     *
     * @param  array<string, mixed>  $mod  normalized mod
     * @param  array<string, mixed>  $file  CurseForge file
     */
    protected function install(array $mod, array $file, bool $refresh = true, bool $withDependencies = true): void
    {
        $installed = $this->installedFor((int) $mod['mod_id']);
        $prefix = $installed ? 'update' : 'install';

        try {
            if (!$this->curseForge()->getDownloadUrl($file)) {
                Notification::make()
                    ->title(trans('hytale-curseforge::strings.notifications.distribution_disabled'))
                    ->body(trans('hytale-curseforge::strings.notifications.distribution_disabled_body', ['name' => $mod['name']]))
                    ->warning()
                    ->send();

                $this->dispatch('hmb-done');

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

            $this->installedThisRequest[(int) $mod['mod_id']] = true;

            if ($withDependencies) {
                $this->installMissingDependencies($mod, $file);
            } else {
                $this->warnAboutMissingDependencies($mod, $file);
            }
        } catch (NodeRefusedDownloadException $exception) {
            report($exception);

            Notification::make()
                ->title(trans("hytale-curseforge::strings.notifications.{$prefix}_failed"))
                ->body(trans('hytale-curseforge::strings.notifications.node_refused_body', ['reason' => $exception->getMessage()]))
                ->danger()
                ->persistent()
                ->send();
        } catch (Exception $exception) {
            report($exception);

            Notification::make()
                ->title(trans("hytale-curseforge::strings.notifications.{$prefix}_failed"))
                ->body(trans("hytale-curseforge::strings.notifications.{$prefix}_failed_body"))
                ->danger()
                ->send();
        }

        if ($refresh) {
            $this->loadInstalled();
        }

        $this->dispatch('hmb-done');
    }

    /** @return array<int, true> mod IDs in the mods folder or installed during this request */
    protected function presentModIds(): array
    {
        $present = $this->installedThisRequest;

        foreach ($this->installed as $installed) {
            if ($installed['mod_id']) {
                $present[(int) $installed['mod_id']] = true;
            }
        }

        return $present;
    }

    /**
     * The file to install for a dependency: the newest downloadable release, else the newest downloadable file.
     *
     * @param  array<int, array<string, mixed>>  $files
     * @return array<string, mixed>|null
     */
    protected function pickDependencyFile(array $files): ?array
    {
        $downloadable = array_values(array_filter($files, fn (array $file) => $this->curseForge()->getDownloadUrl($file) !== null));

        foreach ($downloadable as $file) {
            if ((int) ($file['releaseType'] ?? 0) === 1) {
                return $file;
            }
        }

        return $downloadable[0] ?? null;
    }

    /**
     * Install the required mods of a file that are not in the mods folder, and theirs in turn.
     *
     * @param  array<string, mixed>  $mod
     * @param  array<string, mixed>  $file
     */
    protected function installMissingDependencies(array $mod, array $file): void
    {
        $present = $this->presentModIds();
        $queue = $this->curseForge()->getRequiredDependencyIds($file);
        $seen = [];
        $installed = [];
        $manual = [];
        $failed = [];

        while ($queue && count($seen) < self::MAX_DEPENDENCIES) {
            $id = array_shift($queue);
            if (isset($seen[$id]) || isset($present[$id])) {
                continue;
            }
            $seen[$id] = true;

            $dependency = $this->curseForge()->getMod($id);
            $name = $dependency['name'] ?? "#$id";
            $files = $this->curseForge()->getFiles($id);
            $dependencyFile = $this->pickDependencyFile($files);

            if (!$dependencyFile) {
                // Files exist but none may be downloaded here: the author only allows CurseForge.
                if (!empty($files)) {
                    $manual[] = $name;
                } else {
                    $failed[] = $name;
                }

                continue;
            }

            try {
                $this->modFolder()->install($this->getServer(), $dependencyFile);

                $installed[] = $name;
                $present[$id] = true;
                $this->installedThisRequest[$id] = true;

                array_push($queue, ...$this->curseForge()->getRequiredDependencyIds($dependencyFile));
            } catch (Exception $exception) {
                report($exception);
                $failed[] = $name;
            }
        }

        if ($installed) {
            Notification::make()
                ->title(trans('hytale-curseforge::strings.notifications.dependencies_installed'))
                ->body(trans('hytale-curseforge::strings.notifications.dependencies_installed_body', [
                    'name' => $mod['name'],
                    'dependencies' => implode(', ', $installed),
                ]))
                ->success()
                ->send();
        }

        if ($manual) {
            Notification::make()
                ->title(trans('hytale-curseforge::strings.notifications.dependencies_manual'))
                ->body(trans('hytale-curseforge::strings.notifications.dependencies_manual_body', [
                    'name' => $mod['name'],
                    'dependencies' => implode(', ', $manual),
                ]))
                ->warning()
                ->persistent()
                ->send();
        }

        if ($failed) {
            Notification::make()
                ->title(trans('hytale-curseforge::strings.notifications.dependencies_failed'))
                ->body(trans('hytale-curseforge::strings.notifications.dependencies_missing_body', [
                    'name' => $mod['name'],
                    'dependencies' => implode(', ', $failed),
                ]))
                ->danger()
                ->persistent()
                ->send();
        }
    }

    /**
     * @param  array<string, mixed>  $mod
     * @param  array<string, mixed>  $file
     */
    protected function warnAboutMissingDependencies(array $mod, array $file): void
    {
        $present = $this->presentModIds();
        $missing = array_values(array_filter($this->curseForge()->getRequiredDependencyIds($file), fn (int $id) => !isset($present[$id])));

        if (empty($missing)) {
            return;
        }

        $mods = $this->curseForge()->getMods($missing);

        Notification::make()
            ->title(trans('hytale-curseforge::strings.notifications.dependencies_missing'))
            ->body(trans('hytale-curseforge::strings.notifications.dependencies_missing_body', [
                'name' => $mod['name'],
                'dependencies' => implode(', ', array_map(fn (int $id) => $mods[$id]['name'] ?? "#$id", $missing)),
            ]))
            ->warning()
            ->persistent()
            ->send();
    }
}

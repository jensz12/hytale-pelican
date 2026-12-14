<?php

namespace Jensz12\HytaleCurseForge\Services;

use App\Models\Server;
use App\Repositories\Daemon\DaemonFileRepository;
use Exception;
use Illuminate\Contracts\Filesystem\FileNotFoundException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Talks to the CurseForge API (https://docs.curseforge.com/rest-api) and to the server's files.
 *
 * @phpstan-type InstalledMod array{mod_id: int, mod_slug: string, mod_name: string, file_id: int, file_name: string, filename: string, installed_at: string, updated_at?: string, author?: string}
 */
class HytaleCurseForgeService
{
    protected const API_URL = 'https://api.curseforge.com';

    protected const PAGE_SIZE = 20;

    // CurseForge refuses searches where index + pageSize goes past 10,000.
    protected const MAX_SEARCH_RESULTS = 10000;

    // Seconds to wait for the daemon while it downloads a file for us.
    protected const DOWNLOAD_TIMEOUT = 120;

    protected const FILES_CACHE_MINUTES = 30;

    protected const EMPTY_FILES_CACHE_MINUTES = 5;

    // CurseForge file dependency relation type for "required dependency".
    public const RELATION_REQUIRED = 3;

    // Stored in the server's root rather than the mods folder, so the game never tries to load it.
    protected const METADATA_FILE = '.curseforge-mods.json';

    public function isConfigured(): bool
    {
        return filled(config('hytale-curseforge.api_key'));
    }

    public function isHytaleServer(Server $server): bool
    {
        $server->loadMissing('egg');

        $features = $server->egg->features ?? [];
        $tags = $server->egg->tags ?? [];

        return in_array('curseforge_mods', $features)
            || in_array('hytale', array_map('strtolower', $tags))
            || str($server->egg->name ?? '')->lower()->contains('hytale');
    }

    /**
     * @throws Exception
     */
    public function getModsFolder(): string
    {
        $folder = trim((string) config('hytale-curseforge.mods_folder', 'Server/mods'), '/ ');

        if ($folder === '' || str_contains($folder, '..') || str_contains($folder, "\0") || str_contains($folder, '\\')) {
            throw new Exception('Invalid mods folder configured');
        }

        return $folder;
    }

    /**
     * Cache keys change whenever the API key or the ids do, so a settings change never shows stale results.
     */
    protected function cacheKey(string $key): string
    {
        $settings = md5(implode('|', [
            config('hytale-curseforge.api_key'),
            config('hytale-curseforge.game_id'),
            config('hytale-curseforge.class_id'),
        ]));

        return 'hytale_curseforge:'.substr($settings, 0, 12).":$key";
    }

    protected function api(int $timeout = 5): PendingRequest
    {
        return Http::baseUrl(self::API_URL)
            ->withHeaders(['x-api-key' => (string) config('hytale-curseforge.api_key')])
            ->acceptJson()
            ->timeout($timeout)
            ->connectTimeout(5)
            ->throw();
    }

    public function getGameId(): ?int
    {
        $configured = (int) config('hytale-curseforge.game_id');
        if ($configured > 0) {
            return $configured;
        }

        if (!$this->isConfigured()) {
            return null;
        }

        $key = $this->cacheKey('game_id');

        $cached = Cache::get($key);
        if (is_int($cached)) {
            return $cached;
        }

        try {
            $index = 0;

            do {
                $response = $this->api()->get('/v1/games', ['index' => $index, 'pageSize' => 50])->json();
                $games = $response['data'] ?? [];

                foreach ($games as $game) {
                    if (($game['slug'] ?? null) === 'hytale') {
                        Cache::put($key, (int) $game['id'], now()->addDay());

                        return (int) $game['id'];
                    }
                }

                $index += 50;
            } while (count($games) === 50 && $index < 1000);
        } catch (Exception $exception) {
            report($exception);
        }

        // Not cached, so a temporary failure doesn't hide every mod for a day.
        return null;
    }

    public function getModsClassId(): ?int
    {
        $configured = (int) config('hytale-curseforge.class_id');
        if ($configured > 0) {
            return $configured;
        }

        $gameId = $this->getGameId();
        if (!$gameId) {
            return null;
        }

        $key = $this->cacheKey("class_id:$gameId");

        $cached = Cache::get($key);
        if (is_int($cached)) {
            return $cached;
        }

        try {
            $categories = $this->api()->get('/v1/categories', ['gameId' => $gameId, 'classesOnly' => 'true'])->json('data') ?? [];

            foreach ($categories as $category) {
                if (($category['isClass'] ?? true) && ($category['slug'] ?? null) === 'mods') {
                    Cache::put($key, (int) $category['id'], now()->addDay());

                    return (int) $category['id'];
                }
            }
        } catch (Exception $exception) {
            report($exception);
        }

        return null;
    }

    /**
     * Flatten a CurseForge mod into the shape the table uses.
     *
     * @param  array<string, mixed>  $mod
     * @return array<string, mixed>
     */
    public function normalizeMod(array $mod): array
    {
        $author = $mod['authors'][0] ?? null;

        return [
            'mod_id' => (int) $mod['id'],
            'slug' => (string) ($mod['slug'] ?? ''),
            'name' => (string) ($mod['name'] ?? ''),
            'summary' => (string) ($mod['summary'] ?? ''),
            'logo' => $mod['logo']['thumbnailUrl'] ?? $mod['logo']['url'] ?? null,
            'author' => $author['name'] ?? '',
            'author_url' => $author['url'] ?? null,
            'downloads' => (int) ($mod['downloadCount'] ?? 0),
            'date_modified' => $mod['dateModified'] ?? null,
            'url' => $mod['links']['websiteUrl'] ?? null,
            // null means the author never chose, which CurseForge treats as allowed.
            'allow_distribution' => ($mod['allowModDistribution'] ?? true) !== false,
        ];
    }

    /** @return array{data: array<int, array<string, mixed>>, total: int} */
    public function searchMods(int $page = 1, ?string $search = null): array
    {
        $empty = ['data' => [], 'total' => 0];

        $gameId = $this->getGameId();
        $classId = $this->getModsClassId();

        if (!$gameId || !$classId) {
            return $empty;
        }

        $index = ($page - 1) * self::PAGE_SIZE;
        if ($index + self::PAGE_SIZE > self::MAX_SEARCH_RESULTS) {
            return $empty;
        }

        $query = [
            'gameId' => $gameId,
            'classId' => $classId,
            'index' => $index,
            'pageSize' => self::PAGE_SIZE,
            // 2 = popularity
            'sortField' => 2,
            'sortOrder' => 'desc',
        ];

        if ($search) {
            $query['searchFilter'] = $search;
        }

        $key = $this->cacheKey('search:'.md5(json_encode($query, JSON_THROW_ON_ERROR)));

        $cached = Cache::get($key);
        if (is_array($cached)) {
            return $cached;
        }

        try {
            $response = $this->api()->get('/v1/mods/search', $query)->json();
        } catch (Exception $exception) {
            report($exception);

            // Not cached, a failure would otherwise keep the page empty for 30 minutes.
            return $empty;
        }

        $result = [
            'data' => array_map(fn (array $mod) => $this->normalizeMod($mod), $response['data'] ?? []),
            'total' => min((int) ($response['pagination']['totalCount'] ?? 0), self::MAX_SEARCH_RESULTS),
        ];

        Cache::put($key, $result, now()->addMinutes(30));

        return $result;
    }

    /**
     * @param  array<int, int>  $modIds
     * @return array<int, array<string, mixed>> normalized mods keyed by mod id
     */
    public function getModsByIds(array $modIds): array
    {
        $modIds = array_values(array_unique(array_map('intval', array_filter($modIds))));
        sort($modIds);

        if (empty($modIds)) {
            return [];
        }

        $key = $this->cacheKey('mods:'.md5(implode(',', $modIds)));

        $cached = Cache::get($key);
        if (is_array($cached)) {
            return $cached;
        }

        try {
            $mods = $this->api(10)->post('/v1/mods', ['modIds' => $modIds])->json('data') ?? [];
        } catch (Exception $exception) {
            report($exception);

            return [];
        }

        $result = [];
        foreach ($mods as $mod) {
            if (isset($mod['id'])) {
                $result[(int) $mod['id']] = $this->normalizeMod($mod);
            }
        }

        Cache::put($key, $result, now()->addMinutes(30));

        return $result;
    }

    /**
     * Installed mods for the "installed" tab, with fresh CurseForge data where there is some.
     *
     * @param  array<int, InstalledMod>  $installedMods
     * @return array<int, array<string, mixed>>
     */
    public function getInstalledModsFromCurseForge(array $installedMods, int $page = 1): array
    {
        $pageMods = array_slice($installedMods, ($page - 1) * self::PAGE_SIZE, self::PAGE_SIZE);

        if (empty($pageMods)) {
            return [];
        }

        $remote = $this->getModsByIds(array_column($pageMods, 'mod_id'));

        return array_map(fn (array $installed) => $remote[$installed['mod_id']] ?? [
            'mod_id' => $installed['mod_id'],
            'slug' => $installed['mod_slug'],
            'name' => $installed['mod_name'],
            'summary' => trans('hytale-curseforge::strings.page.mod_unavailable'),
            'logo' => null,
            'author' => $installed['author'] ?? '',
            'author_url' => null,
            'downloads' => 0,
            'date_modified' => $installed['updated_at'] ?? $installed['installed_at'],
            'url' => null,
            'allow_distribution' => false,
            'unavailable' => true,
        ], $pageMods);
    }

    /**
     * @param  array<int, array<string, mixed>>  $files
     * @return array<int, array<string, mixed>>
     */
    protected function prepareFiles(array $files): array
    {
        $files = array_values(array_filter($files, fn ($file) => is_array($file) && ($file['isAvailable'] ?? true) !== false));

        usort($files, fn ($a, $b) => strcmp($b['fileDate'] ?? '', $a['fileDate'] ?? ''));

        return $files;
    }

    /** @param  array<int, mixed>  $files */
    protected function cacheFiles(int $modId, array $files): void
    {
        Cache::put($this->cacheKey("files:$modId"), $files, now()->addMinutes(empty($files) ? self::EMPTY_FILES_CACHE_MINUTES : self::FILES_CACHE_MINUTES));
    }

    /**
     * Files of a mod, newest first.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getModFiles(int $modId): array
    {
        $cached = Cache::get($this->cacheKey("files:$modId"));
        if (is_array($cached)) {
            return $cached;
        }

        try {
            $files = $this->api()->get("/v1/mods/$modId/files", ['pageSize' => 50])->json('data');
        } catch (Exception $exception) {
            report($exception);

            // Not cached, an empty list would hide the update action for 30 minutes.
            return [];
        }

        $files = is_array($files) ? $this->prepareFiles($files) : [];

        $this->cacheFiles($modId, $files);

        return $files;
    }

    /**
     * Fetch the files of several mods at once instead of one request per table row.
     *
     * @param  array<int, int>  $modIds
     * @return array<int, array<int, array<string, mixed>>>
     */
    public function getModFilesBulk(array $modIds): array
    {
        $modIds = array_values(array_unique(array_map('intval', array_filter($modIds))));

        $results = [];
        $missing = [];

        foreach ($modIds as $modId) {
            $cached = Cache::get($this->cacheKey("files:$modId"));

            if (is_array($cached)) {
                $results[$modId] = $cached;
            } else {
                $missing[] = $modId;
            }
        }

        if (empty($missing)) {
            return $results;
        }

        try {
            $responses = Http::pool(fn (Pool $pool) => array_map(
                fn (int $modId) => $pool->as((string) $modId)
                    ->baseUrl(self::API_URL)
                    ->withHeaders(['x-api-key' => (string) config('hytale-curseforge.api_key')])
                    ->acceptJson()
                    ->timeout(10)
                    ->connectTimeout(5)
                    ->get("/v1/mods/$modId/files", ['pageSize' => 50]),
                $missing
            ));
        } catch (Exception $exception) {
            report($exception);

            $responses = [];
        }

        foreach ($missing as $modId) {
            $response = $responses[(string) $modId] ?? null;

            if ($response instanceof Response && $response->successful()) {
                $files = $response->json('data');
                $files = is_array($files) ? $this->prepareFiles($files) : [];

                $this->cacheFiles($modId, $files);

                $results[$modId] = $files;

                continue;
            }

            if ($response instanceof Exception) {
                report($response);
            }

            $results[$modId] = [];
        }

        return $results;
    }

    /**
     * The direct download url, or null when the author has turned off downloads outside the CurseForge app/website.
     *
     * @param  array<string, mixed>  $file
     */
    public function getDownloadUrl(array $file): ?string
    {
        $url = $file['downloadUrl'] ?? null;

        return is_string($url) && str_starts_with($url, 'https://') ? $url : null;
    }

    /**
     * @param  array<string, mixed>  $file
     * @return array<int, int>
     */
    public function getRequiredDependencyIds(array $file): array
    {
        return collect($file['dependencies'] ?? [])
            ->filter(fn ($dependency) => (int) ($dependency['relationType'] ?? 0) === self::RELATION_REQUIRED)
            ->map(fn ($dependency) => (int) $dependency['modId'])
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /** @return array<int, InstalledMod> */
    public function getInstalledModsMetadata(Server $server): array
    {
        try {
            $content = app(DaemonFileRepository::class)->setServer($server)->getContent(self::METADATA_FILE);
            $metadata = json_decode($content, true);
        } catch (FileNotFoundException) {
            return [];
        } catch (RequestException $exception) {
            if ($exception->response->status() === 404) {
                return [];
            }

            report($exception);

            return [];
        } catch (Exception $exception) {
            report($exception);

            return [];
        }

        if (!is_array($metadata) || !isset($metadata['installed_mods']) || !is_array($metadata['installed_mods'])) {
            return [];
        }

        $required = array_flip(['mod_id', 'mod_slug', 'mod_name', 'file_id', 'file_name', 'filename', 'installed_at']);

        $valid = [];

        foreach ($metadata['installed_mods'] as $entry) {
            if (!is_array($entry) || !empty(array_diff_key($required, $entry))) {
                continue;
            }

            $entry['mod_id'] = (int) $entry['mod_id'];
            $entry['file_id'] = (int) $entry['file_id'];

            $valid[$entry['mod_id']] ??= $entry;
        }

        return array_values($valid);
    }

    /**
     * @param  array<int, InstalledMod>  $installedMods
     */
    protected function writeMetadata(Server $server, array $installedMods): bool
    {
        $response = app(DaemonFileRepository::class)->setServer($server)->putContent(
            self::METADATA_FILE,
            json_encode(['installed_mods' => array_values($installedMods)], JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
        );

        return !$response->failed();
    }

    /**
     * @param  array<string, mixed>  $mod  normalized mod
     * @param  array<string, mixed>  $file  CurseForge file
     */
    public function saveModMetadata(Server $server, array $mod, array $file, string $filename): bool
    {
        try {
            return Cache::lock("hytale_curseforge_metadata:{$server->id}", 10)->block(5, function () use ($server, $mod, $file, $filename) {
                $installedMods = $this->getInstalledModsMetadata($server);

                $existingIndex = null;
                foreach ($installedMods as $index => $installed) {
                    if ($installed['mod_id'] === (int) $mod['mod_id']) {
                        $existingIndex = $index;

                        break;
                    }
                }

                $entry = [
                    'mod_id' => (int) $mod['mod_id'],
                    'mod_slug' => (string) $mod['slug'],
                    'mod_name' => (string) $mod['name'],
                    'file_id' => (int) $file['id'],
                    'file_name' => (string) ($file['displayName'] ?? $filename),
                    'filename' => $filename,
                    'installed_at' => $existingIndex !== null ? $installedMods[$existingIndex]['installed_at'] : now()->toIso8601String(),
                ];

                if ($existingIndex !== null) {
                    $entry['updated_at'] = now()->toIso8601String();
                }

                if (!empty($mod['author'])) {
                    $entry['author'] = (string) $mod['author'];
                }

                if ($existingIndex !== null) {
                    $installedMods[$existingIndex] = $entry;
                } else {
                    $installedMods[] = $entry;
                }

                return $this->writeMetadata($server, $installedMods);
            }) === true;
        } catch (Exception $exception) {
            report($exception);

            return false;
        }
    }

    public function removeModMetadata(Server $server, int $modId): bool
    {
        try {
            return Cache::lock("hytale_curseforge_metadata:{$server->id}", 10)->block(5, function () use ($server, $modId) {
                $installedMods = array_filter($this->getInstalledModsMetadata($server), fn ($mod) => $mod['mod_id'] !== $modId);

                return $this->writeMetadata($server, $installedMods);
            }) === true;
        } catch (Exception $exception) {
            report($exception);

            return false;
        }
    }

    /**
     * @throws Exception
     */
    public function validateFilename(string $filename): string
    {
        if ($filename === '' || $filename === '.' || str_contains($filename, "\0") || str_contains($filename, '..') || str_contains($filename, '/') || str_contains($filename, '\\')) {
            throw new Exception('Invalid filename: potential path traversal detected');
        }

        return basename($filename);
    }

    /**
     * Ask the daemon to download a file and wait until it is actually on disk.
     *
     * @throws Exception
     */
    public function downloadFile(Server $server, string $url, string $folder, string $filename): void
    {
        // An update can reuse the name of the file it replaces, so finding the name afterwards proves nothing then.
        $nameWasTaken = $this->fileExists($server, $folder, $filename);

        try {
            app(DaemonFileRepository::class)
                ->setServer($server)
                ->getHttpClient()
                ->timeout(max((int) config('panel.guzzle.timeout'), self::DOWNLOAD_TIMEOUT))
                ->post("/api/servers/{$server->uuid}/files/pull", [
                    'url' => $url,
                    'root' => $folder,
                    'file_name' => $filename,
                    'foreground' => true,
                ])
                ->throw();
        } catch (Exception $exception) {
            // A slow download can outlive our request but still finish on the node.
            if ($nameWasTaken) {
                throw $exception;
            }

            try {
                $landed = $this->fileExists($server, $folder, $filename);
            } catch (Exception) {
                throw $exception;
            }

            if (!$landed) {
                throw $exception;
            }

            return;
        }

        if (!$this->fileExists($server, $folder, $filename)) {
            throw new Exception("Daemon reported success but $folder/$filename is missing after downloading $url");
        }
    }

    /**
     * @throws Exception
     */
    public function deleteFile(Server $server, string $folder, string $filename): void
    {
        app(DaemonFileRepository::class)
            ->setServer($server)
            ->deleteFiles($folder, [$filename])
            ->throw();
    }

    /**
     * @throws Exception
     */
    public function fileExists(Server $server, string $folder, string $filename): bool
    {
        foreach ($this->listFolder($server, $folder) as $file) {
            if (is_array($file) && ($file['name'] ?? null) === $filename) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<int|string, mixed>
     *
     * @throws Exception
     */
    public function listFolder(Server $server, string $folder): array
    {
        try {
            $files = app(DaemonFileRepository::class)->setServer($server)->getDirectory($folder);
        } catch (RequestException $exception) {
            if ($exception->response->status() === 404) {
                return [];
            }

            throw $exception;
        }

        if (isset($files['error'])) {
            throw new Exception("Daemon returned an error while listing $folder: ".(is_string($files['error']) ? $files['error'] : 'unknown error'));
        }

        return $files;
    }
}

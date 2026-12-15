<?php

namespace Jensz12\HytaleCurseForge\Services;

use Exception;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Talks to the CurseForge API: https://docs.curseforge.com/rest-api
 */
class CurseForgeService
{
    protected const API_URL = 'https://api.curseforge.com';

    // CurseForge refuses searches where index + pageSize goes past 10,000.
    public const MAX_SEARCH_RESULTS = 10000;

    public const RELATION_REQUIRED = 3;

    /** @var array<string, array{field: int, order: string}> */
    public const SORTS = [
        'popularity' => ['field' => 2, 'order' => 'desc'],
        'downloads' => ['field' => 6, 'order' => 'desc'],
        'updated' => ['field' => 3, 'order' => 'desc'],
        'newest' => ['field' => 11, 'order' => 'desc'],
        'name' => ['field' => 4, 'order' => 'asc'],
    ];

    public function isConfigured(): bool
    {
        return filled(config('hytale-curseforge.api_key'));
    }

    public function getGameId(): int
    {
        return (int) config('hytale-curseforge.game_id') ?: 70216;
    }

    public function getModsClassId(): int
    {
        return (int) config('hytale-curseforge.class_id') ?: 9137;
    }

    /**
     * Cache keys change with the settings, so a new key or id never shows stale answers.
     */
    protected function cacheKey(string $key): string
    {
        $settings = md5(config('hytale-curseforge.api_key').'|'.$this->getGameId().'|'.$this->getModsClassId());

        return 'hytale_curseforge:'.substr($settings, 0, 12).":$key";
    }

    protected function api(int $timeout = 8): PendingRequest
    {
        return Http::baseUrl(self::API_URL)
            ->withHeaders(['x-api-key' => (string) config('hytale-curseforge.api_key')])
            ->acceptJson()
            ->timeout($timeout)
            ->connectTimeout(5)
            ->throw();
    }

    /**
     * Run a request and cache its result. Failures are reported and not cached.
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @param  T  $fallback
     * @return T
     */
    protected function remember(string $key, int $minutes, callable $callback, mixed $fallback): mixed
    {
        $key = $this->cacheKey($key);

        if (Cache::has($key)) {
            return Cache::get($key);
        }

        try {
            $value = $callback();
        } catch (Exception $exception) {
            report($exception);

            return $fallback;
        }

        Cache::put($key, $value, now()->addMinutes($minutes));

        return $value;
    }

    /**
     * Flatten a CurseForge mod into what the pages use.
     *
     * @param  array<string, mixed>  $mod
     * @return array<string, mixed>
     */
    public function normalizeMod(array $mod): array
    {
        $author = $mod['authors'][0] ?? null;

        $latestFiles = $mod['latestFiles'] ?? [];
        usort($latestFiles, fn ($a, $b) => strcmp($b['fileDate'] ?? '', $a['fileDate'] ?? ''));

        return [
            'mod_id' => (int) $mod['id'],
            'slug' => (string) ($mod['slug'] ?? ''),
            'name' => (string) ($mod['name'] ?? ''),
            'summary' => (string) ($mod['summary'] ?? ''),
            'logo' => $mod['logo']['thumbnailUrl'] ?? $mod['logo']['url'] ?? null,
            'logo_large' => $mod['logo']['url'] ?? $mod['logo']['thumbnailUrl'] ?? null,
            'author' => (string) ($author['name'] ?? ''),
            'author_url' => $author['url'] ?? null,
            'downloads' => (int) ($mod['downloadCount'] ?? 0),
            'categories' => array_values(array_filter(array_column($mod['categories'] ?? [], 'name'))),
            'screenshots' => array_values(array_filter(array_map(fn ($shot) => isset($shot['url']) ? [
                'url' => (string) $shot['url'],
                'thumbnail' => (string) ($shot['thumbnailUrl'] ?? $shot['url']),
                'title' => (string) ($shot['title'] ?? ''),
            ] : null, $mod['screenshots'] ?? []))),
            'date_created' => $mod['dateCreated'] ?? null,
            'date_modified' => $mod['dateModified'] ?? null,
            'url' => $mod['links']['websiteUrl'] ?? null,
            // null means the author never chose, which CurseForge treats as allowed
            'allow_distribution' => ($mod['allowModDistribution'] ?? true) !== false,
            'latest_file' => $latestFiles[0] ?? null,
        ];
    }

    /**
     * Mod categories for the filter, by id.
     *
     * @return array<int, string>
     */
    public function getCategories(): array
    {
        if (!$this->isConfigured()) {
            return [];
        }

        return $this->remember('categories', 24 * 60, function () {
            $categories = $this->api()->get('/v1/categories', ['gameId' => $this->getGameId(), 'classId' => $this->getModsClassId()])->json('data') ?? [];

            return collect($categories)
                ->filter(fn ($category) => empty($category['isClass']))
                ->sortBy('name')
                ->mapWithKeys(fn ($category) => [(int) $category['id'] => (string) $category['name']])
                ->all();
        }, []);
    }

    /**
     * @param  array<int, int>  $categoryIds  at most 10
     * @return array{data: array<int, array<string, mixed>>, total: int}
     */
    public function searchMods(int $page, int $perPage, ?string $search = null, ?string $sort = null, array $categoryIds = []): array
    {
        $empty = ['data' => [], 'total' => 0];

        $index = ($page - 1) * $perPage;
        if (!$this->isConfigured() || $index + $perPage > self::MAX_SEARCH_RESULTS) {
            return $empty;
        }

        $sortOption = self::SORTS[$sort] ?? null;

        $query = array_filter([
            'gameId' => $this->getGameId(),
            'classId' => $this->getModsClassId(),
            'categoryIds' => $categoryIds ? json_encode(array_values(array_slice($categoryIds, 0, 10)), JSON_THROW_ON_ERROR) : null,
            'searchFilter' => $search ?: null,
            'index' => $index,
            'pageSize' => $perPage,
            // without a sort, CurseForge orders a search by relevance and a plain listing by featured
            'sortField' => $sortOption['field'] ?? ($search ? null : 2),
            'sortOrder' => $sortOption['order'] ?? 'desc',
        ], fn ($value) => $value !== null);

        return $this->remember('search:'.md5(json_encode($query, JSON_THROW_ON_ERROR)), 15, function () use ($query) {
            $response = $this->api()->get('/v1/mods/search', $query)->json();

            return [
                'data' => array_map(fn (array $mod) => $this->normalizeMod($mod), $response['data'] ?? []),
                'total' => min((int) ($response['pagination']['totalCount'] ?? 0), self::MAX_SEARCH_RESULTS),
            ];
        }, $empty);
    }

    /**
     * @param  array<int, int>  $modIds
     * @return array<int, array<string, mixed>> normalized mods by id
     */
    public function getMods(array $modIds): array
    {
        $modIds = array_values(array_unique(array_map('intval', array_filter($modIds))));
        sort($modIds);

        if (empty($modIds) || !$this->isConfigured()) {
            return [];
        }

        return $this->remember('mods:'.md5(implode(',', $modIds)), 15, function () use ($modIds) {
            $mods = $this->api(15)->post('/v1/mods', ['modIds' => $modIds])->json('data') ?? [];

            $result = [];
            foreach ($mods as $mod) {
                $result[(int) $mod['id']] = $this->normalizeMod($mod);
            }

            return $result;
        }, []);
    }

    /** @return array<string, mixed>|null */
    public function getMod(int $modId): ?array
    {
        return $this->getMods([$modId])[$modId] ?? null;
    }

    /**
     * The mod page's description as HTML. Sanitize it before showing it.
     */
    public function getDescription(int $modId): string
    {
        if (!$this->isConfigured()) {
            return '';
        }

        return $this->remember("description:$modId", 60, fn () => (string) ($this->api()->get("/v1/mods/$modId/description")->json('data') ?? ''), '');
    }

    /**
     * Files of a mod, newest first.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getFiles(int $modId): array
    {
        if (!$this->isConfigured()) {
            return [];
        }

        return $this->remember("files:$modId", 15, function () use ($modId) {
            $files = $this->api()->get("/v1/mods/$modId/files", ['pageSize' => 50])->json('data') ?? [];

            $files = array_values(array_filter($files, fn ($file) => is_array($file) && ($file['isAvailable'] ?? true) !== false));
            usort($files, fn ($a, $b) => strcmp($b['fileDate'] ?? '', $a['fileDate'] ?? ''));

            return $files;
        }, []);
    }

    /**
     * Look files up by their fingerprints.
     *
     * @param  array<int, int>  $fingerprints
     * @return array<int, array{mod_id: int, file: array<string, mixed>}> matches by fingerprint
     */
    public function matchFingerprints(array $fingerprints): array
    {
        $fingerprints = array_values(array_unique($fingerprints));
        sort($fingerprints);

        if (empty($fingerprints) || !$this->isConfigured()) {
            return [];
        }

        return $this->remember('fingerprints:'.md5(implode(',', $fingerprints)), 60, function () use ($fingerprints) {
            $matches = $this->api(15)->post("/v1/fingerprints/{$this->getGameId()}", ['fingerprints' => $fingerprints])->json('data.exactMatches') ?? [];

            $result = [];
            foreach ($matches as $match) {
                $fingerprint = (int) ($match['file']['fileFingerprint'] ?? 0);

                if ($fingerprint && isset($match['id'])) {
                    $result[$fingerprint] = ['mod_id' => (int) $match['id'], 'file' => $match['file']];
                }
            }

            return $result;
        }, []);
    }

    /**
     * The direct download url, or null when the author only allows downloads through CurseForge itself.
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
            ->map(fn ($dependency) => (int) ($dependency['modId'] ?? 0))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }
}

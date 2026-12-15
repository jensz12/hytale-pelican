<?php

namespace Jensz12\HytaleCurseForge\Services;

use App\Models\Server;
use App\Repositories\Daemon\DaemonFileRepository;
use Exception;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Jensz12\HytaleCurseForge\Exceptions\NodeRefusedDownloadException;
use Jensz12\HytaleCurseForge\Support\CurseForgeFingerprint;

/**
 * Reads and changes a server's mods folder through the daemon's regular file API.
 */
class ModFolderService
{
    // Seconds to wait for the daemon while it downloads a file for us.
    protected const DOWNLOAD_TIMEOUT = 120;

    public function __construct(protected CurseForgeService $curseForge) {}

    public function isHytaleServer(Server $server): bool
    {
        $server->loadMissing('egg');

        $features = $server->egg->features ?? [];
        $tags = array_map('strtolower', $server->egg->tags ?? []);

        return in_array('curseforge_mods', $features)
            || in_array('hytale', $tags)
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

    protected function files(Server $server): DaemonFileRepository
    {
        return app(DaemonFileRepository::class)->setServer($server);
    }

    /**
     * Mod files (.jar and .zip) in the mods folder.
     *
     * @return array<int, array{name: string, size: int, modified: string}>
     *
     * @throws Exception
     */
    public function listModFiles(Server $server): array
    {
        $folder = $this->getModsFolder();

        try {
            $files = $this->files($server)->getDirectory($folder);
        } catch (RequestException $exception) {
            if ($exception->response->status() === 404) {
                return [];
            }

            throw $exception;
        }

        if (isset($files['error'])) {
            throw new Exception("Daemon returned an error while listing $folder: ".(is_string($files['error']) ? $files['error'] : 'unknown error'));
        }

        return collect($files)
            ->filter(fn ($file) => is_array($file) && ($file['file'] ?? false) && str($file['name'] ?? '')->lower()->endsWith(['.jar', '.zip']))
            ->map(fn ($file) => [
                'name' => (string) $file['name'],
                'size' => (int) ($file['size'] ?? 0),
                'modified' => (string) ($file['modified'] ?? ''),
            ])
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->all();
    }

    /**
     * The CurseForge fingerprint of a file in the mods folder.
     *
     * Wings can't hash files for us, so the panel reads the file once and remembers the result
     * for as long as the file's name, size and modification time stay the same.
     *
     * @param  array{name: string, size: int, modified: string}  $file
     */
    public function getFingerprint(Server $server, array $file): ?int
    {
        $maxSize = (int) config('hytale-curseforge.max_fingerprint_size', 64) * 1024 * 1024;

        if ($file['size'] <= 0 || $file['size'] > $maxSize) {
            return null;
        }

        $key = 'hytale_curseforge:fingerprint:'.md5($server->uuid.'|'.$file['name'].'|'.$file['size'].'|'.$file['modified']);

        $cached = Cache::get($key);
        if (is_int($cached)) {
            return $cached;
        }

        try {
            $content = (string) $this->files($server)->getContent($this->getModsFolder().'/'.$file['name'], $maxSize);
        } catch (Exception $exception) {
            report($exception);

            return null;
        }

        $fingerprint = CurseForgeFingerprint::of($content);

        Cache::put($key, $fingerprint, now()->addDays(30));

        return $fingerprint;
    }

    /**
     * Every mod file in the folder, matched to CurseForge where possible.
     *
     * @return array<int, array<string, mixed>>
     *
     * @throws Exception
     */
    public function getInstalledMods(Server $server): array
    {
        $files = $this->listModFiles($server);

        $fingerprints = [];
        foreach ($files as $file) {
            $fingerprints[$file['name']] = $this->getFingerprint($server, $file);
        }

        $matches = $this->curseForge->matchFingerprints(array_values(array_filter($fingerprints)));
        $mods = $this->curseForge->getMods(array_column($matches, 'mod_id'));

        $installed = [];

        foreach ($files as $file) {
            $match = $matches[$fingerprints[$file['name']] ?? 0] ?? null;
            $mod = $match ? ($mods[$match['mod_id']] ?? null) : null;

            $installedFile = $match['file'] ?? null;
            $latestFile = $mod['latest_file'] ?? null;

            $installed[] = [
                'key' => $file['name'],
                'filename' => $file['name'],
                'size' => $file['size'],
                'identified' => $mod !== null,
                'mod_id' => $mod['mod_id'] ?? null,
                'name' => $mod['name'] ?? $file['name'],
                'summary' => $mod['summary'] ?? '',
                'logo' => $mod['logo'] ?? null,
                'author' => $mod['author'] ?? null,
                'url' => $mod['url'] ?? null,
                'allow_distribution' => $mod['allow_distribution'] ?? false,
                'installed_file_id' => isset($installedFile['id']) ? (int) $installedFile['id'] : null,
                'installed_version' => $installedFile['displayName'] ?? null,
                'latest_file' => $latestFile,
                'update_available' => $installedFile && $latestFile && (int) $latestFile['id'] !== (int) $installedFile['id']
                    && strcmp($latestFile['fileDate'] ?? '', $installedFile['fileDate'] ?? '') > 0,
                'mod' => $mod,
            ];
        }

        return $installed;
    }

    /**
     * @throws Exception
     */
    public function validateFilename(string $filename): string
    {
        if ($filename === '' || $filename === '.' || str_contains($filename, "\0") || str_contains($filename, '..') || str_contains($filename, '/') || str_contains($filename, '\\')) {
            throw new Exception('Invalid filename');
        }

        return $filename;
    }

    /**
     * @throws Exception
     */
    public function fileExists(Server $server, string $filename): bool
    {
        return in_array($filename, array_column($this->listModFiles($server), 'name'), true);
    }

    /**
     * Download a CurseForge file into the mods folder, then remove the file it replaces.
     *
     * @param  array<string, mixed>  $file  CurseForge file
     *
     * @throws Exception
     */
    public function install(Server $server, array $file, ?string $replaces = null): string
    {
        $url = $this->curseForge->getDownloadUrl($file);
        if (!$url) {
            throw new Exception('The author of this mod only allows downloads through CurseForge');
        }

        $folder = $this->getModsFolder();
        $filename = $this->validateFilename((string) ($file['fileName'] ?? ''));
        $replaces = $replaces !== null ? $this->validateFilename($replaces) : null;

        // An update can reuse the old name, and then finding the name afterwards proves nothing.
        $nameWasTaken = $this->fileExists($server, $filename);

        try {
            $this->files($server)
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
            // A slow download can outlive our request (or a proxy's timeout) but still finish on the node.
            if ($nameWasTaken || !$this->fileExists($server, $filename)) {
                // When the node answered, pass on its reason, such as remote downloads being turned off.
                throw $exception instanceof RequestException ? NodeRefusedDownloadException::from($exception) : $exception;
            }
        }

        if (!$this->fileExists($server, $filename)) {
            throw new Exception("The daemon reported success but $folder/$filename is missing");
        }

        // Two versions of one mod in the folder would both be loaded.
        if ($replaces && $replaces !== $filename) {
            $this->delete($server, $replaces);
        }

        return $filename;
    }

    /**
     * @throws Exception
     */
    public function delete(Server $server, string $filename): void
    {
        $this->files($server)
            ->deleteFiles($this->getModsFolder(), [$this->validateFilename($filename)])
            ->throw();
    }
}

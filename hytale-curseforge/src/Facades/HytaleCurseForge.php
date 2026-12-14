<?php

namespace Jensz12\HytaleCurseForge\Facades;

use App\Models\Server;
use Illuminate\Support\Facades\Facade;
use Jensz12\HytaleCurseForge\Services\HytaleCurseForgeService;

/**
 * @phpstan-import-type InstalledMod from HytaleCurseForgeService
 *
 * @method static bool isConfigured()
 * @method static bool isHytaleServer(Server $server)
 * @method static string getModsFolder()
 * @method static ?int getGameId()
 * @method static ?int getModsClassId()
 * @method static array{data: array<int, array<string, mixed>>, total: int} searchMods(int $page = 1, ?string $search = null)
 * @method static array<int, array<string, mixed>> getModsByIds(array<int, int> $modIds)
 * @method static array<int, array<string, mixed>> getInstalledModsFromCurseForge(array<int, InstalledMod> $installedMods, int $page = 1)
 * @method static array<int, array<string, mixed>> getModFiles(int $modId)
 * @method static array<int, array<int, array<string, mixed>>> getModFilesBulk(array<int, int> $modIds)
 * @method static ?string getDownloadUrl(array<string, mixed> $file)
 * @method static array<int, int> getRequiredDependencyIds(array<string, mixed> $file)
 * @method static array<int, InstalledMod> getInstalledModsMetadata(Server $server)
 * @method static bool saveModMetadata(Server $server, array<string, mixed> $mod, array<string, mixed> $file, string $filename)
 * @method static bool removeModMetadata(Server $server, int $modId)
 * @method static string validateFilename(string $filename)
 * @method static void downloadFile(Server $server, string $url, string $folder, string $filename)
 * @method static void deleteFile(Server $server, string $folder, string $filename)
 * @method static bool fileExists(Server $server, string $folder, string $filename)
 * @method static array<int|string, mixed> listFolder(Server $server, string $folder)
 *
 * @see HytaleCurseForgeService
 */
class HytaleCurseForge extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return HytaleCurseForgeService::class;
    }
}

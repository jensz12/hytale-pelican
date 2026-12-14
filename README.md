# Hytale Mod Browser

Yes this is made with AI, because i wanted it, it didnt exsist for Pelican, and im not smart enough to make it myself, please do feel free to improve it!.

A [Pelican Panel](https://pelican.dev) plugin to browse, install, update and remove [Hytale mods from CurseForge](https://www.curseforge.com/hytale) from a server's page in the panel. It works with a stock Pelican install: Wings needs no changes.

## Features

- **Browse mods:** search CurseForge's Hytale mods in a card grid, sort them (relevance, popularity, downloads, recently updated, newest, name), filter by category and choose how many to show per page. Installed mods are marked, with a badge when an update is out.
- **Mod details:** the full description, screenshots, categories, and every version with its own install button.
- **Installed mods:** every `.jar` and `.zip` in the mods folder, including mods you uploaded yourself, matched to CurseForge by its file fingerprint. Shows the installed and latest version, filters on "update available", "up to date" and "not found on CurseForge", and offers update, "update all" and delete.
- Installing a newer version removes the old file, so two versions of a mod are never loaded together.
- Warns when a mod needs other mods that aren't installed yet.
- Respects authors who only allow downloads through CurseForge: those mods link to their CurseForge page instead of downloading.

## Setup

1. Get a CurseForge API key from the [CurseForge for Studios console](https://console.curseforge.com).
2. Install the plugin (see below), then open **Admin → Plugins**, open the settings of **Hytale Mod Browser** and enter the API key.
3. The **Browse mods** and **Installed mods** pages show up for servers whose egg is named "Hytale", has the `hytale` tag or has the `curseforge_mods` feature.

### Install

The plugin's id is `hytale-curseforge`, so its folder must keep that name.


**From the panel:** in the admin area, open **Plugins**, click **Import**, upload `hytale-curseforge.zip`, then click **Install**.

**By hand:** copy the `hytale-curseforge` folder into the panel's `plugins/` directory (`/var/www/pelican/plugins`, or `/var/www/html/plugins` with Docker), make `www-data` its owner, then run `php artisan p:plugin:install` (with Docker: `docker compose exec panel php artisan p:plugin:install`).

### Settings

| Setting | `.env` variable | Default |
|---|---|---|
| CurseForge API key | `HYTALE_CURSEFORGE_API_KEY` | none, required |
| Mods folder, relative to the server's root | `HYTALE_CURSEFORGE_MODS_FOLDER` | `Server/mods` (where the [Hytale egg](https://github.com/pelican-eggs/games-standalone/tree/main/hytale) runs the server) |
| Largest file to identify (MB) | `HYTALE_CURSEFORGE_MAX_FINGERPRINT_SIZE` | `64` |
| Hytale game ID on CurseForge | `HYTALE_CURSEFORGE_GAME_ID` | `70216` |
| Mods class ID on CurseForge | `HYTALE_CURSEFORGE_CLASS_ID` | `9137` |

### How installed mods are recognized

CurseForge identifies a file by a fingerprint of its contents. Wings can't compute that, so the panel reads each mod file once through Pelican's normal file API, computes the fingerprint itself and remembers it until the file changes. The first visit to a server with many mods can take a moment; later visits are fast.

### Permissions

Users need the "create files" permission on a server to see the pages, and "delete files" to delete mods.

Restart the server after installing, updating or deleting mods.

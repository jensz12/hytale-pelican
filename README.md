# Hytale Mod Browser

Yes this is made with AI, because i wanted it, it didnt exsist for Pelican, and im not smart enough to make it myself, please do feel free to improve it!.

A [Pelican Panel](https://pelican.dev) plugin to browse, install, update and remove [Hytale mods from CurseForge](https://www.curseforge.com/hytale) from a server's page in the panel. It works with a stock Pelican install: Wings needs no changes.

> **Design credit:** the look of the Mods page is based on [pelican-modpackmanager](https://github.com/cosmii02/pelican-modpackmanager) by [cosmii02](https://github.com/cosmii02), released under the MIT licence. Thank you! The code here was written separately; none was copied from it.

## Features

Everything is on one **Mods** page in the server's menu:

- **Browse mods:** search CurseForge's Hytale mods in a card grid, sort them (popularity, downloads, recently updated, newest, name) and filter by category. Installed mods are marked, with a badge when an update is out. **Load more** fetches the next mods.
- **Mod details:** the full description and screenshots of a mod, without leaving the panel.
- **Install drawer:** pick any version of a mod. It shows which mods that version needs, where the file goes and which old file it replaces.
- **Required mods:** installing a mod can also install the required mods it is missing, and the mods those need in turn (the newest release of each). Updates install new required mods too. You can untick this in the drawer to only get a warning.
- **Installed mods:** every `.jar` and `.zip` in the mods folder, including mods you uploaded yourself, matched to CurseForge by its file fingerprint. Shows the installed version and whether it is up to date, and offers update, "update all", details and remove.
- Installing a newer version removes the old file, so two versions of a mod are never loaded together.
- Respects authors who only allow downloads through CurseForge: those mods link to their CurseForge page instead of downloading.

## Setup

1. Get a CurseForge API key from the [CurseForge for Studios console](https://console.curseforge.com).
2. Install the plugin (see below), then open **Admin → Plugins**, open the settings of **Hytale Mod Browser** and enter the API key.
3. The **Mods** page shows up for servers whose egg is named "Hytale", has the `hytale` tag or has the `curseforge_mods` feature.

### Install

The plugin's id is `hytale-curseforge`, so its folder must keep that name. It needs Pelican 1.x.

**From the hub:** install **Hytale Mod Browser** from the [plugin marketplace](https://pelican.dev/plugins). The panel then offers updates on its plugin list.

**From the panel:** in the admin area, open **Plugins**, click **Import**, upload `hytale-curseforge.zip` (from the hub or the [latest release](https://github.com/jensz12/hytale-pelican/releases/latest)), then click **Install**.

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

Users need the "create files" permission on a server to see the Mods page, and "delete files" to delete mods.

Restart the server after installing, updating or deleting mods.

### Downloads are done by the node

Installing a mod asks the server's node (Wings) to download the file from CurseForge, the same way the file manager's "Pull from URL" works. If a node owner turned this off with `api.disable_remote_download: true` in the Wings config, installs fail with the node's reason, and mods have to be uploaded through the file manager instead.

## Releasing a new version

1. Raise `version` in `plugin.json`, following [semantic versioning](https://semver.org).
2. Push to `main`. The **Release** workflow builds `hytale-curseforge.zip` and publishes it as a GitHub release named after the version. Pushes that don't change the version don't make a release.
3. Upload the zip to the [hub](https://pelican.dev/plugins). Once Pelican approves the version, the hub updates the `update.json` that `update_url` points to, and panels offer the update.

## Credits

The page design is modelled on [pelican-modpackmanager](https://github.com/cosmii02/pelican-modpackmanager) by cosmii02 (MIT licence). No code was copied from it.

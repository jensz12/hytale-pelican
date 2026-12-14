# Hytale CurseForge

A [Pelican Panel](https://pelican.dev) plugin to browse, install, update and remove [Hytale mods from CurseForge](https://www.curseforge.com/hytale) from the server's page in the panel.

## Features

- Browse and search the Hytale mods on CurseForge, most popular first
- Install the latest file with one click, or pick a specific file from the versions list
- See which mods are installed, update them when a newer file is out, and uninstall them
- Warns when a mod needs other mods that are not installed yet
- Respects authors who only allow downloads through CurseForge: those mods link to their CurseForge page instead

## Setup

1. Get a CurseForge API key from the [CurseForge for Studios console](https://console.curseforge.com).
2. Install the plugin (see below), then open **Admin → Plugins**, open the settings of **Hytale CurseForge** and enter the API key.
3. The **Mods** page shows up for servers whose egg is named "Hytale", has the `hytale` tag or has the `curseforge_mods` feature.

### Settings

| Setting | `.env` variable | Default |
|---|---|---|
| CurseForge API key | `HYTALE_CURSEFORGE_API_KEY` | none, required |
| Mods folder, relative to the server's root | `HYTALE_CURSEFORGE_MODS_FOLDER` | `Server/mods` (where the [Hytale egg](https://github.com/pelican-eggs/games-standalone/tree/main/hytale) runs the server) |
| Hytale game ID | `HYTALE_CURSEFORGE_GAME_ID` | looked up from the API |
| Mods class ID | `HYTALE_CURSEFORGE_CLASS_ID` | looked up from the API |

The plugin keeps a list of the mods it installed in `.curseforge-mods.json` in the server's root. Mods added by hand are not tracked.

Users need the "create files" permission on a server to see the page, and "delete files" to uninstall mods.

Restart the server after installing, updating or removing mods.

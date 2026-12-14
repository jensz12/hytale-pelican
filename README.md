# hytale-pelican

[Pelican Panel](https://pelican.dev) plugins for Hytale servers.

| Plugin | Description |
|---|---|
| [Hytale Mod Browser](hytale-curseforge) | Browse, install, update and remove Hytale mods from CurseForge, and recognize mods already on the server |

## Installing a plugin

Pelican needs the plugin's folder name to match its id (`hytale-curseforge`).

**From the panel:** zip the plugin folder, then use **Import** on the plugin list in the admin area and click **Install**.

```bash
zip -r hytale-curseforge.zip hytale-curseforge
```

**By hand:** copy the folder into the panel's `plugins/` directory and run the installer.

```bash
cp -r hytale-curseforge /var/www/pelican/plugins/
```

```bash
cd /var/www/pelican && php artisan p:plugin:install
```

With Docker the plugins folder is `/var/www/html/plugins`: change the folder's owner to `www-data` and run the command with `docker compose exec panel php artisan p:plugin:install`.

See [Pelican's plugin documentation](https://pelican.dev/docs/panel/advanced/plugins/) for more.

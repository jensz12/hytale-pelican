<?php

return [
    // CurseForge API key from https://console.curseforge.com
    'api_key' => env('HYTALE_CURSEFORGE_API_KEY'),

    // Leave empty to look these up from the CurseForge API (game slug "hytale", class slug "mods").
    'game_id' => env('HYTALE_CURSEFORGE_GAME_ID'),
    'class_id' => env('HYTALE_CURSEFORGE_CLASS_ID'),

    // Folder, relative to the server's root, that mods are downloaded to. The Hytale egg runs the server from "Server".
    'mods_folder' => env('HYTALE_CURSEFORGE_MODS_FOLDER', 'Server/mods'),
];

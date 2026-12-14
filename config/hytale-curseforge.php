<?php

return [
    // CurseForge API key from https://console.curseforge.com
    'api_key' => env('HYTALE_CURSEFORGE_API_KEY'),

    // Folder, relative to the server's root, that holds the mods. The Hytale egg runs the server from "Server".
    'mods_folder' => env('HYTALE_CURSEFORGE_MODS_FOLDER', 'Server/mods'),

    // Files up to this size (MB) are read once to identify them on CurseForge.
    'max_fingerprint_size' => (int) env('HYTALE_CURSEFORGE_MAX_FINGERPRINT_SIZE', 64),

    // CurseForge ids of the game Hytale and its "Mods" class. Only change these if CurseForge does.
    'game_id' => (int) env('HYTALE_CURSEFORGE_GAME_ID', 70216),
    'class_id' => (int) env('HYTALE_CURSEFORGE_CLASS_ID', 9137),
];

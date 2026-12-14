<?php

return [
    'navigation' => [
        'browse' => 'Browse mods',
        'installed' => 'Installed mods',
    ],

    'titles' => [
        'browse' => 'Browse Hytale mods',
        'installed' => 'Installed Hytale mods',
    ],

    'settings' => [
        'api_key' => 'CurseForge API key',
        'api_key_help' => 'Create one at console.curseforge.com. It is stored in the panel\'s .env file.',
        'mods_folder' => 'Mods folder',
        'mods_folder_help' => 'Relative to the server\'s root. The Hytale egg runs the server from "Server", so mods go in "Server/mods".',
        'max_fingerprint_size' => 'Largest file to identify',
        'max_fingerprint_size_help' => 'To recognize mods in the mods folder, the panel reads each file once. Larger files are listed but not identified.',
        'game_id' => 'Hytale game ID on CurseForge',
        'class_id' => 'Mods class ID on CurseForge',
        'ids_help' => 'Only change this if CurseForge changes it.',
        'saved' => 'Settings saved',
    ],

    'page' => [
        'not_configured' => 'CurseForge is not set up yet',
        'not_configured_body' => 'An administrator has to add a CurseForge API key in the settings of the "Hytale Mod Browser" plugin (Admin → Plugins).',
        'search' => 'Search mods',
        'sort' => 'Sort by',
        'by_author' => 'by :author',
        'status' => 'Status',
        'update_available' => 'Update available',
        'up_to_date' => 'Up to date',
        'not_on_curseforge' => 'Not found on CurseForge',
        'no_results' => 'No mods found',
        'none_installed' => 'No mods are installed on this server',
        'open_folder' => 'Open :folder folder',
        'unknown' => 'Unknown',
        'restart_hint' => 'Restart the server to load it.',
        'distribution_disabled_hint' => 'The author only allows downloads through CurseForge. Download it there and upload it to the mods folder.',
    ],

    'sort' => [
        'relevance' => 'Relevance',
        'popularity' => 'Popularity',
        'downloads' => 'Downloads',
        'updated' => 'Recently updated',
        'newest' => 'Newest',
        'name' => 'Name',
    ],

    'table' => [
        'name' => 'Name',
        'author' => 'Author',
        'downloads' => 'Downloads',
        'date_created' => 'Created',
        'date_modified' => 'Updated',
        'categories' => 'Categories',
        'version' => 'Installed version',
        'latest_version' => 'Latest version',
        'size' => 'Size',
    ],

    'details' => [
        'description' => 'Description',
        'gallery' => 'Gallery',
        'versions' => 'Versions',
    ],

    'version' => [
        'summary' => ':type · :date',
        'file' => 'File',
        'game_versions' => 'Game versions',
        'release' => 'Release',
        'beta' => 'Beta',
        'alpha' => 'Alpha',
        'none' => 'No versions found',
    ],

    'actions' => [
        'details' => 'Details',
        'close' => 'Close',
        'install' => 'Install',
        'update' => 'Update',
        'update_all' => 'Update all (:count)',
        'installed' => 'Installed',
        'uninstall' => 'Delete',
        'manual_download' => 'Get on CurseForge',
        'open_curseforge' => 'View on CurseForge',
    ],

    'modals' => [
        'update_heading' => 'Update mod',
        'update_description' => 'Update :name from :old_version to :new_version?',
        'update_all_heading' => 'Update all mods',
        'uninstall_heading' => 'Delete mod',
        'uninstall_description' => 'Delete :name (:file) from the server?',
    ],

    'notifications' => [
        'install_success' => 'Mod installed',
        'install_success_body' => ':name (:version) was installed.',
        'install_failed' => 'Installation failed',
        'install_failed_body' => 'The mod could not be installed. Check the panel logs for details.',
        'update_success' => 'Mod updated',
        'update_success_body' => ':name was updated to :version.',
        'update_failed' => 'Update failed',
        'update_failed_body' => 'The mod could not be updated. Check the panel logs for details.',
        'uninstall_success' => 'Mod deleted',
        'uninstall_success_body' => ':name was removed. Restart the server to unload it.',
        'uninstall_failed' => 'Delete failed',
        'uninstall_failed_body' => 'The mod could not be removed. Check the panel logs for details.',
        'distribution_disabled' => 'Download not allowed',
        'distribution_disabled_body' => 'The author of :name only allows downloads through CurseForge. Download it from its CurseForge page and upload it to the mods folder.',
        'dependencies_missing' => 'Required mods missing',
        'dependencies_missing_body' => ':name also needs: :dependencies',
    ],
];

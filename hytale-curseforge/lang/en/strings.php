<?php

return [
    'navigation' => 'Mods',
    'title' => 'CurseForge Mods',

    'settings' => [
        'api_key' => 'CurseForge API key',
        'api_key_help' => 'Create one at console.curseforge.com. It is stored in the panel\'s .env file.',
        'mods_folder' => 'Mods folder',
        'mods_folder_help' => 'Relative to the server\'s root. The Hytale egg runs the server from "Server", so mods go in "Server/mods".',
        'game_id' => 'Hytale game ID',
        'class_id' => 'Mods class ID',
        'auto_help' => 'Leave empty to look it up from the CurseForge API.',
        'saved' => 'Settings saved',
    ],

    'page' => [
        'not_configured' => 'CurseForge is not set up yet',
        'not_configured_body' => 'An administrator has to add a CurseForge API key in the settings of the "Hytale CurseForge" plugin (Admin → Plugins).',
        'lookup_failed' => 'Could not find Hytale on CurseForge',
        'lookup_failed_body' => 'Check that the CurseForge API key is valid. You can also enter the game and class IDs in the plugin settings.',
        'mods_folder' => 'Mods folder',
        'installed' => 'Installed mods',
        'open_folder' => 'Open :folder folder',
        'unknown' => 'Unknown',
        'view_all' => 'All',
        'view_installed' => 'Installed',
        'mod_unavailable' => 'This mod is no longer available on CurseForge',
        'restart_hint' => 'Restart the server to load it.',
    ],

    'table' => [
        'name' => 'Name',
        'author' => 'Author',
        'downloads' => 'Downloads',
        'date_modified' => 'Updated',
    ],

    'version' => [
        'type' => 'Type',
        'released' => 'Released',
        'game_versions' => 'Game versions',
        'file' => 'File',
        'release' => 'Release',
        'beta' => 'Beta',
        'alpha' => 'Alpha',
    ],

    'actions' => [
        'versions' => 'Versions',
        'install' => 'Install',
        'install_latest' => 'Install latest version',
        'update' => 'Update',
        'installed' => 'Installed',
        'uninstall' => 'Uninstall',
        'manual_download' => 'Download on CurseForge',
    ],

    'modals' => [
        'update_heading' => 'Update mod',
        'update_description' => 'Update from :old_version to :new_version?',
        'uninstall_heading' => 'Uninstall mod',
        'uninstall_description' => 'Are you sure you want to remove :name from the server?',
    ],

    'notifications' => [
        'install_success' => 'Mod installed',
        'install_success_body' => ':name (:version) was installed.',
        'install_failed' => 'Installation failed',
        'install_failed_body' => 'The mod could not be installed. Check the panel logs for details.',
        'update_success' => 'Mod updated',
        'update_success_body' => 'Updated to :version.',
        'update_failed' => 'Update failed',
        'update_failed_body' => 'The mod could not be updated. Check the panel logs for details.',
        'uninstall_success' => 'Mod uninstalled',
        'uninstall_success_body' => ':name was removed.',
        'uninstall_partial' => 'Mod partly uninstalled',
        'uninstall_partial_body' => 'The file for :name was deleted, but the list of installed mods could not be updated.',
        'uninstall_failed' => 'Uninstall failed',
        'uninstall_failed_body' => 'The mod could not be removed. Check the panel logs for details.',
        'distribution_disabled' => 'Download not allowed',
        'distribution_disabled_body' => 'The author of :name only allows downloads through CurseForge. Download it from its CurseForge page and upload it to the mods folder.',
        'dependencies_missing' => 'Required mods missing',
        'dependencies_missing_body' => ':name needs these mods as well: :dependencies',
    ],
];

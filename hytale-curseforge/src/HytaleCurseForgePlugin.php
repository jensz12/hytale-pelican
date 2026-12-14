<?php

namespace Jensz12\HytaleCurseForge;

use App\Contracts\Plugins\HasPluginSettings;
use App\Traits\EnvironmentWriterTrait;
use Filament\Contracts\Plugin;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Panel;

class HytaleCurseForgePlugin implements HasPluginSettings, Plugin
{
    use EnvironmentWriterTrait;

    public function getId(): string
    {
        return 'hytale-curseforge';
    }

    public function register(Panel $panel): void
    {
        $id = str($panel->getId())->title();

        $panel->discoverPages(plugin_path($this->getId(), "src/Filament/$id/Pages"), "Jensz12\\HytaleCurseForge\\Filament\\$id\\Pages");
    }

    public function boot(Panel $panel): void {}

    public function getSettingsFormData(): array
    {
        return [
            'api_key' => config('hytale-curseforge.api_key'),
            'mods_folder' => config('hytale-curseforge.mods_folder'),
            'max_fingerprint_size' => config('hytale-curseforge.max_fingerprint_size'),
            'game_id' => config('hytale-curseforge.game_id'),
            'class_id' => config('hytale-curseforge.class_id'),
        ];
    }

    public function getSettingsForm(): array
    {
        return [
            TextInput::make('api_key')
                ->label(trans('hytale-curseforge::strings.settings.api_key'))
                ->helperText(trans('hytale-curseforge::strings.settings.api_key_help'))
                ->password()
                ->revealable()
                ->required(),
            TextInput::make('mods_folder')
                ->label(trans('hytale-curseforge::strings.settings.mods_folder'))
                ->helperText(trans('hytale-curseforge::strings.settings.mods_folder_help'))
                ->placeholder('Server/mods')
                ->required()
                ->regex('/^(?!.*\\.\\.)[A-Za-z0-9_\\-.\\/ ]+$/'),
            TextInput::make('max_fingerprint_size')
                ->label(trans('hytale-curseforge::strings.settings.max_fingerprint_size'))
                ->helperText(trans('hytale-curseforge::strings.settings.max_fingerprint_size_help'))
                ->integer()
                ->minValue(1)
                ->maxValue(512)
                ->suffix('MB')
                ->required(),
            TextInput::make('game_id')
                ->label(trans('hytale-curseforge::strings.settings.game_id'))
                ->helperText(trans('hytale-curseforge::strings.settings.ids_help'))
                ->integer()
                ->minValue(1)
                ->required(),
            TextInput::make('class_id')
                ->label(trans('hytale-curseforge::strings.settings.class_id'))
                ->helperText(trans('hytale-curseforge::strings.settings.ids_help'))
                ->integer()
                ->minValue(1)
                ->required(),
        ];
    }

    public function saveSettings(array $data): void
    {
        $this->writeToEnvironment([
            'HYTALE_CURSEFORGE_API_KEY' => $data['api_key'] ?? '',
            'HYTALE_CURSEFORGE_MODS_FOLDER' => trim($data['mods_folder'] ?? '', '/') ?: 'Server/mods',
            'HYTALE_CURSEFORGE_MAX_FINGERPRINT_SIZE' => (int) ($data['max_fingerprint_size'] ?? 64) ?: 64,
            'HYTALE_CURSEFORGE_GAME_ID' => (int) ($data['game_id'] ?? 70216) ?: 70216,
            'HYTALE_CURSEFORGE_CLASS_ID' => (int) ($data['class_id'] ?? 9137) ?: 9137,
        ]);

        Notification::make()
            ->title(trans('hytale-curseforge::strings.settings.saved'))
            ->success()
            ->send();
    }
}

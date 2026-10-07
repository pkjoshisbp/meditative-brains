<?php

namespace App\Services;

use Illuminate\Support\Collection;

class AzureVoiceCatalogService
{
    private Collection $voices;

    public function __construct()
    {
        $path = config_path('azure-voices.json');
        $this->voices = file_exists($path)
            ? collect(json_decode(file_get_contents($path), true) ?? [])
            : collect();
    }

    public function languages(): array
    {
        return $this->voices
            ->pluck('Locale')
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->toArray();
    }

    public function voicesForLanguage(string $language): Collection
    {
        return $this->voices
            ->filter(function (array $voice) use ($language) {
                if (($voice['Locale'] ?? '') === $language) {
                    return true;
                }

                return in_array($language, $voice['SecondaryLocaleList'] ?? [], true);
            })
            ->values();
    }

    public function speakerNamesForLanguage(string $language): array
    {
        return $this->voicesForLanguage($language)
            ->pluck('ShortName')
            ->filter()
            ->values()
            ->toArray();
    }

    public function metadata(string $language, string $speaker): array
    {
        $voice = $this->voicesForLanguage($language)
            ->firstWhere('ShortName', $speaker) ?? [];

        return [
            'styles' => array_values($voice['StyleList'] ?? []),
            'roles' => array_values($voice['RolePlayList'] ?? []),
            'personalities' => array_values($voice['VoiceTag']['VoicePersonalities'] ?? []),
            'scenarios' => array_values($voice['VoiceTag']['TailoredScenarios'] ?? []),
            'voice_type' => $voice['VoiceType'] ?? null,
            'display_name' => $voice['DisplayName'] ?? ($voice['LocalName'] ?? $speaker),
        ];
    }
}

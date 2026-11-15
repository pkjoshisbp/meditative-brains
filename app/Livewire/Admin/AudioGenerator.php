<?php

namespace App\Livewire\Admin;

use App\Models\TtsAudioClip;
use App\Services\TtsAudioGeneratorService;
use App\Services\AzureVoiceCatalogService;
use App\Services\ElevenLabsTtsService;
use Illuminate\Support\Facades\Log;
use Livewire\Component;

class AudioGenerator extends Component
{
    public string $category = '';
    public string $language = 'en-US';
    public string $speaker = 'en-US-AriaNeural';
    public string $engine = 'azure';
    public string $elevenModel = 'eleven_multilingual_v2';
    public array $elevenVoices = [];
    public string $elevenVoiceId = '';
    public string $elevenLanguage = 'hi-IN';
    public string $elevenAccent = '';
    public array $elevenAccents = [];
    public array $filteredElevenVoices = [];
    public float $elevenStability = 0.55;
    public float $elevenSimilarity = 0.75;
    public string $audioText = '';

    public string $speakerStyle = '';
    public string $speakerPersonality = '';
    public string $expressionStyle = '';

    public string $prosodyRate = 'medium';
    public string $prosodyPitch = 'medium';
    public string $prosodyVolume = 'medium';
    public string $customRate = '';
    public string $customPitch = '';
    public string $customVolume = '';

    public array $languages = [];
    public array $speakers = [];
    public array $availableStyles = [];
    public array $availableRoles = [];
    public array $voicePersonalities = [];
    public array $tailoredScenarios = [];

    public bool $isGenerating = false;
    public ?array $generationResult = null;

    protected function rules(): array
    {
        return [
            'category' => 'nullable|string|max:190',
            'audioText' => 'required|string|min:1',
            'language' => 'required|string|max:30',
            'speaker' => 'required|string|max:190',
            'engine' => 'required|in:azure,vits,elevenlabs',
            'elevenModel' => 'required_if:engine,elevenlabs|in:eleven_multilingual_v2,eleven_v3,eleven_flash_v2_5,eleven_v4,eleven_v4_turbo',
            'elevenVoiceId' => 'required_if:engine,elevenlabs|string|max:190',
            'elevenLanguage' => 'required_if:engine,elevenlabs|string|in:hi-IN,en-US,en-IN,ta-IN,te-IN,bn-IN,gu-IN,mr-IN,kn-IN,ml-IN,pa-IN,or-IN,fr-FR,es-ES,de-DE',
            'elevenAccent' => 'nullable|string|max:80',
            'elevenStability' => 'numeric|between:0,1',
            'elevenSimilarity' => 'numeric|between:0,1',
        ];
    }

    public function mount(): void
    {
        $this->loadVoices();
    }

    private function loadVoices(): void
    {
        $catalog = app(AzureVoiceCatalogService::class);
        $this->languages = $catalog->languages();

        if (!in_array($this->language, $this->languages, true) && !empty($this->languages)) {
            $this->language = $this->languages[0];
        }

        $this->refreshSpeakers();
    }

    private function refreshSpeakers(): void
    {
        $catalog = app(AzureVoiceCatalogService::class);
        $this->speakers = $catalog->speakerNamesForLanguage($this->language);

        if (!in_array($this->speaker, $this->speakers, true) && !empty($this->speakers)) {
            $this->speaker = $this->speakers[0];
        }

        $this->refreshVoiceMetadata();
    }

    private function refreshVoiceMetadata(): void
    {
        $meta = app(AzureVoiceCatalogService::class)->metadata($this->language, $this->speaker);

        $this->availableStyles = $meta['styles'];
        if (!in_array($this->speakerStyle, $this->availableStyles, true)) {
            $this->speakerStyle = '';
        }

        // Azure RolePlayList contains actual selectable SSML roles.
        $this->availableRoles = $meta['roles'];
        if (!in_array($this->speakerPersonality, $this->availableRoles, true)) {
            $this->speakerPersonality = '';
        }

        // These are descriptive metadata only, not selectable express-as controls.
        $this->voicePersonalities = $meta['personalities'];
        $this->tailoredScenarios = $meta['scenarios'];

        // Legacy field is no longer exposed as a selector.
        $this->expressionStyle = '';
    }

    public function updatedEngine(): void
    {
        if ($this->engine === 'elevenlabs') {
            $this->speakerStyle = '';
            $this->speakerPersonality = '';
            $this->elevenVoices = app(ElevenLabsTtsService::class)->voices();
            $this->refreshElevenFilters();
        }
    }

    private function refreshElevenFilters(): void
    {
        $languageCode = strtolower(explode('-', $this->elevenLanguage)[0]);
        $native = array_values(array_filter($this->elevenVoices, fn ($v) => ($v['language'] ?? '') === $languageCode));
        // Voices can speak multiple languages; retain access if none is tagged as native.
        $pool = $native ?: $this->elevenVoices;
        usort($pool, fn ($a, $b) =>
            (($a['accent'] ?? '') === 'standard' ? 0 : 1) <=> (($b['accent'] ?? '') === 'standard' ? 0 : 1)
        );
        $this->elevenAccents = array_values(array_unique(array_filter(array_column($pool, 'accent'))));
        sort($this->elevenAccents);
        if ($this->elevenAccent && !in_array($this->elevenAccent, $this->elevenAccents, true)) {
            $this->elevenAccent = '';
        }
        $this->filteredElevenVoices = array_values(array_filter($pool, fn ($v) =>
            $this->elevenAccent === '' || ($v['accent'] ?? '') === $this->elevenAccent
        ));
        if (!in_array($this->elevenVoiceId, array_column($this->filteredElevenVoices, 'voice_id'), true)) {
            $this->elevenVoiceId = (string) ($this->filteredElevenVoices[0]['voice_id'] ?? '');
        }
    }

    public function updatedElevenLanguage(): void
    {
        $this->elevenAccent = '';
        $this->refreshElevenFilters();
    }

    public function updatedElevenAccent(): void
    {
        $this->refreshElevenFilters();
    }

    public function updatedLanguage(): void
    {
        $this->refreshSpeakers();
    }

    public function updatedSpeaker(): void
    {
        $this->refreshVoiceMetadata();
    }

    private function resolvedRate(): string
    {
        return $this->prosodyRate === 'custom' && trim($this->customRate) !== ''
            ? trim($this->customRate)
            : $this->prosodyRate;
    }

    private function resolvedPitch(): string
    {
        return $this->prosodyPitch === 'custom' && trim($this->customPitch) !== ''
            ? trim($this->customPitch)
            : $this->prosodyPitch;
    }

    private function resolvedVolume(): string
    {
        return $this->prosodyVolume === 'custom' && trim($this->customVolume) !== ''
            ? trim($this->customVolume)
            : $this->prosodyVolume;
    }

    public function generateAudio(): void
    {
        $this->validate();

        $this->isGenerating = true;
        $this->generationResult = null;

        try {
            $text = trim($this->audioText);
            $options = [
                'engine' => $this->engine,
                'language' => $this->engine === 'elevenlabs' ? $this->elevenLanguage : $this->language,
                'speaker' => $this->engine === 'elevenlabs' ? $this->elevenVoiceId : $this->speaker,
                'model' => $this->engine === 'elevenlabs' ? $this->elevenModel : null,
                'stability' => $this->engine === 'elevenlabs' ? $this->elevenStability : null,
                'similarity' => $this->engine === 'elevenlabs' ? $this->elevenSimilarity : null,
                'speakerStyle' => $this->speakerStyle ?: null,
                'speakerPersonality' => $this->speakerPersonality ?: null,
                'prosodyRate' => $this->resolvedRate(),
                'prosodyPitch' => $this->resolvedPitch(),
                'prosodyVolume' => $this->resolvedVolume(),
                'category' => trim($this->category) ?: 'custom-audio',
                'forceRegenerate' => true,
            ];

            $result = app(TtsAudioGeneratorService::class)->generateForMessage($text, $options);

            $clip = TtsAudioClip::create([
                'category' => trim($this->category) ?: null,
                'text_content' => $text,
                'engine' => $this->engine,
                'language' => $this->engine === 'elevenlabs' ? $this->elevenLanguage : $this->language,
                'speaker' => $this->engine === 'elevenlabs' ? $this->elevenVoiceId : $this->speaker,
                'speaker_style' => $this->speakerStyle ?: null,
                'speaker_personality' => $this->speakerPersonality ?: null,
                'expression_style' => null,
                'prosody_rate' => $this->resolvedRate(),
                'prosody_pitch' => $this->resolvedPitch(),
                'prosody_volume' => $this->resolvedVolume(),
                'audio_path' => $result['relativePath'] ?? null,
                'audio_url' => $result['audioUrl'] ?? null,
            ]);

            $this->generationResult = [
                'id' => $clip->id,
                'audioUrl' => $result['audioUrl'] ?? null,
                'relativePath' => $result['relativePath'] ?? null,
            ];

            session()->flash('success', 'Audio generated and saved successfully.');
        } catch (\Throwable $e) {
            Log::error('Custom audio generation failed', [
                'error' => $e->getMessage(),
                'language' => $this->language,
                'speaker' => $this->speaker,
            ]);
            session()->flash('error', 'Error generating audio: ' . $e->getMessage());
        } finally {
            $this->isGenerating = false;
        }
    }


    public function deleteClip(int $clipId): void
    {
        $clip = TtsAudioClip::findOrFail($clipId);
        $relative = ltrim((string) $clip->audio_path, '/');

        if ($relative !== '' && str_starts_with($relative, 'audio-cache/')) {
            $otherReferences = TtsAudioClip::where('audio_path', $clip->audio_path)
                ->where('id', '!=', $clip->id)
                ->exists();

            if (!$otherReferences) {
                $path = storage_path('app/' . $relative);
                if (is_file($path)) {
                    @unlink($path);
                }
            }
        }

        $clip->delete();

        if (($this->generationResult['id'] ?? null) === $clipId) {
            $this->generationResult = null;
        }

        session()->flash('success', 'Generated audio deleted.');
    }

    public function resetForm(): void
    {
        $this->category = '';
        $this->audioText = '';
        $this->engine = 'azure';
        $this->elevenModel = 'eleven_multilingual_v2';
        $this->elevenVoiceId = '';
        $this->elevenVoices = [];
        $this->filteredElevenVoices = [];
        $this->elevenLanguage = 'hi-IN';
        $this->elevenAccent = '';
        $this->elevenAccents = [];
        $this->elevenStability = 0.55;
        $this->elevenSimilarity = 0.75;
        $this->language = 'en-US';
        $this->speaker = 'en-US-AriaNeural';
        $this->speakerStyle = '';
        $this->speakerPersonality = '';
        $this->expressionStyle = '';
        $this->prosodyRate = 'medium';
        $this->prosodyPitch = 'medium';
        $this->prosodyVolume = 'medium';
        $this->customRate = '';
        $this->customPitch = '';
        $this->customVolume = '';
        $this->generationResult = null;
        $this->loadVoices();
    }

    public function render()
    {
        $clips = TtsAudioClip::query()
            ->latest()
            ->take(50)
            ->get();

        return view('livewire.admin.audio-generator', [
            'clips' => $clips,
        ])
            ->extends('adminlte::page')
            ->section('content');
    }
}

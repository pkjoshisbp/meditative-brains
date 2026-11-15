<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;

class ElevenLabsTtsService
{
    private function key(): string
    {
        return trim((string) config('services.elevenlabs.api_key', ''));
    }

    public function voices(): array
    {
        if ($this->key() === '') {
            return [];
        }

        try {
            $response = Http::withHeaders(['xi-api-key' => $this->key()])
                ->timeout(15)->get('https://api.elevenlabs.io/v1/voices');

            if (!$response->successful()) {
                Log::warning('ElevenLabs voice list unavailable', ['status' => $response->status()]);
                return [];
            }

            return array_values(array_map(
                fn ($voice) => [
                    'voice_id' => (string) $voice['voice_id'],
                    'name' => (string) ($voice['name'] ?? $voice['voice_id']),
                    'language' => strtolower((string) ($voice['labels']['language'] ?? '')),
                    'accent' => strtolower((string) ($voice['labels']['accent'] ?? '')),
                    'gender' => strtolower((string) ($voice['labels']['gender'] ?? '')),
                ],
                array_filter($response->json('voices') ?? [], fn ($v) => !empty($v['voice_id']))
            ));
        } catch (\Throwable $e) {
            Log::warning('ElevenLabs voice list failed', ['error' => $e->getMessage()]);
            return [];
        }
    }

    /**
     * ElevenLabs accepts plain text / supported model-specific tags, not Azure SSML.
     * Preserve readable paragraphs and convert app-specific pause markers to punctuation.
     */
    public function prepareText(string $text): string
    {
        $text = preg_replace('/<(?:break|pause)\b[^>]*\/?\s*>/iu', '… ', $text);
        $text = preg_replace('/\[(?:pause|silence):\d+\]/iu', '… ', $text);
        $text = preg_replace('/\[(?:rate|pitch|volume|personality):[^\]]+\]/iu', '', $text);
        $text = preg_replace('/\[\/(?:rate|pitch|volume|personality)\]/iu', '', $text);
        $text = preg_replace('/<\/?(?:speak|voice|prosody|lang|emphasis|mstts:express-as)\b[^>]*>/iu', '', $text);
        $text = preg_replace('/<\?xml[^>]*\?>/iu', '', $text);
        $text = str_replace(['**', '*'], '', $text);

        return trim(html_entity_decode($text, ENT_QUOTES | ENT_XML1, 'UTF-8'));
    }

    public function generate(string $text, string $absolutePath, array $options): void
    {
        if ($this->key() === '') {
            throw new \RuntimeException('ElevenLabs API key is not configured. Set ELEVENLABS_API_KEY on the server.');
        }

        $voiceId = trim((string) ($options['speaker'] ?? ''));
        if (!preg_match('/^[a-zA-Z0-9_-]{8,100}$/', $voiceId)) {
            throw new \InvalidArgumentException('Choose a valid ElevenLabs voice ID.');
        }

        $model = (string) ($options['model'] ?? config('services.elevenlabs.default_model'));
        $allowed = ['eleven_multilingual_v2', 'eleven_v3', 'eleven_flash_v2_5', 'eleven_v4', 'eleven_v4_turbo'];
        if (!in_array($model, $allowed, true)) {
            throw new \InvalidArgumentException('Unsupported ElevenLabs model.');
        }

        $prepared = $this->prepareText($text);
        if ($prepared === '') {
            throw new \InvalidArgumentException('No speech text remains after removing Azure markup.');
        }

        $limits = ['eleven_multilingual_v2' => 10000, 'eleven_v3' => 5000, 'eleven_flash_v2_5' => 40000, 'eleven_v4' => 10000, 'eleven_v4_turbo' => 10000];
        if (mb_strlen($prepared) > $limits[$model]) {
            throw new \InvalidArgumentException('Text exceeds the selected ElevenLabs model limit; split it into shorter sections.');
        }

        $rate = (string) ($options['prosodyRate'] ?? 'medium');
        $speed = match ($rate) {
            'x-slow' => 0.7, 'slow' => 0.85, 'fast' => 1.15, 'x-fast' => 1.2,
            default => preg_match('/^\d+(?:\.\d+)?%$/', $rate)
                ? max(0.7, min(1.2, (float) $rate / 100)) : 1.0,
        };

        $payload = [
            'text' => $prepared,
            'model_id' => $model,
            'voice_settings' => [
                'stability' => max(0, min(1, (float) ($options['stability'] ?? 0.55))),
                'similarity_boost' => max(0, min(1, (float) ($options['similarity'] ?? 0.75))),
                'speed' => $speed,
            ],
        ];

        // Multilingual v2 detects language itself and does not accept language_code.
        if ($model !== 'eleven_multilingual_v2') {
            $payload['language_code'] = strtolower(explode('-', (string) ($options['language'] ?? 'hi-IN'))[0]);
        }

        $response = Http::withHeaders([
            'xi-api-key' => $this->key(),
            'Accept' => 'audio/mpeg',
        ])->timeout(180)->post('https://api.elevenlabs.io/v1/text-to-speech/' . $voiceId . '?output_format=mp3_44100_192', $payload);

        if (!$response->successful()) {
            Log::warning('ElevenLabs synthesis failed', ['status' => $response->status(), 'message' => mb_substr($response->body(), 0, 500)]);
            if ($response->status() === 402 && $response->json('detail.code') === 'paid_plan_required') {
                throw new \RuntimeException('ElevenLabs requires a paid subscription to generate library voices through the API. Upgrade your ElevenLabs plan and retry.');
            }
            throw new \RuntimeException('ElevenLabs synthesis failed (HTTP ' . $response->status() . '). Check API key, voice/model access, and usage balance.');
        }

        if (strlen($response->body()) < 100) {
            throw new \RuntimeException('ElevenLabs returned empty audio.');
        }

        $tempMp3 = $absolutePath . '.mp3';
        file_put_contents($tempMp3, $response->body());
        try {
            $process = new Process(['ffmpeg', '-y', '-i', $tempMp3, '-ar', '48000', '-ac', '1', '-c:a', 'aac', '-b:a', '192k', '-movflags', '+faststart', $absolutePath]);
            $process->setTimeout(120);
            $process->run();
            if (!$process->isSuccessful() || !is_file($absolutePath) || filesize($absolutePath) === 0) {
                throw new \RuntimeException('ElevenLabs audio conversion failed: ' . $process->getErrorOutput());
            }
        } finally {
            @unlink($tempMp3);
        }
    }
}

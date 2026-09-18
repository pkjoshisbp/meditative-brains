<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

class SoundscapeLayerGenerator
{
    public function generate(array $attributes, int $durationSeconds): array
    {
        $slug = Str::slug((string) $attributes['slug']);
        $relativePath = $this->relativePath($attributes['type'], $slug);
        $destination = Storage::disk('local')->path($relativePath);
        $this->ensureDirectory(dirname($destination));
        $temporaryPath = dirname($destination).'/'.$slug.'.tmp.m4a';

        $process = new Process($this->generationCommand($attributes, $durationSeconds, $temporaryPath));
        $process->setTimeout((float) config('soundscapes.generation_timeout_seconds', 120));

        try {
            $process->mustRun();
            $this->finalize($temporaryPath, $destination);
        } finally {
            if (is_file($temporaryPath)) {
                @unlink($temporaryPath);
            }
        }

        return $this->metadata($relativePath);
    }

    public function normaliseUpload(UploadedFile $upload, string $type, string $slug): array
    {
        $slug = Str::slug($slug);
        $relativePath = $this->relativePath($type, $slug);
        $destination = Storage::disk('local')->path($relativePath);
        $this->ensureDirectory(dirname($destination));
        $temporaryPath = dirname($destination).'/'.$slug.'.tmp.m4a';

        $command = [
            (string) config('soundscapes.ffmpeg_binary', 'ffmpeg'),
            '-y', '-hide_banner', '-loglevel', 'error',
            '-i', $upload->getRealPath(),
            '-vn', '-t', '120', '-ac', '1', '-ar', '44100',
            '-c:a', 'aac', '-b:a', '64k', '-movflags', '+faststart',
            $temporaryPath,
        ];
        $process = new Process($command);
        $process->setTimeout((float) config('soundscapes.generation_timeout_seconds', 120));

        try {
            $process->mustRun();
            $this->finalize($temporaryPath, $destination);
        } finally {
            if (is_file($temporaryPath)) {
                @unlink($temporaryPath);
            }
        }

        return $this->metadata($relativePath);
    }

    public function commonDefinitions(): array
    {
        $config = config('soundscapes.common_library', []);
        $carrier = (float) ($config['carrier_hz'] ?? 200);
        $definitions = [];
        $sort = 0;

        foreach ($config['isochronic_beat_hz'] ?? [] as $beat) {
            $label = $this->frequencyLabel($beat);
            $definitions[] = [
                'type' => 'isochronic',
                'name' => "Isochronic {$label} Hz",
                'slug' => "isochronic-{$label}hz",
                'description' => "Pulsed {$carrier} Hz carrier with a {$label} Hz beat; intended for low-volume local mixing.",
                'beat_hz' => (float) $beat,
                'carrier_hz' => $carrier,
                'default_volume' => 0.08,
                'is_core' => true,
                'sort_order' => ++$sort,
            ];
        }

        foreach ($config['monaural_beat_hz'] ?? [] as $beat) {
            $label = $this->frequencyLabel($beat);
            $upper = $this->frequencyLabel($carrier + (float) $beat);
            $definitions[] = [
                'type' => 'monaural',
                'name' => "Monaural {$label} Hz Beat",
                'slug' => "monaural-{$label}hz",
                'description' => "Combined {$carrier} Hz and {$upper} Hz tones producing a {$label} Hz monaural beat.",
                'beat_hz' => (float) $beat,
                'carrier_hz' => $carrier,
                'default_volume' => 0.06,
                'is_core' => true,
                'sort_order' => ++$sort,
            ];
        }

        foreach ($config['solfeggio_frequency_hz'] ?? [] as $frequency) {
            $label = $this->frequencyLabel($frequency);
            $definitions[] = [
                'type' => 'solfeggio',
                'name' => "Solfeggio {$label} Hz",
                'slug' => "solfeggio-{$label}hz",
                'description' => "Pure {$label} Hz tone for optional low-volume local mixing.",
                'frequency_hz' => (float) $frequency,
                'default_volume' => 0.05,
                'is_core' => true,
                'sort_order' => ++$sort,
            ];
        }

        foreach ($config['noise_colors'] ?? [] as $color) {
            $definitions[] = [
                'type' => 'noise',
                'name' => Str::headline($color).' Noise',
                'slug' => Str::slug($color.'-noise'),
                'description' => Str::headline($color).' noise loop for optional local mixing.',
                'noise_color' => $color,
                'default_volume' => 0.08,
                'is_core' => true,
                'sort_order' => ++$sort,
            ];
        }

        return $definitions;
    }

    private function generationCommand(array $attributes, int $durationSeconds, string $destination): array
    {
        $durationSeconds = max(10, min($durationSeconds, 120));
        $ffmpeg = (string) config('soundscapes.ffmpeg_binary', 'ffmpeg');
        $type = $attributes['type'];
        $command = [$ffmpeg, '-y', '-hide_banner', '-loglevel', 'error'];

        if ($type === 'isochronic') {
            $carrier = $this->decimal($attributes['carrier_hz']);
            $beat = $this->decimal($attributes['beat_hz']);
            array_push(
                $command,
                '-f', 'lavfi', '-i', "sine=frequency={$carrier}:sample_rate=44100:duration={$durationSeconds}",
                '-af', "volume='5.6*abs(sin(PI*{$beat}*t))':eval=frame",
            );
        } elseif ($type === 'monaural') {
            $carrier = (float) $attributes['carrier_hz'];
            $upper = $carrier + (float) $attributes['beat_hz'];
            array_push(
                $command,
                '-f', 'lavfi', '-i', 'sine=frequency='.$this->decimal($carrier).":sample_rate=44100:duration={$durationSeconds}",
                '-f', 'lavfi', '-i', 'sine=frequency='.$this->decimal($upper).":sample_rate=44100:duration={$durationSeconds}",
                '-filter_complex', '[0:a][1:a]amix=inputs=2:normalize=0,volume=2.8[out]',
                '-map', '[out]',
            );
        } elseif ($type === 'solfeggio') {
            $frequency = $this->decimal($attributes['frequency_hz']);
            array_push(
                $command,
                '-f', 'lavfi', '-i', "sine=frequency={$frequency}:sample_rate=44100:duration={$durationSeconds}",
                '-af', 'volume=5.6',
            );
        } elseif ($type === 'noise') {
            $color = (string) $attributes['noise_color'];
            array_push(
                $command,
                '-f', 'lavfi', '-i', "anoisesrc=color={$color}:amplitude=0.7:sample_rate=44100:duration={$durationSeconds}",
            );
        } else {
            throw new \InvalidArgumentException("Unsupported sound layer type: {$type}");
        }

        array_push(
            $command,
            '-t', (string) $durationSeconds,
            '-ac', '1', '-ar', '44100',
            '-c:a', 'aac', '-b:a', '64k', '-movflags', '+faststart',
            $destination,
        );

        return $command;
    }

    private function metadata(string $relativePath): array
    {
        $absolutePath = Storage::disk('local')->path($relativePath);
        $probe = new Process([
            (string) config('soundscapes.ffprobe_binary', 'ffprobe'),
            '-v', 'error', '-show_entries', 'format=duration',
            '-of', 'default=noprint_wrappers=1:nokey=1',
            $absolutePath,
        ]);
        $probe->setTimeout(15);
        $probe->mustRun();

        return [
            'file_path' => $relativePath,
            'format' => 'm4a',
            'mime_type' => 'audio/mp4',
            'duration_ms' => (int) round(((float) trim($probe->getOutput())) * 1000),
            'size_bytes' => filesize($absolutePath),
            'sha256' => hash_file('sha256', $absolutePath),
        ];
    }

    private function relativePath(string $type, string $slug): string
    {
        $directory = trim((string) config('soundscapes.layer_directory', 'soundscapes/layers'), '/');

        return "{$directory}/{$type}/{$slug}.m4a";
    }

    private function finalize(string $temporaryPath, string $destination): void
    {
        if (! is_file($temporaryPath) || filesize($temporaryPath) === 0) {
            throw new \RuntimeException('FFmpeg completed without producing a layer track.');
        }
        if (! rename($temporaryPath, $destination)) {
            throw new \RuntimeException('Unable to finalize the generated layer track.');
        }
    }

    private function ensureDirectory(string $directory): void
    {
        if (! is_dir($directory) && ! mkdir($directory, 0775, true) && ! is_dir($directory)) {
            throw new \RuntimeException("Unable to create sound layer directory: {$directory}");
        }
    }

    private function decimal(mixed $value): string
    {
        return rtrim(rtrim(number_format((float) $value, 3, '.', ''), '0'), '.') ?: '0';
    }

    private function frequencyLabel(mixed $frequency): string
    {
        return str_replace('.', '-', $this->decimal($frequency));
    }
}

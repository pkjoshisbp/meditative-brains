<?php

namespace App\Services;

use App\Models\TtsAudiobookChapter;
use Illuminate\Support\Facades\Log;

/** Builds spoken-text timing from the exact chunks and pauses used to compile audio. */
class AudiobookSpeechTimelineService
{
    public function generate(TtsAudiobookChapter $chapter, array $manifest): bool
    {
        if ($manifest === []) return false;
        $entries = [];
        $elapsedMs = 0.0;
        $durations = [];
        foreach ($manifest as $segment) {
            $speech = trim((string) ($segment['speech_text'] ?? ''));
            $path = trim((string) ($segment['audio_path'] ?? ''));
            $seconds = 0.0;
            if ($path !== '') {
                $absolute = storage_path('app/'.ltrim($path, '/'));
                if (!is_file($absolute)) return false;
                if (!isset($durations[$path])) {
                    $command = 'ffprobe -v error -show_entries format=duration -of default=noprint_wrappers=1:nokey=1 '
                        .escapeshellarg($absolute).' 2>/dev/null';
                    $result = trim((string) shell_exec($command));
                    if (!is_numeric($result) || (float) $result <= 0) return false;
                    $durations[$path] = (float) $result;
                }
                $seconds = $durations[$path];
            } elseif ($speech !== '') {
                return false;
            }
            $startMs = (int) round($elapsedMs);
            $elapsedMs += $seconds * 1000 + max(0,
                (int) ($segment['trailing_silence_ms'] ?? 0)
                - (int) ($segment['audio_trailing_silence_ms'] ?? 0));
            if ($speech !== '') {
                $entries[] = [
                    'start_ms' => $startMs,
                    'end_ms' => (int) round($elapsedMs),
                    'text' => $speech,
                ];
            }
        }
        if (!$entries) return false;
        $directory = storage_path('app/audiobook-speech-timelines');
        if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) return false;
        $destination = $directory.'/'.$chapter->id.'.json';
        $payload = json_encode([
            'manifest_hash' => hash('sha256', json_encode($manifest)),
            'duration_ms' => (int) round($elapsedMs),
            'segments' => $entries,
        ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($payload === false) return false;
        $temp = tempnam($directory, 'timeline-');
        if ($temp === false) return false;
        try {
            if (file_put_contents($temp, $payload, LOCK_EX) === false) return false;
            return rename($temp, $destination);
        } finally {
            if (is_file($temp)) @unlink($temp);
        }
    }
}

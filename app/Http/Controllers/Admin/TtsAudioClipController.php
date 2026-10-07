<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TtsAudioClip;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TtsAudioClipController extends Controller
{
    public function stream(TtsAudioClip $clip): BinaryFileResponse
    {
        $path = $this->resolvePath($clip);

        return response()->file($path, [
            'Content-Type' => 'audio/mp4',
            'Content-Disposition' => 'inline; filename="' . $this->downloadName($clip) . '"',
            'Accept-Ranges' => 'bytes',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    public function download(TtsAudioClip $clip): BinaryFileResponse
    {
        $path = $this->resolvePath($clip);

        return response()->download($path, $this->downloadName($clip), [
            'Content-Type' => 'audio/mp4',
        ]);
    }

    private function resolvePath(TtsAudioClip $clip): string
    {
        $relative = ltrim((string) $clip->audio_path, '/');

        if ($relative === '' || !str_starts_with($relative, 'audio-cache/')) {
            abort(404);
        }

        $path = storage_path('app/' . $relative);

        if (!is_file($path)) {
            abort(404, 'Audio file not found.');
        }

        return $path;
    }

    private function downloadName(TtsAudioClip $clip): string
    {
        $label = trim((string) $clip->category) ?: 'custom-audio';
        $label = preg_replace('/[^a-zA-Z0-9_-]+/', '-', $label);
        $label = trim($label, '-_') ?: 'custom-audio';

        return $label . '-' . $clip->id . '.m4a';
    }
}

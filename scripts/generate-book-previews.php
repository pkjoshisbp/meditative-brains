<?php

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$security = app(App\Services\AudioSecurityService::class);

foreach ([1, 18] as $id) {
    $book = App\Models\TtsAudiobook::with('chapters')->findOrFail($id);
    $chapter = $book->resolvePreviewChapter();
    if (!$chapter?->audio_path || !Illuminate\Support\Facades\Storage::disk('local')->exists($chapter->audio_path)) {
        throw new RuntimeException("No preview source for audiobook {$id}");
    }
    $input = tempnam(sys_get_temp_dir(), 'mf_source_');
    $output = tempnam(sys_get_temp_dir(), 'mf_sample_').'.mp3';
    try {
        file_put_contents($input, $security->decryptAudio($chapter->audio_path));
        chmod($input, 0600);
        $cmd = '/usr/bin/ffmpeg -nostdin -hide_banner -loglevel error -y -i '
            .escapeshellarg($input).' -t 150 -vn -acodec libmp3lame -b:a 128k '
            .escapeshellarg($output).' 2>&1';
        exec($cmd, $logs, $code);
        if ($code !== 0 || !is_file($output) || filesize($output) < 10000) {
            throw new RuntimeException("ffmpeg failed for {$id}: ".implode("\n", $logs));
        }
        $encrypted = $security->encryptAndStore($output, 'practicing-happiness-preview-'.$id.'.enc');
        $book->preview_audio_path = $encrypted;
        $book->save();
        echo "Audiobook {$id}: ".round(filesize($output)/1024)." KB, 150 second preview\n";
    } finally {
        if (is_file($input)) unlink($input);
        if (is_file($output)) unlink($output);
    }
}

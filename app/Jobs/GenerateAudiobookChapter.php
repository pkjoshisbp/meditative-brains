<?php

namespace App\Jobs;

use App\Models\TtsAudiobook;
use App\Models\TtsAudiobookChapter;
use App\Services\AudiobookChapterChunkService;
use App\WebSocket\TtsWebSocketServer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class GenerateAudiobookChapter implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 3600;
    public int $tries = 1;
    public bool $failOnTimeout = true;

    public function __construct(
        public int $bookId,
        public int $chapterId,
        public array $voiceOptions,
        public bool $force = false,
    ) {
        $this->onConnection('audiobook');
        $this->onQueue('audiobook');
    }

    public function handle(AudiobookChapterChunkService $chunks): void
    {
        $book = TtsAudiobook::findOrFail($this->bookId);
        $chapter = TtsAudiobookChapter::where('audiobook_id', $book->id)
            ->findOrFail($this->chapterId);

        $chapter->update(['status' => 'generating']);
        $forceNumbers = $this->force
            ? range(1, max(count($chapter->chunk_manifest ?? []), 1))
            : [];

        $chunks->generateChapterAudio($book, $chapter, $this->voiceOptions, $forceNumbers);
        $book->touch();
        TtsWebSocketServer::touchCatalogVersion($book->language, 'audiobook.chapter.updated');
    }

    public function failed(?\Throwable $exception): void
    {
        TtsAudiobookChapter::where('id', $this->chapterId)
            ->where('audiobook_id', $this->bookId)
            ->update(['status' => 'error']);

        Log::error('Audiobook queued chapter generation failed', [
            'book_id' => $this->bookId,
            'chapter_id' => $this->chapterId,
            'message' => $exception?->getMessage(),
        ]);
    }
}

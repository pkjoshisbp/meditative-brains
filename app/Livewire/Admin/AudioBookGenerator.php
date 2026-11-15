<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\WithFileUploads;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use App\Models\TtsAudiobook;
use App\Models\TtsAudiobookChapter;
use App\Jobs\GenerateAudiobookChapter;
use App\Services\AudiobookChapterChunkService;
use App\Services\AudiobookCollectionGrouping;
use App\Services\BackgroundMusicService;
use App\Services\TtsAudioGeneratorService;
use App\Services\AudioSecurityService;
use App\Services\AzureVoiceCatalogService;
use App\Services\ElevenLabsTtsService;
use App\WebSocket\TtsWebSocketServer;

class AudioBookGenerator extends Component
{
    use WithFileUploads;

    // Book metadata
    public string $bookTitle  = 'Practicing Happiness';
    public string $bookAuthor = 'Pawan Joshi';
    public string $variantName = '';
    public string $publicSpeakerName = '';

    /**
     * All chapters. Each item:
     *   id           int
     *   title        string
     *   plain_content string
     *   ssml_content  string
     *   status        pending|generating|done|error
     *   audio_url     string|null
     *   error         string|null
     */
    public array $chapters = [];

    // Which chapter is open in the editor
    public ?int $activeChapterId = null;
    public bool $lazySavedChapters = false;
    public string $editorDraftToken = '';

    // Editor tab: 'plain' or 'ssml'
    public string $activeTab = 'ssml';

    // ── Voice settings ──────────────────────────────────────────────
    public string $engine      = 'azure';
    public string $language    = 'en-IN';
    public string $speaker     = 'en-GB-AdaMultilingualNeural';
    public string $speakerStyle = '';
    public string $speakerPersonality = '';
    public string $elevenModel = 'eleven_multilingual_v2';
    public float $elevenStability = 0.55;
    public float $elevenSimilarity = 0.75;
    public string $elevenAccent = '';
    public array $elevenVoices = [];
    public array $filteredElevenVoices = [];
    public array $elevenAccents = [];
    public string $prosodyRate  = 'medium';
    public string $prosodyPitch = 'medium';
    public string $prosodyVolume = 'medium';
    // Custom values for rate/pitch/volume when set to 'custom'
    public string $customRate  = '';
    public string $customPitch = '';
    public string $customVolume = '';

    // ── Runtime state ────────────────────────────────────────────────
    public ?int   $generatingChapterId = null;
    public string $importStatus        = '';   // "success:msg" or "error:msg"
    public string $chapterSaveStatus   = '';   // "success:ID" or "error:msg"
    public ?int   $savedBookId         = null; // MySQL id of the saved book
    public ?string $loadedVariantSignature = null;
    public        $recordedAudio       = null; // Temporary uploaded voice recording
    public        $previewAudioUpload  = null;

    // ── Voice data ───────────────────────────────────────────────────
    public array $languages               = [];
    public array $speakers                = [];
    public array $availableStyles         = [];
    public string $expressionStyle        = ''; // legacy DB field; no longer exposed as a control
    public array $availableRoles          = [];
    public array $voicePersonalities      = [];
    public array $tailoredScenarios       = [];
    public array $savedBooks              = []; // list for load dropdown
    public string $collectionFilter        = '';
    public array $selectedVariantIds      = []; // bulk actions in saved-variant table
    public array $selectedChapterIds     = []; // pending chapters selected for background generation
    public string $previewChapterNumber   = '';
    public string $customPreviewAudioPath = '';
    public string $customPreviewAudioUrl  = '';
    public string $resolvedPreviewUrl     = '';
    public string $resolvedPreviewLabel   = '';
    public string $previewStatus          = '';
    public string $bgMusicRefreshStatus   = '';
    public bool $hasBackgroundMusic       = false;
    public string $backgroundMusicTrack   = '';
    public float $backgroundMusicVolume   = 0.25;
    public float $ttsAudioVolume          = 1.0;
    public array $bgMusicFiles            = [];

    // ─────────────────────────────────────────────────────────────────
    // Lifecycle
    // ─────────────────────────────────────────────────────────────────

    public function mount(): void
    {
        $this->loadVoices();
        $this->loadBgMusicFiles();
        $this->loadSavedBooksList();
        $this->chapters = [[
            'id'            => 1,
            'title'         => 'Introduction',
            'plain_content' => '',
            'ssml_content'  => '',
            'status'        => 'pending',
            'audio_url'     => null,
            'error'         => null,
        ]];
        $this->activeChapterId = 1;
        $this->syncResolvedPreview();
    }

    private function loadSavedBooksList(): void
    {
        $memberships = app(AudiobookCollectionGrouping::class)->membershipByBookId();
        $this->savedBooks = TtsAudiobook::select(
                'id',
                'book_title',
            'variant_name',
                'book_author',
                'language',
                'speaker',
                'public_speaker_name',
                'engine',
                'speaker_style',
                'speaker_personality',
                'expression_style',
                'preview_chapter_number',
                'preview_audio_path',
                'preview_audio_url',
                'has_background_music',
                'background_music_track',
                'background_music_volume',
                'tts_audio_volume'
            )
            ->orderByDesc('updated_at')
            ->get()
            ->groupBy('book_title')
            ->map(function ($books, $title) use ($memberships) {
                return [
                    'book_title' => $title,
                    'variants' => $books->map(fn (TtsAudiobook $book) => [
                        'id' => $book->id,
                        'book_title' => $book->book_title,
                        'book_author' => $book->book_author,
                        'language' => $book->language,
                        ...($memberships[$book->id] ?? AudiobookCollectionGrouping::OTHER),
                        'label' => $book->variantAdminLabel(),
                        'summary' => $book->variantSummary(),
                    ])->values()->toArray(),
                ];
            })
            ->values()
            ->toArray();

        if ($this->collectionFilter !== '' && !collect($this->savedBooks)
            ->flatMap(fn ($group) => $group['variants'])
            ->contains('collection_key', $this->collectionFilter)) {
            $this->collectionFilter = '';
        }
    }

    public function updatedCollectionFilter(): void
    {
        // Filtering must not switch books, discard editor text or retain hidden bulk selections.
        $this->selectedVariantIds = [];
    }

    // ─────────────────────────────────────────────────────────────────
    // Voice helpers
    // ─────────────────────────────────────────────────────────────────

    private function loadVoices(): void
    {
        $catalog = app(AzureVoiceCatalogService::class);
        $this->languages = $catalog->languages();

        if (!in_array($this->language, $this->languages, true) && !empty($this->languages)) {
            $this->language = $this->languages[0];
        }

        $this->refreshSpeakers();
    }

    public function updatedEngine(): void
    {
        if ($this->engine === 'elevenlabs') {
            $this->speakerStyle = '';
            $this->speakerPersonality = '';
            $this->loadElevenVoices();
        } else {
            $this->refreshSpeakers();
        }
    }

    private function loadElevenVoices(): void
    {
        $this->elevenVoices = app(ElevenLabsTtsService::class)->voices();
        $this->refreshElevenVoices();
    }

    private function refreshElevenVoices(): void
    {
        $language = strtolower(explode('-', $this->language)[0]);
        $native = array_values(array_filter($this->elevenVoices, fn ($v) => ($v['language'] ?? '') === $language));
        $pool = $native ?: $this->elevenVoices;
        $this->elevenAccents = array_values(array_unique(array_filter(array_column($pool, 'accent'))));
        sort($this->elevenAccents);
        if ($this->elevenAccent !== '' && !in_array($this->elevenAccent, $this->elevenAccents, true)) {
            $this->elevenAccent = '';
        }
        $this->filteredElevenVoices = array_values(array_filter($pool, fn ($v) =>
            $this->elevenAccent === '' || ($v['accent'] ?? '') === $this->elevenAccent
        ));
        if (!in_array($this->speaker, array_column($this->filteredElevenVoices, 'voice_id'), true)) {
            $this->speaker = (string) ($this->filteredElevenVoices[0]['voice_id'] ?? '');
        }
    }

    public function updatedElevenAccent(): void
    {
        $this->refreshElevenVoices();
    }

    private function refreshSpeakers(): void
    {
        if ($this->engine === 'elevenlabs') {
            $this->refreshElevenVoices();
            return;
        }
        $catalog = app(AzureVoiceCatalogService::class);
        $this->speakers = $catalog->speakerNamesForLanguage($this->language);

        if (!in_array($this->speaker, $this->speakers, true) && !empty($this->speakers)) {
            $this->speaker = $this->speakers[0];
        }

        $this->refreshVoiceMetadata();
    }

    private function refreshVoiceMetadata(): void
    {
        if ($this->engine === 'elevenlabs') {
            $this->availableStyles = $this->availableRoles = $this->voicePersonalities = $this->tailoredScenarios = [];
            $this->speakerStyle = $this->speakerPersonality = $this->expressionStyle = '';
            return;
        }
        $meta = app(AzureVoiceCatalogService::class)->metadata($this->language, $this->speaker);

        $this->availableStyles = $meta['styles'];
        if (!in_array($this->speakerStyle, $this->availableStyles, true)) {
            $this->speakerStyle = '';
        }

        // RolePlayList contains genuine selectable SSML roles.
        $this->availableRoles = $meta['roles'];
        if (!in_array($this->speakerPersonality, $this->availableRoles, true)) {
            $this->speakerPersonality = '';
        }

        // Azure catalogue descriptors shown as information only.
        $this->voicePersonalities = $meta['personalities'];
        $this->tailoredScenarios = $meta['scenarios'];

        // TailoredScenarios are not SSML styles, so do not persist/use them as one.
        $this->expressionStyle = '';
    }

    public function updatedLanguage(): void
    {
        $this->refreshSpeakers();
    }

    public function updatedSpeaker(): void
    {
        $this->refreshVoiceMetadata();
    }

    public function updatedPreviewChapterNumber(): void
    {
        $this->syncResolvedPreview();
    }

    public function refreshBgMusicFiles(): void
    {
        $this->bgMusicRefreshStatus = '';

        try {
            $this->bgMusicFiles = app(BackgroundMusicService::class)->availableTrackNames();

            if ($this->backgroundMusicTrack === '' || !in_array($this->backgroundMusicTrack, $this->bgMusicFiles, true)) {
                $this->backgroundMusicTrack = $this->bgMusicFiles[0] ?? '';
            }

            $count = count($this->bgMusicFiles);
            $this->bgMusicRefreshStatus = "success:Tracks refreshed — {$count} track" . ($count === 1 ? '' : 's') . ' found.';
        } catch (\Throwable $e) {
            $this->bgMusicFiles = [];
            $this->backgroundMusicTrack = '';
            $this->bgMusicRefreshStatus = 'error:Unable to refresh background music tracks.';
            \Log::warning('Failed refreshing audiobook background music tracks', ['error' => $e->getMessage()]);
        }
    }

    private function loadBgMusicFiles(): void
    {
        try {
            $this->bgMusicFiles = app(BackgroundMusicService::class)->availableTrackNames();

            if ($this->backgroundMusicTrack !== '' && in_array($this->backgroundMusicTrack, $this->bgMusicFiles, true)) {
                return;
            }

            $this->backgroundMusicTrack = $this->bgMusicFiles[0] ?? '';
        } catch (\Throwable $e) {
            $this->bgMusicFiles = [];
            $this->backgroundMusicTrack = '';
            \Log::warning('Failed loading audiobook background music tracks', ['error' => $e->getMessage()]);
        }
    }

    // ─────────────────────────────────────────────────────────────────
    // Chapter management
    // ─────────────────────────────────────────────────────────────────

    private function editorDraftKey(int $id): string
    {
        return 'audiobook:editor:' . $this->editorDraftToken . ':' . $id;
    }

    private function parkActiveChapter(): void
    {
        if (!$this->lazySavedChapters || $this->activeChapterId === null) return;
        $index = collect($this->chapters)->search(fn ($ch) => $ch['id'] === $this->activeChapterId);
        if ($index === false) return;

        Cache::put($this->editorDraftKey($this->activeChapterId), [
            'plain_content' => $this->chapters[$index]['plain_content'] ?? '',
            'ssml_content' => $this->chapters[$index]['ssml_content'] ?? '',
        ], now()->addHours(12));
        $this->chapters[$index]['plain_content'] = '';
        $this->chapters[$index]['ssml_content'] = '';
    }

    public function setActiveChapter(int $id): void
    {
        if (!collect($this->chapters)->contains(fn ($ch) => $ch['id'] === $id)) return;
        if ($this->activeChapterId !== $id) {
            $this->parkActiveChapter();
            $this->activeChapterId = $id;
            $this->openActiveChapterContent();
        }
        $this->activeTab = 'ssml';
        $this->chapterSaveStatus = '';
    }

    private function openActiveChapterContent(): void
    {
        if (!$this->lazySavedChapters || !$this->savedBookId || $this->activeChapterId === null) return;
        $index = collect($this->chapters)->search(fn ($ch) => $ch['id'] === $this->activeChapterId);
        if ($index === false) return;

        $content = Cache::get($this->editorDraftKey($this->activeChapterId));
        if ($content === null) {
            $record = TtsAudiobookChapter::where('audiobook_id', $this->savedBookId)
                ->where('chapter_number', $index + 1)->first(['plain_content', 'ssml_content']);
            $content = [
                'plain_content' => $record->plain_content ?? '',
                'ssml_content' => $record->ssml_content ?? '',
            ];
        }
        $this->chapters[$index]['plain_content'] = (string) ($content['plain_content'] ?? '');
        $this->chapters[$index]['ssml_content'] = (string) ($content['ssml_content'] ?? '');
    }

    public function setActiveTab(string $tab): void
    {
        $this->activeTab = $tab;
    }

    public function addChapter(): void
    {
        $maxId = collect($this->chapters)->max('id') ?? 0;
        $count = count($this->chapters) + 1;
        $this->chapters[] = [
            'id'            => $maxId + 1,
            'title'         => "Chapter {$count}",
            'plain_content' => '',
            'ssml_content'  => '',
            'status'        => 'pending',
            'audio_url'     => null,
            'error'         => null,
        ];
        $this->parkActiveChapter();
        $this->activeChapterId = $maxId + 1;
        $this->syncResolvedPreview();
    }

    public function removeChapter(int $id): void
    {
        if (count($this->chapters) <= 1) return;
        if ($this->activeChapterId !== $id) $this->parkActiveChapter();
        $this->chapters = collect($this->chapters)
            ->filter(fn($c) => $c['id'] !== $id)
            ->values()
            ->toArray();
        if ($this->activeChapterId === $id) {
            $this->activeChapterId = $this->chapters[0]['id'] ?? null;
            if ($this->activeChapterId !== null) $this->openActiveChapterContent();
        } else {
            $this->openActiveChapterContent();
        }
        $this->syncResolvedPreview();
    }

    public function moveUp(int $id): void
    {
        $i = collect($this->chapters)->search(fn($c) => $c['id'] === $id);
        if ($i > 0) {
            [$this->chapters[$i - 1], $this->chapters[$i]] =
                [$this->chapters[$i], $this->chapters[$i - 1]];
            $this->syncResolvedPreview();
        }
    }

    public function moveDown(int $id): void
    {
        $i = collect($this->chapters)->search(fn($c) => $c['id'] === $id);
        if ($i !== false && $i < count($this->chapters) - 1) {
            [$this->chapters[$i + 1], $this->chapters[$i]] =
                [$this->chapters[$i], $this->chapters[$i + 1]];
            $this->syncResolvedPreview();
        }
    }

    // ─────────────────────────────────────────────────────────────────
    // Import from practicing-happiness/tts/
    // ─────────────────────────────────────────────────────────────────

    public function importFromFiles(): void
    {
        $ttsDir = base_path('practicing-happiness/tts');

        if (!is_dir($ttsDir)) {
            $this->importStatus = 'error:TTS directory not found at practicing-happiness/tts/';
            return;
        }

        $files = collect(scandir($ttsDir))
            ->filter(fn($f) => str_ends_with($f, '.txt'))
            ->sort()
            ->values();

        if ($files->isEmpty()) {
            $this->importStatus = 'error:No .txt files found in practicing-happiness/tts/';
            return;
        }

        $this->lazySavedChapters = false;
        $this->editorDraftToken = '';
        $this->chapters = [];
        foreach ($files as $i => $file) {
            $content = file_get_contents("{$ttsDir}/{$file}");
            $slug    = preg_replace('/^\d+[a-z]?-/', '', pathinfo($file, PATHINFO_FILENAME));
            $title   = ucwords(str_replace('-', ' ', $slug));

            $this->chapters[] = [
                'id'            => $i + 1,
                'title'         => $title,
                'plain_content' => $this->stripMarkup($content),
                'ssml_content'  => $content,
                'status'        => 'pending',
                'audio_url'     => null,
                'error'         => null,
            ];
        }

        $this->activeChapterId = $this->chapters[0]['id'] ?? null;
        $count = count($this->chapters);
        $this->importStatus = "success:{$count} chapters imported from practicing-happiness/tts/";
    }

    /**
     * Synchronise the canonical English TTS manuscript into every saved English
     * voice/accent variant without touching voice settings or regenerating audio.
     * Unchanged chapters keep their compiled audio. Changed chapters become
     * pending; the chunk service preserves unchanged section audio where possible.
     */
    public function syncEnglishContentFromFiles(): void
    {
        try {
            $canonical = $this->canonicalTtsChapters();
            $books = TtsAudiobook::where('book_title', trim($this->bookTitle))
                ->where('language', 'like', 'en-%')
                ->get();

            if ($books->isEmpty()) {
                $this->importStatus = 'error:No saved English audiobook variants found for this title.';
                return;
            }

            $chunkService = app(AudiobookChapterChunkService::class);
            $currentBookId = $this->savedBookId ? (int) $this->savedBookId : null;
            $changedByBook = [];
            $generationQueue = [];

            foreach ($books as $book) {
                $result = DB::transaction(function () use ($book, $canonical, $chunkService) {
                    $existing = TtsAudiobookChapter::where('audiobook_id', $book->id)
                        ->orderBy('chapter_number')
                        ->get();
                    $byTitle = $existing->keyBy(fn ($chapter) => $this->normaliseChapterKey($chapter->title));
                    $canonicalKeys = collect($canonical)->pluck('key')->all();
                    $unexpected = $existing->filter(fn ($chapter) => !in_array(
                        $this->normaliseChapterKey($chapter->title), $canonicalKeys, true
                    ));
                    if ($unexpected->isNotEmpty()) {
                        throw new \RuntimeException(
                            'Unexpected chapter(s) in ' . $book->variantLabel() . ': ' . $unexpected->pluck('title')->join(', ')
                        );
                    }

                    if ($byTitle->count() !== $existing->count()) {
                        throw new \RuntimeException('Duplicate chapter titles found in ' . $book->variantLabel() . '.');
                    }

                    TtsAudiobookChapter::where('audiobook_id', $book->id)
                        ->update(['chapter_number' => DB::raw('chapter_number + 1000')]);

                    $changed = [];
                    foreach ($canonical as $index => $source) {
                        $chapter = $byTitle->get($source['key']);
                        $isNew = !$chapter;
                        if ($isNew) {
                            $chapter = new TtsAudiobookChapter();
                            $chapter->audiobook_id = $book->id;
                            $chapter->status = 'pending';
                        }

                        $contentChanged = $isNew
                            || (string) ($chapter->plain_content ?? '') !== $source['plain_content']
                            || (string) ($chapter->ssml_content ?? '') !== $source['ssml_content'];
                        $chapter->chapter_number = $index + 1;
                        $chapter->title = $source['title'];
                        $chapter->plain_content = $source['plain_content'];
                        $chapter->ssml_content = $source['ssml_content'];
                        $chapter->save();

                        $sync = null;
                        if ($contentChanged) {
                            // Build the new manifest without clearing the currently playable
                            // compiled chapter. The old audio remains a fallback until the
                            // replacement chunks are successfully generated and assembled.
                            $sync = $chunkService->synchroniseChapter($chapter, false);
                            $chapter->chunk_manifest = $sync['manifest'];
                        }

                        $manifest = $sync['manifest'] ?? (is_array($chapter->chunk_manifest) ? $chapter->chunk_manifest : []);
                        $pendingChunks = $this->pendingAudiobookChunkCountFromManifest($manifest);
                        $totalChunks = count($manifest);
                        $compiledAudioCurrent = $this->compiledAudioMatchesManifest($chapter, $manifest);
                        $needsAudioRefresh = $isNew || $contentChanged || $pendingChunks > 0 || !$compiledAudioCurrent;

                        if ($needsAudioRefresh) {
                            // Mark stale/pending, but deliberately preserve audio_path/audio_url.
                            // generateChapterAudio() replaces them only after a successful rebuild.
                            $chapter->status = 'pending';
                            $chapter->save();
                            $changed[] = [
                                'id' => $chapter->id,
                                'title' => $chapter->title,
                                'pending_chunks' => $pendingChunks,
                                'total_chunks' => $totalChunks,
                                'content_changed' => $contentChanged,
                            ];
                        } elseif ($sync !== null) {
                            $chapter->save();
                        }
                    }

                    $finalNumbers = TtsAudiobookChapter::where('audiobook_id', $book->id)
                        ->orderBy('chapter_number')
                        ->pluck('chapter_number')
                        ->all();
                    $expectedNumbers = range(1, count($canonical));
                    if ($finalNumbers !== $expectedNumbers) {
                        throw new \RuntimeException('Chapter numbering validation failed for ' . $book->variantLabel() . '.');
                    }

                    $book->touch();
                    TtsWebSocketServer::touchCatalogVersion($book->language, 'audiobook.content.synced');
                    return $changed;
                });

                $changedByBook[$book->id] = $result;
                if ($currentBookId === (int) $book->id) {
                    $generationQueue = $result;
                }
            }

            $generatedChapters = 0;
            $generatedChunks = 0;
            $reusedChunks = array_sum(array_map(
                fn (array $item) => max(0, (int) ($item['total_chunks'] ?? 0) - (int) ($item['pending_chunks'] ?? 0)),
                $generationQueue
            ));
            $generationErrors = [];

            if ($currentBookId && $generationQueue !== []) {
                $book = TtsAudiobook::find($currentBookId);
                if ($book) {
                    foreach ($generationQueue as $item) {
                        try {
                            $chapter = TtsAudiobookChapter::find($item['id']);
                            if (!$chapter || (int) $chapter->audiobook_id !== $currentBookId) {
                                continue;
                            }                            $generated = $chunkService->generateChapterAudio(
                                $book,
                                $chapter,
                                $this->currentAudioGenerationOptions()
                            );
                            $generatedChapters++;
                            $generatedChunks += count($generated['generatedChunkNumbers'] ?? []);
                        } catch (\Throwable $e) {
                            $generationErrors[] = $item['title'] . ': ' . $e->getMessage();
                            \Log::error('Audiobook incremental sync generation failed', [
                                'book_id' => $currentBookId,
                                'chapter' => $item['title'],
                                'error' => $e->getMessage(),
                            ]);
                        }
                    }
                }
            }

            $variantCount = count($changedByBook);
            $affectedChapters = array_sum(array_map('count', $changedByBook));
            $this->loadSavedBooksList();
            if ($currentBookId) {
                $this->loadBook($currentBookId);
            }
            $message = "Canonical English synced to {$variantCount} variants; {$affectedChapters} variant-chapters needed audio refresh. Current voice regenerated {$generatedChunks} changed/missing chunks, reused {$reusedChunks} existing chunks, across {$generatedChapters} chapters.";
            if ($generationErrors !== []) {
                $message .= ' Some chapters remain pending: ' . implode(' | ', $generationErrors);
            }
            $this->importStatus = 'success:' . $message;
        } catch (\Throwable $e) {
            $this->importStatus = 'error:Content sync failed: ' . $e->getMessage();
            \Log::error('Audiobook canonical content sync failed', ['error' => $e->getMessage()]);
        }
    }

    private function compiledAudioMatchesManifest(TtsAudiobookChapter $chapter, array $manifest): bool
    {
        $audioPath = trim((string) ($chapter->audio_path ?? ''));
        if ($audioPath === '' || $manifest === [] || !Storage::disk('local')->exists($audioPath)) {
            return false;
        }

        $hashes = array_values(array_filter(array_map(
            fn (array $entry) => (string) ($entry['hash'] ?? ''),
            $manifest
        )));
        if (count($hashes) !== count($manifest)) {
            return false;
        }

        $fingerprint = app(AudiobookChapterChunkService::class)->manifestFingerprint($manifest);
        return str_ends_with(pathinfo($audioPath, PATHINFO_FILENAME), '-' . $fingerprint);
    }

    private function pendingAudiobookChunkCount(TtsAudiobookChapter $chapter): int
    {
        $manifest = is_array($chapter->chunk_manifest) ? $chapter->chunk_manifest : [];
        return $this->pendingAudiobookChunkCountFromManifest($manifest);
    }

    private function pendingAudiobookChunkCountFromManifest(array $manifest): int
    {
        if ($manifest === []) {
            return 0;
        }

        return collect($manifest)->filter(function ($entry) {
            if (!is_array($entry)) {
                return true;
            }
            $audioPath = trim((string) ($entry['audio_path'] ?? ''));
            return $audioPath === ''
                || ($entry['status'] ?? 'pending') !== 'done'
                || !Storage::disk('local')->exists($audioPath);
        })->count();
    }

    private function canonicalTtsChapters(): array
    {
        $ttsDir = base_path('practicing-happiness/tts');
        if (!is_dir($ttsDir)) {
            throw new \RuntimeException('TTS directory not found at practicing-happiness/tts/');
        }

        $files = collect(scandir($ttsDir))
            ->filter(fn ($file) => str_ends_with($file, '.txt'))
            ->sort()
            ->values();
        if ($files->isEmpty()) {
            throw new \RuntimeException('No canonical TTS .txt files found.');
        }

        return $files->map(function ($file) use ($ttsDir) {
            $content = file_get_contents("{$ttsDir}/{$file}");
            $slug = preg_replace('/^\\d+[a-z]?-/', '', pathinfo($file, PATHINFO_FILENAME));
            $title = ucwords(str_replace('-', ' ', $slug));
            return [
                'key' => $this->normaliseChapterKey($title),
                'title' => $title,
                'plain_content' => $this->stripMarkup($content),
                'ssml_content' => $content,
            ];
        })->all();
    }

    private function normaliseChapterKey(string $title): string
    {
        return Str::of($title)->lower()->replaceMatches('/[^a-z0-9]+/', '')->toString();
    }

    private function stripMarkup(string $text): string
    {
        $s = preg_replace('/\[pause:\d+\]|\[silence:\d+\]/i', '', $text);
        $s = preg_replace('/\[personality:[^\]]*\]|\[\/personality\]/i', '', $s);
        $s = preg_replace('/\[rate:[^\]]*\]|\[\/rate\]/i', '', $s);
        $s = preg_replace('/\[[^\]]*\]/i', '', $s);
        $s = strip_tags($s);
        $s = preg_replace('/\*\*|__|[*_]/', '', $s);

        // Preserve paragraph structure (blank lines) but clean up inline whitespace
        $lines = explode("\n", $s);
        $lines = array_map(fn($l) => trim(preg_replace('/[ \t]+/', ' ', $l)), $lines);
        return implode("\n", $lines);
    }

    // ─────────────────────────────────────────────────────────────────
    // Audio generation
    // ─────────────────────────────────────────────────────────────────

    public function generateChapter(int $id): void
    {
        $this->generateChapterInternal($id, false);
    }

    public function generateChapterForce(int $id): void
    {
        $this->generateChapterInternal($id, true);
    }

    private function generateChapterInternal(int $id, bool $forceChunks): void
    {
        $index = collect($this->chapters)->search(fn ($c) => $c['id'] === $id);
        if ($index === false) return;

        try {
            // Chapter text is authoritative in the database. Preserve it when
            // saving voice metadata, even if this browser holds an old copy.
            $this->_persistBook(false, false);
            $book = TtsAudiobook::findOrFail($this->savedBookId);
            $chapterRecord = TtsAudiobookChapter::where('audiobook_id', $book->id)
                ->where('chapter_number', $index + 1)
                ->first();

            if (!$chapterRecord) {
                $chapter = $this->chapters[$index];
                $chapterRecord = new TtsAudiobookChapter();
                $chapterRecord->audiobook_id = $book->id;
                $chapterRecord->chapter_number = $index + 1;
                $chapterRecord->title = $chapter['title'];
                $chapterRecord->plain_content = $chapter['plain_content'];
                $chapterRecord->ssml_content = $chapter['ssml_content'];
                $chapterRecord->status = 'pending';
                $chapterRecord->save();
                app(AudiobookChapterChunkService::class)->synchroniseChapter($chapterRecord);
                $chapterRecord->refresh();
            }

            if (trim((string) ($chapterRecord->ssml_content ?: $chapterRecord->plain_content)) === '') {
                throw new \RuntimeException('No saved chapter content to generate.');
            }

            // Prevent duplicate credit-consuming API calls on double clicks,
            // refreshes and simultaneous admin sessions.
            if (in_array($chapterRecord->status, ['queued', 'generating'], true)) {
                $this->chapters[$index]['status'] = $chapterRecord->status;
                return;
            }

            $chapterRecord->status = 'queued';
            $chapterRecord->save();

            try {
                GenerateAudiobookChapter::dispatch(
                    $book->id, $chapterRecord->id,
                    $this->currentAudioGenerationOptions(), $forceChunks
                );
            } catch (\Throwable $dispatchError) {
                $chapterRecord->update(['status' => 'error']);
                throw $dispatchError;
            }

            $this->chapters[$index]['status'] = 'queued';
            $this->chapters[$index]['error'] = null;
            $this->importStatus = 'success:Audio generation queued on the server. You may navigate away and return.';
        } catch (\Throwable $e) {
            $this->chapters[$index]['status'] = 'error';
            $this->chapters[$index]['error'] = $e->getMessage();
            \Log::error('Audiobook chapter queue error', ['chapter_id' => $id, 'message' => $e->getMessage()]);
        }
    }

    /** Refresh background-job status without replacing unsaved editor text. */
    public function refreshGenerationStatus(): void
    {
        if (!$this->savedBookId || !$this->isCurrentAudioVariantLoaded()) return;

        $stored = TtsAudiobookChapter::where('audiobook_id', $this->savedBookId)
            ->get()->keyBy('chapter_number');

        $changed = false;
        foreach ($this->chapters as $index => &$chapter) {
            $record = $stored->get($index + 1);
            if (!$record) continue;

            $newStatus = $record->status ?: 'pending';
            $oldStatus = $chapter['status'] ?? 'pending';
            if ($newStatus === $oldStatus && ($newStatus !== 'done' || !empty($chapter['audio_url']))) {
                continue;
            }

            $audioUrl = $newStatus === 'done' ? $this->freshChapterAudioUrl($record) : null;
            $chapter['status'] = $newStatus === 'done' && !$audioUrl ? 'error' : $newStatus;
            $chapter['audio_url'] = $audioUrl;
            $changed = true;
        }
        unset($chapter);
        if ($changed) $this->syncResolvedPreview();
    }

    /** Queue only explicitly selected pending/error chapters. Completed audio is preserved. */
    public function generateSelectedChapters(): void
    {
        $this->refreshGenerationStatus();
        $selected = array_values(array_unique(array_map('intval', $this->selectedChapterIds)));
        if ($selected === []) {
            $this->importStatus = 'error:Select one or more pending chapters first.';
            return;
        }

        $queued = 0;
        foreach ($this->chapters as $chapter) {
            if (in_array((int) $chapter['id'], $selected, true)
                && in_array($chapter['status'], ['pending', 'error'], true)) {
                $this->generateChapterInternal($chapter['id'], false);
                $queued++;
            }
        }
        $this->selectedChapterIds = [];
        $this->importStatus = $queued > 0
            ? "success:Queued {$queued} selected chapters. Processing continues on the server."
            : 'error:No selected chapters are pending or failed. Completed and active chapters were skipped.';
    }

    /** Queue every pending or failed chapter, independently of the browser tab. */
    public function generateAll(): void
    {
        $this->refreshGenerationStatus();
        foreach ($this->chapters as $chapter) {
            if (in_array($chapter['status'], ['pending', 'error'], true)) {
                $this->generateChapterInternal($chapter['id'], false);
            }
        }
    }

    public function generateAllForce(): void
    {
        $this->refreshGenerationStatus();
        foreach ($this->chapters as $chapter) {
            $this->generateChapterInternal($chapter['id'], true);
        }
    }

    public function resetChapter(int $id): void
    {
        $index = collect($this->chapters)->search(fn($c) => $c['id'] === $id);
        if ($index !== false) {
            $this->chapters[$index]['status']    = 'pending';
            $this->chapters[$index]['audio_url'] = null;
            $this->chapters[$index]['error']     = null;
                $this->syncResolvedPreview();
        }
    }

    /**
     * Save just the chapter's content (title, plain_content, ssml_content) to MySQL
     * WITHOUT generating audio. Audio path/url/status are left untouched.
     */
    public function saveChapterContent(int $id): void
    {
        if ($this->lazySavedChapters && $id !== $this->activeChapterId) {
            $this->chapterSaveStatus = 'error:Select this chapter before saving its text.';
            return;
        }
        $index = collect($this->chapters)->search(fn($c) => $c['id'] === $id);
        if ($index === false) return;

        if (empty(trim($this->bookTitle))) {
            $this->chapterSaveStatus = 'error:Book title is required before saving.';
            return;
        }

        try {
            $variantLookup = TtsAudiobook::variantLookup([
                'book_title' => $this->bookTitle,
                'engine' => $this->engine,
                'language' => $this->language,
                'speaker' => $this->speaker,
                'speaker_style' => $this->speakerStyle,
                'speaker_personality' => $this->speakerPersonality,
                'expression_style' => $this->expressionStyle,
            ]);

            // Ensure the parent book record exists in MySQL
            $book = TtsAudiobook::updateOrCreate(
                $variantLookup,
                [
                    'variant_key'         => $variantLookup['variant_key'],
                    'variant_name'        => trim($this->variantName) ?: null,
                    'book_author'         => $this->bookAuthor,
                    'language'            => $this->language,
                    'speaker'             => $this->speaker,
                    'public_speaker_name' => trim($this->publicSpeakerName) ?: null,
                    'engine'              => $this->engine,
                    'speaker_style'       => $this->speakerStyle ?: null,
                    'speaker_personality' => $this->speakerPersonality ?: null,
                    'expression_style'    => $this->expressionStyle ?: null,
                    'prosody_rate'        => $this->prosodyRate,
                    'prosody_pitch'       => $this->prosodyPitch,
                    'prosody_volume'      => $this->prosodyVolume,
                    'eleven_model'        => $this->engine === 'elevenlabs' ? $this->elevenModel : null,
                    'eleven_stability'    => $this->engine === 'elevenlabs' ? $this->elevenStability : null,
                    'eleven_similarity'   => $this->engine === 'elevenlabs' ? $this->elevenSimilarity : null,
                    'preview_chapter_number' => $this->previewChapterNumber !== '' ? (int) $this->previewChapterNumber : null,
                    'preview_audio_path'  => $this->customPreviewAudioPath ?: null,
                    'preview_audio_url'   => $this->customPreviewAudioUrl ?: null,
                    'has_background_music' => $this->hasBackgroundMusic,
                    'background_music_track' => $this->hasBackgroundMusic ? ($this->backgroundMusicTrack ?: null) : null,
                    'background_music_volume' => $this->normaliseVolume($this->backgroundMusicVolume, 0.25),
                    'tts_audio_volume' => $this->normaliseVolume($this->ttsAudioVolume, 1.0),
                ]
            );
            $this->savedBookId = $book->id;
            $this->loadedVariantSignature = $this->currentVoiceSignature();

            $ch = $this->chapters[$index];

            // Update ONLY content fields — audio_path, audio_url, and status are NOT touched
            $chapterRecord = TtsAudiobookChapter::updateOrCreate(
                ['audiobook_id' => $book->id, 'chapter_number' => $index + 1],
                [
                    'title'         => $ch['title'],
                    'plain_content' => $ch['plain_content'],
                    'ssml_content'  => $ch['ssml_content'],
                ]
            );

            $sync = app(AudiobookChapterChunkService::class)->synchroniseChapter($chapterRecord);
            $this->chapters[$index]['status'] = $chapterRecord->status;
            $freshAudioUrl = $this->freshChapterAudioUrl($chapterRecord);
            $this->chapters[$index]['audio_url'] = $freshAudioUrl !== '' ? $freshAudioUrl : null;
            if ($sync['chapterDirty']) {
                $this->chapters[$index]['error'] = null;
            }

            if ($this->lazySavedChapters) {
                Cache::forget($this->editorDraftKey($id));
                $this->chapters[$index]['speech_chars'] = $this->cachedSpeechCharacters(
                    $ch['ssml_content'] ?: $ch['plain_content']
                );
            }
            $this->chapterSaveStatus = 'success:' . $id;
            $this->loadSavedBooksList();
            $this->syncResolvedPreview();
        } catch (\Exception $e) {
            $this->chapterSaveStatus = 'error:' . $e->getMessage();
            \Log::error('Chapter content save error', ['chapter_id' => $id, 'error' => $e->getMessage()]);
        }
    }

    public function resetAllGenerated(): void
    {
        $this->chapters = collect($this->chapters)->map(function ($c) {
            $c['status']    = 'pending';
            $c['audio_url'] = null;
            $c['error']     = null;
            return $c;
        })->toArray();
    }

    /**
     * Accept a browser voice recording (webm/ogg), convert to M4A via FFmpeg,
     * encrypt it, and store it as the chapter's audio — without any TTS call.
     */
    public function saveRecordedAudio(int $id): void
    {
        $this->validate([
            'recordedAudio' => 'required|file|mimes:webm,ogg,mp3,wav,m4a,mp4,aac|max:51200',
        ]);

        $index = collect($this->chapters)->search(fn($c) => $c['id'] === $id);
        if ($index === false || !$this->recordedAudio) return;

        try {
            $this->_persistBook(false, false);

            // Recorded audio should never cause unrelated chapter text to be
            // persisted from stale browser state. Create only this chapter if
            // it is a genuinely new unsaved record.
            $chapterRecord = TtsAudiobookChapter::where('audiobook_id', $this->savedBookId)
                ->where('chapter_number', $index + 1)
                ->first();
            if (!$chapterRecord) {
                $ch = $this->chapters[$index];
                $chapterRecord = new TtsAudiobookChapter();
                $chapterRecord->audiobook_id = $this->savedBookId;
                $chapterRecord->chapter_number = $index + 1;
                $chapterRecord->title = $ch['title'];
                $chapterRecord->plain_content = $ch['plain_content'];
                $chapterRecord->ssml_content = $ch['ssml_content'];
                $chapterRecord->status = 'pending';
                $chapterRecord->save();
                app(AudiobookChapterChunkService::class)->synchroniseChapter($chapterRecord);
            }

            $security = app(AudioSecurityService::class);
            $tts      = app(TtsAudioGeneratorService::class);
            $bookSlug = Str::slug($this->bookTitle);

            $ch   = $this->chapters[$index];
            $slug = Str::slug($ch['title'] ?: 'chapter-' . ($index + 1));
            $hash = substr(md5($ch['title'] . ($index + 1)), 0, 8);

            $relative = $this->language . '/' . $bookSlug . '/voice-recording/' . $slug . '-' . $hash . '-voice.m4a';
            $absolute = storage_path('app/audiobook/' . $relative);

            if (!is_dir(dirname($absolute))) {
                mkdir(dirname($absolute), 0775, true);
            }

            // Convert the uploaded audio to AAC in an M4A container via FFmpeg.
            $tts->convertAudioToM4a($this->recordedAudio->getRealPath(), $absolute);

            // Encrypt and sign
            $storageKey  = 'audiobook/' . $relative;
            $signedUrl   = $security->encryptRawAudioAndSign($absolute, $storageKey);
            $encRelative = 'audio/encrypted/tts-messages/' . preg_replace('/\.[^.]+$/', '', $storageKey) . '.enc';

            // Update Livewire state
            $this->chapters[$index]['status']    = 'done';
            $this->chapters[$index]['audio_url'] = $signedUrl;
            $this->chapters[$index]['error']     = null;

            // Persist to MySQL
            if ($this->savedBookId) {
                TtsAudiobookChapter::where('audiobook_id', $this->savedBookId)
                    ->where('chapter_number', $index + 1)
                    ->update([
                        'audio_path' => $encRelative,
                        'audio_url'  => $signedUrl,
                        'status'     => 'done',
                    ]);
            }

            $this->recordedAudio     = null;
            $this->chapterSaveStatus = 'success:' . $id;
            $this->syncResolvedPreview();

        } catch (\Exception $e) {
            $this->chapters[$index]['error'] = $e->getMessage();
            \Log::error('Voice recording save error', ['chapter_id' => $id, 'error' => $e->getMessage()]);
        }
    }

    // ─────────────────────────────────────────────────────────────────
    // Save / Load
    // ─────────────────────────────────────────────────────────────────

    public function saveBook(): void
    {
        if (empty(trim($this->bookTitle))) {
            $this->importStatus = 'error:Book title is required to save.';
            return;
        }

        try {
            $this->_persistBook();
            $this->loadSavedBooksList();
            $this->importStatus = 'success:Book saved successfully!';
        } catch (\Exception $e) {
            $this->importStatus = 'error:Save error: ' . $e->getMessage();
        }
    }

    public function savePreviewSelection(): void
    {
        if (empty(trim($this->bookTitle))) {
            $this->previewStatus = 'error:Book title is required before saving preview settings.';
            return;
        }

        try {
            $this->_persistBook(false, false);
            $this->loadSavedBooksList();
            $this->syncResolvedPreview();
            $this->previewStatus = 'success:Preview settings saved.';
        } catch (\Exception $e) {
            $this->previewStatus = 'error:' . $e->getMessage();
        }
    }

    public function saveCustomPreviewAudio(): void
    {
        $this->validate([
            'previewAudioUpload' => 'required|file|max:102400',
        ]);

        if (empty(trim($this->bookTitle))) {
            $this->previewStatus = 'error:Book title is required before uploading a custom preview.';
            return;
        }

        try {
            $this->_persistBook(false, false);

            $security = app(AudioSecurityService::class);
            $tts = app(TtsAudioGeneratorService::class);
            $bookSlug = Str::slug($this->bookTitle);
            $relative = $this->language . '/' . $bookSlug . '/custom-preview-' . substr(md5($this->bookTitle . microtime(true)), 0, 10) . '.m4a';
            $absolute = storage_path('app/audiobook-preview/' . $relative);

            if (!is_dir(dirname($absolute))) {
                mkdir(dirname($absolute), 0775, true);
            }

            $tts->convertAudioToM4a($this->previewAudioUpload->getRealPath(), $absolute);

            $storageKey = 'audiobook-preview/' . $relative;
            $signedUrl = $security->encryptRawAudioAndSign($absolute, $storageKey);
            $encRelative = 'audio/encrypted/tts-messages/' . preg_replace('/\.[^.]+$/', '', $storageKey) . '.enc';

            if ($this->customPreviewAudioPath) {
                Storage::disk('local')->delete($this->customPreviewAudioPath);
            }

            $this->customPreviewAudioPath = $encRelative;
            $this->customPreviewAudioUrl = $signedUrl;
            $this->previewAudioUpload = null;

            $this->_persistBook(false, false);
            $this->loadSavedBooksList();
            $this->syncResolvedPreview();
            $this->previewStatus = 'success:Custom preview audio saved.';
        } catch (\Exception $e) {
            $this->previewStatus = 'error:' . $e->getMessage();
        }
    }

    public function clearCustomPreviewAudio(): void
    {
        if ($this->customPreviewAudioPath) {
            Storage::disk('local')->delete($this->customPreviewAudioPath);
        }

        $this->customPreviewAudioPath = '';
        $this->customPreviewAudioUrl = '';
        $this->savePreviewSelection();
    }

    /**
     * Persist audiobook metadata and, when explicitly requested, chapter editor content.
     *
     * Non-content actions such as Generate/Preview/Recorded Audio must pass
     * $persistChapterContent=false so stale Livewire/browser state can never
     * overwrite newer canonical or database chapter text.
     */
    private function _persistBook(bool $synchroniseChapters = true, bool $persistChapterContent = true): void
    {
        $variantLookup = TtsAudiobook::variantLookup([
            'book_title' => $this->bookTitle,
            'engine' => $this->engine,
            'language' => $this->language,
            'speaker' => $this->speaker,
            'speaker_style' => $this->speakerStyle,
            'speaker_personality' => $this->speakerPersonality,
            'expression_style' => $this->expressionStyle,
        ]);

        $book = TtsAudiobook::updateOrCreate(
            $variantLookup,
            [
                'variant_key'         => $variantLookup['variant_key'],
                'variant_name'        => trim($this->variantName) ?: null,
                'book_author'         => $this->bookAuthor,
                'language'            => $this->language,
                'speaker'             => $this->speaker,
                'public_speaker_name' => trim($this->publicSpeakerName) ?: null,
                'engine'              => $this->engine,
                'speaker_style'       => $this->speakerStyle ?: null,
                'speaker_personality' => $this->speakerPersonality ?: null,
                'expression_style'    => $this->expressionStyle ?: null,
                'prosody_rate'        => $this->prosodyRate,
                'prosody_pitch'       => $this->prosodyPitch,
                'prosody_volume'      => $this->prosodyVolume,
                'eleven_model'        => $this->engine === 'elevenlabs' ? $this->elevenModel : null,
                'eleven_stability'    => $this->engine === 'elevenlabs' ? $this->elevenStability : null,
                'eleven_similarity'   => $this->engine === 'elevenlabs' ? $this->elevenSimilarity : null,
                'preview_chapter_number' => $this->previewChapterNumber !== '' ? (int) $this->previewChapterNumber : null,
                'preview_audio_path'  => $this->customPreviewAudioPath ?: null,
                'preview_audio_url'   => $this->customPreviewAudioUrl ?: null,
                'has_background_music' => $this->hasBackgroundMusic,
                'background_music_track' => $this->hasBackgroundMusic ? ($this->backgroundMusicTrack ?: null) : null,
                'background_music_volume' => $this->normaliseVolume($this->backgroundMusicVolume, 0.25),
                'tts_audio_volume' => $this->normaliseVolume($this->ttsAudioVolume, 1.0),
            ]
        );
        $this->savedBookId = $book->id;
        $this->loadedVariantSignature = $this->currentVoiceSignature();

        // Metadata-only callers must never persist chapter editor state.
        // This protects canonical/server-side chapter updates from stale
        // Livewire state held in an already-open browser tab.
        if (!$persistChapterContent) {
            return;
        }

        $chunkService = app(AudiobookChapterChunkService::class);

        foreach ($this->chapters as $i => $ch) {
            $chapterRecord = TtsAudiobookChapter::firstOrNew([
                'audiobook_id' => $book->id,
                'chapter_number' => $i + 1,
            ]);

            $chapterRecord->title = $ch['title'];
            if (!$this->lazySavedChapters || $ch['id'] === $this->activeChapterId) {
                $chapterRecord->plain_content = $ch['plain_content'];
                $chapterRecord->ssml_content = $ch['ssml_content'];
            }

            if (!$chapterRecord->exists) {
                $chapterRecord->status = $ch['status'] === 'done' ? 'done' : 'pending';
            } elseif (($ch['status'] ?? '') === 'error') {
                $chapterRecord->status = 'error';
            }

            if (!empty($ch['audio_url'])) {
                $chapterRecord->audio_url = $ch['audio_url'];
            }

            $chapterRecord->save();
            if ($synchroniseChapters) {
                $chunkService->synchroniseChapter($chapterRecord);
            }

            if ($this->lazySavedChapters && $ch['id'] === $this->activeChapterId) {
                Cache::forget($this->editorDraftKey($ch['id']));
                $this->chapters[$i]['speech_chars'] = $this->cachedSpeechCharacters(
                    $ch['ssml_content'] ?: $ch['plain_content']
                );
            }
            $this->chapters[$i]['status'] = $chapterRecord->status;
            $freshAudioUrl = $this->freshChapterAudioUrl($chapterRecord);
            $this->chapters[$i]['audio_url'] = $freshAudioUrl !== '' ? $freshAudioUrl : null;
        }
    }

    public function loadBook(int $bookId): void
    {
        try {
            $book = TtsAudiobook::with(['chapters' => fn($q) => $q->orderBy('chapter_number')])->find($bookId);
            if (!$book) {
                $this->importStatus = 'error:Book not found.';
                return;
            }

            $this->selectedChapterIds = [];
            $this->lazySavedChapters = true;
            $this->editorDraftToken = (string) Str::uuid();
            $this->savedBookId     = $book->id;
            $this->loadedVariantSignature = $this->voiceSignatureFor($book->engine, $book->language, $book->speaker);
            $this->bookTitle       = $book->book_title;
            $this->bookAuthor      = $book->book_author;
            $this->variantName     = $book->variant_name ?? '';
            $this->language        = $book->language;
            $this->speaker         = $book->speaker;
            $this->publicSpeakerName = $book->public_speaker_name ?? '';
            $this->engine          = $book->engine;
            $this->elevenModel = $book->eleven_model ?: 'eleven_multilingual_v2';
            $this->elevenStability = (float) ($book->eleven_stability ?? 0.55);
            $this->elevenSimilarity = (float) ($book->eleven_similarity ?? 0.75);
            $this->elevenAccent = '';
            if ($this->engine === 'elevenlabs') {
                $this->loadElevenVoices();
            }
            $this->speakerStyle       = $book->speaker_style       ?? '';
            $this->speakerPersonality = $book->speaker_personality ?? '';
            $this->expressionStyle    = $book->expression_style    ?? '';
            $this->prosodyRate        = $book->prosody_rate;
            $this->prosodyPitch       = $book->prosody_pitch;
            $this->prosodyVolume      = $book->prosody_volume;
            $this->previewChapterNumber = $book->preview_chapter_number ? (string) $book->preview_chapter_number : '';
            $this->customPreviewAudioPath = $book->preview_audio_path ?? '';
            $this->customPreviewAudioUrl = $book->preview_audio_url ?? '';
            $this->hasBackgroundMusic = (bool) $book->has_background_music;
            $this->backgroundMusicTrack = (string) ($book->background_music_track ?? '');
            $this->backgroundMusicVolume = $this->normaliseVolume($book->background_music_volume ?? 0.25, 0.25);
            $this->ttsAudioVolume = $this->normaliseVolume($book->tts_audio_volume ?? 1.0, 1.0);

            $this->chapters = $book->chapters
                ->values()
                ->map(function ($ch, $i) {
                    $audioUrl = $this->freshChapterAudioUrl($ch);

                    return [
                        'id'            => $i + 1,
                        'title'         => $ch->title,
                        'plain_content' => '',
                        'ssml_content'  => '',
                        'speech_chars'  => $this->cachedSpeechCharacters($ch->ssml_content ?: $ch->plain_content ?: ''),
                        'status'        => $ch->status === 'done' && $audioUrl === '' ? 'error' : ($ch->status ?: 'pending'),
                        'audio_url'     => $audioUrl !== '' ? $audioUrl : null,
                        'error'         => null,
                    ];
                })
                ->toArray();

            $this->activeChapterId = $this->chapters[0]['id'] ?? null;
            if ($this->activeChapterId !== null) $this->openActiveChapterContent();
            $this->refreshSpeakers();
            $this->loadBgMusicFiles();
            $this->syncResolvedPreview();
            $count = count($this->chapters);
            $loadedVariantLabel = $book->variantLabel();
            $this->importStatus = "success:Loaded \"{$this->bookTitle}\" ({$loadedVariantLabel}) with {$count} chapters.";
        } catch (\Exception $e) {
            $this->importStatus = 'error:Load error: ' . $e->getMessage();
        }
    }


    public function syncVariantContentFrom(int $sourceBookId): void
    {
        if (!$this->savedBookId) {
            $this->importStatus = 'error:Load the target audiobook variant first.';
            return;
        }

        if ($sourceBookId === (int) $this->savedBookId) {
            $this->importStatus = 'error:Source and target are the same variant.';
            return;
        }

        $this->syncVariantText($sourceBookId, (int) $this->savedBookId);
    }

    public function syncVariantContentTo(int $targetBookId): void
    {
        if (!$this->savedBookId) {
            $this->importStatus = 'error:Load the source audiobook variant first.';
            return;
        }

        if ($targetBookId === (int) $this->savedBookId) {
            $this->importStatus = 'error:Source and target are the same variant.';
            return;
        }

        $this->syncVariantText((int) $this->savedBookId, $targetBookId);
    }

    private function syncVariantText(int $sourceBookId, int $targetBookId): void
    {
        try {
            $source = TtsAudiobook::with(['chapters' => fn ($q) => $q->orderBy('chapter_number')])->find($sourceBookId);
            $target = TtsAudiobook::with(['chapters' => fn ($q) => $q->orderBy('chapter_number')])->find($targetBookId);

            if (!$source || !$target) {
                $this->importStatus = 'error:Source or target audiobook variant was not found.';
                return;
            }

            if ($source->book_title !== $target->book_title) {
                $this->importStatus = 'error:Text sync is allowed only between variants of the same book.';
                return;
            }

            if ($source->chapters->isEmpty()) {
                $this->importStatus = 'error:The source variant has no chapters to sync.';
                return;
            }

            $chunkService = app(AudiobookChapterChunkService::class);
            $changed = 0;

            DB::transaction(function () use ($source, $target, $chunkService, &$changed) {
                $sourceChapters = $source->chapters->values();
                $targetChapters = $target->chapters->keyBy('chapter_number');
                $keepNumbers = [];

                foreach ($sourceChapters as $index => $sourceChapter) {
                    $number = $index + 1;
                    $keepNumbers[] = $number;

                    $chapter = $targetChapters->get($number);
                    if (!$chapter) {
                        $chapter = new TtsAudiobookChapter();
                        $chapter->audiobook_id = $target->id;
                        $chapter->chapter_number = $number;
                        $chapter->status = 'pending';
                    }

                    $contentChanged = !$chapter->exists
                        || (string) ($chapter->title ?? '') !== (string) $sourceChapter->title
                        || (string) ($chapter->plain_content ?? '') !== (string) ($sourceChapter->plain_content ?? '')
                        || (string) ($chapter->ssml_content ?? '') !== (string) ($sourceChapter->ssml_content ?? '');

                    $chapter->chapter_number = $number;
                    $chapter->title = $sourceChapter->title;
                    $chapter->plain_content = $sourceChapter->plain_content ?? '';
                    $chapter->ssml_content = $sourceChapter->ssml_content ?? '';
                    $chapter->save();

                    if ($contentChanged) {
                        // Update the chunk manifest only. Existing audio files remain untouched
                        // until the user explicitly generates audio for this target variant.
                        $sync = $chunkService->synchroniseChapter($chapter, false);
                        $chapter->chunk_manifest = $sync['manifest'] ?? [];
                        $chapter->status = 'pending';
                        $chapter->save();
                        $changed++;
                    }
                }

                TtsAudiobookChapter::where('audiobook_id', $target->id)
                    ->whereNotIn('chapter_number', $keepNumbers)
                    ->delete();

                $target->touch();
                TtsWebSocketServer::touchCatalogVersion($target->language, 'audiobook.content.synced_from_variant');
            });

            $sourceLabel = $source->variantAdminLabel();
            $targetLabel = $target->variantAdminLabel();

            $this->loadSavedBooksList();
            if ((int) $this->savedBookId === $targetBookId) {
                $this->loadBook($targetBookId);
            }

            $this->importStatus = "success:Synced text from {$sourceLabel} to {$targetLabel}. {$changed} chapter(s) changed and are pending audio generation.";
        } catch (\Throwable $e) {
            $this->importStatus = 'error:Variant text sync failed: ' . $e->getMessage();
            \Log::error('Audiobook variant text sync failed', [
                'source_book_id' => $sourceBookId,
                'target_book_id' => $targetBookId,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function deleteSelectedVariants(): void
    {
        $ids = collect($this->selectedVariantIds)
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            $this->importStatus = 'error:Select at least one saved variant to delete.';
            return;
        }

        $books = TtsAudiobook::whereIn('id', $ids)->get();
        if ($books->isEmpty()) {
            $this->selectedVariantIds = [];
            $this->loadSavedBooksList();
            $this->importStatus = 'error:None of the selected variants were found.';
            return;
        }

        $blocked = [];
        $deletable = [];

        foreach ($books as $book) {
            $linkedProducts = DB::table('products')
                ->where('linked_audiobook_id', $book->id)
                ->pluck('name')
                ->all();
            $linkedAudioProducts = DB::table('tts_audio_products')
                ->where('linked_audiobook_id', $book->id)
                ->pluck('name')
                ->all();
            $linked = array_values(array_filter(array_merge($linkedProducts, $linkedAudioProducts)));

            if ($linked !== []) {
                $blocked[] = $book->variantAdminLabel() . ' (linked to ' . implode(', ', $linked) . ')';
            } else {
                $deletable[] = $book;
            }
        }

        $deletedCurrent = false;
        $currentTitle = $this->bookTitle;
        $deletedLabels = [];

        DB::transaction(function () use ($deletable, &$deletedCurrent, &$deletedLabels) {
            foreach ($deletable as $book) {
                if ((int) $book->id === (int) $this->savedBookId) {
                    $deletedCurrent = true;
                }
                $deletedLabels[] = $book->variantAdminLabel();
                $book->delete();
            }
        });

        $this->selectedVariantIds = [];
        $this->loadSavedBooksList();

        if ($deletedCurrent) {
            $this->savedBookId = null;
            $this->loadedVariantSignature = null;
            $replacement = TtsAudiobook::where('book_title', $currentTitle)
                ->orderByDesc('updated_at')
                ->first();

            if ($replacement) {
                $this->loadBook($replacement->id);
            } else {
                $this->chapters = [[
                    'id' => 1,
                    'title' => 'Introduction',
                    'plain_content' => '',
                    'ssml_content' => '',
                    'status' => 'pending',
                    'audio_url' => null,
                    'error' => null,
                ]];
                $this->activeChapterId = 1;
            }
        }

        $parts = [];
        if ($deletedLabels !== []) {
            $parts[] = 'Deleted: ' . implode(', ', $deletedLabels) . '.';
        }
        if ($blocked !== []) {
            $parts[] = 'Not deleted: ' . implode('; ', $blocked) . '.';
        }

        $this->importStatus = ($deletedLabels !== [] ? 'success:' : 'error:') . implode(' ', $parts);
    }


    public function deleteLoadedVariant(): void
    {
        if (!$this->savedBookId) {
            $this->importStatus = 'error:No saved audiobook variant is currently loaded.';
            return;
        }

        $book = TtsAudiobook::with('chapters')->find($this->savedBookId);
        if (!$book) {
            $this->savedBookId = null;
            $this->loadSavedBooksList();
            $this->importStatus = 'error:Audiobook variant not found.';
            return;
        }

        $linkedProducts = DB::table('products')
            ->where('linked_audiobook_id', $book->id)
            ->pluck('name')
            ->all();
        $linkedAudioProducts = DB::table('tts_audio_products')
            ->where('linked_audiobook_id', $book->id)
            ->pluck('name')
            ->all();
        $linked = array_values(array_filter(array_merge($linkedProducts, $linkedAudioProducts)));

        if ($linked !== []) {
            $this->importStatus = 'error:Cannot delete this variant because it is linked to: ' . implode(', ', $linked) . '.';
            return;
        }

        $deletedLabel = $book->variantAdminLabel();
        $bookTitle = $book->book_title;
        $deletedId = $book->id;

        DB::transaction(function () use ($book) {
            // Chapters are removed by the FK ON DELETE CASCADE.
            // Audio files are deliberately left untouched here because generated
            // chunks can be reused/shared by the TTS chunk cache.
            $book->delete();
        });

        $this->savedBookId = null;
        $this->lazySavedChapters = false;
        $this->editorDraftToken = '';
        $this->loadedVariantSignature = null;
        $this->loadSavedBooksList();

        $replacement = TtsAudiobook::where('book_title', $bookTitle)
            ->where('id', '!=', $deletedId)
            ->orderByDesc('updated_at')
            ->first();

        if ($replacement) {
            $this->loadBook($replacement->id);
            $this->importStatus = 'success:Deleted variant "' . $deletedLabel . '". Loaded another saved variant.';
            return;
        }

        $this->chapters = [[
            'id' => 1,
            'title' => 'Introduction',
            'plain_content' => '',
            'ssml_content' => '',
            'status' => 'pending',
            'audio_url' => null,
            'error' => null,
        ]];
        $this->activeChapterId = 1;
        $this->importStatus = 'success:Deleted variant "' . $deletedLabel . '".';
    }

    // ─────────────────────────────────────────────────────────────────
    // Render
    // ─────────────────────────────────────────────────────────────────

    private function cachedSpeechCharacters(string $content): int
    {
        if (trim($content) === '') return 0;
        return Cache::remember(
            'audiobook:eleven-chars:v2:' . hash('sha256', $content),
            now()->addDay(),
            fn () => app(AudiobookChapterChunkService::class)->estimateElevenLabsCharacters($content)
        );
    }

    public function render()
    {
        $collectionGroups = app(AudiobookCollectionGrouping::class)->groups($this->savedBooks);
        $visibleCollectionGroups = array_values(array_filter($collectionGroups,
            fn ($group) => $this->collectionFilter === '' || $group['key'] === $this->collectionFilter));
        $visibleSavedBooks = collect($this->savedBooks)->map(function ($group) {
            $group['variants'] = array_values(array_filter($group['variants'],
                fn ($variant) => $this->collectionFilter === '' || $variant['collection_key'] === $this->collectionFilter));
            return $group;
        })->filter(fn ($group) => $group['variants'] !== [])->values()->all();
        $loadedSavedVariant = collect($collectionGroups)->flatMap(fn ($group) => $group['variants'])
            ->firstWhere('id', $this->savedBookId);
        $selectedBookVisible = collect($visibleCollectionGroups)->flatMap(fn ($group) => $group['variants'])
            ->contains('id', $this->savedBookId);
        $visibleBookCount = array_sum(array_column($visibleCollectionGroups, 'books_count'));
        $visibleNarrationCount = array_sum(array_column($visibleCollectionGroups, 'variants_count'));

        $activeIndex = collect($this->chapters)
            ->search(fn($c) => $c['id'] === $this->activeChapterId);

        $isCurrentAudioVariant = $this->isCurrentAudioVariantLoaded();
        $doneCount      = $isCurrentAudioVariant ? collect($this->chapters)->where('status', 'done')->count() : 0;
        $pendingCount   = $isCurrentAudioVariant
            ? collect($this->chapters)->whereIn('status', ['pending', 'error'])->count()
            : count($this->chapters);
        $totalCount     = count($this->chapters);
        $chapterCharacterCounts = array_map(function ($chapter) {
            if (array_key_exists('speech_chars', $chapter)) return (int) $chapter['speech_chars'];
            $content = trim((string) ($chapter['ssml_content'] ?? '')) !== ''
                ? (string) $chapter['ssml_content']
                : (string) ($chapter['plain_content'] ?? '');
            return $this->cachedSpeechCharacters($content);
        }, $this->chapters);
        $totalSpeechCharacters = array_sum($chapterCharacterCounts);

        return view('livewire.admin.audio-book-generator', compact(
            'activeIndex', 'doneCount', 'pendingCount', 'totalCount', 'isCurrentAudioVariant',
            'chapterCharacterCounts', 'totalSpeechCharacters',
            'collectionGroups', 'visibleCollectionGroups', 'visibleSavedBooks', 'loadedSavedVariant',
            'selectedBookVisible', 'visibleBookCount', 'visibleNarrationCount'
        ))->layout('components.layouts.admin', [
            'title' => 'Audiobook Generator',
        ]);
    }

    private function currentVoiceSignature(): string
    {
        return $this->voiceSignatureFor($this->engine, $this->language, $this->speaker);
    }

    private function voiceSignatureFor(?string $engine, ?string $language, ?string $speaker): string
    {
        return implode('|', [
            strtolower(trim((string) ($engine ?? ''))),
            strtolower(trim((string) ($language ?? ''))),
            strtolower(trim((string) ($speaker ?? ''))),
        ]);
    }

    private function isCurrentAudioVariantLoaded(): bool
    {
        return !empty($this->loadedVariantSignature)
            && $this->loadedVariantSignature === $this->currentVoiceSignature();
    }

    private function currentAudioGenerationOptions(): array
    {
        return [
            'language' => $this->language,
            'speaker' => $this->speaker,
            'engine' => $this->engine,
            'model' => $this->engine === 'elevenlabs' ? $this->elevenModel : null,
            'stability' => $this->engine === 'elevenlabs' ? $this->elevenStability : null,
            'similarity' => $this->engine === 'elevenlabs' ? $this->elevenSimilarity : null,
            'speakerStyle' => $this->speakerStyle ?: null,
            'speakerPersonality' => $this->speakerPersonality ?: null,
            'expressionStyle' => $this->expressionStyle ?: null,
            'prosodyRate' => $this->prosodyRate === 'custom' ? $this->customRate : $this->prosodyRate,
            'prosodyPitch' => $this->prosodyPitch === 'custom' ? $this->customPitch : $this->prosodyPitch,
            'prosodyVolume' => $this->prosodyVolume === 'custom' ? $this->customVolume : $this->prosodyVolume,
        ];
    }

    private function syncResolvedPreview(): void
    {
        $this->resolvedPreviewUrl = '';
        $this->resolvedPreviewLabel = '';

        if ($this->customPreviewAudioPath && Storage::disk('local')->exists($this->customPreviewAudioPath)) {
            $this->resolvedPreviewUrl = app(AudioSecurityService::class)
                ->generateSignedUrl($this->customPreviewAudioPath, null, 60 * 24 * 30);
            $this->resolvedPreviewLabel = 'Custom uploaded preview';
            return;
        }

        if ($this->customPreviewAudioUrl) {
            $this->resolvedPreviewUrl = $this->customPreviewAudioUrl;
            $this->resolvedPreviewLabel = 'Custom uploaded preview';
            return;
        }

        if ($this->previewChapterNumber !== '') {
            $chapterIndex = ((int) $this->previewChapterNumber) - 1;
            $chapter = $this->chapters[$chapterIndex] ?? null;
            if ($chapter && !empty($chapter['audio_url'])) {
                $this->resolvedPreviewUrl = $chapter['audio_url'];
                $this->resolvedPreviewLabel = 'Chapter preview: ' . ($chapter['title'] ?: 'Chapter ' . $this->previewChapterNumber);
                return;
            }

            $this->resolvedPreviewLabel = 'Selected preview chapter has no generated audio yet.';
            return;
        }

        foreach ($this->chapters as $chapter) {
            if (($chapter['status'] ?? '') === 'done' && !empty($chapter['audio_url'])) {
                $this->resolvedPreviewUrl = $chapter['audio_url'];
                $this->resolvedPreviewLabel = 'Fallback preview: ' . ($chapter['title'] ?: 'Generated chapter');
                return;
            }
        }
    }

    private function freshChapterAudioUrl(TtsAudiobookChapter $chapter): string
    {
        $audioPath = trim((string) ($chapter->audio_path ?? ''));

        if ($audioPath !== '' && Storage::disk('local')->exists($audioPath)) {
            return app(AudioSecurityService::class)
                ->generateSignedUrl($audioPath, null, 60 * 24 * 30);
        }

        return trim((string) ($chapter->audio_url ?? ''));
    }

    private function normaliseVolume(mixed $value, float $default): float
    {
        if (!is_numeric($value)) {
            return $default;
        }

        return max(0.0, min(1.0, (float) $value));
    }
}

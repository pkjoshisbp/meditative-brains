<?php

namespace App\Services;

use App\Models\TtsAudiobook;
use App\Models\TtsAudiobookChapter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AudiobookChapterChunkService
{
    public function __construct(
        private TtsAudioGeneratorService $tts,
        private AudioSecurityService $security,
    ) {
    }

    public function synchroniseChapter(TtsAudiobookChapter $chapter, bool $persist = true): array
    {
        $content = $this->resolveSourceContent($chapter);
        $segments = $this->splitIntoChunks($content);
        $existingManifest = $this->normaliseManifest($chapter->chunk_manifest ?? []);
        $hasLegacyChapterAudio = $existingManifest === [] && $this->chapterAudioExists($chapter);
        $existingQueues = [];

        foreach ($existingManifest as $entry) {
            $existingQueues[$entry['hash']][] = $entry;
        }

        $newManifest = [];
        $dirtyChunkNumbers = [];
        $existingHashes = array_map(fn (array $entry) => $entry['hash'], $existingManifest);
        $newHashes = [];

        foreach ($segments as $index => $segment) {
            $text = $segment['text'];
            $sourceSection = $segment['source_section'];
            $timing = $this->splitTrailingSilence($text);
            $speechText = $timing['speechText'];
            $trailingSilenceMs = $timing['trailingSilenceMs'];
            $hash = $this->chunkHash($speechText);
            $matched = null;

            if (!empty($existingQueues[$hash])) {
                $matched = array_shift($existingQueues[$hash]);
            }

            $audioPath = $matched['audio_path'] ?? null;
            $audioTrailingSilenceMs = (int) ($matched['audio_trailing_silence_ms'] ?? 0);

            // Legacy chunks may already contain their trailing Azure break. They
            // remain reusable while that duration is unchanged. Once the pause
            // changes, regenerate the speech without the break and append local
            // silence from then on.
            if ($audioPath && $audioTrailingSilenceMs > 0 && $audioTrailingSilenceMs !== $trailingSilenceMs) {
                $audioPath = null;
                $audioTrailingSilenceMs = 0;
            }

            if ($audioPath && !Storage::disk('local')->exists($audioPath)) {
                $audioPath = null;
                $audioTrailingSilenceMs = 0;
            }

            $isSilenceOnly = $speechText === '' && $trailingSilenceMs > 0;

            $newManifest[] = [
                'sequence' => $index + 1,
                'source_section' => $sourceSection,
                'text' => $text,
                'speech_text' => $speechText,
                'hash' => $hash,
                'trailing_silence_ms' => $trailingSilenceMs,
                'audio_trailing_silence_ms' => $audioTrailingSilenceMs,
                'audio_settings_fingerprint' => $matched['audio_settings_fingerprint'] ?? null,
                'audio_path' => $audioPath,
                'status' => ($audioPath || $isSilenceOnly) ? 'done' : 'pending',
            ];
            $newHashes[] = $hash;

            $samePosition = isset($existingManifest[$index])
                && $existingManifest[$index]['hash'] === $hash
                && $existingManifest[$index]['text'] === $text
                && (int) ($existingManifest[$index]['trailing_silence_ms'] ?? 0) === $trailingSilenceMs;

            if (!$samePosition || (!$audioPath && !$isSilenceOnly)) {
                $dirtyChunkNumbers[] = $index + 1;
            }
        }

        $chapterDirty = $dirtyChunkNumbers !== [] || $existingHashes !== $newHashes;

        if ($persist) {
            $chapter->chunk_manifest = $newManifest;

            if ($chapterDirty && !$hasLegacyChapterAudio) {
                $chapter->audio_path = null;
                $chapter->audio_url = null;
                $chapter->status = 'pending';
            }

            $chapter->save();
        }

        return [
            'manifest' => $newManifest,
            'dirtyChunkNumbers' => array_values(array_unique($dirtyChunkNumbers)),
            'chapterDirty' => $chapterDirty,
        ];
    }

    public function generateChapterAudio(
        TtsAudiobook $book,
        TtsAudiobookChapter $chapter,
        array $voiceOptions,
        array $forceChunkNumbers = []
    ): array {
        $sync = $this->synchroniseChapter($chapter, false);
        $manifest = $sync['manifest'];
        $forceChunkNumbers = array_map('intval', $forceChunkNumbers);
        $elevenSettingsHash = ($voiceOptions['engine'] ?? '') === 'elevenlabs'
            ? sha1(implode('|', [
                $voiceOptions['speaker'] ?? '', $voiceOptions['model'] ?? '',
                $voiceOptions['stability'] ?? '', $voiceOptions['similarity'] ?? '',
                $voiceOptions['prosodyRate'] ?? '',
            ]))
            : null;
        $settingsChanged = $elevenSettingsHash !== null && collect($manifest)->contains(
            fn ($entry) => ($entry['audio_settings_fingerprint'] ?? '') !== $elevenSettingsHash
        );

        if ($manifest === []) {
            throw new \RuntimeException('No section content available for this chapter.');
        }

        if (
            $forceChunkNumbers === []
            && !$sync['chapterDirty']
            && !$settingsChanged
            && $chapter->status === 'done'
            && $chapter->audio_path
            && Storage::disk('local')->exists($chapter->audio_path)
        ) {
            $signedUrl = $this->security->generateSignedUrl($chapter->audio_path, null, 60 * 24 * 365);
            $chapter->audio_url = $signedUrl;
            $chapter->save();

            return [
                'audio_url' => $signedUrl,
                'generatedChunkNumbers' => [],
                'manifest' => $chapter->chunk_manifest ?? $manifest,
            ];
        }

        $generatedChunkNumbers = [];
        $inputPaths = [];
        $chunkCategory = $this->chunkCategory($book, $chapter);

        // Fetch Azure sections in small parallel HTTP batches. File conversion and
        // chapter concatenation remain ordered, and unchanged chunks remain cached.
        $azureParallel = [];
        if (($voiceOptions['engine'] ?? $book->engine ?? '') === 'azure') {
            $azureItems = [];
            foreach ($manifest as $index => $entry) {
                $chunkNumber = $index + 1;
                $force = in_array($chunkNumber, $forceChunkNumbers, true);
                $silent = trim((string) ($entry['speech_text'] ?? '')) === ''
                    && (int) ($entry['trailing_silence_ms'] ?? 0) > 0;
                $needs = $force || empty($entry['audio_path']) || ($entry['status'] ?? 'pending') !== 'done';
                if ($needs && !$silent) {
                    $azureItems[$index] = [
                        'text' => $entry['speech_text'],
                        'forceRegenerate' => $force,
                    ];
                }
            }
            if ($azureItems !== []) {
                $azureParallel = $this->tts->generateAzureParallel($azureItems, array_merge($voiceOptions, [
                    'storageType' => 'audiobook', 'category' => $chunkCategory,
                ]), 3);
            }
        }

        foreach ($manifest as $index => $entry) {
            $chunkNumber = $index + 1;
            $forceRegenerate = in_array($chunkNumber, $forceChunkNumbers, true);
            $isSilenceOnly = trim((string) ($entry['speech_text'] ?? '')) === ''
                && (int) ($entry['trailing_silence_ms'] ?? 0) > 0;
            $needsGeneration = $forceRegenerate
                || ($elevenSettingsHash !== null && ($entry['audio_settings_fingerprint'] ?? '') !== $elevenSettingsHash)
                || empty($entry['audio_path'])
                || ($entry['status'] ?? 'pending') !== 'done';

            if ($needsGeneration && !$isSilenceOnly) {
                $result = $azureParallel[$index] ?? $this->tts->generateForMessage($entry['speech_text'], array_merge($voiceOptions, [
                    'storageType' => 'audiobook',
                    'category' => $chunkCategory,
                    'forceRegenerate' => $forceRegenerate,
                ]));

                $entry['audio_path'] = $result['relativePath'];
                $entry['audio_trailing_silence_ms'] = 0;
                $entry['audio_settings_fingerprint'] = $elevenSettingsHash;
                $entry['status'] = 'done';
                $generatedChunkNumbers[] = $chunkNumber;
            }

            if (!$isSilenceOnly) {
                $absolutePath = storage_path('app/' . ltrim((string) $entry['audio_path'], '/'));
                if (!file_exists($absolutePath)) {
                    throw new \RuntimeException('Section audio file is missing: ' . $entry['audio_path']);
                }

                $inputPaths[] = $absolutePath;
            } else {
                $entry['status'] = 'done';
            }

            $localSilenceMs = max(
                0,
                (int) ($entry['trailing_silence_ms'] ?? 0)
                    - (int) ($entry['audio_trailing_silence_ms'] ?? 0)
            );
            if ($localSilenceMs > 0) {
                $inputPaths[] = $this->tts->createSilenceAudio($localSilenceMs);
            }

            $manifest[$index] = $entry;
        }

        $compiledStoragePath = $this->compiledStoragePath($book, $chapter, $voiceOptions, $manifest);
        $compiledAbsolutePath = storage_path('app/' . $compiledStoragePath);
        $this->tts->concatenateAudioFiles($inputPaths, $compiledAbsolutePath);

        $signedUrl = $this->security->encryptRawAudioAndSign($compiledAbsolutePath, $compiledStoragePath, true);
        $encryptedPath = 'audio/encrypted/tts-messages/'
            . preg_replace('/\.[^.]+$/', '', ltrim($compiledStoragePath, '/'))
            . '.enc';

        $chapter->chunk_manifest = $manifest;
        $chapter->audio_path = $encryptedPath;
        $chapter->audio_url = $signedUrl;
        $chapter->status = 'done';
        $chapter->save();

        // Timing is derived after successful audio compilation and chapter save.
        // A failure here must not break a valid audiobook or replace its old timeline.
        try {
            if (!app(AudiobookSpeechTimelineService::class)->generate($chapter, $manifest)) {
                \Illuminate\Support\Facades\Log::warning('Audiobook timeline unavailable', ['chapter_id' => $chapter->id]);
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Audiobook timeline failed', [
                'chapter_id' => $chapter->id, 'error' => $e->getMessage(),
            ]);
        }

        return [
            'audio_url' => $signedUrl,
            'generatedChunkNumbers' => $generatedChunkNumbers,
            'manifest' => $manifest,
        ];
    }

    public function composeChapterContent(array $segments): string
    {
        $segments = array_values(array_filter(array_map(
            fn ($segment) => $this->normaliseText((string) (is_array($segment) ? ($segment['text'] ?? '') : $segment)),
            $segments
        ), fn (string $segment) => $segment !== ''));

        return implode("\n\n", $segments);
    }

    /** Estimated Unicode characters in the actual ElevenLabs speech requests (excluding local pauses). */
    public function estimateElevenLabsCharacters(string $content): int
    {
        $total = 0;
        $eleven = app(ElevenLabsTtsService::class);
        foreach ($this->splitIntoChunks($content) as $chunk) {
            $speech = $this->splitTrailingSilence($chunk['text'])['speechText'];
            if ($speech !== '') {
                $total += mb_strlen($eleven->prepareText($speech), 'UTF-8');
            }
        }
        return $total;
    }

    public function usesSsml(TtsAudiobookChapter $chapter): bool
    {
        return trim((string) ($chapter->ssml_content ?? '')) !== '';
    }

    private function resolveSourceContent(TtsAudiobookChapter $chapter): string
    {
        $ssml = $this->normaliseText((string) ($chapter->ssml_content ?? ''));
        if ($ssml !== '') {
            return $ssml;
        }

        return $this->normaliseText((string) ($chapter->plain_content ?? ''));
    }

    /**
     * Split editable sections into audio chunks. A pause at the end of a line
     * is a local-audio boundary; an inline pause remains part of the Azure
     * request so Azure can preserve the intended mid-sentence prosody.
     *
     * @return array<int, array{text: string, source_section: int}>
     */
    private function splitIntoChunks(string $content): array
    {
        $content = $this->normaliseText($content);
        if ($content === '') {
            return [];
        }

        $paragraphs = preg_split('/\n\s*\n/', $content) ?: [];
        $paragraphs = array_values(array_filter(array_map([$this, 'normaliseText'], $paragraphs), fn ($text) => $text !== ''));

        // Preserve the original sentence-level chunking for a single plain-text
        // paragraph that has no explicit timing or markup.
        if (count($paragraphs) === 1 && !str_contains($content, '<') && !str_contains($content, '[')) {
            $sentences = preg_split('/(?<=[.!?])\s+(?=[A-Z0-9"\'])/u', $content) ?: [];
            $sentences = array_values(array_filter(array_map([$this, 'normaliseText'], $sentences), fn ($text) => $text !== ''));

            return array_map(fn (string $text, int $index) => [
                'text' => $text,
                'source_section' => $index + 1,
            ], $sentences !== [] ? $sentences : [$content], array_keys($sentences !== [] ? $sentences : [$content]));
        }

        $chunks = [];

        foreach ($paragraphs as $sectionIndex => $paragraph) {
            $sectionNumber = $sectionIndex + 1;
            $buffer = [];

            foreach (explode("\n", $paragraph) as $line) {
                $buffer[] = $line;

                if (preg_match('/\[(?:pause|silence):\d+\]\s*$/i', $line)) {
                    $text = $this->normaliseText(implode("\n", $buffer));
                    if ($text !== '') {
                        $chunks[] = ['text' => $text, 'source_section' => $sectionNumber];
                    }
                    $buffer = [];
                }
            }

            $remainder = $this->normaliseText(implode("\n", $buffer));
            if ($remainder !== '') {
                $chunks[] = ['text' => $remainder, 'source_section' => $sectionNumber];
            }
        }

        return $chunks;
    }

    private function chunkCategory(TtsAudiobook $book, TtsAudiobookChapter $chapter): string
    {
        return implode('/', array_filter([
            Str::slug((string) $book->book_title),
            'chapter-' . str_pad((string) $chapter->chapter_number, 2, '0', STR_PAD_LEFT),
            'segments',
        ]));
    }

    private function compiledStoragePath(
        TtsAudiobook $book,
        TtsAudiobookChapter $chapter,
        array $voiceOptions,
        array $manifest
    ): string {
        $manifestFingerprint = $this->manifestFingerprint($manifest);
        $settingsFingerprint = substr(sha1(implode('|', [
            $voiceOptions['engine'] ?? $book->engine ?? 'azure',
            $voiceOptions['language'] ?? $book->language ?? 'en-US',
            $voiceOptions['speaker'] ?? $book->speaker ?? 'voice',
            $voiceOptions['speakerStyle'] ?? '',
            $voiceOptions['speakerPersonality'] ?? '',
            $voiceOptions['expressionStyle'] ?? '',
            $voiceOptions['prosodyRate'] ?? '',
            $voiceOptions['model'] ?? '',
            $voiceOptions['stability'] ?? '',
            $voiceOptions['similarity'] ?? '',
            $voiceOptions['prosodyPitch'] ?? '',
            $voiceOptions['prosodyVolume'] ?? '',
        ])), 0, 8);

        return 'audiobook/' . implode('/', array_filter([
            $book->language ?: 'en-US',
            Str::slug((string) $book->book_title) ?: 'audiobook',
            Str::slug((string) $book->speaker) ?: 'voice',
            'compiled',
            sprintf(
                'chapter-%02d-%s-%s-%s.m4a',
                $chapter->chapter_number,
                Str::slug((string) $chapter->title) ?: 'chapter',
                $settingsFingerprint,
                $manifestFingerprint,
            ),
        ]));
    }

    private function normaliseManifest(array $manifest): array
    {
        $normalised = [];

        foreach ($manifest as $index => $entry) {
            if (!is_array($entry)) {
                continue;
            }

            $text = $this->normaliseText((string) ($entry['text'] ?? ''));
            if ($text === '') {
                continue;
            }

            $timing = $this->splitTrailingSilence($text);
            $speechText = $timing['speechText'];
            $trailingSilenceMs = $timing['trailingSilenceMs'];

            $audioPath = $entry['audio_path'] ?? null;
            $isSilenceOnly = $speechText === '' && $trailingSilenceMs > 0;
            $status = (($audioPath && Storage::disk('local')->exists($audioPath)) || $isSilenceOnly)
                ? 'done'
                : 'pending';

            // Manifests created before local-silence support contain the break in
            // their Azure audio. New manifests explicitly record zero here.
            $audioTrailingSilenceMs = array_key_exists('audio_trailing_silence_ms', $entry)
                ? (int) $entry['audio_trailing_silence_ms']
                : ($audioPath ? $trailingSilenceMs : 0);

            $normalised[] = [
                'sequence' => $index + 1,
                'source_section' => max(1, (int) ($entry['source_section'] ?? ($index + 1))),
                'text' => $text,
                'speech_text' => $speechText,
                'hash' => $this->chunkHash($speechText),
                'trailing_silence_ms' => $trailingSilenceMs,
                'audio_trailing_silence_ms' => $audioTrailingSilenceMs,
                'audio_settings_fingerprint' => $entry['audio_settings_fingerprint'] ?? null,
                'audio_path' => $audioPath,
                'status' => $status,
            ];
        }

        return $normalised;
    }

    private function chapterAudioExists(TtsAudiobookChapter $chapter): bool
    {
        $audioPath = trim((string) ($chapter->audio_path ?? ''));

        return $audioPath !== '' && Storage::disk('local')->exists($audioPath);
    }

    private function chunkHash(string $text): string
    {
        return sha1($this->normaliseText($text));
    }

    private function normaliseText(string $text): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $lines = array_map(fn ($line) => rtrim($line), explode("\n", $text));

        return trim(implode("\n", $lines));
    }

    /**
     * Remove only pause markers at the very end of a chunk. Any marker followed
     * by more spoken content remains in speechText and is rendered by Azure.
     *
     * @return array{speechText: string, trailingSilenceMs: int}
     */
    private function splitTrailingSilence(string $text): array
    {
        $text = $this->normaliseText($text);
        $trailingSilenceMs = 0;

        if (preg_match('/(?:\s*\[(?:pause|silence):(\d+)\]\s*)+$/i', $text, $trailingBlock)) {
            preg_match_all('/\[(?:pause|silence):(\d+)\]/i', $trailingBlock[0], $durations);
            $trailingSilenceMs = array_sum(array_map('intval', $durations[1] ?? []));
            $text = $this->normaliseText(substr($text, 0, -strlen($trailingBlock[0])));
        }

        return [
            'speechText' => $text,
            'trailingSilenceMs' => $trailingSilenceMs,
        ];
    }

    public function manifestFingerprint(array $manifest): string
    {
        $parts = array_map(fn (array $entry) => implode(':', [
            (string) ($entry['hash'] ?? ''),
            (int) ($entry['trailing_silence_ms'] ?? 0),
        ]), $manifest);

        return substr(sha1(implode('|', $parts)), 0, 12);
    }
}

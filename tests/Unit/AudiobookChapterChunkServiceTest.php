<?php

namespace Tests\Unit;

use App\Models\TtsAudiobook;
use App\Models\TtsAudiobookChapter;
use App\Services\AudiobookChapterChunkService;
use App\Services\AudioSecurityService;
use App\Services\TtsAudioGeneratorService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Mockery;
use Tests\TestCase;

class AudiobookChapterChunkServiceTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();

        parent::tearDown();
    }

    public function test_synchronise_marks_only_changed_section_dirty(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('audiobook/test/chunk-1.aac', 'first');
        Storage::disk('local')->put('audiobook/test/chunk-2.aac', 'second');

        $service = new AudiobookChapterChunkService(
            Mockery::mock(TtsAudioGeneratorService::class),
            Mockery::mock(AudioSecurityService::class),
        );

        $chapter = new TtsAudiobookChapter([
            'plain_content' => "First sentence.\n\nChanged second sentence.",
            'chunk_manifest' => [
                [
                    'sequence' => 1,
                    'text' => 'First sentence.',
                    'hash' => sha1('First sentence.'),
                    'audio_path' => 'audiobook/test/chunk-1.aac',
                    'status' => 'done',
                ],
                [
                    'sequence' => 2,
                    'text' => 'Second sentence.',
                    'hash' => sha1('Second sentence.'),
                    'audio_path' => 'audiobook/test/chunk-2.aac',
                    'status' => 'done',
                ],
            ],
        ]);

        $result = $service->synchroniseChapter($chapter, false);

        $this->assertSame([2], $result['dirtyChunkNumbers']);
        $this->assertSame('audiobook/test/chunk-1.aac', $result['manifest'][0]['audio_path']);
        $this->assertNull($result['manifest'][1]['audio_path']);
        $this->assertSame('done', $result['manifest'][0]['status']);
        $this->assertSame('pending', $result['manifest'][1]['status']);
    }

    public function test_synchronise_preserves_legacy_chapter_audio_when_creating_manifest(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('audio/encrypted/tts-messages/audiobook/test/chapter.enc', 'audio');

        $service = new AudiobookChapterChunkService(
            Mockery::mock(TtsAudioGeneratorService::class),
            Mockery::mock(AudioSecurityService::class),
        );

        $chapter = new class([
            'plain_content' => "First paragraph.\n\nSecond paragraph.",
            'chunk_manifest' => [],
            'audio_path' => 'audio/encrypted/tts-messages/audiobook/test/chapter.enc',
            'audio_url' => 'https://example.test/old-signed-url',
            'status' => 'done',
        ]) extends TtsAudiobookChapter {
            public function save(array $options = []): bool
            {
                return true;
            }
        };

        $result = $service->synchroniseChapter($chapter);

        $this->assertTrue($result['chapterDirty']);
        $this->assertSame('audio/encrypted/tts-messages/audiobook/test/chapter.enc', $chapter->audio_path);
        $this->assertSame('https://example.test/old-signed-url', $chapter->audio_url);
        $this->assertSame('done', $chapter->status);
    }

    public function test_trailing_pause_change_reuses_locally_timed_speech_audio(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('audiobook/test/chunk-1.m4a', 'speech');

        $service = new AudiobookChapterChunkService(
            Mockery::mock(TtsAudioGeneratorService::class),
            Mockery::mock(AudioSecurityService::class),
        );

        $chapter = new TtsAudiobookChapter([
            'plain_content' => 'Keep this sentence. [pause:650]',
            'chunk_manifest' => [[
                'sequence' => 1,
                'text' => 'Keep this sentence. [pause:500]',
                'speech_text' => 'Keep this sentence.',
                'hash' => sha1('Keep this sentence.'),
                'trailing_silence_ms' => 500,
                'audio_trailing_silence_ms' => 0,
                'audio_path' => 'audiobook/test/chunk-1.m4a',
                'status' => 'done',
            ]],
        ]);

        $result = $service->synchroniseChapter($chapter, false);

        $this->assertSame([1], $result['dirtyChunkNumbers']);
        $this->assertSame('Keep this sentence.', $result['manifest'][0]['speech_text']);
        $this->assertSame(650, $result['manifest'][0]['trailing_silence_ms']);
        $this->assertSame('audiobook/test/chunk-1.m4a', $result['manifest'][0]['audio_path']);
        $this->assertSame('done', $result['manifest'][0]['status']);
    }

    public function test_mid_paragraph_pause_remains_in_azure_speech_text(): void
    {
        Storage::fake('local');

        $service = new AudiobookChapterChunkService(
            Mockery::mock(TtsAudioGeneratorService::class),
            Mockery::mock(AudioSecurityService::class),
        );

        $chapter = new TtsAudiobookChapter([
            'plain_content' => 'First sentence. [pause:500] Second sentence.',
            'chunk_manifest' => [],
        ]);

        $result = $service->synchroniseChapter($chapter, false);

        $this->assertSame('First sentence. [pause:500] Second sentence.', $result['manifest'][0]['speech_text']);
        $this->assertSame(0, $result['manifest'][0]['trailing_silence_ms']);
    }

    public function test_line_ending_pause_changes_reuse_all_speech_audio(): void
    {
        Storage::fake('local');

        $lines = [
            'Understanding why the practice matters is not enough.',
            'The gap between knowing and doing is the gap where most good intentions end.',
            'This chapter gives you the concrete daily structure —',
            'simple enough to actually use,',
            'and comprehensive enough to actually work.',
        ];

        $manifest = [];
        foreach ($lines as $index => $line) {
            $path = 'audiobook/test/line-'.($index + 1).'.m4a';
            Storage::disk('local')->put($path, 'speech');
            $manifest[] = [
                'sequence' => $index + 1,
                'source_section' => 1,
                'text' => $line.' [pause:650]',
                'speech_text' => $line,
                'hash' => sha1($line),
                'trailing_silence_ms' => 650,
                'audio_trailing_silence_ms' => 0,
                'audio_path' => $path,
                'status' => 'done',
            ];
        }

        $service = new AudiobookChapterChunkService(
            Mockery::mock(TtsAudioGeneratorService::class),
            Mockery::mock(AudioSecurityService::class),
        );
        $chapter = new TtsAudiobookChapter([
            'plain_content' => implode("\n", array_map(fn (string $line) => $line.' [pause:700]', $lines)),
            'chunk_manifest' => $manifest,
        ]);

        $result = $service->synchroniseChapter($chapter, false);

        $this->assertCount(5, $result['manifest']);
        $this->assertSame([1, 2, 3, 4, 5], $result['dirtyChunkNumbers']);
        foreach ($result['manifest'] as $index => $entry) {
            $this->assertSame($lines[$index], $entry['speech_text']);
            $this->assertSame(700, $entry['trailing_silence_ms']);
            $this->assertSame($manifest[$index]['audio_path'], $entry['audio_path']);
            $this->assertSame('done', $entry['status']);
            $this->assertSame(1, $entry['source_section']);
        }
    }

    public function test_legacy_azure_pause_is_reused_until_its_duration_changes(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('audiobook/test/legacy.m4a', 'speech-with-azure-pause');

        $service = new AudiobookChapterChunkService(
            Mockery::mock(TtsAudioGeneratorService::class),
            Mockery::mock(AudioSecurityService::class),
        );

        $manifest = [[
            'sequence' => 1,
            'text' => 'Legacy sentence. [pause:500]',
            'hash' => sha1('Legacy sentence. [pause:500]'),
            'audio_path' => 'audiobook/test/legacy.m4a',
            'status' => 'done',
        ]];

        $unchanged = new TtsAudiobookChapter([
            'plain_content' => 'Legacy sentence. [pause:500]',
            'chunk_manifest' => $manifest,
        ]);
        $unchangedResult = $service->synchroniseChapter($unchanged, false);
        $this->assertSame('audiobook/test/legacy.m4a', $unchangedResult['manifest'][0]['audio_path']);
        $this->assertSame(500, $unchangedResult['manifest'][0]['audio_trailing_silence_ms']);

        $changed = new TtsAudiobookChapter([
            'plain_content' => 'Legacy sentence. [pause:650]',
            'chunk_manifest' => $manifest,
        ]);
        $changedResult = $service->synchroniseChapter($changed, false);
        $this->assertNull($changedResult['manifest'][0]['audio_path']);
        $this->assertSame('pending', $changedResult['manifest'][0]['status']);
    }

    public function test_pause_only_change_rebuilds_with_local_silence_without_tts(): void
    {
        $oldStoragePath = $this->app->storagePath();
        $oldLocalRoot = config('filesystems.disks.local.root');
        $testStoragePath = sys_get_temp_dir().'/audiobook-pause-test-'.Str::uuid();
        mkdir($testStoragePath.'/app/audiobook/existing', 0775, true);
        $this->app->useStoragePath($testStoragePath);
        config()->set('filesystems.disks.local.root', $testStoragePath.'/app');
        Storage::forgetDisk('local');
        Storage::disk('local')->put('audiobook/existing/speech.m4a', 'speech');
        Storage::disk('local')->put('audiobook/existing/silence-650.m4a', 'silence');

        try {
            $speechPath = storage_path('app/audiobook/existing/speech.m4a');
            $silencePath = storage_path('app/audiobook/existing/silence-650.m4a');

            $tts = Mockery::mock(TtsAudioGeneratorService::class);
            $tts->shouldNotReceive('generateForMessage');
            $tts->shouldReceive('createSilenceAudio')->once()->with(650)->andReturn($silencePath);
            $tts->shouldReceive('concatenateAudioFiles')->once()
                ->withArgs(function (array $inputPaths, string $outputPath) use ($speechPath, $silencePath): bool {
                    $this->assertSame([$speechPath, $silencePath], $inputPaths);
                    if (!is_dir(dirname($outputPath))) {
                        mkdir(dirname($outputPath), 0775, true);
                    }
                    file_put_contents($outputPath, 'compiled');

                    return true;
                });

            $security = Mockery::mock(AudioSecurityService::class);
            $security->shouldReceive('encryptRawAudioAndSign')->once()->andReturn('https://example.test/chapter.m4a');
            $service = new AudiobookChapterChunkService($tts, $security);

            $book = new TtsAudiobook([
                'book_title' => 'Pause Test',
                'language' => 'en-IN',
                'speaker' => 'en-IN-RehaanNeural',
                'engine' => 'azure',
            ]);
            $chapter = new class([
                'chapter_number' => 1,
                'title' => 'Test Chapter',
                'plain_content' => 'Keep this sentence. [pause:650]',
                'chunk_manifest' => [[
                    'sequence' => 1,
                    'text' => 'Keep this sentence. [pause:500]',
                    'speech_text' => 'Keep this sentence.',
                    'hash' => sha1('Keep this sentence.'),
                    'trailing_silence_ms' => 500,
                    'audio_trailing_silence_ms' => 0,
                    'audio_path' => 'audiobook/existing/speech.m4a',
                    'status' => 'done',
                ]],
                'status' => 'done',
            ]) extends TtsAudiobookChapter {
                public function save(array $options = []): bool
                {
                    return true;
                }
            };

            $result = $service->generateChapterAudio($book, $chapter, []);

            $this->assertSame([], $result['generatedChunkNumbers']);
            $this->assertSame(650, $result['manifest'][0]['trailing_silence_ms']);
            $this->assertSame('https://example.test/chapter.m4a', $result['audio_url']);
        } finally {
            Storage::forgetDisk('local');
            $this->app->useStoragePath($oldStoragePath);
            config()->set('filesystems.disks.local.root', $oldLocalRoot);
            Storage::forgetDisk('local');
            if (is_dir($testStoragePath)) {
                \Illuminate\Support\Facades\File::deleteDirectory($testStoragePath);
            }
        }
    }

    public function test_full_regeneration_forces_fresh_tts_for_every_section(): void
    {
        $oldStoragePath = $this->app->storagePath();
        $oldLocalRoot = config('filesystems.disks.local.root');
        $testStoragePath = sys_get_temp_dir().'/audiobook-force-test-'.Str::uuid();
        mkdir($testStoragePath.'/app/audiobook/existing', 0775, true);
        $this->app->useStoragePath($testStoragePath);
        config()->set('filesystems.disks.local.root', $testStoragePath.'/app');
        Storage::forgetDisk('local');
        Storage::disk('local')->put('audiobook/existing/one.m4a', 'old-one');
        Storage::disk('local')->put('audiobook/existing/two.m4a', 'old-two');

        try {
            $generated = 0;
            $tts = Mockery::mock(TtsAudioGeneratorService::class);
            $tts->shouldReceive('generateForMessage')->twice()
                ->withArgs(function (string $text, array $options): bool {
                    return in_array($text, ['First section.', 'Second section.'], true)
                        && ($options['forceRegenerate'] ?? false) === true;
                })
                ->andReturnUsing(function () use (&$generated): array {
                    $generated++;
                    $path = "audiobook/generated/section-{$generated}.m4a";
                    Storage::disk('local')->put($path, "fresh-{$generated}");

                    return ['relativePath' => $path, 'audioUrl' => '', 'absolutePath' => storage_path('app/'.$path)];
                });
            $tts->shouldReceive('concatenateAudioFiles')->once()
                ->andReturnUsing(function (array $inputPaths, string $outputPath): void {
                    if (!is_dir(dirname($outputPath))) {
                        mkdir(dirname($outputPath), 0775, true);
                    }
                    file_put_contents($outputPath, implode('', array_map('file_get_contents', $inputPaths)));
                });

            $security = Mockery::mock(AudioSecurityService::class);
            $security->shouldReceive('encryptRawAudioAndSign')->once()->andReturn('https://example.test/chapter.m4a');
            $service = new AudiobookChapterChunkService($tts, $security);

            $book = new TtsAudiobook([
                'book_title' => 'Force Test',
                'language' => 'en-IN',
                'speaker' => 'en-IN-RehaanNeural',
                'engine' => 'azure',
            ]);
            $chapter = new class([
                'chapter_number' => 1,
                'title' => 'Test Chapter',
                'plain_content' => "First section.\n\nSecond section.",
                'chunk_manifest' => [
                    ['sequence' => 1, 'text' => 'First section.', 'hash' => sha1('First section.'), 'audio_path' => 'audiobook/existing/one.m4a', 'status' => 'done'],
                    ['sequence' => 2, 'text' => 'Second section.', 'hash' => sha1('Second section.'), 'audio_path' => 'audiobook/existing/two.m4a', 'status' => 'done'],
                ],
                'status' => 'done',
            ]) extends TtsAudiobookChapter {
                public function save(array $options = []): bool
                {
                    return true;
                }
            };

            $result = $service->generateChapterAudio($book, $chapter, [], [1, 2]);

            $this->assertSame([1, 2], $result['generatedChunkNumbers']);
            $this->assertSame('https://example.test/chapter.m4a', $result['audio_url']);
        } finally {
            Storage::forgetDisk('local');
            $this->app->useStoragePath($oldStoragePath);
            config()->set('filesystems.disks.local.root', $oldLocalRoot);
            Storage::forgetDisk('local');
            if (is_dir($testStoragePath)) {
                \Illuminate\Support\Facades\File::deleteDirectory($testStoragePath);
            }
        }
    }
}

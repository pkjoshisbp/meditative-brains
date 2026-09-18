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

<?php

namespace Tests\Unit;

use App\Services\SoundscapeLayerGenerator;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SoundscapeLayerGeneratorTest extends TestCase
{
    public function test_common_library_contains_the_expected_compact_track_set(): void
    {
        $definitions = app(SoundscapeLayerGenerator::class)->commonDefinitions();

        $this->assertCount(38, $definitions);
        $this->assertCount(38, collect($definitions)->pluck('slug')->unique());
        $this->assertCount(16, collect($definitions)->where('type', 'isochronic'));
        $this->assertCount(9, collect($definitions)->where('type', 'monaural'));
        $this->assertCount(10, collect($definitions)->where('type', 'solfeggio'));
        $this->assertCount(3, collect($definitions)->where('type', 'noise'));
        $this->assertTrue(collect($definitions)->every('is_core', true));
    }

    public function test_generator_creates_a_small_playable_m4a_loop(): void
    {
        Storage::fake('local');
        $metadata = app(SoundscapeLayerGenerator::class)->generate([
            'type' => 'isochronic',
            'slug' => 'isochronic-8hz-test',
            'beat_hz' => 8,
            'carrier_hz' => 200,
        ], 10);

        Storage::disk('local')->assertExists($metadata['file_path']);
        $this->assertSame('m4a', $metadata['format']);
        $this->assertSame('audio/mp4', $metadata['mime_type']);
        $this->assertGreaterThanOrEqual(9900, $metadata['duration_ms']);
        $this->assertLessThanOrEqual(10100, $metadata['duration_ms']);
        $this->assertLessThan(150000, $metadata['size_bytes']);
        $this->assertSame(64, strlen($metadata['sha256']));
    }
}

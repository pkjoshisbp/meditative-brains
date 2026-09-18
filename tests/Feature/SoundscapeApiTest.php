<?php

namespace Tests\Feature;

use App\Models\SoundscapeLayerTrack;
use App\Models\SoundscapeProfile;
use App\Models\DynamicSoundscapePreset;
use App\Models\User;
use App\Services\BackgroundMusicService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Laravel\Sanctum\Sanctum;
use Mockery\MockInterface;
use Tests\TestCase;

class SoundscapeApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.default', 'soundscape_test');
        config()->set('database.connections.soundscape_test', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]);
        DB::purge('soundscape_test');
        DB::setDefaultConnection('soundscape_test');

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });

        $migration = require database_path('migrations/2026_08_17_170000_create_soundscape_tables.php');
        $migration->up();
        $migration = require database_path('migrations/2026_08_17_180000_replace_soundscape_renders_with_layer_tracks.php');
        $migration->up();
        $migration = require database_path('migrations/2026_08_31_120000_create_dynamic_soundscape_presets_table.php');
        $migration->up();
        $migration = require database_path('migrations/2026_08_31_120001_create_user_custom_presets_table.php');
        $migration->up();
    }

    public function test_catalog_exposes_read_only_presets_and_layer_options(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->mock(BackgroundMusicService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('listTracks')->once()->andReturn([
                ['id' => 'calm-piano', 'name' => 'Calm Piano'],
            ]);
        });
        SoundscapeLayerTrack::create([
            'type' => 'noise',
            'name' => 'Pink Noise',
            'slug' => 'pink-noise',
            'noise_color' => 'pink',
            'file_path' => 'soundscapes/layers/noise/pink-noise.m4a',
            'duration_ms' => 30000,
            'size_bytes' => 240000,
            'sha256' => str_repeat('a', 64),
            'default_volume' => 0.08,
            'is_core' => true,
            'is_active' => true,
        ]);
        SoundscapeLayerTrack::create([
            'type' => 'nature',
            'name' => 'Water Stream',
            'slug' => 'water-stream',
            'description' => 'Gentle flowing water ambience.',
            'file_path' => 'soundscapes/layers/nature/water-stream.m4a',
            'duration_ms' => 26000,
            'size_bytes' => 210000,
            'sha256' => str_repeat('b', 64),
            'default_volume' => 0.15,
            'is_core' => true,
            'is_active' => true,
        ]);

        $this->getJson('/api/soundscapes/catalog')
            ->assertOk()
            ->assertJsonPath('data.playback_model.recommended_mode', 'client_side_mix')
            ->assertJsonPath('data.playback_model.server_rendering_available', false)
            ->assertJsonPath('data.presets.0.editable', false)
            ->assertJsonPath('data.presets.0.save_as_only', true)
            ->assertJsonPath('data.background_music_tracks.0.id', 'calm-piano')
            ->assertJsonPath('data.layer_tracks.0.slug', 'water-stream')
            ->assertJsonPath('data.layer_tracks.0.is_core', true)
            ->assertJsonPath('data.layer_tracks_by_type.nature.0.slug', 'water-stream')
            ->assertJsonPath('data.default_settings.nature.enabled', false)
            ->assertJsonPath('data.default_settings.nature.volume', 0.15)
            ->assertJsonPath('data.core_download.track_count', 2)
            ->assertJsonPath('data.core_download.total_size_bytes', 450000)
            ->assertJsonFragment(['key' => 'sleep']);
    }

    public function test_user_can_save_a_preset_as_a_profile_and_patch_one_setting(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $created = $this->postJson('/api/soundscapes/profiles', [
            'name' => 'My Night Relaxation',
            'preset_key' => 'sleep',
            'settings' => [
                'background_music' => ['track_id' => 'deep-sleep'],
                'selection' => ['product_ids' => [7, 9]],
            ],
        ])->assertCreated()
            ->assertJsonPath('data.name', 'My Night Relaxation')
            ->assertJsonPath('data.source_preset_key', 'sleep')
            ->assertJsonPath('data.settings.isochronic.beat_hz', 2)
            ->assertJsonPath('data.settings.noise.enabled', true);

        $profileId = $created->json('data.id');

        $this->patchJson("/api/soundscapes/profiles/{$profileId}", [
            'settings' => [
                'isochronic' => ['beat_hz' => 4],
                'selection' => ['product_ids' => [11]],
            ],
        ])->assertOk()
            ->assertJsonPath('data.settings.isochronic.beat_hz', 4)
            ->assertJsonPath('data.settings.isochronic.enabled', true)
            ->assertJsonPath('data.settings.noise.enabled', true)
            ->assertJsonPath('data.settings.selection.product_ids', [11]);

        $this->assertDatabaseHas('soundscape_profiles', [
            'id' => $profileId,
            'user_id' => $user->id,
            'name' => 'My Night Relaxation',
        ]);
    }

    public function test_catalog_exposes_dynamic_monaural_and_isochronic_settings(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->mock(BackgroundMusicService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('listTracks')->once()->andReturn([]);
        });

        DynamicSoundscapePreset::create([
            'key' => 'focus-generated',
            'name' => 'Generated Focus',
            'category' => 'focus',
            'is_active' => true,
            'is_featured' => true,
            'settings' => [
                'monaural' => [
                    'enabled' => true,
                    'source' => 'generated',
                    'carrier_hz' => 180,
                    'start_hz' => 7.8,
                    'end_hz' => 7.8,
                    'duration_seconds' => 3600,
                    'curve' => 'oscillating',
                    'oscillation_hz' => 0.2,
                    'oscillation_period_seconds' => 16,
                    'volume' => 0.15,
                ],
                'isochronic' => [
                    'enabled' => true,
                    'source' => 'generated',
                    'carrier_hz' => 180,
                    'start_hz' => 8,
                    'end_hz' => 5,
                    'duration_seconds' => 1800,
                    'curve' => 'smoothstep',
                    'pulse_depth' => 0.85,
                    'pulse_shape' => 'smooth',
                    'volume' => 0.12,
                ],
            ],
        ]);

        $this->getJson('/api/soundscapes/catalog')
            ->assertOk()
            ->assertJsonPath('data.dynamic_presets_available', true)
            ->assertJsonFragment(['key' => 'focus-generated'])
            ->assertJsonFragment(['oscillation_period_seconds' => 16])
            ->assertJsonFragment(['pulse_depth' => 0.85]);
    }

    public function test_user_can_save_an_active_dynamic_preset_as_a_profile(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        DynamicSoundscapePreset::create([
            'key' => 'dynamic-sleep',
            'name' => 'Dynamic Sleep',
            'category' => 'sleep',
            'is_active' => true,
            'settings' => [
                'monaural' => [
                    'enabled' => true,
                    'source' => 'generated',
                    'carrier_hz' => 180,
                    'start_hz' => 5,
                    'end_hz' => 0.8,
                    'duration_seconds' => 2700,
                    'curve' => 'smoothstep',
                    'oscillation_hz' => 0,
                    'oscillation_period_seconds' => 16,
                    'volume' => 0.15,
                ],
            ],
        ]);

        $this->postJson('/api/soundscapes/profiles', [
            'name' => 'My Dynamic Sleep',
            'preset_key' => 'dynamic-sleep',
        ])->assertCreated()
            ->assertJsonPath('data.source_preset_key', 'dynamic-sleep')
            ->assertJsonPath('data.settings.monaural.source', 'generated')
            ->assertJsonPath('data.settings.monaural.start_hz', 5)
            ->assertJsonPath('data.settings.monaural.end_hz', 0.8);
    }

    public function test_profiles_are_private_to_their_owner(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $profile = SoundscapeProfile::create([
            'user_id' => $owner->id,
            'name' => 'Private Profile',
            'settings' => config('soundscapes.default_settings'),
        ]);

        Sanctum::actingAs($otherUser);

        $this->getJson("/api/soundscapes/profiles/{$profile->id}")->assertNotFound();
        $this->patchJson("/api/soundscapes/profiles/{$profile->id}", ['name' => 'Changed'])->assertNotFound();
        $this->deleteJson("/api/soundscapes/profiles/{$profile->id}")->assertNotFound();
    }

    public function test_user_can_store_guarded_custom_isochronic_settings(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $created = $this->postJson('/api/custom-presets', [
            'name' => 'My Iso Focus',
            'settings' => [
                'isochronic' => [
                    'enabled' => true,
                    'source' => 'generated',
                    'carrier_hz' => 180,
                    'start_hz' => 7.8,
                    'end_hz' => 7.8,
                    'duration_seconds' => 1800,
                    'curve' => 'oscillating',
                    'oscillation_hz' => 0.2,
                    'oscillation_period_seconds' => 16,
                    'pulse_depth' => 0.75,
                    'pulse_shape' => 'smooth',
                    'volume' => 0.10,
                ],
            ],
        ])->assertCreated()
            ->assertJsonPath('data.settings.isochronic.curve', 'oscillating')
            ->assertJsonPath('data.settings.isochronic.oscillation_hz', 0.2);

        $this->getJson('/api/custom-presets')
            ->assertOk()
            ->assertJsonPath('data.0.id', $created->json('data.id'));
    }

    public function test_custom_tone_settings_reject_values_outside_guardrails(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/custom-presets', [
            'name' => 'Unsafe Range',
            'settings' => [
                'monaural' => [
                    'enabled' => true,
                    'source' => 'generated',
                    'carrier_hz' => 180,
                    'start_hz' => 45,
                    'end_hz' => 5,
                    'duration_seconds' => 1800,
                    'curve' => 'linear',
                    'volume' => 0.15,
                ],
            ],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('settings');
    }

    public function test_signed_layer_url_downloads_the_private_cached_asset(): void
    {
        Storage::fake('local');
        $path = 'soundscapes/layers/noise/pink-noise.m4a';
        Storage::disk('local')->put($path, 'test-audio-content');
        $track = SoundscapeLayerTrack::create([
            'type' => 'noise',
            'name' => 'Pink Noise',
            'slug' => 'pink-noise',
            'noise_color' => 'pink',
            'file_path' => $path,
            'duration_ms' => 30000,
            'size_bytes' => 18,
            'sha256' => hash('sha256', 'test-audio-content'),
            'default_volume' => 0.08,
            'is_core' => true,
            'is_active' => true,
        ]);

        $url = URL::temporarySignedRoute(
            'api.soundscapes.layers.download',
            now()->addMinute(),
            ['track' => $track],
        );

        $this->get($url)
            ->assertOk()
            ->assertHeader('Content-Type', 'audio/mp4');
    }
}

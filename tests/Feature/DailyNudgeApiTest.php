<?php

namespace Tests\Feature;

use App\Models\MentalFitnessPlaylist;
use App\Models\SoundscapeLayerTrack;
use App\Models\TtsAudioProduct;
use App\Models\TtsMotivationMessage;
use App\Models\TtsSourceCategory;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\TestCase;

class DailyNudgeApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.default', 'daily_nudges_test');
        config()->set('database.connections.daily_nudges_test', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]);
        DB::purge('daily_nudges_test');
        DB::setDefaultConnection('daily_nudges_test');

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });
        Schema::create('subscriptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id');
            $table->string('plan_type')->nullable();
            $table->string('status')->default('inactive');
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();
        });
        Schema::create('tts_category_access', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id');
            $table->string('category_name');
            $table->string('access_type')->default('single_purchase');
            $table->timestamp('granted_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('tts_audio_products', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->text('short_description')->nullable();
            $table->string('category')->default('motivation');
            $table->string('language')->default('en-IN');
            $table->decimal('price', 8, 2)->default(0);
            $table->string('backend_category_id')->nullable();
            $table->string('backend_category_name')->nullable();
            $table->string('slug')->nullable();
            $table->string('group_key')->nullable();
            $table->string('cover_image_url')->nullable();
            $table->json('audio_urls')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('tts_product_purchases', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('tts_audio_product_id');
            $table->decimal('amount', 8, 2)->default(0);
            $table->string('currency', 3)->default('USD');
            $table->string('status')->default('completed');
            $table->timestamp('purchased_at')->nullable();
            $table->timestamps();
        });
        Schema::create('tts_source_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('mongo_id')->nullable()->index();
            $table->string('category');
            $table->foreignId('user_id')->nullable();
            $table->timestamps();
        });
        Schema::create('tts_motivation_messages', function (Blueprint $table): void {
            $table->id();
            $table->string('mongo_id')->nullable();
            $table->foreignId('source_category_id');
            $table->string('track_name')->nullable();
            $table->foreignId('user_id')->nullable();
            $table->json('messages');
            $table->json('ssml_messages')->nullable();
            $table->json('ssml')->nullable();
            $table->string('engine')->default('azure');
            $table->string('language')->default('en-US');
            $table->string('speaker')->default('en-US-AriaNeural');
            $table->string('speaker_style')->nullable();
            $table->string('speaker_personality')->nullable();
            $table->string('prosody_pitch')->default('medium');
            $table->string('prosody_rate')->default('medium');
            $table->string('prosody_volume')->default('medium');
            $table->json('audio_paths')->nullable();
            $table->json('audio_urls')->nullable();
            $table->boolean('editable')->default(true);
            $table->timestamps();
        });
        Schema::create('soundscape_layer_tracks', function (Blueprint $table): void {
            $table->id();
            $table->string('type');
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('file_path')->nullable();
            $table->string('format')->default('m4a');
            $table->string('mime_type')->default('audio/mp4');
            $table->unsignedBigInteger('duration_ms')->nullable();
            $table->unsignedBigInteger('size_bytes')->nullable();
            $table->string('sha256')->nullable();
            $table->decimal('default_volume', 4, 3)->default(0.1);
            $table->boolean('is_core')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        $migration = require database_path('migrations/2026_08_29_120000_create_daily_nudge_programs_table.php');
        $migration->up();
        $playlistMigration = require database_path('migrations/2026_08_29_130000_create_mental_fitness_playlists_table.php');
        $playlistMigration->up();
        $trackPlaylistMigration = require database_path('migrations/2026_08_31_130000_add_tts_tracks_to_mental_fitness_playlists.php');
        $trackPlaylistMigration->up();
    }

    public function test_categories_are_browsable_with_stable_keys_and_message_counts(): void
    {
        [$user, $product] = $this->purchasedCategory();
        Sanctum::actingAs($user);

        $this->getJson('/api/daily-nudges/categories?language=en-IN')
            ->assertOk()
            ->assertJsonPath('data.0.id', $product->id)
            ->assertJsonPath('data.0.category_key', 'daily-happiness-en-in')
            ->assertJsonPath('data.0.name', 'Practicing Happiness')
            ->assertJsonPath('data.0.message_count', 3)
            ->assertJsonPath('data.0.has_access', true)
            ->assertJsonPath('meta.playback_rule', 'one_category_at_a_time');
    }

    public function test_user_can_create_update_list_and_delete_an_ordered_program(): void
    {
        [$user, $product] = $this->purchasedCategory();
        Sanctum::actingAs($user);

        $created = $this->postJson('/api/daily-nudges/programs', [
            'name' => 'My Working Day',
            'timezone' => 'Asia/Kolkata',
            'starts_at' => '08:00',
            'repeat_daily' => true,
            'blocks' => [
                [
                    'tts_audio_product_id' => $product->id,
                    'duration_minutes' => 240,
                    'interval_minutes' => 15,
                ],
                [
                    'tts_audio_product_id' => $product->id,
                    'duration_minutes' => 180,
                    'interval_minutes' => 30,
                    'playback_order' => 'sequential',
                    'loop_after_exhaustion' => false,
                ],
            ],
        ])->assertCreated()
            ->assertJsonPath('data.name', 'My Working Day')
            ->assertJsonPath('data.total_duration_minutes', 420)
            ->assertJsonPath('data.blocks.0.position', 0)
            ->assertJsonPath('data.blocks.0.playback_order', 'shuffled')
            ->assertJsonPath('data.blocks.1.position', 1)
            ->assertJsonPath('data.blocks.1.playback_order', 'sequential');

        $programId = $created->json('data.id');

        $this->getJson('/api/daily-nudges/programs')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $programId);

        $this->patchJson("/api/daily-nudges/programs/{$programId}", [
            'name' => 'Updated Day',
            'repeat_daily' => false,
        ])->assertOk()
            ->assertJsonPath('data.name', 'Updated Day')
            ->assertJsonCount(2, 'data.blocks');

        $this->deleteJson("/api/daily-nudges/programs/{$programId}")
            ->assertOk();
        $this->assertDatabaseMissing('daily_nudge_programs', ['id' => $programId]);
        $this->assertDatabaseCount('daily_nudge_program_blocks', 0);
    }

    public function test_programs_are_private_and_locked_categories_cannot_be_added(): void
    {
        [$owner, $product] = $this->purchasedCategory();
        Sanctum::actingAs($owner);
        $programId = $this->postJson('/api/daily-nudges/programs', [
            'name' => 'Private Day',
            'blocks' => [[
                'tts_audio_product_id' => $product->id,
                'duration_minutes' => 60,
                'interval_minutes' => 15,
            ]],
        ])->assertCreated()->json('data.id');

        $otherUser = User::factory()->create();
        Sanctum::actingAs($otherUser);
        $this->getJson("/api/daily-nudges/programs/{$programId}")->assertNotFound();
        $this->postJson('/api/daily-nudges/programs', [
            'name' => 'Not Entitled',
            'blocks' => [[
                'tts_audio_product_id' => $product->id,
                'duration_minutes' => 60,
                'interval_minutes' => 15,
            ]],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('blocks.0.tts_audio_product_id');
    }

    public function test_program_duration_is_limited_to_one_day(): void
    {
        [$user, $product] = $this->purchasedCategory();
        Sanctum::actingAs($user);

        $this->postJson('/api/daily-nudges/programs', [
            'name' => 'Too Long',
            'blocks' => [
                [
                    'tts_audio_product_id' => $product->id,
                    'duration_minutes' => 800,
                    'interval_minutes' => 15,
                ],
                [
                    'tts_audio_product_id' => $product->id,
                    'duration_minutes' => 800,
                    'interval_minutes' => 15,
                ],
            ],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('blocks');
    }

    public function test_user_can_sync_an_independent_playlist_and_schedule_it(): void
    {
        [$user, $product] = $this->purchasedCategory();
        Sanctum::actingAs($user);
        $layer = SoundscapeLayerTrack::forceCreate([
            'type' => 'nature',
            'name' => 'Soft Rain',
            'slug' => 'soft-rain',
            'default_volume' => 0.15,
            'is_active' => true,
        ]);

        $created = $this->postJson('/api/mental-fitness/playlists', [
            'name' => 'Morning Nudge Mix',
            'product_ids' => [$product->id],
            'playback_config' => [
                'repeat_count' => 1,
                'loop_playlist' => true,
                'message_interval_seconds' => 60,
                'repeat_message_interval_seconds' => 2,
                'repeat_interval_seconds' => 0,
                'fade_in' => false,
                'fade_out' => false,
            ],
            'background_music' => ['track_id' => null, 'volume' => 0.35, 'loop' => true],
            'voice' => ['volume' => 0.9],
            'sound_layers' => [[
                'track_id' => $layer->id,
                'volume' => 0.2,
                'enabled' => true,
            ]],
            'daily_nudge_defaults' => ['duration_minutes' => 180],
        ])->assertCreated()
            ->assertJsonPath('data.playback_config.message_interval_seconds', 60)
            ->assertJsonPath('data.playback_config.repeat_count', 1)
            ->assertJsonPath('data.background_music.volume', 0.35)
            ->assertJsonPath('data.daily_nudge_defaults.duration_minutes', 180)
            ->assertJsonPath('data.sound_layers.0.slug', 'soft-rain')
            ->assertJsonPath('data.sound_layers.0.volume', 0.2)
            ->assertJsonPath('data.can_use', true);

        $playlistId = $created->json('data.id');
        $this->postJson('/api/daily-nudges/programs', [
            'name' => 'Playlist Day',
            'blocks' => [[
                'mental_fitness_playlist_id' => $playlistId,
                'duration_minutes' => 180,
            ]],
        ])->assertCreated()
            ->assertJsonPath('data.blocks.0.type', 'mental_fitness_playlist')
            ->assertJsonPath('data.blocks.0.playlist.id', $playlistId)
            ->assertJsonPath('data.blocks.0.playlist.playback_config.message_interval_seconds', 60);

        $this->deleteJson("/api/mental-fitness/playlists/{$playlistId}")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('playlist');
    }

    public function test_published_admin_playlists_are_exposed_as_ready_programs(): void
    {
        [$user, $product] = $this->purchasedCategory();
        Sanctum::actingAs($user);

        $playlist = MentalFitnessPlaylist::create([
            'source' => 'admin',
            'name' => 'Ready Morning Focus',
            'description' => 'A prepared daily nudge mix.',
            'settings' => [
                'playback_config' => [
                    'repeat_count' => 1,
                    'loop_playlist' => true,
                    'message_interval_seconds' => 300,
                    'repeat_message_interval_seconds' => 2,
                    'repeat_interval_seconds' => 0,
                    'fade_in' => false,
                    'fade_out' => false,
                ],
                'background_music' => ['track_id' => null, 'volume' => 0.4, 'loop' => true],
                'voice' => ['volume' => 1.0],
            ],
            'is_published' => true,
            'sort_order' => 1,
        ]);
        $playlist->products()->attach($product->id, ['position' => 0]);

        $this->getJson('/api/daily-nudges/ready-programs')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Ready Morning Focus')
            ->assertJsonPath('data.0.is_ready_made', true)
            ->assertJsonPath('data.0.can_use', true);
    }

    public function test_admin_can_create_a_ready_playlist_from_an_individual_generated_tts_track(): void
    {
        $category = TtsSourceCategory::create(['category' => 'Daily Nudge']);
        $track = $this->ttsTrack($category, 'Positive Thoughts Nudges', [
            'https://example.test/daily-nudge-1.m4a',
            'https://example.test/daily-nudge-2.m4a',
        ]);

        Livewire::test(\App\Livewire\Admin\DailyNudgePlaylistManager::class)
            ->assertSet('ttsTracks.0.id', $track->id)
            ->assertSet('ttsTracks.0.category', 'Daily Nudge')
            ->set('name', 'Daily Positive Thoughts')
            ->set('ttsTrackIds', [$track->id])
            ->call('save')
            ->assertHasNoErrors();

        $playlist = MentalFitnessPlaylist::query()->where('name', 'Daily Positive Thoughts')->firstOrFail();
        $this->assertTrue($playlist->is_published);
        $this->assertSame([$track->id], $playlist->ttsTracks()->pluck('tts_motivation_messages.id')->all());
        $this->assertSame([], $playlist->products()->pluck('tts_audio_products.id')->all());
    }

    public function test_playlist_preserves_ordered_individual_tts_tracks_and_selection_mode(): void
    {
        [$user, $product] = $this->purchasedCategory();
        Sanctum::actingAs($user);
        $category = TtsSourceCategory::create([
            'mongo_id' => $product->backend_category_id,
            'category' => 'Practicing Happiness',
        ]);
        $first = $this->ttsTrack($category, 'Start Smiling', ['https://example.test/smile.m4a']);
        $second = $this->ttsTrack($category, 'Build Momentum', ['https://example.test/momentum.m4a']);

        $created = $this->postJson('/api/mental-fitness/playlists', [
            'name' => 'Exact Track Mix',
            'selection_mode' => 'mixed',
            'product_ids' => [$product->id],
            'tts_track_ids' => [$second->id, $first->id],
            'playback_config' => ['repeat_count' => 1],
        ])->assertCreated()
            ->assertJsonPath('data.selection_mode', 'mixed')
            ->assertJsonPath('data.tts_track_ids.0', $second->id)
            ->assertJsonPath('data.tts_track_ids.1', $first->id)
            ->assertJsonPath('data.tts_tracks.0.position', 0)
            ->assertJsonPath('data.tts_tracks.0.track_name', 'Build Momentum')
            ->assertJsonPath('data.tts_tracks.0.category.name', 'Practicing Happiness')
            ->assertJsonPath('data.tts_tracks.0.audio_urls.0', 'https://example.test/momentum.m4a')
            ->assertJsonPath('data.can_use', true);

        $playlistId = $created->json('data.id');
        $this->putJson("/api/mental-fitness/playlists/{$playlistId}", [
            'selection_mode' => 'selected_tracks',
            'product_ids' => [],
            'tts_track_ids' => [$first->id, $second->id],
        ])->assertOk()
            ->assertJsonPath('data.selection_mode', 'selected_tracks')
            ->assertJsonPath('data.product_ids', [])
            ->assertJsonPath('data.tts_track_ids.0', $first->id)
            ->assertJsonPath('data.tts_tracks.1.position', 1);

        $this->getJson("/api/mental-fitness/playlists/{$playlistId}")
            ->assertOk()
            ->assertJsonPath('data.tts_track_ids.0', $first->id)
            ->assertJsonPath('data.tts_track_ids.1', $second->id);

        $this->postJson('/api/daily-nudges/programs', [
            'name' => 'Exact Track Day',
            'blocks' => [[
                'mental_fitness_playlist_id' => $playlistId,
                'duration_minutes' => 90,
            ]],
        ])->assertCreated()
            ->assertJsonPath('data.blocks.0.playlist.selection_mode', 'selected_tracks')
            ->assertJsonPath('data.blocks.0.playlist.tts_track_ids.0', $first->id)
            ->assertJsonPath('data.blocks.0.playlist.tts_track_ids.1', $second->id)
            ->assertJsonPath('data.blocks.0.playlist.tts_tracks.0.track_name', 'Start Smiling');
    }

    public function test_playlist_rejects_track_from_category_without_entitlement(): void
    {
        [$user] = $this->purchasedCategory();
        Sanctum::actingAs($user);
        $lockedCategory = TtsSourceCategory::create([
            'mongo_id' => 'locked-category',
            'category' => 'Locked Category',
        ]);
        $lockedTrack = $this->ttsTrack($lockedCategory, 'Locked Track', ['https://example.test/locked.m4a']);

        $this->postJson('/api/mental-fitness/playlists', [
            'name' => 'Not Allowed',
            'selection_mode' => 'selected_tracks',
            'tts_track_ids' => [$lockedTrack->id],
            'playback_config' => ['repeat_count' => 1],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('tts_track_ids.0');
    }

    private function ttsTrack(TtsSourceCategory $category, string $name, array $audioUrls): TtsMotivationMessage
    {
        return TtsMotivationMessage::create([
            'source_category_id' => $category->id,
            'track_name' => $name,
            'messages' => ['One', 'Two'],
            'audio_urls' => $audioUrls,
        ]);
    }

    private function purchasedCategory(): array
    {
        $user = User::factory()->create();
        $product = TtsAudioProduct::forceCreate([
            'name' => 'Practicing Happiness (English India)',
            'backend_category_id' => 'daily-happiness-en-in',
            'backend_category_name' => 'Practicing Happiness',
            'category' => 'motivation',
            'language' => 'en-IN',
            'price' => 4.99,
            'audio_urls' => ['one.enc', 'two.enc', 'three.enc'],
            'is_active' => true,
        ]);
        DB::table('tts_product_purchases')->insert([
            'user_id' => $user->id,
            'tts_audio_product_id' => $product->id,
            'amount' => 4.99,
            'status' => 'completed',
            'purchased_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [$user, $product];
    }
}

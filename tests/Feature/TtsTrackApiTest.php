<?php

namespace Tests\Feature;

use App\Models\TtsMotivationMessage;
use App\Models\TtsSourceCategory;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TtsTrackApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.default', 'tts_tracks_test');
        config()->set('database.connections.tts_tracks_test', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]);
        DB::purge('tts_tracks_test');
        DB::setDefaultConnection('tts_tracks_test');

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('role')->default('user');
            $table->rememberToken();
            $table->timestamps();
        });
        Schema::create('tts_source_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('mongo_id')->nullable();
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
    }

    public function test_tracks_can_be_filtered_and_searched_within_one_category(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $quitSmoking = TtsSourceCategory::create(['category' => 'Quit Smoking']);
        $confidence = TtsSourceCategory::create(['category' => 'Confidence']);

        $this->track($quitSmoking, 'Brain & Nervous System Balance', ['https://example.test/brain.m4a']);
        $this->track($quitSmoking, 'Heart & Circulation', ['https://example.test/heart.m4a']);
        $legacyQuitSmoking = TtsSourceCategory::create(['category' => 'Quit Smoking - Cellular Repair']);
        $this->track($legacyQuitSmoking, 'Cellular Repair', ['https://example.test/cellular.m4a']);
        $this->track($confidence, 'Calm Confidence', ['https://example.test/confidence.m4a']);

        $this->getJson('/api/tts/tracks?category_id='.$quitSmoking->id.'&search=brain')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.track_name', 'Brain & Nervous System Balance')
            ->assertJsonPath('data.0.category.name', 'Quit Smoking')
            ->assertJsonPath('data.0.message_count', 2)
            ->assertJsonPath('data.0.audio_count', 1)
            ->assertJsonPath('data.0.has_access', true)
            ->assertJsonPath('data.0.audio_urls.0', 'https://example.test/brain.m4a')
            ->assertJsonPath('data.0.messages.0', 'First message')
            ->assertJsonPath('meta.count', 1);

        $this->getJson('/api/tts/tracks?category=Quit%20Smoking')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.1.category.id', $quitSmoking->id)
            ->assertJsonPath('data.1.category.name', 'Quit Smoking')
            ->assertJsonPath('data.1.source_category_id', $legacyQuitSmoking->id);
    }

    public function test_message_text_stays_aligned_when_an_audio_url_is_missing(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $category = TtsSourceCategory::create(['category' => 'Daily Nudge']);
        $track = $this->track($category, 'Display title', ['', 'https://example.test/second.m4a']);
        $this->getJson('/api/tts/tracks?track_id='.$track->id)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $track->id)
            ->assertJsonPath('data.0.audio_urls.0', 'https://example.test/second.m4a')
            ->assertJsonPath('data.0.messages.0', 'Second message');
    }

    public function test_product_messages_support_numeric_and_legacy_category_ids(): void
    {
        $category = TtsSourceCategory::create(['category' => 'Daily Nudge', 'mongo_id' => 'legacy-category']);
        $this->track($category, 'Display title', ['https://example.test/first.m4a']);
        $controller = app(\App\Http\Controllers\Api\TtsBackendController::class);
        $method = new \ReflectionMethod($controller, 'getProductMessages');
        foreach ([(string) $category->id, 'legacy-category'] as $reference) {
            $product = new \App\Models\TtsAudioProduct();
            $product->backend_category_id = $reference;
            $this->assertSame(['First message', 'Second message'], $method->invoke($controller, $product));
        }
    }

    public function test_tracks_endpoint_requires_authentication(): void
    {
        $this->getJson('/api/tts/tracks')->assertUnauthorized();
    }

    private function track(TtsSourceCategory $category, string $name, array $audioUrls): TtsMotivationMessage
    {
        return TtsMotivationMessage::create([
            'source_category_id' => $category->id,
            'track_name' => $name,
            'messages' => ['First message', 'Second message'],
            'audio_urls' => $audioUrls,
        ]);
    }
}

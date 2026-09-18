<?php

namespace Tests\Feature;

use App\Events\RemotePlayerCommandAcknowledged;
use App\Events\RemotePlayerCommandSent;
use App\Events\RemotePlayerStateUpdated;
use App\Models\RemotePlayerCommand;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RemotePlayerApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.default', 'remote_player_test');
        config()->set('database.connections.remote_player_test', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]);
        DB::purge('remote_player_test');
        DB::setDefaultConnection('remote_player_test');

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });

        $migration = require database_path('migrations/2026_08_23_000000_create_remote_player_tables.php');
        $migration->up();
    }

    public function test_devices_are_private_and_can_be_discovered_by_their_owner(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/remote-player/devices', $this->desktopRegistration())
            ->assertCreated()
            ->assertJsonPath('data.device_uuid', 'bedroom-mac')
            ->assertJsonPath('data.remote_control_enabled', true)
            ->assertJsonPath('data.online', true)
            ->assertJsonPath('realtime.command_channel', 'private-remote-player.device.'.$user->id.'.bedroom-mac');

        $this->getJson('/api/remote-player/devices')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Bedroom Mac');

        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/remote-player/devices')
            ->assertOk()
            ->assertJsonCount(0, 'data');
        $this->putJson('/api/remote-player/devices/bedroom-mac/state', [
            'state' => ['playback_status' => 'paused'],
        ])->assertNotFound();
    }

    public function test_controller_can_send_and_desktop_can_acknowledge_a_command(): void
    {
        Event::fake([
            RemotePlayerCommandAcknowledged::class,
            RemotePlayerCommandSent::class,
            RemotePlayerStateUpdated::class,
        ]);
        Sanctum::actingAs(User::factory()->create());
        $this->postJson('/api/remote-player/devices', $this->desktopRegistration())->assertCreated();
        $this->postJson('/api/remote-player/devices', [
            'device_uuid' => 'phone-1',
            'name' => 'Phone',
            'platform' => 'android',
            'capabilities' => ['controller'],
        ])->assertCreated();

        $sent = $this->postJson('/api/remote-player/devices/bedroom-mac/commands', [
            'controller_device_uuid' => 'phone-1',
            'action' => 'set_volume',
            'payload' => ['value' => 0.45],
        ])->assertAccepted()
            ->assertJsonPath('data.action', 'set_volume')
            ->assertJsonPath('data.payload.value', 0.45)
            ->assertJsonPath('data.status', 'pending');

        Event::assertDispatched(RemotePlayerCommandSent::class);
        $commandId = $sent->json('data.id');

        $this->getJson('/api/remote-player/devices/bedroom-mac/commands')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $commandId);

        $this->postJson("/api/remote-player/commands/{$commandId}/acknowledge", [
            'device_uuid' => 'bedroom-mac',
            'status' => 'completed',
            'state' => [
                'playback_status' => 'playing',
                'track' => ['id' => 182, 'title' => 'Deep Relaxation'],
                'position_ms' => 312000,
                'duration_ms' => 1200000,
                'volume' => 0.45,
            ],
        ])->assertOk()
            ->assertJsonPath('data.status', 'completed');

        Event::assertDispatched(RemotePlayerStateUpdated::class);
        Event::assertDispatched(RemotePlayerCommandAcknowledged::class);
        $this->assertDatabaseHas('remote_player_commands', [
            'id' => $commandId,
            'status' => 'completed',
        ]);
        $devices = $this->getJson('/api/remote-player/devices')->assertOk()->json('data');
        $desktop = collect($devices)->firstWhere('device_uuid', 'bedroom-mac');
        $this->assertSame('Deep Relaxation', $desktop['state']['track']['title']);
        $this->assertSame(0.45, $desktop['state']['volume']);
    }

    public function test_commands_require_registered_distinct_devices_and_valid_payloads(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->postJson('/api/remote-player/devices', $this->desktopRegistration())->assertCreated();

        $this->postJson('/api/remote-player/devices/bedroom-mac/commands', [
            'controller_device_uuid' => 'unknown-phone',
            'action' => 'pause',
        ])->assertStatus(409)->assertJsonPath('error', 'controller_device_not_registered');

        $this->postJson('/api/remote-player/devices/bedroom-mac/commands', [
            'controller_device_uuid' => 'bedroom-mac',
            'action' => 'pause',
        ])->assertUnprocessable()->assertJsonPath('error', 'cannot_control_same_device');

        $this->postJson('/api/remote-player/devices', [
            'device_uuid' => 'phone-1',
            'name' => 'Phone',
            'platform' => 'ios',
        ])->assertCreated();
        $this->postJson('/api/remote-player/devices/bedroom-mac/commands', [
            'controller_device_uuid' => 'phone-1',
            'action' => 'set_volume',
            'payload' => ['value' => 4],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('payload.value');
    }

    public function test_remote_control_must_be_enabled_on_the_target(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $registration = $this->desktopRegistration();
        $registration['remote_control_enabled'] = false;
        $this->postJson('/api/remote-player/devices', $registration)->assertCreated();
        $this->postJson('/api/remote-player/devices', [
            'device_uuid' => 'phone-1',
            'name' => 'Phone',
            'platform' => 'android',
        ])->assertCreated();

        $this->postJson('/api/remote-player/devices/bedroom-mac/commands', [
            'controller_device_uuid' => 'phone-1',
            'action' => 'play',
        ])->assertStatus(409)->assertJsonPath('error', 'remote_control_disabled');

        $this->assertSame(0, RemotePlayerCommand::count());
    }

    private function desktopRegistration(): array
    {
        return [
            'device_uuid' => 'bedroom-mac',
            'name' => 'Bedroom Mac',
            'platform' => 'macos',
            'app_version' => '1.0.0',
            'capabilities' => ['playback', 'volume', 'seek', 'soundscape'],
            'remote_control_enabled' => true,
        ];
    }
}

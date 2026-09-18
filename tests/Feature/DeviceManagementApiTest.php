<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserDevice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DeviceManagementApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_accounts_with_an_old_lower_limit_receive_the_three_device_minimum(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['device_limit' => 2])->save();

        $this->assertSame(3, $user->fresh()->effectiveDeviceLimit());
        $this->assertTrue($user->fresh()->withinDeviceLimit('new-device'));
    }

    public function test_blocked_device_can_list_logout_and_replace_an_existing_device(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['device_limit' => 3])->save();
        Sanctum::actingAs($user);

        foreach (['phone-one', 'phone-two', 'tablet-three'] as $uuid) {
            UserDevice::create([
                'user_id' => $user->id,
                'device_uuid' => $uuid,
                'platform' => 'android',
                'model' => $uuid,
                'last_seen_at' => now(),
            ]);
        }
        $user->createToken(User::deviceTokenName('phone-one'));

        $this->withHeader('X-Device-UUID', 'new-phone')
            ->getJson('/api/devices')
            ->assertOk()
            ->assertJsonPath('device_limit', 3)
            ->assertJsonPath('device_count', 3)
            ->assertJsonCount(3, 'devices');

        $this->withHeader('X-Device-UUID', 'new-phone')
            ->postJson('/api/devices/register', ['device_uuid' => 'new-phone'])
            ->assertStatus(409)
            ->assertJsonPath('error', 'device_limit_reached')
            ->assertJsonPath('device_limit', 3)
            ->assertJsonCount(3, 'devices');

        $this->withHeader('X-Device-UUID', 'new-phone')
            ->deleteJson('/api/devices/phone-one')
            ->assertOk()
            ->assertJsonPath('removed', true)
            ->assertJsonPath('device_count', 2);

        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_id' => $user->id,
            'name' => User::deviceTokenName('phone-one'),
        ]);

        $this->withHeader('X-Device-UUID', 'new-phone')
            ->postJson('/api/devices/register', [
                'device_uuid' => 'new-phone',
                'platform' => 'android',
                'model' => 'New phone',
            ])
            ->assertOk()
            ->assertJsonPath('device.is_current', true)
            ->assertJsonPath('device_count', 3);
    }
}

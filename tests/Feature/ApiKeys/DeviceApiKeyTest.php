<?php

declare(strict_types=1);

use App\Livewire\Admin\DeviceManagement;
use App\Models\AirQualitySample;
use App\Models\Device;
use App\Models\Event;
use App\Models\User;
use Laravel\Sanctum\PersonalAccessToken;
use Livewire\Livewire;

test('a user without the manage api keys permission cannot access the devices page', function () {
    $user = User::factory()->create();
    $user->assignRole('tog-member');

    $this->actingAs($user)->get(route('admin.devices'))->assertForbidden();
});

test('an admin can create a device from the admin page', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    Livewire::actingAs($admin)
        ->test(DeviceManagement::class)
        ->set('createDeviceName', 'Air quality sensor')
        ->set('createDeviceDescription', 'Gym air quality sensor')
        ->set('createDeviceRoomName', 'Gym')
        ->call('createDevice')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('devices', ['name' => 'Air quality sensor', 'room_name' => 'Gym']);
});

test('a device room is optional', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    Livewire::actingAs($admin)
        ->test(DeviceManagement::class)
        ->set('createDeviceName', 'Hallway sensor')
        ->call('createDevice')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('devices', ['name' => 'Hallway sensor', 'room_name' => null]);
});

test('editing a device with an empty room stores null', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $device = Device::factory()->create(['room_name' => 'Gym']);

    Livewire::actingAs($admin)
        ->test(DeviceManagement::class)
        ->call('editDeviceModal', $device->id)
        ->set('editDeviceRoomName', '')
        ->call('updateDevice')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('devices', ['id' => $device->id, 'room_name' => null]);
});

test('an admin can edit a device', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $device = Device::factory()->create([
        'name' => 'Old name',
        'description' => 'Old description',
        'room_name' => 'Gym',
    ]);

    Livewire::actingAs($admin)
        ->test(DeviceManagement::class)
        ->call('editDeviceModal', $device->id)
        ->set('editDeviceName', 'New name')
        ->set('editDeviceDescription', 'New description')
        ->set('editDeviceRoomName', 'Hallway')
        ->call('updateDevice')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('devices', [
        'id' => $device->id,
        'name' => 'New name',
        'description' => 'New description',
        'room_name' => 'Hallway',
    ]);
});

test('deleting a device also deletes its air quality samples', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $device = Device::factory()->create();
    AirQualitySample::create([
        'device_id' => $device->id,
        'temp' => 21.5,
        'pressure' => 1013,
        'carbon_dioxide' => 650,
        'carbon_monoxide' => 2,
        'sample_taken_at' => now(),
    ]);

    $this->assertSame(1, AirQualitySample::count());

    Livewire::actingAs($admin)
        ->test(DeviceManagement::class)
        ->set('deviceToDelete', $device->id)
        ->set('deviceToDeleteName', $device->name)
        ->call('deleteDevice')
        ->assertHasNoErrors();

    $this->assertDatabaseMissing('devices', ['id' => $device->id]);
    $this->assertSame(0, AirQualitySample::count());
});

test('an admin can create an api key for a device', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $device = Device::factory()->create();

    Livewire::actingAs($admin)
        ->test(DeviceManagement::class)
        ->set('createKeyId', $device->id)
        ->set('createKeyName', 'gym-sensor-1')
        ->set('createKeyAbilities', ['send-event-air-quality-data'])
        ->call('createKey')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('personal_access_tokens', [
        'name' => 'gym-sensor-1',
        'tokenable_type' => Device::class,
    ]);
});

test('an admin can create an api key with an expiry date', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $device = Device::factory()->create();
    $expiry = now()->addDays(30)->toDateString();

    Livewire::actingAs($admin)
        ->test(DeviceManagement::class)
        ->set('createKeyId', $device->id)
        ->set('createKeyName', 'temp-sensor-key')
        ->set('createKeyAbilities', ['send-event-air-quality-data'])
        ->set('createKeyExpiresAt', $expiry)
        ->call('createKey')
        ->assertHasNoErrors();

    $token = PersonalAccessToken::where('name', 'temp-sensor-key')
        ->where('tokenable_type', Device::class)
        ->first();

    expect($token)->toBeInstanceOf(PersonalAccessToken::class);
    expect($token->expires_at->toDateTimeString())->toBe(now()->addDays(30)->endOfDay()->toDateTimeString());
});

test('created device keys are visible on the admin page', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    // Two devices so the newest one's id is higher than its collection index.
    $first = Device::factory()->create();
    $second = Device::factory()->create();

    $token = $second->createToken('gym-sensor-1', ['send-event-air-quality-data']);

    $tokens = Livewire::actingAs($admin)
        ->test(DeviceManagement::class)
        ->viewData('tokens');

    expect($tokens->get($second->id, collect())->pluck('id')->all())
        ->toContain($token->accessToken->id)
        ->and($tokens->get($first->id, collect())->count())->toBe(0);
});

test('a device key can send air quality data for the running event', function () {
    $event = Event::factory()->create([
        'event_starts_at' => now()->subHour(),
        'event_ends_at' => now()->addHour(),
    ]);

    $device = Device::factory()->create();
    $token = $device->createToken('gym-sensor-1', ['send-event-air-quality-data']);

    $this->withHeader('Authorization', 'Bearer '.$token->plainTextToken)
        ->postJson('/api/v1/event-air-quality-data', [
            'temp' => 21.5,
            'pressure' => 1013,
            'carbon_dioxide' => 650,
            'carbon_monoxide' => 2,
            'sample_taken_at' => now()->format('Y-m-d H:i:s'),
        ])
        ->assertCreated();

    $this->assertDatabaseHas('air_quality_samples', ['device_id' => $device->id]);
    $this->assertSame(1, AirQualitySample::where('device_id', $device->id)->count());
    expect(AirQualitySample::first()->temp)->toEqual(21.5);
});

test('the device provided sample time is stored as given', function () {
    $device = Device::factory()->create();
    $token = $device->createToken('gym-sensor-1', ['send-event-air-quality-data']);

    $sampleAt = now()->subMinutes(5)->format('Y-m-d H:i:s');

    $this->withHeader('Authorization', 'Bearer '.$token->plainTextToken)
        ->postJson('/api/v1/event-air-quality-data', [
            'temp' => 21.5,
            'pressure' => 1013,
            'carbon_dioxide' => 650,
            'carbon_monoxide' => 2,
            'sample_taken_at' => $sampleAt,
        ])
        ->assertCreated();

    expect(AirQualitySample::first()->sample_taken_at->toDateTimeString())->toEqual($sampleAt);
});

test('samples without a timestamp are rejected', function () {
    $device = Device::factory()->create();
    $token = $device->createToken('gym-sensor-1', ['send-event-air-quality-data']);

    $this->withHeader('Authorization', 'Bearer '.$token->plainTextToken)
        ->postJson('/api/v1/event-air-quality-data', [
            'temp' => 21.5,
            'pressure' => 1013,
            'carbon_dioxide' => 650,
            'carbon_monoxide' => 2,
        ])
        ->assertUnprocessable();

    $this->assertSame(0, AirQualitySample::count());
});

test('a device key without the air quality ability is rejected', function () {
    $device = Device::factory()->create();
    $token = $device->createToken('gym-sensor-1', ['check-event-air-quality']);

    $this->withHeader('Authorization', 'Bearer '.$token->plainTextToken)
        ->postJson('/api/v1/event-air-quality-data', [
            'temp' => 21.5,
            'pressure' => 1013,
            'carbon_dioxide' => 650,
            'carbon_monoxide' => 2,
        ])
        ->assertForbidden();
});

test('a user key cannot send air quality data', function () {
    $user = User::factory()->create();
    $token = $user->createToken('my-integration', ['view-self']);

    $this->withHeader('Authorization', 'Bearer '.$token->plainTextToken)
        ->postJson('/api/v1/event-air-quality-data', [
            'temp' => 21.5,
            'pressure' => 1013,
            'carbon_dioxide' => 650,
            'carbon_monoxide' => 2,
        ])
        ->assertForbidden();
});

test('a device key cannot access the user profile endpoint', function () {
    $device = Device::factory()->create();
    $token = $device->createToken('gym-sensor-1', ['check-event-air-quality']);

    $this->withHeader('Authorization', 'Bearer '.$token->plainTextToken)
        ->getJson('/api/v1/user')
        ->assertForbidden();
});

test('unauthenticated api requests are rejected', function () {
    $this->getJson('/api/v1/user')->assertUnauthorized();
    $this->postJson('/api/v1/event-air-quality-data', [])->assertUnauthorized();
});

test('an admin cannot grant non-device abilities to a device key', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $device = Device::factory()->create();

    Livewire::actingAs($admin)
        ->test(DeviceManagement::class)
        ->set('createKeyId', $device->id)
        ->set('createKeyName', 'forged')
        ->set('createKeyAbilities', ['view-self'])
        ->call('createKey');

    $this->assertDatabaseMissing('personal_access_tokens', ['name' => 'forged']);
});

test('an admin can delete a device and revoke its keys', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $device = Device::factory()->create();
    $device->createToken('gym-sensor-1', ['send-event-air-quality-data']);

    Livewire::actingAs($admin)
        ->test(DeviceManagement::class)
        ->set('deviceToDelete', $device->id)
        ->call('deleteDevice')
        ->assertHasNoErrors();

    $this->assertDatabaseMissing('devices', ['id' => $device->id]);
    $this->assertSame(0, $device->tokens()->count());
});

test('opening a device row shows the full device details in the modal', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $device = Device::factory()->create([
        'name' => 'Gym sensor',
        'description' => 'Monitors the air quality in the gym',
        'room_name' => 'Gym',
    ]);
    $token = $device->createToken('gym-sensor-1', ['send-event-air-quality-data']);

    $component = Livewire::actingAs($admin)->test(DeviceManagement::class);
    $component->call('deviceDetailsModal', $device->id);

    $detail = $component->viewData('detailDevice');

    expect($detail)->not->toBeNull()
        ->and($detail->id)->toBe($device->id)
        ->and($detail->description)->toBe('Monitors the air quality in the gym');

    expect($component->viewData('detailTokens')->pluck('id')->all())
        ->toContain($token->accessToken->id);
});

test('opening the details of a missing device does not open the modal', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $component = Livewire::actingAs($admin)->test(DeviceManagement::class);
    $component->call('deviceDetailsModal', 999999);

    expect($component->viewData('detailDevice'))->toBeNull()
        ->and($component->viewData('detailTokens')->count())->toBe(0);
});

test('a malformed json body is rejected as if it were an empty payload', function () {
    $device = Device::factory()->create();
    $token = $device->createToken('gym-sensor-1', ['send-event-air-quality-data']);

    $this->call('POST', '/api/v1/event-air-quality-data', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_AUTHORIZATION' => 'Bearer '.$token->plainTextToken,
    ], '{"temp": 21.5, ')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['sample_taken_at']);
});

test('a wrong http method is rejected with method not allowed', function () {
    $this->getJson('/api/v1/event-air-quality-data')
        ->assertMethodNotAllowed();
});

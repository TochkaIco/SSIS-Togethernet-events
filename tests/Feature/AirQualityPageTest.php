<?php

use App\Livewire\AirQuality;
use App\Models\AirQualitySample;
use App\Models\Device;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('the air quality page shows a chart with recent samples', function () {
    $user = User::factory()->create();

    $device = Device::factory()->create();
    AirQualitySample::create([
        'device_id' => $device->id,
        'temp' => 21.5,
        'pressure' => 1013,
        'carbon_dioxide' => 650,
        'carbon_monoxide' => 2,
        'sample_taken_at' => now()->subMinute(),
    ]);

    $response = $this->actingAs($user)->get(route('air-quality'));

    // One room (the device's) means exactly two charts — one per measurement
    // pair — and nothing left over from a previous layout.
    $this->assertSame(2, substr_count($response->getContent(), '<canvas'));

    // The rendered charts must be re-render safe: Livewire re-runs the chart
    // init on every update, so the init must destroy any existing instance.
    expect($response->getContent())->toContain('Chart.getChart(canvas)?.destroy()');

    $response
        ->assertOk()
        ->assertSee('tempCo-0')
        ->assertSee('co2Pressure-0');
});

test('the events scope only shows samples recorded during an event', function () {
    $user = User::factory()->create();
    $device = Device::factory()->create();

    $eventStart = now()->subMinutes(60);
    Event::factory()->create([
        'event_starts_at' => $eventStart,
        'event_ends_at' => $eventStart->copy()->addMinutes(20),
    ]);

    $during = AirQualitySample::create([
        'device_id' => $device->id,
        'temp' => 21.5,
        'pressure' => 1013,
        'carbon_dioxide' => 650,
        'carbon_monoxide' => 2,
        'sample_taken_at' => $eventStart->copy()->addMinutes(10),
    ]);

    $outside = AirQualitySample::create([
        'device_id' => $device->id,
        'temp' => 22.0,
        'pressure' => 1012,
        'carbon_dioxide' => 700,
        'carbon_monoxide' => 3,
        'sample_taken_at' => $eventStart->copy()->addMinutes(40),
    ]);

    $this->actingAs($user)
        ->get(route('air-quality', ['scope' => 'events']))
        ->assertOk()
        ->assertSee($during->sample_taken_at->format('Y-m-d H:i'))
        ->assertDontSee($outside->sample_taken_at->format('Y-m-d H:i'));
});

test('the all scope shows samples whether or not an event was running', function () {
    $user = User::factory()->create();
    $device = Device::factory()->create();

    $eventStart = now()->subMinutes(60);
    Event::factory()->create([
        'event_starts_at' => $eventStart,
        'event_ends_at' => $eventStart->copy()->addMinutes(20),
    ]);

    $during = AirQualitySample::create([
        'device_id' => $device->id,
        'temp' => 21.5,
        'pressure' => 1013,
        'carbon_dioxide' => 650,
        'carbon_monoxide' => 2,
        'sample_taken_at' => $eventStart->copy()->addMinutes(10),
    ]);

    $outside = AirQualitySample::create([
        'device_id' => $device->id,
        'temp' => 22.0,
        'pressure' => 1012,
        'carbon_dioxide' => 700,
        'carbon_monoxide' => 3,
        'sample_taken_at' => $eventStart->copy()->addMinutes(40),
    ]);

    $this->actingAs($user)
        ->get(route('air-quality'))
        ->assertOk()
        ->assertSee($during->sample_taken_at->format('Y-m-d H:i'))
        ->assertSee($outside->sample_taken_at->format('Y-m-d H:i'));
});

test('the time range selection limits samples to the requested window', function () {
    $user = User::factory()->create();
    $device = Device::factory()->create();

    $recent = AirQualitySample::create([
        'device_id' => $device->id,
        'temp' => 21.5,
        'pressure' => 1013,
        'carbon_dioxide' => 650,
        'carbon_monoxide' => 2,
        'sample_taken_at' => now()->subHours(2),
    ]);

    $old = AirQualitySample::create([
        'device_id' => $device->id,
        'temp' => 22.0,
        'pressure' => 1012,
        'carbon_dioxide' => 700,
        'carbon_monoxide' => 3,
        'sample_taken_at' => now()->subHours(48),
    ]);

    $this->actingAs($user)
        ->get(route('air-quality', ['hours' => 168]))
        ->assertOk()
        ->assertSee($recent->sample_taken_at->format('Y-m-d H:i'))
        ->assertSee($old->sample_taken_at->format('Y-m-d H:i'));

    $this->actingAs($user)
        ->get(route('air-quality', ['hours' => 24]))
        ->assertOk()
        ->assertSee($recent->sample_taken_at->format('Y-m-d H:i'))
        ->assertDontSee($old->sample_taken_at->format('Y-m-d H:i'));
});

test('the time range selector limits samples to the selected window', function () {
    $user = User::factory()->create();
    $device = Device::factory()->create();

    $recent = AirQualitySample::create([
        'device_id' => $device->id,
        'temp' => 21.5,
        'pressure' => 1013,
        'carbon_dioxide' => 650,
        'carbon_monoxide' => 2,
        'sample_taken_at' => now()->subHours(2),
    ]);

    $old = AirQualitySample::create([
        'device_id' => $device->id,
        'temp' => 22.0,
        'pressure' => 1012,
        'carbon_dioxide' => 700,
        'carbon_monoxide' => 3,
        'sample_taken_at' => now()->subHours(48),
    ]);

    $this->actingAs($user);

    Livewire::test(AirQuality::class)
        ->assertSee($old->sample_taken_at->format('Y-m-d H:i'))
        ->set('hours', 24)
        ->assertSee($recent->sample_taken_at->format('Y-m-d H:i'))
        ->assertDontSee($old->sample_taken_at->format('Y-m-d H:i'));
});

test('samples are grouped into a separate chart per room', function () {
    $user = User::factory()->create();

    $gymDevice = Device::factory()->create(['room_name' => 'Gym']);
    $gymSample = AirQualitySample::create([
        'device_id' => $gymDevice->id,
        'temp' => 21.5,
        'pressure' => 1013,
        'carbon_dioxide' => 650,
        'carbon_monoxide' => 2,
        'sample_taken_at' => now()->subMinute(),
    ]);

    $unassignedDevice = Device::factory()->create();
    $unassignedSample = AirQualitySample::create([
        'device_id' => $unassignedDevice->id,
        'temp' => 23.0,
        'pressure' => 1011,
        'carbon_dioxide' => 800,
        'carbon_monoxide' => 4,
        'sample_taken_at' => now()->subMinutes(2),
    ]);

    $response = $this->actingAs($user)->get(route('air-quality'));

    // Two rooms (Gym + unassigned) means one section per room, two charts each.
    $this->assertSame(4, substr_count($response->getContent(), '<canvas'));

    $response
        ->assertOk()
        ->assertSee('Gym')
        ->assertSee(__('Unassigned'))
        ->assertSee($gymSample->sample_taken_at->format('Y-m-d H:i'))
        ->assertSee($unassignedSample->sample_taken_at->format('Y-m-d H:i'))
        ->assertSee('tempCo-0')
        ->assertSee('tempCo-1')
        ->assertSee('co2Pressure-0')
        ->assertSee('co2Pressure-1');
});

test('the air quality page shows an empty state without samples', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('air-quality'))
        ->assertOk()
        ->assertDontSee('tempCo-0')
        ->assertDontSee('co2Pressure-0')
        ->assertSee(__('No air quality samples have been recorded in this time range.'));
});

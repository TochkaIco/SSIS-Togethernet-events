<?php

use App\Models\Event;

test('public event show offers a donkenrun sub tab when the event has a donkenrun', function () {
    $event = Event::factory()->create([
        'display_starts_at' => now()->subDay(),
    ]);
    $donkenrun = $event->donkenrun()->create([
        'donkenrun_starts_at' => '2026-12-08 18:00',
        'donkenrun_ends_at' => '2026-12-08 22:00',
    ]);
    $category = $donkenrun->categories()->create(['name' => 'Snacks']);
    $donkenrun->articles()->create([
        'name' => 'Bread',
        'cost' => 20,
        'category_id' => $category->id,
    ]);

    $response = $this->get(route('event.show', $event));

    $response->assertOk();
    $response->assertSee('Donkenrun');
});

test('public event show donkenrun sub tab shows the articles grouped by category', function () {
    $event = Event::factory()->create([
        'display_starts_at' => now()->subDay(),
    ]);
    $donkenrun = $event->donkenrun()->create([
        'donkenrun_starts_at' => '2026-12-08 18:00',
        'donkenrun_ends_at' => '2026-12-08 22:00',
    ]);
    $category = $donkenrun->categories()->create(['name' => 'Snacks']);
    $donkenrun->articles()->create([
        'name' => 'Bread',
        'cost' => 20,
        'category_id' => $category->id,
    ]);

    $response = $this->get(route('event.show', $event).'?tab=donkenrun');

    $response->assertOk();
    $response->assertSee('Snacks');
    $response->assertSee('Bread');
    $response->assertSee('20.00');
    $response->assertSee('Dec 8, 2026, 18:00');
    $response->assertSee('Dec 8, 2026, 22:00');
});

test('public event show falls back to the view tab for the donkenrun sub tab when there is no donkenrun', function () {
    $event = Event::factory()->create([
        'display_starts_at' => now()->subDay(),
    ]);

    $response = $this->get(route('event.show', $event).'?tab=donkenrun');

    $response->assertOk();
    $response->assertDontSee('Donkenrun');
});

test('public event show does not offer a donkenrun sub tab when the event has no donkenrun', function () {
    $event = Event::factory()->create([
        'display_starts_at' => now()->subDay(),
    ]);

    $response = $this->get(route('event.show', $event));

    $response->assertOk();
    $response->assertDontSee('Donkenrun');
});

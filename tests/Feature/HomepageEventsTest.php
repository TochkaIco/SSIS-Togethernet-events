<?php

declare(strict_types=1);

use App\EventType;
use App\Models\Event;
use App\Models\EventUser;
use App\Models\User;

/**
 * Create a LAN event with seat booking open (no seat_booking_starts_at set).
 */
function makeHomepageLanEvent(array $overrides = []): Event
{
    return Event::factory()->create(array_merge([
        'event_type' => EventType::LAN->value,
        'display_starts_at' => now()->subDay(),
        'event_starts_at' => now()->subHour(),
        'event_ends_at' => now()->addDay(),
    ], $overrides));
}

/**
 * Create an upcoming LAN event (not ongoing) with seat booking open.
 */
function makeUpcomingHomepageLanEvent(array $overrides = []): Event
{
    return makeHomepageLanEvent(array_merge([
        'event_starts_at' => now()->addDay(),
        'event_ends_at' => now()->addDays(2),
    ], $overrides));
}

test('homepage shows ongoing events with a link to the event page', function () {
    $event = Event::factory()->create([
        'title' => 'Ongoing Karaoke Night',
        'display_starts_at' => now()->subDays(2),
        'event_starts_at' => now()->subHour(),
        'event_ends_at' => now()->addHours(2),
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Happening Now')
        ->assertSee('Ongoing Karaoke Night')
        ->assertSee(route('event.show', $event));
});

test('homepage does not show finished events in the ongoing section', function () {
    Event::factory()->create([
        'title' => 'Old Finished Event',
        'display_starts_at' => now()->subDays(10),
        'event_starts_at' => now()->subDays(5),
        'event_ends_at' => now()->subDays(4),
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertDontSee('Happening Now')
        ->assertDontSee('Old Finished Event');
});

test('homepage shows upcoming events with open registration and a link to the event page', function () {
    $event = Event::factory()->create([
        'title' => 'Upcoming Karaoke Night',
        'display_starts_at' => now()->subDay(),
        'event_starts_at' => now()->addDays(2),
        'event_ends_at' => now()->addDays(2)->addHours(2),
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Open for Registration')
        ->assertSee('Upcoming Karaoke Night')
        ->assertSee(route('event.show', $event));
});

test('homepage does not show upcoming events that are not yet displayed or have closed registration', function () {
    Event::factory()->create([
        'title' => 'Not Yet Displayed Event',
        'display_starts_at' => now()->addDays(5),
        'event_starts_at' => now()->addDays(10),
        'event_ends_at' => now()->addDays(11),
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertDontSee('Not Yet Displayed Event');
});

test('homepage does not show ongoing qr tag events', function () {
    Event::factory()->create([
        'title' => 'Ongoing Qr Tag Event',
        'event_type' => EventType::QR_TAG->value,
        'display_starts_at' => now()->subDays(2),
        'event_starts_at' => now()->subHour(),
        'event_ends_at' => now()->addHours(2),
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertDontSee('Happening Now')
        ->assertDontSee('Ongoing Qr Tag Event');
});

test('homepage does not show qr tag events with open registration', function () {
    Event::factory()->create([
        'title' => 'Upcoming Qr Tag Event',
        'event_type' => EventType::QR_TAG->value,
        'display_starts_at' => now()->subDay(),
        'event_starts_at' => now()->addDays(2),
        'event_ends_at' => now()->addDays(2)->addHours(2),
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertDontSee('Open for Registration')
        ->assertDontSee('Upcoming Qr Tag Event');
});

test('homepage does not show hidden events', function () {
    Event::factory()->create([
        'title' => 'Hidden Ongoing Event',
        'is_hidden_event' => true,
        'display_starts_at' => now()->subDays(2),
        'event_starts_at' => now()->subHour(),
        'event_ends_at' => now()->addHours(2),
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertDontSee('Hidden Ongoing Event');
});

test('homepage shows a seat booking payment notice when the user is registered but has not paid', function () {
    $user = User::factory()->create();
    $event = makeUpcomingHomepageLanEvent(['title' => 'Payment Notice Lan']);
    EventUser::factory()->create(['user_id' => $user->id, 'event_id' => $event->id, 'has_paid' => false]);

    $this->actingAs($user)
        ->get(route('home'))
        ->assertOk()
        ->assertSee('Book a seat')
        ->assertSee('but you need to pay for the event before you can book a seat')
        ->assertSee(route('event.show', $event));
});

test('homepage does not show the seat booking payment notice when the user has paid', function () {
    $user = User::factory()->create();
    $event = makeUpcomingHomepageLanEvent();
    EventUser::factory()->create(['user_id' => $user->id, 'event_id' => $event->id, 'has_paid' => true]);

    $this->actingAs($user)
        ->get(route('home'))
        ->assertOk()
        ->assertDontSee('but you need to pay for the event before you can book a seat');
});

test('homepage does not show the seat booking payment notice when the user is not registered for the event', function () {
    $user = User::factory()->create();
    makeUpcomingHomepageLanEvent();

    $this->actingAs($user)
        ->get(route('home'))
        ->assertOk()
        ->assertDontSee('but you need to pay for the event before you can book a seat');
});

test('homepage does not show the seat booking payment notice when seat booking is not open yet', function () {
    $user = User::factory()->create();
    $event = makeUpcomingHomepageLanEvent(['seat_booking_starts_at' => now()->addHour()]);
    EventUser::factory()->create(['user_id' => $user->id, 'event_id' => $event->id, 'has_paid' => false]);

    $this->actingAs($user)
        ->get(route('home'))
        ->assertOk()
        ->assertDontSee('but you need to pay for the event before you can book a seat');
});

test('homepage does not show the seat booking payment notice for non lan events', function () {
    $user = User::factory()->create();
    $event = Event::factory()->create([
        'display_starts_at' => now()->subDay(),
        'event_starts_at' => now()->subHour(),
        'event_ends_at' => now()->addDay(),
    ]);
    EventUser::factory()->create(['user_id' => $user->id, 'event_id' => $event->id, 'has_paid' => false]);

    $this->actingAs($user)
        ->get(route('home'))
        ->assertOk()
        ->assertDontSee('but you need to pay for the event before you can book a seat');
});

test('guests do not see the seat booking payment notice on the homepage', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertDontSee('Book a seat');
});

test('an open donkenrun takes priority over ongoing events, seat booking and registration on the homepage', function () {
    $user = User::factory()->create();

    // An ongoing LAN event with an open donkenrun; the user has not paid.
    $event = makeHomepageLanEvent(['title' => 'Priority Lan Event']);
    EventUser::factory()->create(['user_id' => $user->id, 'event_id' => $event->id, 'has_paid' => false]);
    $event->donkenrun()->create([
        'donkenrun_starts_at' => now()->subHour(),
        'donkenrun_ends_at' => now()->addHour(),
    ]);

    // A separate upcoming event with open registration.
    Event::factory()->create([
        'title' => 'Upcoming Registration Event',
        'display_starts_at' => now()->subDay(),
        'event_starts_at' => now()->addDays(2),
        'event_ends_at' => now()->addDays(2)->addHours(2),
    ]);

    $this->actingAs($user)
        ->get(route('home'))
        ->assertOk()
        ->assertSee('Donkenrun')
        ->assertDontSee('Happening Now')
        ->assertDontSee('but you need to pay for the event before you can book a seat')
        ->assertDontSee('Open for Registration');
});

test('ongoing events take priority over the seat booking notice and open registration on the homepage', function () {
    $user = User::factory()->create();

    // An ongoing LAN event the user is registered for but has not paid.
    $event = makeHomepageLanEvent(['title' => 'Ongoing Priority Lan Event']);
    EventUser::factory()->create(['user_id' => $user->id, 'event_id' => $event->id, 'has_paid' => false]);

    // A separate upcoming event with open registration.
    Event::factory()->create([
        'title' => 'Upcoming Registration Event',
        'display_starts_at' => now()->subDay(),
        'event_starts_at' => now()->addDays(2),
        'event_ends_at' => now()->addDays(2)->addHours(2),
    ]);

    $this->actingAs($user)
        ->get(route('home'))
        ->assertOk()
        ->assertSee('Happening Now')
        ->assertDontSee('but you need to pay for the event before you can book a seat')
        ->assertDontSee('Open for Registration');
});

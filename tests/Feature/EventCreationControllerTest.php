<?php

use App\EventType;
use App\Models\Event;
use App\Models\EventUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('event can be created through controller', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('create articles');

    $response = $this->actingAs($user)->post(route('admin.event.store'), [
        'title' => 'Test Title',
        'description' => 'Test Description',
        'event_type' => EventType::KARAOKE->value,
        'num_of_seats' => '20',
        'paid_entry' => '0',
        'display_starts_at' => now()->format('Y-m-d H:i:s'),
        'event_starts_at' => now()->addDay()->format('Y-m-d H:i:s'),
        'event_ends_at' => now()->addDay()->addHours(2)->format('Y-m-d H:i:s'),
    ]);

    $response->assertRedirect(route('admin.events'));
    $this->assertDatabaseHas('events', [
        'title' => 'Test Title',
        'event_type' => EventType::KARAOKE->value,
    ]);
});

test('event can be created with a room', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('create articles');

    $response = $this->actingAs($user)->post(route('admin.event.store'), [
        'title' => 'Classroom Event',
        'room_name' => '101',
        'description' => 'Held in room 101',
        'event_type' => EventType::KARAOKE->value,
        'num_of_seats' => '20',
        'paid_entry' => '0',
        'display_starts_at' => now()->format('Y-m-d H:i:s'),
        'event_starts_at' => now()->addDay()->format('Y-m-d H:i:s'),
        'event_ends_at' => now()->addDay()->addHours(2)->format('Y-m-d H:i:s'),
    ]);

    $response->assertRedirect(route('admin.events'));
    $this->assertDatabaseHas('events', [
        'title' => 'Classroom Event',
        'room_name' => '101',
    ]);
});

test('qr tag event can be created without seats, title and description', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('create articles');

    $eventDate = now()->addDay();

    $response = $this->actingAs($user)->post(route('admin.event.store'), [
        'event_type' => EventType::QR_TAG->value,
        'paid_entry' => '0',
        'display_starts_at' => now()->format('Y-m-d H:i:s'),
        'event_starts_at' => $eventDate->format('Y-m-d H:i:s'),
        'event_ends_at' => $eventDate->addHours(2)->format('Y-m-d H:i:s'),
    ]);

    $response->assertRedirect(route('admin.events'));

    $event = Event::where('event_type', EventType::QR_TAG)->first();
    expect($event->title)->toBe('QR-Tag '.$eventDate->format('Y-m-d'));
    expect($event->description)->not->toBeEmpty();
    expect($event->num_of_seats)->toBe(1000000);
});

test('lan event requires a seat booking start time on creation', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('create articles');

    $response = $this->actingAs($user)->post(route('admin.event.store'), [
        'title' => 'LAN Night',
        'description' => 'A LAN party',
        'event_type' => EventType::LAN->value,
        'num_of_seats' => '20',
        'paid_entry' => '0',
        'display_starts_at' => now()->format('Y-m-d H:i:s'),
        'event_starts_at' => now()->addDay()->format('Y-m-d H:i:s'),
        'event_ends_at' => now()->addDays(2)->format('Y-m-d H:i:s'),
    ]);

    $response->assertSessionHasErrors('seat_booking_starts_at');
    $this->assertDatabaseMissing('events', ['title' => 'LAN Night']);
});

test('lan event stores the seating layout selected from the row lengths', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('create articles');

    $response = $this->actingAs($user)->post(route('admin.event.store'), [
        'title' => 'LAN Night',
        'description' => 'A LAN party',
        'event_type' => EventType::LAN->value,
        'num_of_seats' => '94',
        'paid_entry' => '0',
        'display_starts_at' => now()->subDay()->format('Y-m-d H:i:s'),
        'seat_booking_starts_at' => now()->format('Y-m-d H:i:s'),
        'event_starts_at' => now()->addDay()->format('Y-m-d H:i:s'),
        'event_ends_at' => now()->addDays(2)->format('Y-m-d H:i:s'),
        'seating_rows' => ['9', '10', '8', '10', '10'],
    ]);

    $response->assertRedirect(route('admin.events'));

    $event = Event::where('title', 'LAN Night')->first();
    $rows = $event->seatingRows();

    expect($rows)->toHaveCount(5)
        ->and(count($rows[0]))->toBe(9)
        ->and(count($rows[1]))->toBe(10)
        ->and(count($rows[2]))->toBe(8)
        ->and(count($rows[3]))->toBe(10)
        ->and(count($rows[4]))->toBe(10);

    foreach ($rows as $row) {
        foreach ($row as $cell) {
            expect($cell)->toHaveCount(2);
        }
    }

    expect($rows[0][0][0]['seat'])->toBe('A1-1')
        ->and($rows[0][0][1]['seat'])->toBe('A1-2')
        ->and(count($rows[0][0][0]))->toBe(1)
        ->and($rows[4][9][1]['seat'])->toBe('E10-2');
});

test('lan event seat count must match seating layout', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('create articles');

    $response = $this->actingAs($user)->post(route('admin.event.store'), [
        'title' => 'LAN Mismatch',
        'description' => 'Mismatch test',
        'event_type' => EventType::LAN->value,
        'num_of_seats' => '20', // mismatched expected 94
        'paid_entry' => '0',
        'display_starts_at' => now()->subDay()->format('Y-m-d H:i:s'),
        'seat_booking_starts_at' => now()->format('Y-m-d H:i:s'),
        'event_starts_at' => now()->addDay()->format('Y-m-d H:i:s'),
        'event_ends_at' => now()->addDays(2)->format('Y-m-d H:i:s'),
        'seating_rows' => ['9', '10', '8', '10', '10'],
    ]);

    $response->assertSessionHasErrors('num_of_seats');
    $this->assertDatabaseMissing('events', ['title' => 'LAN Mismatch']);
});

test('non lan event does not store a seating layout', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('create articles');

    $response = $this->actingAs($user)->post(route('admin.event.store'), [
        'title' => 'Karaoke Night',
        'description' => 'A karaoke night',
        'event_type' => EventType::KARAOKE->value,
        'num_of_seats' => '20',
        'paid_entry' => '0',
        'display_starts_at' => now()->format('Y-m-d H:i:s'),
        'event_starts_at' => now()->addDay()->format('Y-m-d H:i:s'),
        'event_ends_at' => now()->addDay()->addHours(2)->format('Y-m-d H:i:s'),
    ]);

    $response->assertRedirect(route('admin.events'));

    expect(Event::where('title', 'Karaoke Night')->first()->seating_settings)->toBeNull();
});

test('reseating a layout keeps the seat_location of participants whose seat still exists', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('create articles');
    $user->givePermissionTo('edit articles');

    $event = Event::factory()->create([
        'event_type' => EventType::LAN->value,
        'display_starts_at' => now()->subDay(),
        'seat_booking_starts_at' => now()->subHour(),
        'seating_settings' => Event::makeSeatingSettings([4, 4, 4, 4, 4]),
    ]);

    $participant = User::factory()->create();
    $registration = EventUser::factory()->create([
        'event_id' => $event->id,
        'user_id' => $participant->id,
        'seat_location' => 'A3-1',
    ]);

    $response = $this->actingAs($user)->patch(route('admin.event.update', $event), [
        'title' => $event->title,
        'description' => $event->description,
        'event_type' => EventType::LAN->value,
        'num_of_seats' => '100',
        'paid_entry' => '0',
        'display_starts_at' => now()->format('Y-m-d H:i:s'),
        'seat_booking_starts_at' => now()->format('Y-m-d H:i:s'),
        'event_starts_at' => now()->addDay()->format('Y-m-d H:i:s'),
        'event_ends_at' => now()->addDays(2)->format('Y-m-d H:i:s'),
        'seating_rows' => ['10', '10', '10', '10', '10'],
    ]);

    $response->assertSessionHasNoErrors();

    $event->refresh();
    expect(count($event->seatingRows()[0]))->toBe(10)
        ->and($registration->refresh()->seat_location)->toBe('A3-1');
});

test('seats removed by the new seating layout free the seat of their participant', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('create articles');
    $user->givePermissionTo('edit articles');

    $event = Event::factory()->create([
        'event_type' => EventType::LAN->value,
        'display_starts_at' => now()->subDay(),
        'seat_booking_starts_at' => now()->subHour(),
        'seating_settings' => Event::makeSeatingSettings([4, 4, 4, 4, 4]),
    ]);

    $participant = User::factory()->create();
    $registration = EventUser::factory()->create([
        'event_id' => $event->id,
        'user_id' => $participant->id,
        'seat_location' => 'A4-1',
    ]);

    $response = $this->actingAs($user)->patch(route('admin.event.update', $event), [
        'title' => $event->title,
        'description' => $event->description,
        'event_type' => EventType::LAN->value,
        'num_of_seats' => '20',
        'paid_entry' => '0',
        'display_starts_at' => now()->format('Y-m-d H:i:s'),
        'seat_booking_starts_at' => now()->format('Y-m-d H:i:s'),
        'event_starts_at' => now()->addDay()->format('Y-m-d H:i:s'),
        'event_ends_at' => now()->addDays(2)->format('Y-m-d H:i:s'),
        'seating_rows' => ['2', '2', '2', '2', '2'],
    ]);

    $response->assertSessionHasNoErrors();

    expect($registration->refresh()->seat_location)->toBeNull();
});

test('lan event can be created with a seat booking start time', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('create articles');

    $seatBookingStart = now()->format('Y-m-d H:i:s');

    $response = $this->actingAs($user)->post(route('admin.event.store'), [
        'title' => 'LAN Night',
        'description' => 'A LAN party',
        'event_type' => EventType::LAN->value,
        'num_of_seats' => '20',
        'paid_entry' => '0',
        'display_starts_at' => now()->subDay()->format('Y-m-d H:i:s'),
        'seat_booking_starts_at' => $seatBookingStart,
        'event_starts_at' => now()->addDay()->format('Y-m-d H:i:s'),
        'event_ends_at' => now()->addDays(2)->format('Y-m-d H:i:s'),
        'seating_rows' => ['2', '2', '2', '2', '2'],
    ]);

    $response->assertRedirect(route('admin.events'));
    $this->assertDatabaseHas('events', [
        'title' => 'LAN Night',
        'event_type' => EventType::LAN->value,
        'seat_booking_starts_at' => $seatBookingStart,
    ]);
});

test('changing an event type to lan requires a seat booking start time', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('create articles');
    $user->givePermissionTo('edit articles');

    $event = Event::factory()->create([
        'event_type' => EventType::KARAOKE,
    ]);

    $response = $this->actingAs($user)->patch(route('admin.event.update', $event), [
        'title' => 'Now a LAN',
        'description' => 'A LAN party',
        'event_type' => EventType::LAN->value,
        'num_of_seats' => '20',
        'paid_entry' => '0',
        'display_starts_at' => now()->format('Y-m-d H:i:s'),
        'event_starts_at' => now()->addDay()->format('Y-m-d H:i:s'),
        'event_ends_at' => now()->addDay()->addHours(2)->format('Y-m-d H:i:s'),
    ]);

    $response->assertSessionHasErrors('seat_booking_starts_at');
    $this->assertDatabaseMissing('events', [
        'id' => $event->id,
        'event_type' => EventType::LAN->value,
    ]);
});

test('lan event can be updated with a seat booking start time', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('create articles');
    $user->givePermissionTo('edit articles');

    $event = Event::factory()->create([
        'event_type' => EventType::KARAOKE,
    ]);

    $seatBookingStart = now()->format('Y-m-d H:i:s');

    $response = $this->actingAs($user)->patch(route('admin.event.update', $event), [
        'title' => 'Now a LAN',
        'description' => 'A LAN party',
        'event_type' => EventType::LAN->value,
        'num_of_seats' => '20',
        'paid_entry' => '0',
        'display_starts_at' => now()->format('Y-m-d H:i:s'),
        'seat_booking_starts_at' => $seatBookingStart,
        'event_starts_at' => now()->addDay()->format('Y-m-d H:i:s'),
        'event_ends_at' => now()->addDay()->addHours(2)->format('Y-m-d H:i:s'),
        'seating_rows' => ['2', '2', '2', '2', '2'],
    ]);

    $response->assertSessionHasNoErrors();
    $this->assertDatabaseHas('events', [
        'id' => $event->id,
        'event_type' => EventType::LAN->value,
        'seat_booking_starts_at' => $seatBookingStart,
    ]);
});

test('qr tag event title updates when start date changes', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('create articles');
    $user->givePermissionTo('edit articles');

    $oldDate = now()->addDay();
    $event = Event::factory()->create([
        'event_type' => EventType::QR_TAG,
        'title' => 'QR-Tag '.$oldDate->format('Y-m-d'),
        'event_starts_at' => $oldDate,
    ]);

    $newDate = now()->addDays(5);

    $response = $this->actingAs($user)->patch(route('admin.event.update', $event), [
        'event_type' => EventType::QR_TAG->value,
        'display_starts_at' => now()->format('Y-m-d H:i:s'),
        'event_starts_at' => $newDate->format('Y-m-d H:i:s'),
        'event_ends_at' => $newDate->addHours(2)->format('Y-m-d H:i:s'),
    ]);

    $response->assertSessionHasNoErrors();
    $this->assertDatabaseHas('events', [
        'id' => $event->id,
        'title' => 'QR-Tag '.$newDate->format('Y-m-d'),
    ]);
});

test('locked event can be updated with only the editable fields', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('create articles');
    $user->givePermissionTo('edit articles');

    $event = Event::factory()->create([
        'num_of_seats' => 20,
        'paid_entry' => true,
        'entry_fee' => 100,
    ]);
    EventUser::factory()->create(['event_id' => $event->id]);

    $originalStartsAt = $event->event_starts_at->toDateTimeString();
    $originalEndsAt = $event->event_ends_at->toDateTimeString();

    // The locked fields (num_of_seats, paid_entry, entry_fee, event_starts_at, ...)
    // are disabled in the form and therefore not part of the submission.
    $response = $this->actingAs($user)->patch(route('admin.event.update', $event), [
        'title' => 'Updated Locked Event',
        'description' => 'Only the editable fields were changed.',
        'event_type' => EventType::KARAOKE->value,
        'display_starts_at' => now()->format('Y-m-d H:i:s'),
    ]);

    $response->assertSessionHasNoErrors();
    $this->assertDatabaseHas('events', [
        'id' => $event->id,
        'title' => 'Updated Locked Event',
        'num_of_seats' => 20,
        'paid_entry' => true,
        'entry_fee' => 100,
    ]);

    $event->refresh();
    expect($event->event_starts_at->toDateTimeString())->toBe($originalStartsAt)
        ->and($event->event_ends_at->toDateTimeString())->toBe($originalEndsAt);
});

test('locked lan event can be updated with only the editable fields', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('create articles');
    $user->givePermissionTo('edit articles');

    $event = Event::factory()->create([
        'event_type' => EventType::LAN->value,
        'seat_booking_starts_at' => now()->subHour(),
        'seating_settings' => Event::makeSeatingSettings([2, 2, 2, 2, 2]),
    ]);
    EventUser::factory()->create(['event_id' => $event->id]);

    $response = $this->actingAs($user)->patch(route('admin.event.update', $event), [
        'title' => 'Updated Locked LAN',
        'description' => 'Only the editable fields were changed.',
        'event_type' => EventType::LAN->value,
        'display_starts_at' => now()->format('Y-m-d H:i:s'),
        'seat_booking_starts_at' => now()->format('Y-m-d H:i:s'),
    ]);

    $response->assertSessionHasNoErrors();
    $this->assertDatabaseHas('events', [
        'id' => $event->id,
        'title' => 'Updated Locked LAN',
        'num_of_seats' => 20,
    ]);
    expect(count($event->refresh()->seatingRows()[0]))->toBe(2);
});

test('qr tag event can be updated with null seats', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('create articles');
    $user->givePermissionTo('edit articles');

    $event = Event::factory()->create([
        'event_type' => EventType::QR_TAG,
        'num_of_seats' => 50,
    ]);

    $response = $this->actingAs($user)->patch(route('admin.event.update', $event), [
        'title' => 'Updated QR Tag Event',
        'event_type' => EventType::QR_TAG->value,
        'num_of_seats' => null,
        'paid_entry' => '0',
        'display_starts_at' => now()->format('Y-m-d H:i:s'),
        'event_starts_at' => now()->addDay()->format('Y-m-d H:i:s'),
        'event_ends_at' => now()->addDay()->addHours(2)->format('Y-m-d H:i:s'),
    ]);

    $response->assertSessionHasNoErrors();
    $this->assertDatabaseHas('events', [
        'id' => $event->id,
        'title' => 'Updated QR Tag Event',
        'num_of_seats' => 1000000,
    ]);
});

<?php

use App\Livewire\Donkenrun\DonkenrunOrder;
use App\Models\Event;
use App\Models\EventDonkenrun;
use App\Models\EventDonkenrunArticle;
use App\Models\EventDonkenrunPurchase;
use App\Models\EventUser;
use App\Models\User;
use Livewire\Livewire;

/**
 * Create an event with an open donkenrun and two articles.
 *
 * @return array{0: Event, 1: EventDonkenrun, 2: EventDonkenrunArticle, 3: EventDonkenrunArticle}
 */
function createDonkenrunSetup(): array
{
    $event = Event::factory()->create([
        'display_starts_at' => now()->subDay(),
        'event_starts_at' => now()->subHour(),
        'event_ends_at' => now()->addHour(),
    ]);

    $donkenrun = $event->donkenrun()->create([
        'donkenrun_starts_at' => now()->subMinute(),
        'donkenrun_ends_at' => now()->addHour(),
        'swish_number' => '123456',
    ]);

    $category = $donkenrun->categories()->create(['name' => 'Snacks']);

    $bread = $donkenrun->articles()->create([
        'name' => 'Bread',
        'cost' => 20,
        'category_id' => $category->id,
    ]);

    $drink = $donkenrun->articles()->create([
        'name' => 'Soft drink',
        'cost' => 15,
        'category_id' => $category->id,
    ]);

    return [$event, $donkenrun, $bread, $drink];
}

function createDonkenrunParticipant(Event $event): User
{
    $user = User::factory()->create();

    EventUser::factory()->create([
        'user_id' => $user->id,
        'event_id' => $event->id,
    ]);

    return $user;
}

test('a guest can view the donkenrun menu but not place an order', function () {
    [$event, $donkenrun, $bread, $drink] = createDonkenrunSetup();

    $this->get(route('event.show', $event))
        ->assertOk()
        ->assertSee('Bread')
        ->assertSee('Soft drink')
        ->assertDontSee('Place order');
});

test('a user that is not registered for the event cannot place an order', function () {
    [$event, $donkenrun, $bread, $drink] = createDonkenrunSetup();
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(DonkenrunOrder::class, ['donkenrun' => $donkenrun])
        ->call('addToCart', $bread->id)
        ->call('placeOrder');

    $this->assertDatabaseCount('event_donkenrun_purchases', 0);
});

test('a registered participant can place an order', function () {
    [$event, $donkenrun, $bread, $drink] = createDonkenrunSetup();
    $user = createDonkenrunParticipant($event);

    Livewire::actingAs($user)
        ->test(DonkenrunOrder::class, ['donkenrun' => $donkenrun])
        ->call('addToCart', $bread->id)
        ->call('addToCart', $bread->id)
        ->call('addToCart', $drink->id)
        ->call('placeOrder')
        ->assertHasNoErrors();

    $purchase = EventDonkenrunPurchase::first();

    expect($purchase)->not->toBeNull()
        ->and($purchase->user_id)->toBe($user->id)
        ->and($purchase->donkenrun_id)->toBe($donkenrun->id)
        ->and((float) $purchase->cost)->toBe(55.0);

    $this->assertSame(2, $purchase->items->count());
    $this->assertSame(2, $purchase->items->firstWhere('article_id', $bread->id)->amount);
    $this->assertSame(1, $purchase->items->firstWhere('article_id', $drink->id)->amount);
    $this->assertSame(40.0, (float) $purchase->items->firstWhere('article_id', $bread->id)->cost);
});

test('a registered participant can edit their order later', function () {
    [$event, $donkenrun, $bread, $drink] = createDonkenrunSetup();
    $user = createDonkenrunParticipant($event);

    // Place the initial order.
    Livewire::actingAs($user)
        ->test(DonkenrunOrder::class, ['donkenrun' => $donkenrun])
        ->call('addToCart', $bread->id)
        ->call('placeOrder');

    $purchase = EventDonkenrunPurchase::first();
    $this->assertSame(1, EventDonkenrunPurchase::count());

    // Reopen the order later: the cart is seeded from the existing order, so
    // items can be removed and new ones added.
    Livewire::actingAs($user)
        ->test(DonkenrunOrder::class, ['donkenrun' => $donkenrun])
        ->assertSet('cart', [$bread->id => 1])
        ->call('decrementCart', $bread->id)
        ->call('addToCart', $drink->id)
        ->call('placeOrder')
        ->assertHasNoErrors();

    // The existing purchase is updated, not a new one created.
    $this->assertSame(1, EventDonkenrunPurchase::count());

    $purchase = $purchase->refresh()->load('items');
    $this->assertSame(15.0, (float) $purchase->cost);
    $this->assertSame(1, $purchase->items->count());
    $this->assertSame(1, $purchase->items->firstWhere('article_id', $drink->id)->amount ?? 0);
});

test('a user on the waiting list cannot place an order', function () {
    [$event, $donkenrun, $bread, $drink] = createDonkenrunSetup();

    $user = User::factory()->create();
    EventUser::factory()->waitingList()->create([
        'user_id' => $user->id,
        'event_id' => $event->id,
    ]);

    Livewire::actingAs($user)
        ->test(DonkenrunOrder::class, ['donkenrun' => $donkenrun])
        ->call('addToCart', $bread->id)
        ->call('placeOrder');

    $this->assertDatabaseCount('event_donkenrun_purchases', 0);
});

test('an order cannot be placed before the donkenrun is open', function () {
    $event = Event::factory()->create(['display_starts_at' => now()->subDay()]);
    $donkenrun = $event->donkenrun()->create([
        'donkenrun_starts_at' => now()->addHour(),
        'donkenrun_ends_at' => now()->addHours(2),
    ]);
    $category = $donkenrun->categories()->create(['name' => 'Snacks']);
    $bread = $donkenrun->articles()->create(['name' => 'Bread', 'cost' => 20, 'category_id' => $category->id]);

    $user = createDonkenrunParticipant($event);

    Livewire::actingAs($user)
        ->test(DonkenrunOrder::class, ['donkenrun' => $donkenrun])
        ->call('addToCart', $bread->id)
        ->call('placeOrder');

    $this->assertDatabaseCount('event_donkenrun_purchases', 0);
});

test('an order cannot be placed after the donkenrun has closed', function () {
    $event = Event::factory()->create(['display_starts_at' => now()->subDay()]);
    $donkenrun = $event->donkenrun()->create([
        'donkenrun_starts_at' => now()->subHours(2),
        'donkenrun_ends_at' => now()->subHour(),
    ]);
    $category = $donkenrun->categories()->create(['name' => 'Snacks']);
    $bread = $donkenrun->articles()->create(['name' => 'Bread', 'cost' => 20, 'category_id' => $category->id]);

    $user = createDonkenrunParticipant($event);

    Livewire::actingAs($user)
        ->test(DonkenrunOrder::class, ['donkenrun' => $donkenrun])
        ->call('addToCart', $bread->id)
        ->call('placeOrder');

    $this->assertDatabaseCount('event_donkenrun_purchases', 0);
});

test('an empty order cannot be placed', function () {
    [$event, $donkenrun, $bread, $drink] = createDonkenrunSetup();
    $user = createDonkenrunParticipant($event);

    Livewire::actingAs($user)
        ->test(DonkenrunOrder::class, ['donkenrun' => $donkenrun])
        ->call('placeOrder');

    $this->assertDatabaseCount('event_donkenrun_purchases', 0);
});

test('a received order can no longer be edited', function () {
    [$event, $donkenrun, $bread, $drink] = createDonkenrunSetup();
    $user = createDonkenrunParticipant($event);

    Livewire::actingAs($user)
        ->test(DonkenrunOrder::class, ['donkenrun' => $donkenrun])
        ->call('addToCart', $bread->id)
        ->call('placeOrder');

    $purchase = EventDonkenrunPurchase::first();
    $purchase->update(['received_at' => now()]);

    Livewire::actingAs($user)
        ->test(DonkenrunOrder::class, ['donkenrun' => $donkenrun])
        ->assertSet('cart', [$bread->id => 1])
        ->call('addToCart', $drink->id)
        ->call('placeOrder');

    $this->assertSame(20.0, (float) $purchase->refresh()->cost);
    $this->assertSame(1, $purchase->items->count());
});

test('homepage shows the donkenrun button when a registered event has an open donkenrun', function () {
    [$event, $donkenrun, $bread, $drink] = createDonkenrunSetup();
    $user = createDonkenrunParticipant($event);

    $this->actingAs($user)
        ->get(route('home'))
        ->assertStatus(200)
        ->assertSee('Donkenrun');
});

test('homepage does not show the donkenrun button when the donkenrun is not open', function () {
    $event = Event::factory()->create(['display_starts_at' => now()->subDay()]);
    $event->donkenrun()->create([
        'donkenrun_starts_at' => now()->addHour(),
        'donkenrun_ends_at' => now()->addHours(2),
    ]);
    $user = createDonkenrunParticipant($event);

    $this->actingAs($user)
        ->get(route('home'))
        ->assertStatus(200)
        ->assertDontSee('Donkenrun');
});

test('homepage does not show the donkenrun button when the user is not registered for the event', function () {
    [$event, $donkenrun, $bread, $drink] = createDonkenrunSetup();
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('home'))
        ->assertStatus(200)
        ->assertDontSee('Donkenrun');
});

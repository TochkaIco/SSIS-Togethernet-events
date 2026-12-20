<?php

use App\EventType;
use App\Livewire\Admin\Events\Tabs\Donkenrun\Donkenrun;
use App\Models\Event;
use App\Models\EventDonkenrunPurchase;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

function createDonkenrunManager(): User
{
    Permission::firstOrCreate(['name' => 'manage donkenrun', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'view articles', 'guard_name' => 'web']);

    $user = User::factory()->create();
    $user->givePermissionTo('manage donkenrun');
    $user->givePermissionTo('view articles');

    return $user;
}

it('creates a donkenrun with start and end dates', function () {
    $user = createDonkenrunManager();
    $event = Event::factory()->create();

    Livewire::actingAs($user)
        ->test(Donkenrun::class, ['event' => $event])
        ->set('donkenrunStartsAt', '2026-12-08T18:00')
        ->set('donkenrunEndsAt', '2026-12-08T22:00')
        ->call('saveDonkenrun')
        ->assertHasNoErrors();

    $event->refresh();
    expect($event->donkenrun)->not->toBeNull();
    expect($event->donkenrun->donkenrun_starts_at->format('Y-m-d H:i'))->toBe('2026-12-08 18:00');
    expect($event->donkenrun->donkenrun_ends_at->format('Y-m-d H:i'))->toBe('2026-12-08 22:00');
});

it('rejects a donkenrun end date before the start date', function () {
    $user = createDonkenrunManager();
    $event = Event::factory()->create();

    Livewire::actingAs($user)
        ->test(Donkenrun::class, ['event' => $event])
        ->set('donkenrunStartsAt', '2026-12-08T22:00')
        ->set('donkenrunEndsAt', '2026-12-08T18:00')
        ->call('saveDonkenrun')
        ->assertHasErrors(['donkenrunEndsAt']);

    $event->refresh();
    expect($event->donkenrun)->toBeNull();
});

it('can open the donkenrun modal after creation and edit the dates', function () {
    $user = createDonkenrunManager();
    $event = Event::factory()->create();
    $event->donkenrun()->create([
        'donkenrun_starts_at' => '2026-12-08 18:00',
        'donkenrun_ends_at' => '2026-12-08 22:00',
    ]);

    Livewire::actingAs($user)
        ->test(Donkenrun::class, ['event' => $event])
        ->call('openDonkenrunModal')
        ->assertSet('editingDonkenrunId', $event->donkenrun->id)
        ->assertSet('donkenrunStartsAt', '2026-12-08T18:00')
        ->assertSet('donkenrunEndsAt', '2026-12-08T22:00')
        ->set('donkenrunStartsAt', '2026-12-08T19:30')
        ->set('donkenrunEndsAt', '2026-12-08T23:00')
        ->call('saveDonkenrun')
        ->assertHasNoErrors();

    $event->refresh();
    expect($event->donkenrun()->count())->toBe(1);
    expect($event->donkenrun->donkenrun_starts_at->format('Y-m-d H:i'))->toBe('2026-12-08 19:30');
    expect($event->donkenrun->donkenrun_ends_at->format('Y-m-d H:i'))->toBe('2026-12-08 23:00');
});

it('imports articles and categories from an older event and sets the donkenrun dates', function () {
    Storage::fake('public');

    $user = createDonkenrunManager();

    $sourceEvent = Event::factory()->create();
    $sourceDonkenrun = $sourceEvent->donkenrun()->create([
        'donkenrun_starts_at' => '2025-02-15 18:00',
        'donkenrun_ends_at' => '2025-02-15 23:00',
    ]);
    $sourceCategory = $sourceDonkenrun->categories()->create(['name' => 'Snacks']);
    $sourceDonkenrun->articles()->create([
        'name' => 'Bread',
        'cost' => 20,
        'category_id' => $sourceCategory->id,
    ]);

    $event = Event::factory()->create();
    $event->donkenrun()->create([
        'donkenrun_starts_at' => '2026-12-08 18:00',
        'donkenrun_ends_at' => '2026-12-08 22:00',
    ]);

    Livewire::actingAs($user)
        ->test(Donkenrun::class, ['event' => $event])
        ->set('importEventId', $sourceEvent->id)
        ->set('importStartsAt', '2026-12-10T17:00')
        ->set('importEndsAt', '2026-12-10T21:00')
        ->call('importFromEvent')
        ->assertHasNoErrors();

    $event->refresh();
    expect($event->donkenrun->articles)->toHaveCount(1);
    expect($event->donkenrun->articles->first()->name)->toBe('Bread');
    expect($event->donkenrun->categories)->toHaveCount(1);
    expect($event->donkenrun->donkenrun_starts_at->format('Y-m-d H:i'))->toBe('2026-12-10 17:00');
    expect($event->donkenrun->donkenrun_ends_at->format('Y-m-d H:i'))->toBe('2026-12-10 21:00');
});

it('does not import when the donkenrun end date is before the start date', function () {
    Storage::fake('public');

    $user = createDonkenrunManager();

    $sourceEvent = Event::factory()->create();
    $sourceDonkenrun = $sourceEvent->donkenrun()->create([
        'donkenrun_starts_at' => '2025-02-15 18:00',
        'donkenrun_ends_at' => '2025-02-15 23:00',
    ]);
    $sourceCategory = $sourceDonkenrun->categories()->create(['name' => 'Snacks']);
    $sourceDonkenrun->articles()->create([
        'name' => 'Bread',
        'cost' => 20,
        'category_id' => $sourceCategory->id,
    ]);

    $event = Event::factory()->create();
    $event->donkenrun()->create([
        'donkenrun_starts_at' => '2026-12-08 18:00',
        'donkenrun_ends_at' => '2026-12-08 22:00',
    ]);

    Livewire::actingAs($user)
        ->test(Donkenrun::class, ['event' => $event])
        ->set('importEventId', $sourceEvent->id)
        ->set('importStartsAt', '2026-12-10T21:00')
        ->set('importEndsAt', '2026-12-10T17:00')
        ->call('importFromEvent')
        ->assertHasErrors(['importEndsAt']);

    $event->refresh();
    expect($event->donkenrun->articles)->toHaveCount(0);
    expect($event->donkenrun->donkenrun_starts_at->format('Y-m-d H:i'))->toBe('2026-12-08 18:00');
});

it('deletes a purchase without touching article data', function () {
    $user = createDonkenrunManager();
    $event = Event::factory()->create();
    $donkenrun = $event->donkenrun()->create([
        'donkenrun_starts_at' => '2026-12-08 18:00',
        'donkenrun_ends_at' => '2026-12-08 22:00',
    ]);
    $category = $donkenrun->categories()->create(['name' => 'Snacks']);
    $article = $donkenrun->articles()->create([
        'name' => 'Bread',
        'cost' => 20,
        'category_id' => $category->id,
    ]);
    $purchase = $donkenrun->purchases()->create([
        'operator_id' => $user->id,
        'cost' => 40,
    ]);
    $purchase->items()->create([
        'article_id' => $article->id,
        'amount' => 2,
        'cost' => 40,
    ]);

    Livewire::actingAs($user)
        ->test(Donkenrun::class, ['event' => $event])
        ->set('deletingPurchaseId', $purchase->id)
        ->call('deletePurchase')
        ->assertHasNoErrors()
        ->assertSet('deletingPurchaseId', null);

    expect(EventDonkenrunPurchase::find($purchase->id))->toBeNull();
    expect($article->fresh())->not->toBeNull();
    expect($article->fresh()->cost)->toBe('20.00');
});

it('renders the admin event show page donkenrun tab without a donkenrun', function () {
    $user = createDonkenrunManager();
    $event = Event::factory()->create(['event_type' => EventType::LAN]);

    $response = $this->actingAs($user)->get(route('admin.event.show', ['event' => $event, 'tab' => 'donkenrun']));

    $response->assertOk();
    $response->assertSee('Create Donkenrun');
});

it('renders the admin event show page donkenrun tab with an existing donkenrun', function () {
    $user = createDonkenrunManager();
    $event = Event::factory()->create(['event_type' => EventType::LAN]);
    $event->donkenrun()->create([
        'donkenrun_starts_at' => '2026-12-08 18:00',
        'donkenrun_ends_at' => '2026-12-08 22:00',
    ]);

    $response = $this->actingAs($user)->get(route('admin.event.show', ['event' => $event, 'tab' => 'donkenrun']));

    $response->assertOk();
    $response->assertSee('wire:click="openDonkenrunModal"', false);
});

it('marks a donkenrun order as received and can toggle it back', function () {
    $user = createDonkenrunManager();
    $event = Event::factory()->create();
    $donkenrun = $event->donkenrun()->create([
        'donkenrun_starts_at' => now()->subHour(),
        'donkenrun_ends_at' => now()->addHour(),
    ]);
    $category = $donkenrun->categories()->create(['name' => 'Snacks']);
    $article = $donkenrun->articles()->create(['name' => 'Bread', 'cost' => 20, 'category_id' => $category->id]);

    $purchase = $donkenrun->purchases()->create(['user_id' => null, 'cost' => 20]);
    $purchase->items()->create(['article_id' => $article->id, 'amount' => 1, 'cost' => 20]);

    expect($purchase->isReceived())->toBeFalse();

    Livewire::actingAs($user)
        ->test(Donkenrun::class, ['event' => $event])
        ->call('toggleReceived', $purchase->id);

    $this->assertNotNull($purchase->refresh()->received_at);
    $this->assertTrue($purchase->isReceived());

    Livewire::actingAs($user)
        ->test(Donkenrun::class, ['event' => $event])
        ->call('toggleReceived', $purchase->id);

    $this->assertNull($purchase->refresh()->received_at);
});

it('filters donkenrun purchases by received status', function () {
    $user = createDonkenrunManager();
    $event = Event::factory()->create();
    $donkenrun = $event->donkenrun()->create([
        'donkenrun_starts_at' => now()->subHour(),
        'donkenrun_ends_at' => now()->addHour(),
    ]);
    $category = $donkenrun->categories()->create(['name' => 'Snacks']);
    $article = $donkenrun->articles()->create(['name' => 'Bread', 'cost' => 20, 'category_id' => $category->id]);

    $receivedPurchase = $donkenrun->purchases()->create(['cost' => 20, 'received_at' => now()->subMinute()]);
    $receivedPurchase->items()->create(['article_id' => $article->id, 'amount' => 1, 'cost' => 20]);

    $unreceivedPurchase = $donkenrun->purchases()->create(['cost' => 40]);
    $unreceivedPurchase->items()->create(['article_id' => $article->id, 'amount' => 2, 'cost' => 40]);

    $test = Livewire::actingAs($user)->test(Donkenrun::class, ['event' => $event]);

    $test->set('receivedFilter', 'all');
    expect($test->viewData('purchases')->count())->toBe(2);

    $test->set('receivedFilter', 'received');
    expect($test->viewData('purchases')->count())->toBe(1)
        ->and($test->viewData('purchases')->first()->id)->toBe($receivedPurchase->id);

    $test->set('receivedFilter', 'unreceived');
    expect($test->viewData('purchases')->count())->toBe(1)
        ->and($test->viewData('purchases')->first()->id)->toBe($unreceivedPurchase->id);
});

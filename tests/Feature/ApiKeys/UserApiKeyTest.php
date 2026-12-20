<?php

declare(strict_types=1);

use App\Livewire\Settings\ApiKeys;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;

test('a user can create an api key from settings', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(ApiKeys::class)
        ->set('createName', 'my-integration')
        ->set('createAbilities', ['view-self'])
        ->call('createKey')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('personal_access_tokens', [
        'name' => 'my-integration',
        'tokenable_type' => User::class,
    ]);
});

test('a created user key can fetch the user profile from the api', function () {
    $user = User::factory()->create();
    $token = $user->createToken('my-integration', ['view-self']);

    $this->withHeader('Authorization', 'Bearer '.$token->plainTextToken)
        ->getJson('/api/v1/user')
        ->assertOk()
        ->assertJsonPath('id', $user->id);
});

test('user keys can only be granted abilities from the user catalog', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    Livewire::actingAs($admin)
        ->test(ApiKeys::class)
        ->set('createName', 'user-catalog-key')
        ->set('createAbilities', ['view-self'])
        ->call('createKey')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('personal_access_tokens', ['name' => 'user-catalog-key']);

    // Device abilities are not part of the user catalog, even for admins.
    Livewire::actingAs($admin)
        ->test(ApiKeys::class)
        ->set('createName', 'forged')
        ->set('createAbilities', ['view-self', 'send-event-air-quality-data'])
        ->call('createKey');

    $this->assertDatabaseMissing('personal_access_tokens', ['name' => 'forged']);
});

test('a regular user only sees the basic user catalog abilities', function () {
    $user = User::factory()->create();
    $user->assignRole('tog-member');

    $abilities = Livewire::actingAs($user)
        ->test(ApiKeys::class)
        ->viewData('abilities');

    expect($abilities)->toContain('view-self')
        ->and($abilities)->not->toContain('send-event-air-quality-data');
});

test('a user can revoke their own api key', function () {
    $user = User::factory()->create();
    $token = $user->createToken('old-key', ['view-self']);

    Livewire::actingAs($user)
        ->test(ApiKeys::class)
        ->call('revokeKey', $token->accessToken->id);

    $this->assertDatabaseMissing('personal_access_tokens', ['id' => $token->accessToken->id]);

    // Drop the session user from the Livewire test so only the (revoked) bearer token is at play.
    Auth::forgetGuards();

    $this->withHeader('Authorization', 'Bearer '.$token->plainTextToken)
        ->getJson('/api/v1/user')
        ->assertUnauthorized();
});

test('a user can only revoke their own api keys', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    $token = $other->createToken('other-key', ['view-self']);

    Livewire::actingAs($user)
        ->test(ApiKeys::class)
        ->call('revokeKey', $token->accessToken->id);

    $this->assertDatabaseHas('personal_access_tokens', ['id' => $token->accessToken->id]);
});

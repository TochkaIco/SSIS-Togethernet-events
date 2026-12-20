<?php

declare(strict_types=1);

namespace App\Livewire\Settings;

use App\Models\GlobalLog;
use App\Services\ApiKeyAbilities;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('API keys')]
class ApiKeys extends Component
{
    public string $createName = '';

    public array $createAbilities = [];

    public string $createExpiresAt = '';

    /**
     * The most recently created key, shown to the user once.
     *
     * @var array{token: string, key_name: string}|null
     */
    #[Locked]
    public ?array $newKey = null;

    public function createKey(): void
    {
        $this->validate([
            'createName' => ['required', 'string', 'max:255'],
            'createAbilities' => ['required', 'array'],
            'createAbilities.*' => ['string'],
            'createExpiresAt' => ['nullable', 'date', 'after:today'],
        ]);

        $user = auth()->user();

        ApiKeyAbilities::assertUserMayGrant($user, $this->createAbilities);

        $expiresAt = $this->createExpiresAt !== ''
            ? Carbon::parse($this->createExpiresAt)->endOfDay()
            : null;

        $token = $user->createToken($this->createName, $this->createAbilities, $expiresAt);

        $this->newKey = [
            'token' => $token->plainTextToken,
            'key_name' => $this->createName,
        ];

        GlobalLog::log('API Key Created', 'api', [
            'user_id' => $user->id,
            'key_name' => $this->createName,
            'abilities' => $this->createAbilities,
        ]);

        $this->reset(['createName', 'createAbilities', 'createExpiresAt']);
    }

    public function revokeKey(int $tokenId): void
    {
        $token = auth()->user()->tokens()->whereKey($tokenId)->first();

        if (! $token) {
            return;
        }

        $tokenName = $token->name;

        $token->delete();

        GlobalLog::log('API Key Revoked', 'api', ['user_id' => auth()->id(), 'token_id' => $tokenId, 'key_name' => $tokenName]);
    }

    public function hideNewKey(): void
    {
        $this->newKey = null;
    }

    public function render(): View|Factory
    {
        $user = auth()->user();

        return view('livewire.settings.api-keys', [
            'tokens' => $user->tokens()->latest()->get(),
            'abilities' => ApiKeyAbilities::visibleUserAbilities($user),
            'baseUrl' => config('app.url') ?: 'http://localhost',
        ]);
    }
}

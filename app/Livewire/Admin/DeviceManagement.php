<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Models\Device;
use App\Models\GlobalLog;
use App\Services\ApiKeyAbilities;
use Flux\Flux;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\PersonalAccessToken;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Devices')]
class DeviceManagement extends Component
{
    public string $createDeviceName = '';

    public string $createDeviceDescription = '';

    public string $createDeviceRoomName = '';

    public ?int $createKeyId = null;

    public string $createKeyName = '';

    public array $createKeyAbilities = [];

    public string $createKeyExpiresAt = '';

    /**
     * The most recently created key, shown to the admin once.
     *
     * @var array{token: string, key_name: string, device: string}|null
     */
    #[Locked]
    public ?array $newKey = null;

    public ?int $deviceToDelete = null;

    public ?string $deviceToDeleteName = null;

    /**
     * The device whose details are shown in the "device-details" modal.
     */
    public ?int $detailDeviceId = null;

    public ?int $editDeviceId = null;

    public string $editDeviceName = '';

    public string $editDeviceDescription = '';

    public string $editDeviceRoomName = '';

    /**
     * Open the details modal for a device. All key management, editing and
     * deletion is reached from this modal.
     */
    public function deviceDetailsModal(int $deviceId): void
    {
        $this->authorize('manage api keys');

        if (! Device::whereKey($deviceId)->exists()) {
            return;
        }

        $this->detailDeviceId = $deviceId;

        $this->modal('device-details')->show();
    }

    /**
     * Close the details modal when a secondary action modal takes over.
     */
    protected function closeDeviceDetailsModal(): void
    {
        $this->detailDeviceId = null;

        $this->modal('device-details')->close();
    }

    public function createDeviceModal(): void
    {
        $this->authorize('manage api keys');

        $this->modal('create-device')->show();
    }

    public function createDevice(): void
    {
        $this->authorize('manage api keys');

        $this->validate([
            'createDeviceName' => ['required', 'string', 'max:255'],
            'createDeviceDescription' => ['nullable', 'string'],
            'createDeviceRoomName' => ['nullable', 'string', 'max:255'],
        ]);

        $device = Device::create([
            'name' => $this->createDeviceName,
            'description' => $this->createDeviceDescription !== '' ? $this->createDeviceDescription : null,
            'room_name' => $this->createDeviceRoomName !== '' ? $this->createDeviceRoomName : null,
            'created_by' => auth()->id(),
        ]);

        GlobalLog::log('Device Created', 'device', ['device_id' => $device->id, 'name' => $device->name]);

        $this->reset(['createDeviceName', 'createDeviceDescription', 'createDeviceRoomName']);
        $this->modal('create-device')->close();

        Flux::toast(__('Device created!'), variant: 'success');
    }

    public function createKeyModal(int $deviceId): void
    {
        $this->authorize('manage api keys');

        $device = Device::findOrFail($deviceId);

        $this->createKeyId = $device->id;
        $this->createKeyAbilities = ApiKeyAbilities::deviceAbilities();

        $this->closeDeviceDetailsModal();
        $this->modal('create-key')->show();
    }

    public function createKey(): void
    {
        $this->authorize('manage api keys');

        $this->validate([
            'createKeyName' => ['required', 'string', 'max:255'],
            'createKeyAbilities' => ['required', 'array'],
            'createKeyAbilities.*' => ['string'],
            'createKeyExpiresAt' => ['nullable', 'date', 'after:today'],
        ]);

        ApiKeyAbilities::assertDeviceAbilities($this->createKeyAbilities);

        $device = Device::findOrFail($this->createKeyId);

        $expiresAt = $this->createKeyExpiresAt !== ''
            ? Carbon::parse($this->createKeyExpiresAt)->endOfDay()
            : null;

        $token = $device->createToken($this->createKeyName, $this->createKeyAbilities, $expiresAt);

        $this->newKey = [
            'token' => $token->plainTextToken,
            'key_name' => $this->createKeyName,
            'device' => $device->name,
        ];

        GlobalLog::log('Device API Key Created', 'device', [
            'device_id' => $device->id,
            'key_name' => $this->createKeyName,
            'abilities' => $this->createKeyAbilities,
        ]);

        $this->reset(['createKeyId', 'createKeyName', 'createKeyAbilities', 'createKeyExpiresAt']);
        $this->modal('create-key')->close();

        Flux::toast(__('API key created!'), variant: 'success');
    }

    public function revokeKey(int $tokenId): void
    {
        $this->authorize('manage api keys');

        $token = PersonalAccessToken::where('tokenable_type', Device::class)->find($tokenId);

        if (! $token) {
            return;
        }

        $tokenable = $token->tokenable;

        $deviceName = $tokenable instanceof Device ? $tokenable->name : 'unknown device';

        $token->delete();

        GlobalLog::log('Device API Key Revoked', 'device', ['token_id' => $tokenId, 'device' => $deviceName]);

        Flux::toast(__('Key revoked.'), variant: 'success');
    }

    public function confirmDeleteDevice(int $deviceId): void
    {
        $this->authorize('manage api keys');

        $device = Device::findOrFail($deviceId);

        $this->deviceToDelete = $device->id;
        $this->deviceToDeleteName = $device->name;

        $this->closeDeviceDetailsModal();
        $this->modal('confirm-delete-device')->show();
    }

    public function editDeviceModal(int $deviceId): void
    {
        $this->authorize('manage api keys');

        $device = Device::findOrFail($deviceId);

        $this->editDeviceId = $device->id;
        $this->editDeviceName = $device->name;
        $this->editDeviceDescription = (string) $device->description;
        $this->editDeviceRoomName = (string) $device->room_name;

        $this->closeDeviceDetailsModal();
        $this->modal('edit-device')->show();
    }

    public function updateDevice(): void
    {
        $this->authorize('manage api keys');

        $this->validate([
            'editDeviceName' => ['required', 'string', 'max:255'],
            'editDeviceDescription' => ['nullable', 'string'],
            'editDeviceRoomName' => ['nullable', 'string', 'max:255'],
        ]);

        $device = Device::findOrFail($this->editDeviceId);

        $device->update([
            'name' => $this->editDeviceName,
            'description' => $this->editDeviceDescription !== '' ? $this->editDeviceDescription : null,
            'room_name' => $this->editDeviceRoomName !== '' ? $this->editDeviceRoomName : null,
        ]);

        GlobalLog::log('Device Updated', 'device', ['device_id' => $device->id, 'name' => $device->name]);

        $this->reset(['editDeviceId', 'editDeviceName', 'editDeviceDescription', 'editDeviceRoomName']);
        $this->modal('edit-device')->close();

        Flux::toast(__('Device updated!'), variant: 'success');
    }

    public function deleteDevice(): void
    {
        $this->authorize('manage api keys');

        $device = Device::find($this->deviceToDelete);

        if (! $device) {
            $this->deviceToDelete = null;
            $this->deviceToDeleteName = null;
            $this->modal('confirm-delete-device')->close();

            return;
        }

        $device->tokens()->delete();
        $device->airQualitySamples()->delete();
        $device->delete();

        GlobalLog::log('Device Deleted', 'device', ['device_id' => $device->id, 'name' => $device->name]);

        $this->deviceToDelete = null;
        $this->deviceToDeleteName = null;
        $this->modal('confirm-delete-device')->close();

        if ($this->detailDeviceId === $device->id) {
            $this->closeDeviceDetailsModal();
        }

        Flux::toast(__('Device deleted.'), variant: 'success');
    }

    public function hideNewKey(): void
    {
        $this->newKey = null;
    }

    #[Layout('layouts.app')]
    public function render(): View|Factory
    {
        $devices = Device::with('createdBy')->latest()->get();

        $tokens = PersonalAccessToken::where('tokenable_type', Device::class)
            ->whereIn('tokenable_id', $devices->modelKeys())
            ->get()
            ->groupBy('tokenable_id');

        $detailDevice = $this->detailDeviceId
            ? $devices->firstWhere('id', $this->detailDeviceId)
            : null;

        $detailTokens = $detailDevice
            ? $tokens->get($detailDevice->id, collect())
            : collect();

        return view('livewire.admin.device-management', [
            'devices' => $devices,
            'tokens' => $tokens,
            'abilities' => ApiKeyAbilities::deviceAbilities(),
            'detailDevice' => $detailDevice,
            'detailTokens' => $detailTokens,
            'baseUrl' => config('app.url') ?: 'http://localhost',
        ])->title(__('Devices'));
    }
}

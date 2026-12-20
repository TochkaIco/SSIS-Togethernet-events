<div class="p-6">
    {{-- Header --}}
    <div class="flex flex-col md:flex-row gap-4 mb-6">
        <div class="flex-1">
            <flux:heading size="xl" level="1">{{ __('Devices') }}</flux:heading>
            <flux:subheading class="mb-0">{{ __('Server-side API keys for IoT sensors and integrations. Device keys are not tied to any user account.') }}</flux:subheading>
        </div>
        <flux:button icon="server" wire:click="createDeviceModal" class="cursor-pointer self-end">{{ __('Create Device') }}</flux:button>
    </div>

    {{-- One-time plaintext token banner --}}
    @if ($newKey)
        <div class="mb-6 p-4 bg-green-50 dark:bg-green-950/30 border border-green-200 dark:border-green-800 rounded-xl space-y-3">
            <div class="flex items-center justify-between">
                <flux:heading size="md">{{ __('API key created for:') }} <span class="font-bold">{{ $newKey['device'] }}</span></flux:heading>
                <flux:button size="sm" variant="ghost" wire:click="hideNewKey" class="cursor-pointer">✕</flux:button>
            </div>
            <flux:text class="text-sm">
                {{ __('Copy this key now — it will not be shown again. Store it securely on the device.') }}
            </flux:text>
            <div x-data="{ copied: false }" class="flex items-center gap-2">
                <code class="flex-1 text-sm font-mono break-all p-2 bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-700 rounded-lg">
                    {{ $newKey['token'] }}
                </code>
                <flux:button
                    size="sm"
                    icon="clipboard"
                    variant="outline"
                    class="cursor-pointer"
                    @click="navigator.clipboard.writeText('{{ $newKey['token'] }}'); copied = true"
                >
                    <span x-show="!copied">{{ __('Copy') }}</span>
                    <span x-show="copied" x-cloak>{{ __('Copied!') }}</span>
                </flux:button>
            </div>
        </div>
    @endif

    {{-- Devices Table for Desktop --}}
    <flux:table class="hidden md:table">
        <flux:table.columns>
            <flux:table.column>{{ __('Device') }}</flux:table.column>
            <flux:table.column>{{ __('Description') }}</flux:table.column>
            <flux:table.column>{{ __('Room') }}</flux:table.column>
            <flux:table.column>{{ __('Keys') }}</flux:table.column>
            <flux:table.column>{{ __('Created By') }}</flux:table.column>
        </flux:table.columns>

        <flux:table.rows>
            @forelse ($devices as $device)
                <flux:table.row
                    :key="'device-'.$device->id"
                    class="hover:bg-zinc-50 dark:hover:bg-white/5 transition-colors group cursor-pointer"
                    wire:click="deviceDetailsModal({{ $device->id }})"
                >
                    <flux:table.cell class="font-medium group-hover:text-orange-300 transition-colors">
                        <span class="block max-w-45 truncate">{{ Str::limit($device->name, 25) }}</span>
                    </flux:table.cell>

                    <flux:table.cell>
                        <span class="block max-w-60 truncate text-zinc-500 italic">{{ Str::limit($device->description ?? '', 40) ?: '—' }}</span>
                    </flux:table.cell>

                    <flux:table.cell>
                        <span class="block max-w-40 truncate text-zinc-500">{{ Str::limit($device->room_name ?? '—', 25) }}</span>
                    </flux:table.cell>

                    <flux:table.cell>
                        @php
                            $deviceTokens = $tokens->get($device->id, collect());
                        @endphp
                        <div class="flex items-center gap-2">
                            <flux:badge size="sm" color="zinc">{{ $deviceTokens->count() }}</flux:badge>
                            <span class="text-xs font-mono max-w-35 truncate">{{ Str::limit($deviceTokens->first()?->name ?? '', 20) }}</span>
                            @if ($deviceTokens->count() > 1)
                                <span class="text-[10px] text-zinc-400">+{{ $deviceTokens->count() - 1 }}</span>
                            @endif
                        </div>
                    </flux:table.cell>

                    <flux:table.cell>
                        <span class="block max-w-40 truncate text-zinc-500">{{ Str::limit($device->createdBy?->name ?? 'System', 25) }}</span>
                    </flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell :colspan="5">
                        <div class="flex flex-col items-center justify-center gap-2 py-10 text-zinc-500">
                            <flux:icon icon="server" class="size-10" />
                            <flux:heading size="sm">{{ __('No devices yet') }}</flux:heading>
                            <flux:text>{{ __('Create a device to start issuing server-side API keys.') }}</flux:text>
                        </div>
                    </flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>

    {{-- Devices List for Mobile --}}
    <div class="md:hidden space-y-4">
        @foreach ($devices as $device)
            <button
                wire:click="deviceDetailsModal({{ $device->id }})"
                class="w-full text-left p-4 bg-white dark:bg-white/5 border border-zinc-200 dark:border-white/10 rounded-xl space-y-3 cursor-pointer"
            >
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <div class="font-semibold text-zinc-800 dark:text-white">{{ Str::limit($device->name, 25) }}</div>
                        <div class="text-sm text-zinc-500">{{ Str::limit($device->description ?? '', 40) ?: '—' }}</div>
                        @if($device->room_name)
                            <div class="text-sm text-zinc-500">{{ __('Room') }}: {{ Str::limit($device->room_name, 25) }}</div>
                        @endif
                    </div>
                    <flux:badge size="sm" color="zinc">{{ $tokens->get($device->id, collect())->count() }}</flux:badge>
                </div>

                <div class="text-xs text-zinc-400">{{ __('Created By') }}: {{ Str::limit($device->createdBy?->name ?? 'System', 25) }}</div>
            </button>
        @endforeach
    </div>

    {{-- Using device keys --}}
    <div class="mt-10 max-w-2xl">
        <flux:heading size="lg">{{ __('Using a Device Key') }}</flux:heading>
        <flux:subheading>
            {{ __('Device keys authenticate the same way as user keys, via the Authorization header. A key can only call the endpoints its abilities allow.') }}
        </flux:subheading>

        <flux:text class="mt-4 text-sm">{{ __('Example — submit an air quality sample:') }}</flux:text>
        <pre class="mt-2 p-3 bg-zinc-900 text-zinc-100 rounded-lg text-xs font-mono overflow-x-auto leading-relaxed"><code>curl -X POST \
     -H "Authorization: Bearer {device-key}" \
     -H "Content-Type: application/json" \
     -d '{
           "temp": 21.5,
           "pressure": 1013,
           "carbon_dioxide": 650,
           "carbon_monoxide": 2,
           "sample_taken_at": "2026-12-09 15:00:37"
         }' \
     {{ $baseUrl }}/api/v1/event-air-quality-data</code></pre>

        <flux:text class="mt-4 text-sm">{{ __('Example — read the current air quality state:') }}</flux:text>
        <pre class="mt-2 p-3 bg-zinc-900 text-zinc-100 rounded-lg text-xs font-mono overflow-x-auto leading-relaxed"><code>curl -H "Authorization: Bearer {device-key}" \
     {{ $baseUrl }}/api/v1/event-air-quality-state</code></pre>

        @include('partials.api-response-codes')
    </div>

    {{-- Modal: Device Details --}}
    <flux:modal name="device-details" class="md:w-100">
        @if ($detailDevice)
            <div class="space-y-6">
                <div>
                    <flux:heading size="lg">{{ $detailDevice->name }}</flux:heading>
                    <flux:subheading>{{ $detailDevice->description ?? '—' }}</flux:subheading>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div class="space-y-1 min-w-0">
                        <flux:text size="sm" class="text-zinc-400">{{ __('Room') }}</flux:text>
                        <flux:text class="break-words">{{ $detailDevice->room_name ?? '—' }}</flux:text>
                    </div>
                    <div class="space-y-1 min-w-0">
                        <flux:text size="sm" class="text-zinc-400">{{ __('Created By') }}</flux:text>
                        <flux:text class="break-words">
                            {{ $detailDevice->createdBy?->name ?? 'System' }}
                            {{ $detailDevice->created_at ? __('on :date', ['date' => $detailDevice->created_at->format('Y-m-d')]) : '' }}
                        </flux:text>
                    </div>
                </div>

                <flux:separator />

                <div class="space-y-3">
                    <flux:heading size="md">{{ __('API Keys') }} ({{ $detailTokens->count() }})</flux:heading>

                    <div class="space-y-2">
                        @forelse ($detailTokens as $token)
                            <div class="p-2 bg-zinc-50 dark:bg-white/5 rounded-lg space-y-1.5">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="text-sm font-mono break-words">{{ $token->name }}</div>
                                    <flux:button
                                        size="sm"
                                        variant="ghost"
                                        icon="trash"
                                        class="hover:text-red-600 cursor-pointer shrink-0"
                                        wire:click="revokeKey({{ $token->id }})"
                                    />
                                </div>

                                <div class="text-[11px] text-zinc-400">
                                    {{ $token->expires_at ? __('expires :date', ['date' => $token->expires_at->format('Y-m-d')]) : __('no expiry') }}
                                    @if ($token->last_used_at)
                                        · {{ __('last used :date', ['date' => $token->last_used_at->format('Y-m-d')]) }}
                                    @endif
                                </div>

                                <div class="flex flex-wrap gap-1">
                                    @foreach ($token->abilities as $ability)
                                        <flux:badge size="sm" color="yellow">{{ $ability }}</flux:badge>
                                    @endforeach
                                </div>
                            </div>
                        @empty
                            <flux:text size="sm" class="text-zinc-500">{{ __('This device has no API keys yet.') }}</flux:text>
                        @endforelse
                    </div>
                </div>

                <div class="flex gap-2 justify-end">
                    <flux:button size="sm" wire:click="createKeyModal({{ $detailDevice->id }})" class="cursor-pointer" icon="key" variant="outline">{{ __('New Key') }}</flux:button>
                    <flux:button size="sm" wire:click="editDeviceModal({{ $detailDevice->id }})" class="cursor-pointer" icon="pencil" variant="ghost" />
                    <flux:button size="sm" wire:click="confirmDeleteDevice({{ $detailDevice->id }})" variant="ghost" icon="trash" class="hover:text-red-600 cursor-pointer" />
                </div>
            </div>
        @endif
    </flux:modal>

    {{-- Modal: Create Device --}}
    <flux:modal name="create-device" class="md:w-100">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('Create Device') }}</flux:heading>
                <flux:subheading>{{ __('A device represents a sensor, script or other service that talks to the API.') }}</flux:subheading>
            </div>

            <div class="space-y-3">
                <flux:input wire:model="createDeviceName" label="{{ __('Name') }} *" placeholder="esp32" required />
                <flux:input wire:model="createDeviceDescription" label="{{ __('Description') }}" placeholder="What is this device used for?" type="textarea" />
                <flux:input wire:model="createDeviceRoomName" label="{{ __('Room') }}" placeholder="{{ __('Which room is this device in? (optional)') }}" />
            </div>

            <div class="flex gap-2 justify-end">
                <flux:modal.close>
                    <flux:button variant="ghost" class="cursor-pointer">{{ __('Cancel') }}</flux:button>
                </flux:modal.close>
                <flux:button wire:click="createDevice" variant="primary" class="cursor-pointer">{{ __('Create') }}</flux:button>
            </div>
        </div>
    </flux:modal>

    {{-- Modal: Edit Device --}}
    <flux:modal name="edit-device" class="md:w-100">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('Edit Device') }}</flux:heading>
                <flux:subheading>{{ __('A device represents a sensor, script or other service that talks to the API.') }}</flux:subheading>
            </div>

            <div class="space-y-3">
                <flux:input wire:model="editDeviceName" label="{{ __('Name') }} *" placeholder="esp32" required />
                <flux:input wire:model="editDeviceDescription" label="{{ __('Description') }}" placeholder="What is this device used for?" type="textarea" />
                <flux:input wire:model="editDeviceRoomName" label="{{ __('Room') }}" placeholder="{{ __('Which room is this device in? (optional)') }}" />
            </div>

            <div class="flex gap-2 justify-end">
                <flux:modal.close>
                    <flux:button variant="ghost" class="cursor-pointer">{{ __('Cancel') }}</flux:button>
                </flux:modal.close>
                <flux:button wire:click="updateDevice" variant="primary" class="cursor-pointer">{{ __('Save') }}</flux:button>
            </div>
        </div>
    </flux:modal>

    {{-- Modal: Create API Key --}}
    <flux:modal name="create-key" class="md:w-100">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('New API Key') }}</flux:heading>
                <flux:subheading>{{ __('The key is shown only once, right after creation.') }}</flux:subheading>
            </div>

            <div class="space-y-3">
                <flux:input wire:model="createKeyName" label="{{ __('Key Name') }} *" placeholder="sensor-1" required />

                <flux:checkbox.group wire:model="createKeyAbilities" :label="__('Abilities')">
                    <div class="flex flex-col gap-2 mt-3">
                        @foreach ($abilities as $ability)
                            <flux:checkbox :value="$ability" :label="$ability" class="font-mono text-sm" />
                        @endforeach
                    </div>
                </flux:checkbox.group>

                <flux:input wire:model="createKeyExpiresAt" label="{{ __('Expiry (optional)') }}" type="date" />
            </div>

            <div class="flex gap-2 justify-end">
                <flux:modal.close>
                    <flux:button variant="ghost" class="cursor-pointer">{{ __('Cancel') }}</flux:button>
                </flux:modal.close>
                <flux:button wire:click="createKey" variant="primary" class="cursor-pointer">{{ __('Create Key') }}</flux:button>
            </div>
        </div>
    </flux:modal>

    {{-- Modal: Delete Device --}}
    <flux:modal name="confirm-delete-device" class="md:w-100">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('Delete Device') }}</flux:heading>
                <flux:subheading>
                    {{ __('This will delete the device') }}
                    <span class="font-bold text-red-600">{{ $deviceToDeleteName }}</span>
                    {{ __('and revoke all of its API keys. This cannot be undone.') }}
                </flux:subheading>
            </div>

            <div class="flex gap-2 justify-end">
                <flux:modal.close>
                    <flux:button variant="ghost" class="cursor-pointer">{{ __('Cancel') }}</flux:button>
                </flux:modal.close>
                <flux:button wire:click="deleteDevice" variant="danger" class="cursor-pointer">{{ __('Delete Device') }}</flux:button>
            </div>
        </div>
    </flux:modal>
</div>

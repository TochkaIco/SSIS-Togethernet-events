<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading class="sr-only">{{ __('API key settings') }}</flux:heading>

    <x-settings.layout wire:key="settings-layout" :heading="__('API Keys')" :subheading="__('Create and manage API keys for your own integrations')">
        {{-- One-time plaintext token banner --}}
        @if ($newKey)
            <div class="mt-5 mb-6 p-4 bg-green-50 dark:bg-green-950/30 border border-green-200 dark:border-green-800 rounded-xl space-y-3">
                <div class="flex items-center justify-between">
                    <flux:heading size="md">{{ __('Key created:') }} <span class="font-bold">{{ $newKey['key_name'] }}</span></flux:heading>
                    <flux:button size="sm" variant="ghost" wire:click="hideNewKey" class="cursor-pointer">✕</flux:button>
                </div>
                <flux:text class="text-sm">
                    {{ __('Copy this key now — it will not be shown again.') }}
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

        <div class="flex flex-col w-full mx-auto space-y-8">
            {{-- Existing keys --}}
            <section>
                <flux:heading>{{ __('Your API Keys') }}</flux:heading>
                <flux:subheading>{{ __('Use these keys to authenticate requests to the API as you.') }}</flux:subheading>

                <div class="mt-4 flex flex-col w-full mx-auto space-y-3">
                    @forelse ($tokens as $token)
                        <div class="flex items-center justify-between gap-3 p-3 border border-zinc-200 dark:border-white/10 rounded-xl">
                            <div class="min-w-0">
                                <div class="font-medium truncate">{{ $token->name }}</div>
                                <div class="flex flex-wrap items-center gap-1 mt-1">
                                    @foreach ($token->abilities as $ability)
                                        <flux:badge size="sm" color="yellow" class="whitespace-nowrap">{{ $ability }}</flux:badge>
                                    @endforeach
                                    <span class="text-xs text-zinc-400">
                                        {{ $token->expires_at ? __('expires :date', ['date' => $token->expires_at->format('Y-m-d')]) : __('no expiry') }}
                                        @if ($token->last_used_at)
                                            · last used {{ $token->last_used_at->diffForHumans() }}
                                        @endif
                                    </span>
                                </div>
                            </div>
                            <flux:button
                                size="sm"
                                wire:click="revokeKey({{ $token->id }})"
                                variant="ghost"
                                icon="trash"
                                class="hover:text-red-600 cursor-pointer shrink-0"
                            />
                        </div>
                    @empty
                        <div class="flex flex-col items-center justify-center gap-2 py-10 text-zinc-500">
                            <flux:icon icon="key" class="size-10" />
                            <flux:heading size="sm">{{ __('No API keys yet') }}</flux:heading>
                            <flux:text>{{ __('Create your first key below.') }}</flux:text>
                        </div>
                    @endforelse
                </div>
            </section>

            {{-- Create new key --}}
            <section>
                <flux:heading>{{ __('Create a New Key') }}</flux:heading>
                <flux:subheading>{{ __('Pick a name and the abilities the key should have. The key is shown only once.') }}</flux:subheading>

                <div class="flex flex-col w-full mx-auto space-y-6 mt-4">
                    <flux:input wire:model="createName" label="{{ __('Key Name') }} *" placeholder="my-integration" required />

                    <flux:checkbox.group wire:model="createAbilities" label="{{ __('Abilities') }} *">
                        <div class="flex flex-col gap-2 mt-3">
                            @foreach ($abilities as $ability)
                                <flux:checkbox :value="$ability" :label="$ability" class="font-mono text-sm" />
                            @endforeach
                        </div>
                    </flux:checkbox.group>

                    <flux:input wire:model="createExpiresAt" label="{{ __('Expiry (optional)') }}" type="date" />

                    <flux:button wire:click="createKey" variant="primary" class="cursor-pointer self-start">{{ __('Create Key') }}</flux:button>
                </div>
            </section>

            {{-- Using your key --}}
            <section>
                <flux:heading>{{ __('Using Your Key') }}</flux:heading>
                <flux:subheading>{{ __('Send your key in the Authorization header. Your key can only call the endpoints its abilities allow.') }}</flux:subheading>

                <flux:text class="mt-4 text-sm">{{ __('Example — fetch your own profile from the API:') }}</flux:text>
                <pre class="mt-2 p-3 bg-zinc-900 text-zinc-100 rounded-lg text-xs font-mono overflow-x-auto leading-relaxed"><code>curl -H "Authorization: Bearer {your-api-key}" \
     {{ $baseUrl }}/api/v1/user</code></pre>

                @include('partials.api-response-codes')
            </section>
        </div>
    </x-settings.layout>
</section>

<div class="space-y-6">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div class="flex items-center gap-2">
            <flux:icon.shopping-bag class="text-orange-500" />
            <flux:heading size="lg">{{ __('Donkenrun') }}</flux:heading>
        </div>

        <div class="flex flex-col md:flex-row md:space-x-3 space-y-3 md:space-y-0 text-sm">
            <flux:badge>{{ __('Starts at ') }}<span class="ml-2 text-orange-300">{{ $donkenrun->donkenrun_starts_at->format('M j, Y, H:i') }}</span></flux:badge>
            <flux:badge>{{ __('Ends at ') }}<span class="ml-2 text-orange-300">{{ $donkenrun->donkenrun_ends_at->format('M j, Y, H:i') }}</span></flux:badge>
        </div>
    </div>

    @if(! $this->isDonkenrunOpen())
        <flux:callout variant="subtle" icon="clock">
            {{ $this->donkenrun->donkenrun_starts_at > now() ? __('The donkenrun has not started yet.') : __('The donkenrun has closed.') }}
        </flux:callout>
    @endif

    @forelse($articles as $categoryName => $categoryArticles)
        <div class="space-y-4">
            <h3 class="font-bold text-xl">{{ $categoryName }}</h3>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($categoryArticles as $article)
                    <div class="relative border-2 border-accent-content/5 rounded-lg p-4 h-44 flex flex-col justify-between overflow-hidden group transition-all duration-300 shadow-lg hover:-translate-y-1 hover:shadow-2xl">
                        @if($article->image_url)
                            <div class="absolute inset-0 z-0">
                                <img src="{{ $article->image_url }}" alt="{{ $article->name }}" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-110" />
                                <div class="absolute inset-0 bg-white/75 dark:bg-black/65"></div>
                            </div>
                        @elseif($article->image_path)
                            <div class="absolute inset-0 z-0">
                                <img src="{{ asset('storage/' . $article->image_path) }}" alt="{{ $article->name }}" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-110" />
                                <div class="absolute inset-0 bg-white/75 dark:bg-black/65"></div>
                            </div>
                        @endif

                        <div class="relative z-10 flex justify-between items-start gap-2 {{ $article->image_url || $article->image_path ? 'text-white' : '' }}">
                            <div class="min-w-0">
                                <h3 class="font-semibold text-lg truncate">{{ $article->name }}</h3>
                            </div>
                            <span class="font-bold text-xl shrink-0">{{ number_format($article->cost, decimals: 2) }} kr</span>
                        </div>

                        @if($this->canModifyOrder())
                            <div class="relative z-10 flex justify-end">
                                <flux:button icon="plus" size="sm" variant="outline" wire:click="addToCart({{ $article->id }})" class="cursor-pointer">
                                    {{ __('Add') }}
                                </flux:button>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @empty
        <flux:callout variant="subtle" icon="information-circle">
            {{ __('No articles yet.') }}
        </flux:callout>
    @endforelse

    @auth
        <flux:card>
            <div class="flex items-center justify-between">
                <flux:heading size="lg">{{ __('Your order') }}</flux:heading>

                @if($this->userOrder()?->isReceived())
                    <flux:badge color="green" icon="check" size="sm">{{ __('Received') }}</flux:badge>
                @endif
            </div>

            @if(! $this->canModifyOrder() && ($reason = $this->orderBlockReason()))
                <flux:text class="mt-2">{{ $reason }}</flux:text>
            @endif

            @forelse($this->cart as $articleId => $amount)
                @php
                    $article = $this->donkenrun->articles->firstWhere('id', $articleId);
                @endphp
                <div class="mt-3 flex justify-between items-center">
                    <div>
                        <span class="font-medium">{{ $article?->name }}</span>
                        <span class="text-sm text-muted-foreground"> x {{ $amount }}</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="font-medium">{{ number_format(($article?->cost ?? 0) * $amount, decimals: 2) }} kr</span>

                        @if($this->canModifyOrder())
                            <flux:button size="xs" class="cursor-pointer" variant="ghost" wire:click="decrementCart({{ $articleId }})">
                                <flux:icon.x-mark class="size-3" />
                            </flux:button>
                        @endif
                    </div>
                </div>
            @empty
                <flux:text class="mt-2 text-muted-foreground">{{ __('Your order is empty.') }}</flux:text>
            @endforelse

            @if($this->canModifyOrder())
                <flux:separator class="my-4" />

                <div class="flex justify-between items-center">
                    <span class="font-semibold">{{ __('Total') }}</span>
                    <span class="font-bold text-xl">{{ number_format($this->cartTotal(), decimals: 2) }} kr</span>
                </div>

                <flux:button variant="primary" class="w-full cursor-pointer mt-4" wire:click="placeOrder">
                    {{ $this->userOrder() ? __('Update order') : __('Place order') }}
                </flux:button>
            @endif

            @if($order = $this->userOrder())
                <div class="mt-6">
                    <div class="flex justify-between items-center">
                        <span class="text-sm text-muted-foreground">{{ __('Order total') }}</span>
                        <span class="font-bold">{{ number_format($order->cost, decimals: 2) }} kr</span>
                    </div>

                    @if($this->swishQrCode)
                        <div class="mt-4 space-y-2">
                            <div class="bg-zinc-50 dark:bg-zinc-900 p-4 rounded-2xl">
                                <img src="{{ $this->swishQrCode }}" alt="{{ __('Swish QR Code') }}" class="mx-auto" />
                            </div>
                            <flux:text class="text-muted-foreground"><b>{{ __('Swish number') }}:</b> {{ $donkenrun->swish_number }}</flux:text>
                        </div>
                    @endif
                </div>
            @endif
        </flux:card>
    @else
        @if($this->isDonkenrunOpen())
            <flux:callout variant="subtle" icon="user">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <span>{{ __('Please log in to place an order.') }}</span>
                    <flux:button size="sm" href="{{ route('auth.login', ['redirect' => url()->full()]) }}" class="cursor-pointer">
                        {{ __('Log in to order') }}
                    </flux:button>
                </div>
            </flux:callout>
        @endif
    @endauth
</div>

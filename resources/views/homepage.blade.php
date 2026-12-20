<x-layouts::app :title="__('Home')">
    <div class="flex mt-12 items-center justify-center w-full">
        <div class="w-full max-w-4xl px-2 lg:px-0">
            <flux:card size="none" class="lg:p-0.5 staged-card" style="animation-delay: 0ms;">
                <div x-data="{
                        images: [
                            '/images/togethernet-feature.webp',
                            '/images/monochrome-feature.webp',
                            '/images/lan-feature.webp',
                            '/images/lan-feature1.webp',
                            '/images/karaoke-feature.webp',
                            '/images/karaoke-feature1.webp'
                        ],
                        active: 0
                    }"
                     x-init="const timer = setInterval(() => {
                        active = (active + 1) % images.length
                    },4500)"
                     x-on:destroy="clearInterval(timer)"
                     class="relative w-full h-36 md:h-64 overflow-hidden rounded-t-xl">
                    <template x-for="(image, index) in images" :key="index">
                        <img :src="image"
                             x-show="active === index"
                             x-transition:enter="transition-opacity duration-900 ease-in-out"
                             x-transition:enter-start="opacity-0"
                             x-transition:enter-end="opacity-100"
                             x-transition:leave="transition-opacity duration-900 ease-in-out"
                             x-transition:leave-start="opacity-100"
                             x-transition:leave-end="opacity-0"
                             class="absolute inset-0 w-full h-full object-cover"
                             alt="{{ __('Feature Image') }}">
                    </template>
                </div>
                <div class="p-4 pt-3 md:p-6 md:pt-5">
                    <flux:heading level="1" size="xl" class="mb-2 flex flex-wrap items-center gap-x-2 text-2xl md:text-3xl lg:col-span-2">
                        <span>{{ __('Welcome to') }}</span>
                        <x-svg.app-logo.text.light class="hidden h-[1em] translate-y-0.75 w-auto dark:block" />
                        <x-svg.app-logo.text.dark class="h-[1em] w-auto translate-y-0.75 dark:hidden" />
                    </flux:heading>
                    <flux:text size="lg" class="mb-3 md:mb-6">
                        {{ __('Togethernet is a :year-year-old organization founded and run by committed students at Stockholm Science & Innovation School to create fun events for all students.', ['year' => now()->subYears(2013)->format('y')]) }}
                    </flux:text>
                    <div class="w-fit transition-all duration-350 hover:drop-shadow-[0_0_15px_rgba(255,176,74,0.6)]">
                        @auth
                            <flux:button variant="primary" :href="route('events')" icon="layout-grid">{{ __('Browse Events') }}</flux:button>
                        @else
                            <flux:button variant="primary" :href="route('auth.login')" icon="user-plus">{{ __('Join Us') }}</flux:button>
                        @endauth
                    </div>
                </div>
            </flux:card>

            @php
                $openDonkenrun = auth()->user()?->activeDonkenrun();
                $seatBookingNeedsPaymentEvents = auth()->user()?->seatBookingNeedsPaymentEvents() ?? collect();

                // QR-tag events are excluded: the homepage has dedicated QR-tag
                // cards (active QR registration and the QR-tag type card).
                $ongoingEvents = \App\Models\Event::active()
                    ->where('is_hidden_event', false)
                    ->where('event_type', '!=', \App\EventType::QR_TAG)
                    ->orderBy('event_ends_at')
                    ->get();
                $openRegistrationEvents = \App\Models\Event::registrationOpen()
                    ->where('event_type', '!=', \App\EventType::QR_TAG)
                    ->orderBy('event_starts_at')
                    ->get();
            @endphp

            @auth
                @if ($qrTagRegistration = auth()->user()->activeQrTagRegistration())
                    <flux:separator class="my-12 w-full" />

                    <div class="mb-12">
                        <flux:card class="lg:p-0.5 staged-card" style="animation-delay: 100ms;">
                            <div class="flex-none bg-white p-2 rounded-lg shadow-inner w-full lg:w-64 h-auto lg:h-64 flex items-center justify-center overflow-hidden">
                                {!! $qrTagRegistration->qrTagQrCodeSvg() !!}
                            </div>
                            <div class="flex-1 text-center md:text-left mt-3">
                                <flux:text size="lg" class="mb-4">
                                    {{ __('Show this QR code to your hunter if you get tagged, or scan others to tag them.') }}
                                </flux:text>
                                <div class="flex flex-wrap justify-center md:justify-start gap-2">
                                    <flux:link :href="route('event.show', $qrTagRegistration->event)">
                                        {{ __('View Event: :event', ['event' => $qrTagRegistration->event->title]) }}
                                    </flux:link>
                                </div>
                            </div>
                        </flux:card>
                    </div>
                @endif
            @endauth

            @if($openDonkenrun)
                <flux:separator class="my-12 w-full" />

                <div class="mb-12">
                    <flux:card class="lg:p-0.5 staged-card" style="animation-delay: 200ms;">
                        <div class="flex-1 text-center md:text-left">
                            <div class="flex items-center gap-2 mb-3">
                                <flux:icon.shopping-bag class="text-orange-500" />
                                <flux:heading size="lg">{{ __('Donkenrun') }}</flux:heading>
                            </div>
                            <flux:text size="lg" class="mb-4">
                                {{ __('The donkenrun for :event is open now.', ['event' => $openDonkenrun->event->title]) }}
                            </flux:text>
                            <div class="flex flex-wrap justify-center md:justify-start gap-2">
                                <flux:modal.trigger name="donkenrun-modal">
                                    <flux:button variant="primary" icon="shopping-bag" class="cursor-pointer">
                                        {{ __('Open Donkenrun') }}
                                    </flux:button>
                                </flux:modal.trigger>
                            </div>
                        </div>
                    </flux:card>
                </div>

                <flux:modal name="donkenrun-modal" class="w-full md:min-w-190">
                    <livewire:donkenrun.donkenrun-order :donkenrun="$openDonkenrun" />
                </flux:modal>
            @elseif($ongoingEvents->isNotEmpty())
                <flux:separator class="my-12 w-full" />

                <div class="mb-12">
                    <div class="flex items-center gap-2 mb-4">
                        <flux:icon.tv class="text-orange-500" />
                        <flux:heading size="lg">{{ __('Happening Now') }}</flux:heading>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach($ongoingEvents as $event)
                            <flux:card class="flex flex-col p-4">
                                <div class="flex items-start justify-between gap-2">
                                    <flux:link :href="route('event.show', $event)" class="min-w-0 text-lg font-semibold">
                                        {{ $event->title }}
                                    </flux:link>
                                    <flux:badge size="sm" color="green" icon="check" class="shrink-0">{{ __('Ongoing') }}</flux:badge>
                                </div>
                                <flux:text class="mt-2 text-muted-foreground">
                                    {{ __('Ends at :date.', ['date' => $event->event_ends_at->format('M j, Y, H:i')]) }}
                                </flux:text>
                                <div class="mt-3">
                                    <flux:link :href="route('event.show', $event)">
                                        {{ __('View Event') }}
                                    </flux:link>
                                </div>
                            </flux:card>
                        @endforeach
                    </div>
                </div>
            @elseif($seatBookingNeedsPaymentEvents->isNotEmpty())
                <flux:separator class="my-12 w-full" />

                <div class="mb-12">
                    <flux:card class="lg:p-0.5 staged-card" style="animation-delay: 300ms;">
                        <div class="flex-1 text-center md:text-left">
                            <div class="flex items-center gap-2 mb-3">
                                <flux:icon.map-pin class="text-orange-500" />
                                <flux:heading size="lg">{{ __('Book a seat') }}</flux:heading>
                            </div>
                            @foreach($seatBookingNeedsPaymentEvents as $event)
                                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 {{ $loop->first ? '' : 'mt-4' }}">
                                    <div class="min-w-0">
                                        <flux:link :href="route('event.show', $event)" class="text-lg font-semibold">
                                            {{ $event->title }}
                                        </flux:link>
                                        <flux:text class="mt-1">
                                            {{ __('Seat booking is open, but you need to pay for the event before you can book a seat.') }}
                                        </flux:text>
                                    </div>
                                    <flux:link :href="route('event.show', $event)" class="shrink-0">
                                        {{ __('View Event') }}
                                    </flux:link>
                                </div>
                            @endforeach
                        </div>
                    </flux:card>
                </div>
            @elseif($openRegistrationEvents->isNotEmpty())
                <flux:separator class="my-12 w-full" />

                <div class="mb-12">
                    <div class="flex items-center gap-2 mb-4">
                        <flux:icon.calendar-days class="text-orange-500" />
                        <flux:heading size="lg">{{ __('Open for Registration') }}</flux:heading>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach($openRegistrationEvents as $event)
                            <flux:card class="flex flex-col p-4">
                                <div class="flex items-start justify-between gap-2">
                                    <flux:link :href="route('event.show', $event)" class="min-w-0 text-lg font-semibold">
                                        {{ $event->title }}
                                    </flux:link>
                                    <flux:badge size="sm" color="orange" icon="calendar-days" class="shrink-0">{{ $event->event_starts_at->format('M j, Y') }}</flux:badge>
                                </div>
                                <flux:text class="mt-2 text-muted-foreground">
                                    {{ __('Starts at :date.', ['date' => $event->event_starts_at->format('M j, Y, H:i')]) }}
                                </flux:text>
                                <div class="mt-3">
                                    <flux:link :href="route('event.show', $event)">
                                        {{ __('View Event') }}
                                    </flux:link>
                                </div>
                            </flux:card>
                        @endforeach
                    </div>
                </div>
            @endif

            <flux:separator class="my-12 w-full" />

            <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                <flux:card href="{{ route('events') . '?filterType=karaoke' }}" class="flex flex-col staged-card" style="animation-delay: 200ms;">
                    <flux:heading size="lg" icon="musical-note">{{ __('Karaoke') }}</flux:heading>
                    <flux:text class="mt-2 grow">
                        {{ __('Sing your heart out at our karaoke sessions. No talent required, just enthusiasm!') }}
                    </flux:text>
                </flux:card>

                <flux:card href="{{ route('events') . '?filterType=film_party' }}" class="flex flex-col staged-card" style="animation-delay: 300ms;">
                    <flux:heading size="lg" icon="film">{{ __('Film Nights') }}</flux:heading>
                    <flux:text class="mt-2 grow">
                        {{ __('Relax and enjoy a film session with your fellow students.') }}
                    </flux:text>
                </flux:card>

                <flux:card href="{{ route('events') . '?filterType=qr_tag' }}" class="flex flex-col staged-card" style="animation-delay: 400ms;">
                    <flux:heading size="lg" icon="sparkles">{{ __('QR-Tag') }}</flux:heading>
                    <flux:text class="mt-2 grow">
                        {{ __('QRTag is a digital version of the "Killer Game" and a great way to meet other students at school.') }}
                    </flux:text>
                </flux:card>

                <flux:card href="{{ route('events') . '?filterType=lan' }}" class="flex flex-col staged-card" style="animation-delay: 500ms;">
                    <flux:heading size="lg" icon="sparkles">{{ __('LAN') }}</flux:heading>
                    <flux:text class="mt-2 grow">
                        {{ __("From game tournaments to themed parties, there're always things happening at our LAN-events.") }}
                    </flux:text>
                </flux:card>
            </div>
        </div>
    </div>
    @if (Route::has('login'))
        <div class="h-14.5 hidden lg:block"></div>
    @endif
</x-layouts::app>

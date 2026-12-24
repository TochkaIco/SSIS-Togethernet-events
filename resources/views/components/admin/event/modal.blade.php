@props(['event' => new \App\Models\Event()])

@php
    $seatingRowsInput = collect(old('seating_rows', $event->currentSeatingRowLengths()))
        ->map(fn ($length) => (int) $length)
        ->slice(0, \App\Models\Event::SEATING_ROW_COUNT)
        ->values()
        ->all();
@endphp

<flux:modal
    :name="$event->exists ? 'edit-event' : 'create-event'"
    class="max-w-2xl w-full"
>
    @php
        if ($errors->any()) {
            \Flux::toast($errors->first(), heading: __('Error'), variant: 'danger');
        }
    @endphp
    <flux:heading size="lg">
        {{ $event->exists ? __('Edit Event') : __('Create Event') }}
    </flux:heading>

    <flux:subheading>
        {{ $event->exists ? __('Update the details for this event.') : __('Fill in the details to create a new event.') }}
    </flux:subheading>

    <flux:separator class="my-4" />

    <form
        x-data="{
            event_type: @js(old('event_type', $event->event_type?->value ?? '')),
            newLink: '',
            links: @js(old('links', $event->links ?? [])),
            hasImage: false,
            canEditCritical: {{ $event->canEditCriticalFields() ? 'true' : 'false' }},
            seatingRows: @js($seatingRowsInput),
        }"
        action="{{ $event->exists ? route('admin.event.update', $event) : route('admin.event.store') }}"
        method="post"
        x-bind:enctype="hasImage ? 'multipart/form-data' : false"
    >
        @csrf
        @if($event->exists)
            @method('PATCH')
        @endif

        @if(!$event->canEditCriticalFields())
            <flux:badge
                color="yellow"
                icon="lock-closed"
                class="mb-4 w-full h-auto! py-3! whitespace-normal! flex-wrap! justify-center text-center"
            >
                {{ __('Some fields are locked because this event has participants.') }}
            </flux:badge>
        @endif

        <div class="space-y-6 max-h-[65vh] px-2 overflow-y-auto">

            {{-- Title --}}
            <div x-show="event_type !== '{{ App\EventType::QR_TAG->value }}' || {{ $event->exists ? 'true' : 'false' }}">
                <flux:input
                    label="{{ __('Title') }} *"
                    ::required="event_type !== '{{ App\EventType::QR_TAG->value }}'"
                    name="title"
                    data-test="title-field"
                    placeholder="{{ __('Enter a title for your event') }}"
                    autofocus
                    :value="old('title', $event->title)"
                />
            </div>

            {{-- Room --}}
            <flux:input
                label="{{ __('Room') }}"
                name="room_name"
                data-test="room-field"
                placeholder="{{ __('Which room is this event in? (optional)') }}"
                :value="old('room_name', $event->room_name)"
            />

            {{-- Event Type --}}
            <flux:field>
                <flux:label>{{ __('Event Type') }} *</flux:label>

                <div class="grid grid-cols-3 md:grid-cols-5 gap-3 mt-2">
                    @foreach(App\EventType::cases() as $event_type)
                        <button
                            type="button"
                            @click="if (canEditCritical) { event_type = @js($event_type->value) }"
                            data-test="button-event-type-{{ $event_type->value }}"
                            class="text-sm lg:text-lg flex-1 h-10 lg:h-12 px-2 lg:px-4 rounded-md font-medium transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-orange-300/60 focus:ring-offset-2"
                            :class="{
                                'bg-orange-300/90 text-accent-content font-bold shadow-sm': event_type === @js($event_type->value),
                                'bg-transparent text-gray-600 hover:bg-orange-300/60 hover:text-gray-900 transition-all duration-300 shadow-xs hover:-translate-y-1 hover:shadow-2xl': event_type !== @js($event_type->value) && canEditCritical,
                                'bg-zinc-100 dark:bg-zinc-800 text-zinc-400 cursor-not-allowed opacity-50': event_type !== @js($event_type->value) && !canEditCritical
                            }"
                        >
                            {{ $event_type->label() }}
                        </button>
                    @endforeach
                </div>

                <input type="hidden" name="event_type" :value="event_type">
                <flux:error name="event_type" />
            </flux:field>

            {{-- Description --}}
            <div x-show="event_type !== '{{ App\EventType::QR_TAG->value }}' || {{ $event->exists ? 'true' : 'false' }}">
                <flux:textarea
                    label="{{ __('Description') }} *"
                    ::required="event_type !== '{{ App\EventType::QR_TAG->value }}'"
                    name="description"
                    data-test="description-field"
                    placeholder="{{ __('Describe your event...') }}"
                    rows="auto"
                >{{ old('description', $event->description) }}</flux:textarea>
            </div>

            <flux:checkbox
                x-data="{ allowExternalDomains: {{ old('allow_external_domains', $event->allow_external_domains) ? 'true' : 'false' }} }"
                label="{{ __('Allow external domains (e.g. @gmail.com)') }}"
                name="allow_external_domains"
                class="whitespace-nowrap"
                ::checked="allowExternalDomains"
                x-on:change="allowExternalDomains = $el.checked"
            />

            <flux:checkbox
                x-data="{ isHiddenEvent: {{ old('is_hidden_event', $event->is_hidden_event) ? 'true' : 'false' }} }"
                label="{{ __('Hidden Event (no registrations)') }}"
                name="is_hidden_event"
                class="whitespace-nowrap"
                ::checked="isHiddenEvent"
                x-on:change="isHiddenEvent = $el.checked"
            />

            {{-- Number of Seats --}}
            <template x-if="event_type !== '{{ App\EventType::QR_TAG->value }}'">
                <flux:input
                    label="{{ __('Number of Seats') }} *"
                    name="num_of_seats"
                    data-test="num_of_seats-field"
                    type="number"
                    min="1"
                    ::disabled="!canEditCritical"
                    placeholder="{{ __('Enter the number of seats available for this event') }}"
                    ::required="canEditCritical"
                    :value="old('num_of_seats', $event->num_of_seats)"
                />
            </template>

            <flux:separator />

            {{-- Dates --}}
            <flux:field>
                <flux:label>{{ __('Registration Starts At') }} *</flux:label>
                <flux:input
                    type="datetime-local"
                    name="display_starts_at"
                    data-test="display_starts_at"
                    :value="old('display_starts_at', $event->display_starts_at?->format('Y-m-d\TH:i'))"
                />
                <flux:error name="display_starts_at" />
            </flux:field>

            <flux:field
                x-show="event_type === '{{ App\EventType::LAN->value }}'"
                x-cloak
                class="w-full"
                x-transition:enter="transition ease-out duration-100"
                x-transition:enter-start="opacity-0 transform scale-65"
                x-transition:enter-end="opacity-100 transform scale-100"
            >
                <flux:label>{{ __('Seat Booking Starts At') }} *</flux:label>
                <flux:input
                    type="datetime-local"
                    name="seat_booking_starts_at"
                    data-test="seat_booking_starts_at-field"
                    placeholder="{{ __('When can participants start booking seats?') }}"
                    :value="old('seat_booking_starts_at', $event->seat_booking_starts_at?->format('Y-m-d\TH:i'))"
                    x-bind:required="event_type === '{{ App\EventType::LAN->value }}'"
                />
                <flux:error name="seat_booking_starts_at" />
            </flux:field>

            {{-- Seating Layout (LAN events) --}}
            <template x-if="event_type === '{{ App\EventType::LAN->value }}'">
                <div class="w-full">
                    <flux:field>
                        <flux:label>{{ __('Seating Layout').'*' }}</flux:label>
                        <flux:text class="text-sm text-slate-600 dark:text-slate-400">
                            {{ __('Each of the 5 rows consists of table cells with :seats seats each. Choose how many cells each row should have.', ['seats' => \App\Models\Event::SEATS_PER_TABLE_CELL]) }}
                        </flux:text>

                        <div class="grid grid-cols-2 md:grid-cols-5 gap-3 mt-3">
                            @foreach(\App\Models\Event::seatingRowLetters() as $seatingRow => $letter)
                                <flux:input
                                    :label="__('Row :row', ['row' => $letter])"
                                    type="number"
                                    min="1"
                                    max="20"
                                    name="seating_rows[]"
                                    ::disabled="!canEditCritical"
                                    x-model.number="seatingRows[{{ $seatingRow }}]"
                                    data-test="seating-row-{{ strtolower($letter) }}-field"
                                    required
                                />
                            @endforeach
                        </div>
                    </flux:field>

                    <div class="mt-6">
                        <flux:label>{{ __('Preview') }}</flux:label>

                        <div class="relative w-full h-80 overflow-hidden rounded-xl bg-slate-200/70 dark:bg-slate-900/70">
                            <div class="scale-50 absolute top-4 left-16 pointer-events-none">
                                <template x-for="(rowCount, rowIndex) in seatingRows" :key="rowIndex">
                                    <div class="absolute top-0 left-0 origin-top-left flex transition-transform duration-300 bg-slate-600 rounded-r"
                                         :style="'transform: rotate(' + ((rowIndex - 2) * 22.5 + 45) + 'deg) translate(' + (190 + rowIndex * 12) + 'px, 0px);'">
                                        <template x-for="cellIndex in rowCount" :key="cellIndex">
                                            <div class="border border-zinc-700 m-[1px] flex flex-col">
                                                <span class="h-8 w-8 bg-zinc-600 flex items-center justify-center overflow-hidden text-[10px] text-zinc-300" x-text="'ABCDE'.charAt(rowIndex) + cellIndex + '-1'"></span>
                                                <span class="h-8 w-8 bg-zinc-600 flex items-center justify-center overflow-hidden text-[10px] text-zinc-300" x-text="'ABCDE'.charAt(rowIndex) + cellIndex + '-2'"></span>
                                            </div>
                                        </template>
                                        <span class="flex -rotate-90 items-center ml-2 mr-2 text-sm font-semibold text-slate-300" x-text="'ABCDE'.charAt(rowIndex)"></span>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>
            </template>

            <div x-data="{ isPaid: {{ old('paid_entry', $event->paid_entry) ? 'true' : 'false' }} }"
                 class="flex flex-col md:flex-row md:items-center gap-4 w-full">

                <flux:checkbox
                    label="{{ __('Paid Entry') }}"
                    name="paid_entry"
                    class="whitespace-nowrap"
                    ::checked="isPaid"
                    ::disabled="!canEditCritical"
                    x-on:change="isPaid = $el.checked"
                />

                <flux:field
                    x-show="isPaid"
                    x-cloak
                    class="w-full md:w-64"
                    x-transition:enter="transition ease-out duration-100"
                    x-transition:enter-start="opacity-0 transform scale-65"
                    x-transition:enter-end="opacity-100 transform scale-100"
                >
                    <flux:input
                        name="entry_fee"
                        label="{{ __('Entry Fee') }} *"
                        placeholder="{{ __('Enter amount in kr') }}"
                        value="{{ old('entry_fee', $event->entry_fee) }}"
                        type="number"
                        min="1"
                        x-bind:required="isPaid"
                        x-bind:disabled="!isPaid || !canEditCritical"
                    />
                    <flux:error name="entry_fee" />
                </flux:field>
            </div>

            <template x-if="event_type === '{{ App\EventType::KARAOKE->value }}'">
                <div x-data="{ oneHourPeriods: {{ old('one_hour_periods', $event->one_hour_periods) ? 'true' : 'false' }} }">
                    <div class="flex flex-col md:flex-row md:items-center gap-4 w-full">
                        <flux:checkbox
                            label="{{ __('1-hour periods') }}"
                            name="one_hour_periods"
                            class="whitespace-nowrap"
                            ::checked="oneHourPeriods"
                            x-on:change="if (canEditCritical) { oneHourPeriods = $el.checked } else { $el.checked = oneHourPeriods }"
                            ::disabled="!canEditCritical"
                        />
                        <flux:field
                            x-show="oneHourPeriods"
                            x-cloak
                            class="w-full md:w-64"
                            x-transition:enter="transition ease-out duration-100"
                            x-transition:enter-start="opacity-0 transform scale-65"
                            x-transition:enter-end="opacity-100 transform scale-100"
                        >
                            <flux:input
                                name="interval_length"
                                label="{{ __('Time between event periods') }} *"
                                placeholder="{{ __('Enter amount in minutes') }}"
                                value="{{ old('interval_length', $event->interval_length) }}"
                                type="number"
                                min="1"
                                x-bind:required="oneHourPeriods"
                                x-bind:disabled="!oneHourPeriods || !canEditCritical"
                            />
                            <flux:error name="interval_length" />
                        </flux:field>
                    </div>
                    <div class="grid grid-col gap-y-4 md:flex md:items-center md:justify-between md:gap-x-4 mt-6">
                        <flux:field>
                            <flux:label>{{ __('Event Starts At') }} *</flux:label>
                            <flux:input
                                type="datetime-local"
                                name="event_starts_at"
                                data-test="event_starts_at"
                                :value="old('event_starts_at', $event->event_starts_at?->format('Y-m-d\TH:i'))"
                                ::disabled="!canEditCritical"
                            />
                            <flux:error name="event_starts_at" />
                        </flux:field>

                        <flux:field
                            x-show="!oneHourPeriods"
                            x-transition:enter="transition ease-out duration-300"
                            x-transition:enter-start="opacity-0 transform scale-65"
                            x-transition:enter-end="opacity-100 transform scale-100"
                        >
                            <flux:label>{{ __('Event Ends At') }} *</flux:label>
                            <flux:input
                                type="datetime-local"
                                name="event_ends_at"
                                data-test="event_ends_at"
                                :value="old('event_ends_at', $event->event_ends_at?->format('Y-m-d\TH:i'))"
                                x-bind:required="!oneHourPeriods"
                                x-bind:disabled="oneHourPeriods || !canEditCritical"
                            />
                            <flux:error name="event_ends_at" />
                        </flux:field>

                        <flux:field
                            x-show="oneHourPeriods"
                            x-cloak
                            class="w-full md:w-64"
                            x-transition:enter="transition ease-out duration-300"
                            x-transition:enter-start="opacity-0 transform scale-65"
                            x-transition:enter-end="opacity-100 transform scale-100"
                        >
                            <flux:input
                                name="one_hour_periods_number"
                                label="{{ __('Number of periods') }} *"
                                placeholder="{{ __('Enter the number of periods') }}"
                                value="{{ old('one_hour_periods_number', $event->one_hour_periods_number) }}"
                                type="number"
                                min="1"
                                x-bind:required="oneHourPeriods"
                                x-bind:disabled="!oneHourPeriods || !canEditCritical"
                            />
                            <flux:error name="one_hour_periods_number" />
                        </flux:field>
                    </div>
                </div>
            </template>
            <template x-if="event_type !== '{{ App\EventType::KARAOKE->value }}'">
                <div class="grid grid-col gap-y-4 md:flex md:items-center md:justify-between md:gap-x-4 mt-6">
                    <flux:field>
                        <flux:label>{{ __('Event Starts At') }} *</flux:label>
                        <flux:input
                            type="datetime-local"
                            name="event_starts_at"
                            data-test="event_starts_at"
                            :value="old('event_starts_at', $event->event_starts_at?->format('Y-m-d\TH:i'))"
                            ::disabled="!canEditCritical"
                        />
                        <flux:error name="event_starts_at" />
                    </flux:field>

                    <flux:field>
                        <flux:label>{{ __('Event Ends At') }} *</flux:label>
                        <flux:input
                            type="datetime-local"
                            name="event_ends_at"
                            data-test="event_ends_at"
                            :value="old('event_ends_at', $event->event_ends_at?->format('Y-m-d\TH:i'))"
                            ::disabled="!canEditCritical"
                        />
                        <flux:error name="event_ends_at" />
                    </flux:field>
                </div>
            </template>

            <flux:field>
                <flux:label>{{ __('Featured Image') }}</flux:label>

                @if($event->image_path)
                    {{-- Existing Image Preview --}}
                    <div class="mb-4" wire:key="current-image-container">
                        <img
                            src="{{ asset('storage/' . $event->image_path) }}"
                            alt="{{ __('Current featured image') }}"
                            class="w-full h-auto max-h-60 object-cover rounded-lg"
                        />

                        <flux:button
                            type="button"
                            variant="danger"
                            size="sm"
                            wire:click.prevent="clearEventImage"
                            data-test="remove-image-button"
                            class="w-full mt-2 cursor-pointer"
                        >
                            {{ __('Remove Image') }}
                        </flux:button>
                    </div>
                @endif

                <flux:input.file
                    type="file"
                    name="image"
                    id="image"
                    data-test="image-field"
                    accept="image/*"
                    x-on:change="hasImage = $event.target.files.length > 0"
                />
                <flux:error name="image" />
            </flux:field>

            {{-- Links --}}
            <flux:field class="mb-1">
                <flux:label>{{ __('Links') }}</flux:label>

                <input type="hidden" name="links" value="">

                <div class="flex gap-x-2 items-center">
                    <flux:input
                        x-model="newLink"
                        type="url"
                        id="new-link"
                        data-test="new-link-field"
                        placeholder="https://example.com"
                        autocomplete="url"
                        class="flex-1"
                        spellcheck="false"
                    />
                    <flux:button
                        type="button"
                        icon="plus"
                        variant="ghost"
                        @click="links.push(newLink.trim()); newLink = ''"
                        x-bind:disabled="newLink.trim().length === 0"
                        data-test="add-link-button"
                        aria-label="{{ __('Add link') }}"
                    />
                </div>

                <template x-for="(link, index) in links" :key="index">
                    <div class="flex gap-x-2 items-center">
                        <flux:input
                            type="text"
                            name="links[]"
                            x-model="links[index]"
                            readonly
                            class="flex-1"
                        />
                        <flux:button
                            type="button"
                            icon="x-mark"
                            variant="ghost"
                            @click="links.splice(index, 1)"
                            data-test="remove-link-button"
                            aria-label="{{ __('Remove link') }}"
                        />
                    </div>
                </template>
            </flux:field>

        </div>

        {{-- Footer Actions --}}
        <div class="flex justify-end gap-x-3 mt-6 pt-4 border-t border-zinc-200 dark:border-zinc-700">
            <flux:modal.close>
                <flux:button class="cursor-pointer" variant="ghost">{{ __('Cancel') }}</flux:button>
            </flux:modal.close>

            <flux:button class="cursor-pointer" type="submit" variant="primary" data-test="submit-button">
                {{ $event->exists ? __('Save Changes') : __('Create Event') }}
            </flux:button>
        </div>

    </form>

</flux:modal>

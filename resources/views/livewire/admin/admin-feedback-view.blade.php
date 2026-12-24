<div class="p-6">
    <flux:heading size="xl" level="1">{{ __('User Feedback') }}</flux:heading>
    <flux:subheading>{{ __('Review bug reports and feature requests.') }}</flux:subheading>

    <flux:separator class="my-6" />

    <div class="flex flex-col items-start md:flex-row md:items-center gap-4 mb-4 w-full">
        <flux:input
            wire:model.live="search"
            icon="magnifying-glass"
            placeholder="{{ __('Search by comment...') }}"
            class="flex-1"
        />

        <flux:switch wire:model.live="filterResolved" label="{{ __('Only unresolved') }}" />
    </div>

    {{-- Users Table for Desktop --}}
    <flux:table class="hidden md:table">
        <flux:table.columns>
            <flux:table.column>{{ __('User') }}</flux:table.column>
            <flux:table.column>{{ __('Type') }}</flux:table.column>
            <flux:table.column>{{ __('Comment') }}</flux:table.column>
            <flux:table.column>{{ __('Status') }}</flux:table.column>
            <flux:table.column sortable :sorted="$sortBy === 'created_at'" :direction="$sortDirection" wire:click="sort('created_at')">{{ __('Created At') }}</flux:table.column>
            <flux:table.column sortable :sorted="$sortBy === 'updated_at'" :direction="$sortDirection" wire:click="sort('updated_at')">{{ __('Updated At') }}</flux:table.column>
            <flux:table.column align="end">{{ __('Actions') }}</flux:table.column>
        </flux:table.columns>

        <flux:table.rows>
            @foreach ($feedbacks as $feedback)
                <flux:table.row :key="'feedback-'.$feedback->id" class="hover:bg-zinc-50 dark:hover:bg-white/5 transition-colors group">
                    <flux:table.cell>
                        <div class="flex items-center gap-2">
                            @if($feedback->user)
                                <flux:avatar :src="$feedback->user->profile_picture" :initials="$feedback->user->initials()" size="xs" />
                                <a href="{{ route('admin.user.profile', $feedback->user) }}" class="text-sm hover:underline hover:text-orange-300">{{ $feedback->user->name }}</a>
                            @else
                                <flux:avatar size="xs" />
                                <span class="text-sm text-zinc-500 italic">{{ __('Guest') }}</span>
                            @endif
                        </div>
                    </flux:table.cell>

                    <flux:table.cell>
                        @if($feedback->type === \App\FeedbackType::BUG)
                            <flux:badge color="red" icon="bug-ant">{{ __('Bug') }}</flux:badge>
                        @elseif ($feedback->type === \App\FeedbackType::SECURITY)
                            <flux:badge color="pink" icon="exclamation-triangle">{{ __('Security') }}</flux:badge>
                        @elseif ($feedback->type === \App\FeedbackType::FEATURE)
                            <flux:badge color="purple" icon="sparkles">{{ __('Feature') }}</flux:badge>
                        @elseif($feedback->type === \App\FeedbackType::QOL)
                            <flux:badge color="blue" icon="viewfinder-circle">QOL</flux:badge>
                        @endif
                    </flux:table.cell>

                    <flux:table.cell class="max-w-40 truncate">
                        <flux:button-or-div wire:click="openUserFeedbackModal({{ $feedback }})" class="hover:text-orange-300 hover:underline cursor-pointer">
                            {{ $feedback->comment }}
                        </flux:button-or-div>
                    </flux:table.cell>

                    <flux:table.cell>
                        @if($feedback->is_rejected)
                            <flux:badge color="red" variant="subtle">{{ __('Rejected') }}</flux:badge>
                        @elseif($feedback->is_finished)
                            <flux:badge color="blue">{{ __('Resolved') }}</flux:badge>
                        @else
                            <flux:badge color="orange">{{ __('Unresolved') }}</flux:badge>
                        @endif
                    </flux:table.cell>

                    <flux:table.cell class="whitespace-nowrap">
                        {{ $feedback->created_at->locale(Auth::user()->locale ?? App::getLocale())->translatedFormat('M j, Y, H:i') }}
                    </flux:table.cell>

                    <flux:table.cell class="whitespace-nowrap">
                        {{ $feedback->updated_at->locale(Auth::user()->locale ?? App::getLocale())->translatedFormat('M j, Y, H:i') }}
                    </flux:table.cell>

                    <flux:table.cell align="end">
                        <flux:dropdown class="flex justify-end mr-2">
                            <flux:button variant="ghost" icon="ellipsis-horizontal" size="sm" />

                            <flux:menu>
                                <flux:menu.item class="cursor-pointer" icon="eye" wire:click="openUserFeedbackModal({{ $feedback }})">{{ __('View Details') }}</flux:menu.item>
                                <flux:menu.item class="cursor-pointer" icon="pencil" wire:click="openUserUpdateFeedbackModal({{ $feedback }})">{{ __('Edit Feedback') }}</flux:menu.item>
                                @if($feedback->is_finished)
                                    <flux:menu.item class="cursor-pointer" icon="arrow-path" wire:click="markAsUnresolved({{ $feedback->id }})">{{ __('Mark as Unresolved') }}</flux:menu.item>
                                @else
                                    <flux:menu.item class="cursor-pointer" icon="check" wire:click="markAsResolved({{ $feedback->id }})">{{ __('Resolve') }}</flux:menu.item>
                                    <flux:menu.item class="cursor-pointer" icon="x-mark" wire:click="markAsRejected({{ $feedback->id }})">{{ __('Not Implementing') }}</flux:menu.item>
                                @endif
                                <flux:menu.separator />
                                <flux:menu.item
                                    class="cursor-pointer text-red-500 hover:bg-red-50 dark:hover:bg-red-500/10"
                                    icon="trash"
                                    wire:click="confirmDelete({{ $feedback->id }})"
                                >
                                    {{ __('Delete') }}
                                </flux:menu.item>
                            </flux:menu>
                        </flux:dropdown>
                    </flux:table.cell>
                </flux:table.row>
            @endforeach
        </flux:table.rows>
    </flux:table>

    {{-- Users Table for Mobile --}}
    <div class="md:hidden space-y-4">
        @foreach ($feedbacks as $feedback)
            <div class="p-4 bg-white dark:bg-white/5 border border-zinc-200 dark:border-white/10 rounded-xl space-y-4">
                <div class="flex items-center justify-between space-x-2">
                    <div>
                        @if($feedback->user)
                            <button href="{{ route('admin.user.profile', $feedback->user) }}" class="flex items-center gap-3 text-left">
                                <flux:avatar circle class="size-12" :initials="$feedback->user->initials()" :src="$feedback->user->profile_picture" />
                                <div class="font-semibold text-zinc-800 dark:text-white">{{ $feedback->user->name }}</div>
                            </button>
                        @else
                            <button class="flex items-center gap-3 text-left">
                                <flux:avatar circle class="size-12" initials="G" />
                                <div class="font-semibold text-zinc-800 dark:text-white">{{ __('Guest') }}</div>
                            </button>
                        @endif
                    </div>

                    <div>
                        @if($feedback->type === \App\FeedbackType::BUG)
                            <flux:badge color="red" icon="bug-ant">{{ __('Bug') }}</flux:badge>
                        @elseif ($feedback->type === \App\FeedbackType::SECURITY)
                            <flux:badge color="pink" icon="exclamation-triangle">{{ __('Security') }}</flux:badge>
                        @elseif ($feedback->type === \App\FeedbackType::FEATURE)
                            <flux:badge color="purple" icon="sparkles">{{ __('Feature') }}</flux:badge>
                        @elseif($feedback->type === \App\FeedbackType::QOL)
                            <flux:badge color="blue" icon="viewfinder-circle">QOL</flux:badge>
                        @endif
                    </div>
                </div>

                <flux:separator />

                <div class="flex flex-col gap-4 text-sm">
                    <div class="space-y-3">
                        <div class="flex flex-col">
                            <a class="cursor-pointer" icon="eye" wire:click="openUserFeedbackModal({{ $feedback }})">
                                {{ $feedback->comment }}
                            </a>
                        </div>

                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div>
                                @if($feedback->is_rejected)
                                    <flux:badge color="red" variant="subtle">{{ __('Rejected') }}</flux:badge>
                                @elseif($feedback->is_finished)
                                    <flux:badge color="blue">{{ __('Resolved') }}</flux:badge>
                                @else
                                    <flux:badge color="orange">{{ __('Unresolved') }}</flux:badge>
                                @endif
                            </div>

                            <div class="flex flex-wrap gap-2">
                                @if($feedback->is_finished)
                                    <flux:button class="cursor-pointer" variant="filled" size="xs" icon="arrow-path" wire:click="markAsUnresolved({{ $feedback->id }})">{{ __('Mark as Unresolved') }}</flux:button>
                                @else
                                    <flux:button class="cursor-pointer" variant="primary" size="xs" icon="check" wire:click="markAsResolved({{ $feedback->id }})">{{ __('Resolve') }}</flux:button>
                                    <flux:button class="cursor-pointer" variant="ghost" size="xs" icon="x-mark" wire:click="markAsRejected({{ $feedback->id }})">{{ __('Not Implementing') }}</flux:button>
                                @endif

                                    <flux:button class="cursor-pointer sm:ml-auto" variant="ghost" size="xs" icon="pencil" wire:click="openUserUpdateFeedbackModal({{ $feedback }})" />
                                <flux:button class="cursor-pointer sm:ml-auto" variant="ghost" size="xs" icon="trash" wire:click="confirmDelete({{ $feedback->id }})" />
                            </div>

                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <flux:pagination :paginator="$feedbacks" scroll-to class="mt-3" />

    <flux:modal name="feedback-view-modal-admin" class="md:w-md space-y-6" background-blur>
        <div>
            <flux:heading size="lg">{{ __('View Feedback') }}</flux:heading>
            @if($feedback_user = $this->selected_feedback?->user)
                <flux:subheading>
                    <div class="flex items-center gap-2 mt-2">
                        <flux:avatar :src="$feedback_user->profile_picture" :initials="$feedback_user->initials()" size="xs" />
                        {{ $feedback_user->name }}
                    </div>
                </flux:subheading>
            @else
                <flux:subheading>
                    <div class="flex items-center gap-2 mt-2 text-zinc-500 italic">
                        <flux:avatar size="xs" />
                        {{ __('Guest') }}
                    </div>
                </flux:subheading>
            @endif
        </div>

        <details class="group space-y-6" open>
            <summary>{{ __('Feedback Details') }}</summary>
            <flux:radio.group wire:model="feedback_type" variant="segmented" class="w-full" disabled>
                @foreach(\App\FeedbackType::cases() as $case)
                    <flux:radio :value="$case->value" :label="$case->label()" />
                @endforeach
            </flux:radio.group>

            <flux:card size="sm">
                <flux:text>{{ $feedback_comment }}</flux:text>
            </flux:card>

            @if($feedback_image_path)
                <flux:field>
                    <div class="relative w-full max-h-40 overflow-hidden rounded-lg border border-zinc-200 dark:border-zinc-800">
                        <a  href="{{ asset('storage/'.$feedback_image_path) }}" download="feedback_image">
                            <img src="{{ asset('storage/'.$feedback_image_path) }}" class="w-full h-auto object-cover" alt="{{ __('Image') }}" />
                        </a>
                    </div>
                </flux:field>
            @endif
        </details>

        @if($this->feedback_replies)
            <flux:field>
                <flux:separator text="{{ __('Replies') }}" class="-mt-4" />

                <flux:card size="sm">
                    @foreach($this->feedback_replies as $replyInstance)
                        <div class="flex justify-between items-center">
                            @if($replyInstance['user_type'] == 'admin')
                                <div class="flex items-center gap-2 mt-2 text-zinc-500 italic">
                                    <flux:avatar size="xs" circle />
                                    {{ __('Admin') }}
                                </div>
                            @else
                                <div class="flex items-center gap-2 mt-2">
                                    <flux:avatar :src="$feedback_user->profile_picture" :initials="$feedback_user->initials()" size="xs" circle />
                                    {{ $feedback_user->name }}
                                </div>
                            @endif

                            <flux:text class="mt-1 italic">{{ Carbon\Carbon::parse($replyInstance['timestamp'])->format('d M, Y, H:i') }}</flux:text>
                        </div>
                        <div class="flex space-x-1">
                            <flux:subheading class="font-semibold">{{ __('Message') . ':' }}</flux:subheading>
                            <flux:text>{{ $replyInstance['reply'] }}</flux:text>
                        </div>
                        @if($replyInstance['image_path'] ?? false)
                            <div class="relative max-h-40 max-w-40 overflow-hidden rounded-lg border border-zinc-200 dark:border-zinc-800">
                                <a  href="{{ asset('storage/'.$replyInstance['image_path']) }}" download="feedback_image">
                                    <img src="{{ asset('storage/'.$replyInstance['image_path']) }}" class="w-full h-auto object-cover" alt="{{ __('Image') }}" />
                                </a>
                            </div>
                        @endif
                    @endforeach
                </flux:card>
            </flux:field>
        @endif

        <flux:field>
            <flux:textarea
                label="{{ __('Your reply') }}"
                wire:model.live="feedback_reply"
                rows="auto"
                :placeholder="__('Describe the resolution of this ticket or just leave a reply...')"
                variant="filled"
                required
            />
        </flux:field>

        <flux:field>
            <div class="mt-1 space-y-3">
                @if($image)
                    <div class="relative w-full max-h-40 overflow-hidden rounded-lg border border-zinc-200 dark:border-zinc-800">
                        <img src="{{ $image->temporaryUrl() }}" class="w-full h-auto object-cover" alt="{{ __('Image') }}" />
                    </div>
                    <flux:button
                        type="button"
                        variant="danger"
                        size="sm"
                        wire:click.prevent="clearFeedbackImage"
                        data-test="remove-image-button"
                        class="w-full mt-2 cursor-pointer"
                    >
                        {{ __('Remove Image') }}
                    </flux:button>
                @endif
                <input type="file" wire:model="image" accept="image/*" class="block w-full text-sm text-zinc-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-orange-50 dark:file:bg-zinc-800 file:text-orange-700 dark:file:text-zinc-200 hover:file:bg-orange-100 dark:hover:file:bg-zinc-700 cursor-pointer" />
            </div>
            <flux:error name="image" />
        </flux:field>

        <div class="flex gap-2 justify-end">
            <flux:modal.close>
                <flux:button variant="ghost">{{ __('Close') }}</flux:button>
            </flux:modal.close>
            <flux:button wire:click="replyToFeedback" :disabled="!$feedback_reply" variant="primary">{{ __('Reply') }}</flux:button>
        </div>
    </flux:modal>

    <flux:modal name="feedback-update-modal-admin" class="md:w-md space-y-6" background-blur>
        <div>
            <flux:heading size="lg">{{ __('Edit Feedback') }}</flux:heading>
            @if($feedback_user = $this->selected_feedback?->user)
                <flux:subheading>
                    <div class="flex items-center gap-2 mt-2">
                        <flux:avatar :src="$feedback_user->profile_picture" :initials="$feedback_user->initials()" size="xs" />
                        {{ $feedback_user->name }}
                    </div>
                </flux:subheading>
            @else
                <flux:subheading>
                    <div class="flex items-center gap-2 mt-2 text-zinc-500 italic">
                        <flux:avatar size="xs" />
                        {{ __('Guest') }}
                    </div>
                </flux:subheading>
            @endif
        </div>

        <flux:radio.group wire:model="feedback_type" variant="segmented" class="w-full">
            @foreach(\App\FeedbackType::cases() as $case)
                <flux:radio :value="$case->value" :label="$case->label()" />
            @endforeach
        </flux:radio.group>

        <flux:field>
            <flux:textarea
                wire:model="feedback_comment"
                rows="auto"
                variant="filled"
            />
        </flux:field>

        <div class="flex gap-2 justify-end">
            <flux:modal.close>
                <flux:button variant="ghost">{{ __('Cancel') }}</flux:button>
            </flux:modal.close>
            <flux:button wire:click="updateFeedback" variant="primary">{{ __('Save Changes') }}</flux:button>
        </div>
    </flux:modal>

    <flux:modal name="feedback-reply-admin" class="md:w-md space-y-6" background-blur>
        <div>
            <flux:heading size="lg">{{ __('Extra Messages') }}</flux:heading>
            @if($feedback_user = $this->selected_feedback?->user)
                <flux:subheading>
                    <div class="flex items-center gap-2 mt-2">
                        <flux:avatar :src="$feedback_user->profile_picture" :initials="$feedback_user->initials()" size="xs" />
                        {{ $feedback_user->name }}
                    </div>
                </flux:subheading>
            @else
                <flux:subheading>
                    <div class="flex items-center gap-2 mt-2 text-zinc-500 italic">
                        <flux:avatar size="xs" />
                        {{ __('Guest') }}
                    </div>
                </flux:subheading>
            @endif
        </div>

        <flux:radio.group wire:model="feedback_type" variant="segmented" class="w-full" disabled>
            @foreach(\App\FeedbackType::cases() as $case)
                <flux:radio :value="$case->value" :label="$case->label()" />
            @endforeach
        </flux:radio.group>

        <flux:field>
            <flux:textarea
                wire:model="feedback_comment"
                rows="2"
                variant="filled"
                disabled
            />
        </flux:field>

        @if($feedback_image_path)
            <flux:field>
                <div class="relative max-h-40 max-w-40 overflow-hidden rounded-lg border border-zinc-200 dark:border-zinc-800">
                    <a  href="{{ asset('storage/'.$feedback_image_path) }}" download="feedback_image">
                        <img src="{{ asset('storage/'.$feedback_image_path) }}" class="w-full h-auto object-cover" alt="{{ __('Image') }}" />
                    </a>
                </div>
            </flux:field>
        @endif

        <div x-data="{ leaveAReply: false }">
            <flux:field>
                <flux:checkbox
                    x-model="leaveAReply"
                    label="{{ __('Leave a reply') }}"
                    name="leave_a_reply"
                    class="whitespace-nowrap"
                />

                <flux:textarea
                    wire:model.live="feedback_reply"
                    rows="auto"
                    :placeholder="__('Describe the resolution of this ticket or just leave a reply...')"
                    variant="filled"
                    x-show="leaveAReply"
                />

                <div class="mt-1 space-y-3" x-show="leaveAReply">
                    @if($image)
                        <div class="relative w-full max-h-40 overflow-hidden rounded-lg border border-zinc-200 dark:border-zinc-800">
                            <img src="{{ $image->temporaryUrl() }}" class="w-full h-auto object-cover" alt="{{ __('Image') }}" />
                        </div>
                        <flux:button
                            type="button"
                            variant="danger"
                            size="sm"
                            wire:click.prevent="clearFeedbackImage"
                            data-test="remove-image-button"
                            class="w-full mt-2 cursor-pointer"
                        >
                            {{ __('Remove Image') }}
                        </flux:button>
                    @endif
                    <input type="file" wire:model="image" accept="image/*" class="block w-full text-sm text-zinc-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-orange-50 dark:file:bg-zinc-800 file:text-orange-700 dark:file:text-zinc-200 hover:file:bg-orange-100 dark:hover:file:bg-zinc-700 cursor-pointer" />
                    <flux:error name="image" />
                </div>
            </flux:field>

            <div class="flex gap-2 justify-end">
                <flux:modal.close>
                    <flux:button variant="ghost">{{ __('Cancel') }}</flux:button>
                </flux:modal.close>
                <flux:button wire:click="leaveFeedbackReplyOnStatusUpdate({{ $selected_feedback }})" :disabled="!$feedback_reply" variant="primary">{{ __('Send') }}</flux:button>
            </div>
        </div>
    </flux:modal>

    {{-- Modal: Dangerous Delete --}}
    <flux:modal name="confirm-feedback-deletion" class="md:w-100">
        <div x-data="{ canDelete: false, timer: 3 }"
             x-on:modal-show.window="canDelete = false; timer = 3; let interval = setInterval(() => { if(timer > 0) { timer-- } else { canDelete = true; clearInterval(interval) } }, 1000)"
        >
            <div class="space-y-6">
                <div>
                    <flux:heading size="lg">{{ __('Confirm Deletion') }}</flux:heading>
                    <flux:subheading>
                        {{ __('This action cannot be undone. You must wait ') }}<span x-text="timer" class="font-bold text-red-600"></span>{{ __('s to confirm.') }}
                    </flux:subheading>
                </div>

                <div class="flex gap-2 justify-end">
                    <flux:modal.close>
                        <flux:button variant="ghost" class="cursor-pointer">{{ __('Cancel') }}</flux:button>
                    </flux:modal.close>

                    <flux:button
                        wire:click="deleteFeedback"
                        variant="danger"
                        class="cursor-pointer"
                        x-bind:disabled="!canDelete"
                        x-bind:class="!canDelete && 'opacity-50 grayscale'"
                    >
                        <span x-show="canDelete">{{ __('Delete Permanently') }}</span>
                        <span x-show="!canDelete">{{ __('Wait') }} (<span x-text="timer"></span>s)</span>
                    </flux:button>
                </div>
            </div>
        </div>
    </flux:modal>
</div>

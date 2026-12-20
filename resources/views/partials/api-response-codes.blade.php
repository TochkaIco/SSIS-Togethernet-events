{{-- Shared documentation of the API response codes, used on the devices admin page and the user API key settings page. --}}
<flux:heading size="md" class="mt-8">{{ __('Response codes') }}</flux:heading>
<flux:subheading>
    {{ __('What each status code from the API means and what to do about it.') }}
</flux:subheading>

<div class="mt-4 divide-y divide-zinc-200 dark:divide-white/10 border border-zinc-200 dark:border-white/10 rounded-xl overflow-hidden">
    <div class="flex items-start gap-3 p-3">
        <flux:badge color="green" class="h-fit whitespace-nowrap">200</flux:badge>
        <flux:text class="text-sm">{{ __('The request succeeded. The response body contains the requested data.') }}</flux:text>
    </div>
    <div class="flex items-start gap-3 p-3">
        <flux:badge color="green" class="h-fit whitespace-nowrap">201</flux:badge>
        <flux:text class="text-sm">{{ __('The resource was created successfully.') }}</flux:text>
    </div>
    <div class="flex items-start gap-3 p-3">
        <flux:badge color="red" class="h-fit whitespace-nowrap">401</flux:badge>
        <flux:text class="text-sm">{{ __('The key was not accepted: the') }} <code class="text-xs font-mono bg-zinc-100 dark:bg-white/10 px-1 rounded">Authorization: Bearer</code> {{ __('header is missing, the key is unknown (typo or deleted key), or the key has expired. Check the key and recreate it if it expired.') }}</flux:text>
    </div>
    <div class="flex items-start gap-3 p-3">
        <flux:badge color="red" class="h-fit whitespace-nowrap">403</flux:badge>
        <flux:text class="text-sm">{{ __('The key is valid, but it does not have the ability required for this endpoint. Create a new key with the right ability.') }}</flux:text>
    </div>
    <div class="flex items-start gap-3 p-3">
        <flux:badge color="red" class="h-fit whitespace-nowrap">404</flux:badge>
        <flux:text class="text-sm">{{ __('The endpoint path does not exist. Check the URL, including the') }} <code class="text-xs font-mono bg-zinc-100 dark:bg-white/10 px-1 rounded">/api</code> {{ __('prefix.') }}</flux:text>
    </div>
    <div class="flex items-start gap-3 p-3">
        <flux:badge color="red" class="h-fit whitespace-nowrap">405</flux:badge>
        <flux:text class="text-sm">{{ __('The HTTP method does not match the endpoint. Check that you are using the correct method.') }}</flux:text>
    </div>
    <div class="flex items-start gap-3 p-3">
        <flux:badge color="red" class="h-fit whitespace-nowrap">422</flux:badge>
        <flux:text class="text-sm">{{ __('The payload failed validation — a body that is not valid JSON also falls in here, because it is treated as an empty payload. The response body lists exactly which fields failed.') }}</flux:text>
    </div>
    <div class="flex items-start gap-3 p-3">
        <flux:badge color="orange" class="h-fit whitespace-nowrap">429</flux:badge>
        <flux:text class="text-sm">{{ __('The key sent too many requests and is rate limited. The response includes a') }} <code class="text-xs font-mono bg-zinc-100 dark:bg-white/10 px-1 rounded">Retry-After</code> {{ __('header with the number of seconds to wait before retrying.') }}</flux:text>
    </div>
    <div class="flex items-start gap-3 p-3">
        <flux:badge color="red" class="h-fit whitespace-nowrap">500</flux:badge>
        <div class="flex-1 min-w-0 space-y-2">
            <flux:text class="text-sm">{{ __('Something unexpected failed on the server. Open a bug request, and describe the problem together with the time the request was made.') }}</flux:text>
            <flux:button
                size="sm"
                variant="outline"
                icon="bug-ant"
                class="cursor-pointer"
                @click="$flux.modal('feedback-modal').show()"
            >
                {{ __('Open a Bug Request') }}
            </flux:button>
        </div>
    </div>
</div>

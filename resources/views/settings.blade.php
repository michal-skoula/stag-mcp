<x-layouts.auth :title="__('account.preferences.title')">
    <div class="space-y-6">
        <livewire:preferences />
        <div class="border-t border-line pt-5">
            <livewire:settings-city />
        </div>
    </div>

    <p class="mt-6"><a href="{{ route('dashboard') }}" class="link">{{ __('account.title') }}</a></p>
</x-layouts.auth>

<x-layouts.auth :title="__('account.stag_success.title')">
    <p>{{ __('account.stag_success.text') }}</p>
    <a href="{{ route('dashboard') }}" class="btn btn-ink mt-5 w-full">{{ __('account.stag_success.back') }}</a>
</x-layouts.auth>

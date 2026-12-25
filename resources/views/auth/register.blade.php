@php use App\Support\Site; @endphp

<x-layouts.auth :title="__('auth.register_title')">
    <form method="POST" action="{{ route('register') }}" class="space-y-4">
        @csrf

        <x-field name="name" :label="__('auth.name')" :value="old('name')" required autofocus autocomplete="name" />
        <x-field name="email" type="email" :label="__('auth.email')" :value="old('email')" required autocomplete="username" />
        <x-field name="password" type="password" :label="__('auth.password_label')" :hint="__('auth.password_hint')" required minlength="8" autocomplete="new-password" />
        <x-field name="password_confirmation" type="password" :label="__('auth.password_confirm')" required autocomplete="new-password" />

        <p class="text-sm text-muted">{!! __('auth.agree', ['terms' => e(Site::route('terms')), 'privacy' => e(Site::route('privacy'))]) !!}</p>

        <button type="submit" class="btn btn-ink w-full">{{ __('auth.register') }}</button>
    </form>

    <p class="mt-5 text-center text-muted">
        {{ __('auth.have_account') }}
        <a href="{{ route('login') }}" class="link">{{ __('auth.log_in') }}</a>
    </p>
</x-layouts.auth>

<x-layouts.auth :title="__('auth.login')">
    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        <x-field name="email" type="email" :label="__('auth.email')" :value="old('email')" required autofocus autocomplete="username" />
        <x-field name="password" type="password" :label="__('auth.password_label')" required autocomplete="current-password" />

        <label for="remember" class="flex min-h-11 items-center gap-2.5">
            <input id="remember" name="remember" type="checkbox" class="size-5">
            {{ __('auth.remember') }}
        </label>

        <button type="submit" class="btn btn-ink w-full">{{ __('auth.log_in') }}</button>
    </form>

    <p class="mt-5 text-center text-muted">
        {{ __('auth.no_account') }}
        <a href="{{ route('register') }}" class="link">{{ __('auth.register_title') }}</a>
    </p>
</x-layouts.auth>

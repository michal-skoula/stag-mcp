{{--
    Passport's consent screen, shown when an MCP client starts the OAuth flow.

    Any client can register itself under any name through dynamic client
    registration, so the redirect host is printed next to the name: it is the
    one part of the request a client cannot fake.
--}}
@php
    $redirectHost = parse_url((string) $request->query('redirect_uri'), PHP_URL_HOST);
@endphp

<x-layouts.auth :title="__('consent.title', ['client' => $client->name])">
    <p>{{ __('consent.wants', ['client' => $client->name]) }}</p>

    @if ($redirectHost)
        <p class="mt-1 text-sm text-muted">{{ __('consent.redirect', ['host' => $redirectHost]) }}</p>
    @endif

    <div class="mt-4 rounded-xl border border-line px-4 py-3">
        <p class="text-sm text-muted">{{ __('consent.signed_in_as') }}</p>
        <p class="font-semibold">{{ $user->email }}</p>
    </div>

    <p class="mt-4">{{ __('consent.can') }}</p>

    @unless ($user->hasValidStagToken())
        <p class="mt-4 rounded-xl bg-marker px-4 py-3 text-ink">
            {{ __('consent.no_stag') }}
            <a href="{{ route('dashboard') }}" target="_blank" rel="noopener" class="font-semibold underline underline-offset-4">{{ __('consent.authorize_stag') }}</a>
            {{ __('consent.authorize_stag_after') }}
        </p>
    @endunless

    <div class="mt-6 flex gap-3">
        <form method="POST" action="{{ route('passport.authorizations.deny') }}" class="flex-1">
            @csrf
            @method('DELETE')
            <input type="hidden" name="auth_token" value="{{ $authToken }}">
            <button type="submit" class="btn btn-quiet w-full">{{ __('consent.cancel') }}</button>
        </form>

        <form method="POST" action="{{ route('passport.authorizations.approve') }}" class="flex-1">
            @csrf
            <input type="hidden" name="auth_token" value="{{ $authToken }}">
            <button type="submit" class="btn btn-ink w-full">{{ __('consent.connect') }}</button>
        </form>
    </div>
</x-layouts.auth>

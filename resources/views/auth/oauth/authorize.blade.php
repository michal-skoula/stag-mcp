{{--
    Passport's consent screen, shown when an MCP client starts the OAuth flow.

    Any client can register itself under any name through dynamic client
    registration, so the redirect host is printed next to the name: it is the
    one part of the request a client cannot fake.
--}}
@php
    $redirectHost = parse_url((string) $request->query('redirect_uri'), PHP_URL_HOST);
@endphp

<x-layouts.auth title="Connect {{ $client->name }}">
    <p class="text-sm">
        <span class="font-medium">{{ $client->name }}</span> wants to use the IS-STAG MCP server as you.
    </p>

    @if ($redirectHost)
        <p class="mt-1 text-xs text-neutral-600 dark:text-neutral-400">
            You will be sent back to <span class="font-mono">{{ $redirectHost }}</span>.
        </p>
    @endif

    <div class="mt-4 rounded-md border border-neutral-200 p-3 text-sm dark:border-neutral-800">
        <p class="text-xs text-neutral-600 dark:text-neutral-400">Signed in as</p>
        <p class="font-medium">{{ $user->email }}</p>
    </div>

    <p class="mt-4 text-sm text-neutral-700 dark:text-neutral-300">
        It will be able to call every tool on the server, including the ones that read your grades,
        timetable and study plan from STAG and the ones that change things there. It never sees your
        STAG ticket.
    </p>

    @unless ($user->hasValidStagToken())
        <p class="mt-3 rounded-md border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900 dark:border-amber-700 dark:bg-amber-950 dark:text-amber-200">
            IS-STAG is not authorized for your account yet, so only public data will work.
            <a href="{{ route('dashboard') }}" target="_blank" rel="noopener" class="font-medium underline underline-offset-4">Authorize it on the dashboard</a>
            in a new tab, before or after connecting.
        </p>
    @endunless

    <div class="mt-5 flex gap-3">
        <form method="POST" action="{{ route('passport.authorizations.deny') }}" class="flex-1">
            @csrf
            @method('DELETE')
            <input type="hidden" name="auth_token" value="{{ $authToken }}">

            <button type="submit"
                    class="w-full cursor-pointer rounded-md border border-neutral-300 px-3 py-2 text-sm font-medium hover:bg-neutral-100 dark:border-neutral-700 dark:hover:bg-neutral-800">
                Cancel
            </button>
        </form>

        <form method="POST" action="{{ route('passport.authorizations.approve') }}" class="flex-1">
            @csrf
            <input type="hidden" name="auth_token" value="{{ $authToken }}">

            <button type="submit"
                    class="w-full cursor-pointer rounded-md bg-neutral-900 px-3 py-2 text-sm font-medium text-white hover:bg-neutral-800 dark:bg-white dark:text-neutral-900 dark:hover:bg-neutral-200">
                Connect
            </button>
        </form>
    </div>
</x-layouts.auth>

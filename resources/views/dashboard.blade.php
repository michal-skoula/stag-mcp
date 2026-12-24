@php
    use App\Support\Site;

    $user = auth()->user();
@endphp

<x-layouts.site :title="__('account.title').' · Stagsistent'">
    <div class="wrap max-w-2xl space-y-5 py-10 sm:py-14">
        <div>
            <h1 class="text-4xl">{{ __('account.title') }}</h1>
            <p class="mt-1 text-muted">{{ $user->name }}, {{ $user->email }}</p>
        </div>

        @if ($user->is_demo)
            <p class="rounded-xl bg-marker px-4 py-3 text-ink">{{ __('account.demo') }}</p>
        @else
            <section class="card">
                <livewire:stag-authorization />
            </section>

            @if ($user->stag_token !== null)
                <section class="card">
                    <livewire:onboarding-review />
                </section>
            @endif
        @endif

        <section class="card">
            <h2 class="text-2xl">{{ __('account.assistant.title') }}</h2>
            <p class="mt-1 mb-3 text-muted">{{ __('account.assistant.intro') }}</p>
            <x-site.copy :value="Site::mcpUrl()" :label="__('account.assistant.title')" />
            <p class="mt-3"><a href="{{ Site::route('guides') }}#klienti" class="link">{{ __('account.assistant.guide') }}</a></p>

            <div class="mt-6 border-t border-line pt-5">
                <livewire:oauth-connections />
            </div>
        </section>

        <section class="card space-y-6">
            <livewire:preferences />
            <div class="border-t border-line pt-5">
                <livewire:settings-city />
            </div>
        </section>

        <details class="disclosure card py-1!">
            <summary>{{ __('account.tokens.title') }}</summary>
            <div class="pl-0! text-text!">
                <livewire:mcp-token />
            </div>
        </details>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-quiet">{{ __('account.logout') }}</button>
            </form>
        </div>

        @unless ($user->is_demo)
            <section class="card">
                <livewire:delete-account />
            </section>
        @endunless
    </div>
</x-layouts.site>

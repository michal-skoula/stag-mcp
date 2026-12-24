@php use App\Support\Site; @endphp

<footer class="on-ink">
    <div class="wrap grid gap-8 py-12 sm:grid-cols-[1fr_auto] sm:items-start">
        <div class="max-w-md">
            <p class="flex items-center gap-2.5 font-display text-xl">
                <x-logo />
                Stagsistent
            </p>
            <p class="mt-3 text-cream-soft">{{ __('site.footer.unofficial') }}</p>
        </div>

        <nav aria-label="{{ __('site.footer.label') }}">
            <ul class="grid grid-cols-2 gap-x-10 gap-y-1">
                @foreach ([
                    [__('site.nav.guides'), Site::route('guides')],
                    [__('site.footer.selfhost'), Site::route('self-hosting')],
                    [__('site.nav.privacy'), Site::route('privacy')],
                    [__('site.footer.terms'), Site::route('terms')],
                    [__('site.footer.support'), Site::route('support')],
                    [__('site.footer.source'), config('site.repository_url')],
                ] as [$label, $url])
                    <li><a href="{{ $url }}" class="inline-flex min-h-11 items-center text-cream-soft hover:text-cream">{{ $label }}</a></li>
                @endforeach
            </ul>
        </nav>
    </div>
</footer>

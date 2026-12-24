@php
    use App\Support\Site;

    $links = [
        ['label' => __('site.nav.connect'), 'url' => Site::route('home').'#pripojit'],
        ['label' => __('site.nav.guides'), 'url' => Site::route('guides')],
        ['label' => __('site.nav.chat'), 'url' => Site::route('chat')],
        ['label' => __('site.nav.privacy'), 'url' => Site::route('privacy')],
    ];
@endphp

<header class="on-ink sticky top-0 z-30 border-b border-white/10">
    <div class="wrap flex h-16 items-center gap-6">
        <a href="{{ Site::route('home') }}" class="flex items-center gap-2.5 font-display text-xl">
            <x-logo />
            Stagsistent
        </a>

        <nav class="ml-auto hidden items-center gap-6 lg:flex" aria-label="{{ __('site.nav.main') }}">
            @foreach ($links as $link)
                <a href="{{ $link['url'] }}" class="py-2 text-cream-soft hover:text-cream">{{ $link['label'] }}</a>
            @endforeach
        </nav>

        <div class="ml-auto flex items-center gap-2 lg:ml-2">
            <a href="{{ Site::switchTo(Site::otherLocale()) }}" lang="{{ Site::otherLocale() }}" hreflang="{{ Site::otherLocale() }}"
               class="hidden min-h-11 items-center px-2 text-cream-soft hover:text-cream sm:inline-flex">{{ __('site.switch_to') }}</a>

            @auth
                <a href="{{ route('dashboard') }}" class="btn btn-primary whitespace-nowrap max-sm:hidden">{{ __('site.nav.account') }}</a>
            @else
                <a href="{{ route('login') }}" class="btn btn-quiet whitespace-nowrap max-sm:hidden">{{ __('site.nav.login') }}</a>
            @endauth

            <button type="button" class="btn btn-quiet px-4 lg:hidden" popovertarget="site-menu">{{ __('site.menu') }}</button>
        </div>
    </div>

    <nav id="site-menu" popover class="on-ink fixed inset-x-3 top-18 bottom-auto m-0 ml-auto w-auto max-w-sm rounded-card border border-white/15 p-3 shadow-2xl sm:left-auto sm:w-80"
         aria-label="{{ __('site.nav.main') }}">
        <ul class="flex flex-col">
            @foreach ($links as $link)
                <li><a href="{{ $link['url'] }}" class="block rounded-xl px-4 py-3 hover:bg-ink-raised" data-close-menu>{{ $link['label'] }}</a></li>
            @endforeach
            <li><a href="{{ Site::switchTo(Site::otherLocale()) }}" lang="{{ Site::otherLocale() }}" class="block rounded-xl px-4 py-3 hover:bg-ink-raised">{{ __('site.switch_to') }}</a></li>
            @auth
                <li class="sm:hidden"><a href="{{ route('dashboard') }}" class="block rounded-xl px-4 py-3 hover:bg-ink-raised">{{ __('site.nav.account') }}</a></li>
            @else
                <li class="sm:hidden"><a href="{{ route('login') }}" class="block rounded-xl px-4 py-3 hover:bg-ink-raised">{{ __('site.nav.login') }}</a></li>
                <li><a href="{{ route('register') }}" class="block rounded-xl px-4 py-3 hover:bg-ink-raised">{{ __('site.nav.register') }}</a></li>
            @endauth
        </ul>
    </nav>
</header>

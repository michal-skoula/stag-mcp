@php
    use App\Support\Site;

    $blocks = ['bg-mint', 'bg-sky', 'bg-blush', 'bg-marker'];
@endphp

<x-layouts.site :title="__('home.title')" page="home">
    {{-- Hero: the question and somewhere to ask it. --}}
    <section class="on-ink">
        <div class="wrap grid items-center gap-10 pt-10 pb-14 sm:pt-16 sm:pb-20 lg:grid-cols-[1.05fr_1fr] lg:gap-14">
            <div>
                <h1 class="text-[2.75rem] leading-[1.2] sm:text-6xl sm:leading-[1.18]">{!! __('home.hero.title') !!}</h1>
                <p class="mt-6 max-w-[48ch] text-lg text-cream-soft sm:text-xl">{{ __('home.hero.sub') }}</p>
                <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                    <a href="#pripojit" class="btn btn-primary">{{ __('home.hero.connect') }}</a>
                    <a href="#chat" class="btn btn-quiet lg:hidden">{{ __('home.hero.try') }}</a>
                </div>
            </div>

            <x-chat class="h-[34rem] max-h-[80dvh] min-w-0 scroll-mt-20" />
        </div>
    </section>

    {{-- A week of questions, laid out like a timetable. --}}
    <section class="wrap py-16 sm:py-24">
        <h2 class="text-4xl sm:text-5xl">{{ __('home.questions.title') }}</h2>
        <p class="mt-3 max-w-[56ch] text-muted">{{ __('home.questions.sub') }}</p>

        <div class="mt-10 grid gap-x-3 gap-y-8 sm:grid-cols-2 lg:grid-cols-5">
            @foreach (__('home.questions.days') as $day => [$name, $questions])
                <div>
                    <h3 class="border-b border-line pb-2 text-lg">{{ $name }}</h3>
                    <ul class="mt-3 flex flex-col gap-3">
                        @foreach ($questions as $index => $question)
                            <li>
                                <button type="button" data-ask="{{ $question }}"
                                        class="{{ $blocks[($day + $index) % count($blocks)] }} text-on-block flex w-full cursor-pointer items-start rounded-2xl px-4 py-4 text-left text-lg leading-snug font-semibold transition-transform duration-200 hover:-translate-y-0.5 motion-reduce:transition-none lg:min-h-32">
                                    {{ $question }}
                                </button>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Connecting it. --}}
    <section id="pripojit" class="bg-paper-deep py-16 sm:py-24">
        <div class="wrap">
            <h2 class="text-4xl sm:text-5xl">{{ __('home.connect.title') }}</h2>

            <ol class="mt-10 grid gap-8 md:grid-cols-3">
                @foreach (__('home.connect.steps') as $index => [$step, $text])
                    <li class="border-t-2 border-text pt-4">
                        <h3 class="text-2xl"><span class="mr-2 text-muted">{{ $index + 1 }}.</span>{{ $step }}</h3>
                        <p class="mt-2 text-muted">{{ $text }}</p>
                        @if ($index === 0)
                            @guest
                                <a href="{{ route('register') }}" class="btn btn-ink mt-4">{{ __('site.nav.register') }}</a>
                            @else
                                <a href="{{ route('dashboard') }}" class="btn btn-ink mt-4">{{ __('site.nav.account') }}</a>
                            @endguest
                        @endif
                    </li>
                @endforeach
            </ol>

            <div class="mt-12">
                <p class="label">{{ __('home.connect.url') }}</p>
                <x-site.copy :value="Site::mcpUrl()" :label="__('home.connect.url')" class="max-w-2xl" />
            </div>

            <div class="mt-10 grid gap-6 lg:grid-cols-2">
                @foreach ([['Claude', 'claude'], ['ChatGPT', 'chatgpt']] as [$client, $key])
                    <article class="card">
                        <h3 class="text-3xl">{{ $client }}</h3>
                        <ol class="mt-4 list-decimal space-y-2 pl-5">
                            @foreach (__("home.connect.{$key}") as $line)
                                <li>{{ $line }}</li>
                            @endforeach
                        </ol>
                        <p class="mt-4 text-sm text-muted">{{ __("home.connect.{$key}_note") }}</p>
                    </article>
                @endforeach
            </div>

            <p class="mt-8">{{ __('home.connect.other') }} <a href="{{ Site::route('guides') }}#klienti" class="link">{{ __('home.connect.other_link') }}</a></p>
        </div>
    </section>

    {{-- What happens to your data. --}}
    <section class="on-ink py-16 sm:py-24">
        <div class="wrap">
            <h2 class="text-4xl sm:text-5xl">{{ __('home.safety.title') }}</h2>

            <div class="mt-10 grid gap-x-12 gap-y-10 md:grid-cols-2">
                @foreach (__('home.safety.items') as [$heading, $text])
                    <div>
                        <h3 class="border-t-2 border-marker pt-4 text-2xl">{{ $heading }}</h3>
                        <p class="mt-3 max-w-[52ch] text-cream-soft">{{ $text }}</p>
                    </div>
                @endforeach
            </div>

            <a href="{{ Site::route('privacy') }}" class="btn btn-quiet mt-12">{{ __('home.safety.more') }}</a>
        </div>
    </section>

    {{-- Questions people ask. --}}
    <section class="wrap py-16 sm:py-24">
        <div class="mx-auto max-w-3xl">
            <h2 class="text-4xl sm:text-5xl">{{ __('home.faq.title') }}</h2>
            <div class="mt-8">
                @foreach (__('home.faq.items') as [$question, $answer])
                    <details class="disclosure" name="faq">
                        <summary>{{ $question }}</summary>
                        <div><p>{{ $answer }}</p></div>
                    </details>
                @endforeach
            </div>
        </div>
    </section>
</x-layouts.site>

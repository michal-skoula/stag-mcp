@props(['title', 'page', 'lead' => null, 'contents' => []])

{{-- Long reading: a narrow column with the table of contents beside it. --}}
<x-layouts.site :title="$title.' · Stagsistent'" :description="$lead" :page="$page">
    <div class="wrap grid gap-x-16 py-12 sm:py-16 lg:grid-cols-[minmax(0,44rem)_14rem]">
        <article class="prose min-w-0">
            <h1 class="text-4xl sm:text-5xl">{{ $title }}</h1>
            @if ($lead)
                <p class="mt-4 text-xl leading-relaxed text-muted">{{ $lead }}</p>
            @endif

            {{ $slot }}
        </article>

        @if ($contents !== [])
            <nav class="order-first mb-8 lg:order-none lg:mb-0" aria-label="{{ app()->getLocale() === 'en' ? 'On this page' : 'Na této stránce' }}">
                <ul class="flex flex-wrap gap-x-4 gap-y-1 text-[0.95rem] lg:sticky lg:top-24 lg:flex-col lg:gap-1">
                    @foreach ($contents as $anchor => $label)
                        <li><a href="#{{ $anchor }}" class="inline-block py-1.5 text-muted hover:text-text">{{ $label }}</a></li>
                    @endforeach
                </ul>
            </nav>
        @endif
    </div>
</x-layouts.site>

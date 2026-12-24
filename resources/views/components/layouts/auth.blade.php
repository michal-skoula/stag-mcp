@props(['title' => null])

{{-- A single centred card: sign-in, consent and the STAG return pages. --}}
<x-layouts.site :title="$title ? $title.' · Stagsistent' : 'Stagsistent'">
    <div class="wrap max-w-md py-12 sm:py-16">
        @if ($title)
            <h1 class="text-3xl sm:text-4xl">{{ $title }}</h1>
        @endif

        <div class="card mt-6">
            {{ $slot }}
        </div>
    </div>
</x-layouts.site>

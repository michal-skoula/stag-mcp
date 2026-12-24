@props(['prompts'])

{{-- Example questions to copy into an assistant, or try in the website chat. --}}
<ul class="not-prose mb-5 divide-y divide-line border-y border-line">
    @foreach ($prompts as $prompt)
        <li class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 py-2.5">
            <span class="min-w-0 flex-1 basis-64">{{ $prompt }}</span>
            <span class="flex shrink-0 gap-3 text-[0.95rem]">
                <button type="button" class="link min-h-11 cursor-pointer" data-copy="{{ $prompt }}" data-copied="{{ __('site.copied') }}">{{ __('site.copy') }}</button>
                <a href="{{ \App\Support\Site::route('chat') }}?q={{ rawurlencode($prompt) }}" class="link inline-flex min-h-11 items-center">{{ app()->getLocale() === 'en' ? 'Try' : 'Zkusit' }}</a>
            </span>
        </li>
    @endforeach
</ul>

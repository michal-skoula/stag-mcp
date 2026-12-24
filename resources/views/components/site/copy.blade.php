@props(['value', 'label'])

<div {{ $attributes->merge(['class' => 'flex items-stretch gap-2']) }}>
    <code class="field min-w-0 flex-1 overflow-x-auto font-mono text-[0.95rem] whitespace-nowrap" aria-label="{{ $label }}">{{ $value }}</code>
    <button type="button" class="btn btn-ink shrink-0" data-copy="{{ $value }}" data-copied="{{ __('site.copied') }}">
        {{ __('site.copy') }}
    </button>
</div>

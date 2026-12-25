@props(['code', 'label' => null])

{{-- A command or config block with a copy button. --}}
<div class="mb-5">
    <div class="mb-1.5 flex items-center justify-between gap-3">
        <span class="text-sm text-muted">{{ $label }}</span>
        <button type="button" class="link cursor-pointer text-sm" data-copy="{{ $code }}" data-copied="{{ __('site.copied') }}">{{ __('site.copy') }}</button>
    </div>
    <pre class="mb-0!"><code>{{ $code }}</code></pre>
</div>

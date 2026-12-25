@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null])

{{-- One labelled input with its error underneath. --}}
<div>
    <label for="{{ $name }}" class="label">{{ $label }}</label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ $value }}"
           @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror
           {{ $attributes->merge(['class' => 'field']) }}>
    @if ($hint)
        <p class="mt-1 text-sm text-muted">{{ $hint }}</p>
    @endif
    @error($name)
        <p id="{{ $name }}-error" class="mt-1 text-sm text-danger">{{ $message }}</p>
    @enderror
</div>

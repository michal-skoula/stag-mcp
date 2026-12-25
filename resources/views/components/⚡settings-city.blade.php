<?php

use App\Models\User;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component
{
    public ?string $city = null;

    public bool $saved = false;

    public function mount(): void
    {
        $this->city = $this->user()->preferences?->city;
    }

    /** The review above writes the same preference. */
    #[On('city-saved')]
    public function refreshCity(): void
    {
        $this->city = $this->user()->unsetRelation('preferences')->preferences?->city;
    }

    public function save(): void
    {
        $validated = $this->validate([
            'city' => ['nullable', 'string', 'max:255'],
        ]);

        $this->user()->preferences()->updateOrCreate([], $validated);

        $this->saved = true;
    }

    private function user(): User
    {
        return auth()->user();
    }
};
?>

<div>
    <h3 class="text-xl">{{ __('account.city.title') }}</h3>
    <p class="mt-1 mb-3 text-muted">{{ __('account.city.intro') }}</p>

    <form wire:submit="save" class="flex gap-2">
        <label for="city" class="sr-only">{{ __('account.city.title') }}</label>
        <input wire:model="city" id="city" type="text" list="cities" placeholder="Plzeň" class="field">
        <datalist id="cities">
            @foreach (\App\Mcp\Enums\City::values() as $value)
                <option value="{{ $value }}"></option>
            @endforeach
        </datalist>
        <button type="submit" class="btn btn-ink shrink-0">{{ __('account.city.save') }}</button>
    </form>

    @error('city')
        <p class="mt-2 text-sm text-danger">{{ $message }}</p>
    @enderror

    @if ($saved)
        <p class="mt-2 text-sm text-success" role="status">{{ __('account.city.saved') }}</p>
    @endif
</div>

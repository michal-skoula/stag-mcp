<?php

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    /** @var string Label for the client this token belongs to, e.g. "Claude Code". */
    public string $name = '';

    /** @var string|null Plaintext token, held only for the render that follows minting. */
    public ?string $plainTextToken = null;

    public function generate(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $this->plainTextToken = $this->user()->createToken($validated['name'])->plainTextToken;
        $this->name = '';

        unset($this->tokens);
    }

    /**
     * Scoped to the current user's tokens so an id from elsewhere cannot revoke them.
     */
    public function revoke(int $tokenId): void
    {
        $this->user()->tokens()->whereKey($tokenId)->delete();

        $this->plainTextToken = null;

        unset($this->tokens);
    }

    /**
     * @return Collection<int, \Laravel\Sanctum\PersonalAccessToken>
     */
    #[Computed]
    public function tokens(): Collection
    {
        return $this->user()->tokens()->latest()->get();
    }

    private function user(): User
    {
        return auth()->user();
    }
};
?>

<div>
    <p class="mb-3 text-muted">{{ __('account.tokens.intro') }}</p>

    @if ($plainTextToken)
        <div class="mb-4 rounded-xl border border-line p-3">
            <p class="mb-2 text-sm font-semibold">{{ __('account.tokens.once') }}</p>
            <x-site.copy :value="$plainTextToken" :label="__('account.tokens.title')" />
        </div>
    @endif

    <form wire:submit="generate" class="mb-3 flex gap-2">
        <label for="token-name" class="sr-only">{{ __('account.tokens.name') }}</label>
        <input wire:model="name" id="token-name" type="text" placeholder="{{ __('account.tokens.name') }}" class="field">
        <button type="submit" class="btn btn-ink shrink-0">{{ __('account.tokens.generate') }}</button>
    </form>

    @error('name')
        <p class="mb-3 text-sm text-danger">{{ $message }}</p>
    @enderror

    @if ($this->tokens->isNotEmpty())
        <ul class="divide-y divide-line border-t border-line">
            @foreach ($this->tokens as $token)
                <li wire:key="token-{{ $token->id }}" class="flex items-center justify-between gap-3 py-2">
                    <div class="min-w-0">
                        <p class="truncate font-semibold">{{ $token->name }}</p>
                        <p class="text-sm text-muted">
                            {{ $token->last_used_at ? __('account.tokens.last_used', ['when' => $token->last_used_at->locale(app()->getLocale())->diffForHumans()]) : __('account.tokens.never') }}
                        </p>
                    </div>

                    <button wire:click="revoke({{ $token->id }})" type="button" class="btn btn-quiet shrink-0">{{ __('account.tokens.revoke') }}</button>
                </li>
            @endforeach
        </ul>
    @endif
</div>

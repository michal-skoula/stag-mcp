<?php

use App\Exceptions\StagException;
use App\Models\User;
use App\Services\Preferences\UserSettings;
use App\Services\Stag\StagClientFactory;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public string $language = 'cs';

    public string $role = UserSettings::AUTOMATIC_ROLE;

    public bool $saved = false;

    public function mount(): void
    {
        $preferences = $this->user()->preferences;
        $this->language = $preferences?->language ?? 'cs';
        $this->role = $preferences?->stag_role ?? UserSettings::AUTOMATIC_ROLE;
    }

    /**
     * The account's STAG roles, or null without a usable ticket.
     *
     * @return list<array<string, mixed>>|null
     */
    #[Computed]
    public function roles(): ?array
    {
        if (! $this->user()->hasValidStagToken()) {
            return null;
        }

        try {
            return app(UserSettings::class)->roles($this->user(), app(StagClientFactory::class)->for($this->user()));
        } catch (StagException) {
            return null;
        }
    }

    public function save(UserSettings $settings, StagClientFactory $clients): void
    {
        $this->validate(['language' => ['required', 'in:cs,en'], 'role' => ['required', 'string', 'max:100']]);

        $current = $this->user()->preferences?->stag_role ?? UserSettings::AUTOMATIC_ROLE;

        if ($this->role !== $current) {
            try {
                $settings->chooseRole($this->user(), $this->role, $clients->for($this->user()));
            } catch (InvalidArgumentException|StagException $e) {
                $this->addError('role', $e->getMessage());

                return;
            }
        }

        $settings->setLanguage($this->user(), $this->language);
        $this->saved = true;
    }

    private function user(): User
    {
        return auth()->user();
    }
};
?>

<div>
    <h3 class="text-xl">{{ __('account.preferences.title') }}</h3>

    <form wire:submit="save" class="mt-3 space-y-4">
        <div>
            <label for="language" class="label">{{ __('account.preferences.language') }}</label>
            <select wire:model="language" id="language" class="field">
                <option value="cs">Čeština</option>
                <option value="en">English</option>
            </select>
        </div>

        <div>
            <label for="role" class="label">{{ __('account.preferences.role') }}</label>
            @if ($this->roles === null)
                <p class="text-muted">{{ __('account.preferences.role_unavailable') }}</p>
            @else
                <select wire:model="role" id="role" class="field">
                    <option value="auto">{{ __('account.preferences.role_auto') }}</option>
                    @foreach ($this->roles as $option)
                        <option value="{{ $option['user_name'] }}">{{ implode(', ', array_filter([$option['role_name'], $option['faculty'] ?? $option['department'], $option['user_name']])) }}</option>
                    @endforeach
                </select>
                <p class="mt-1 text-sm text-muted">{{ __('account.preferences.role_hint') }}</p>
            @endif
            @error('role')
                <p class="mt-1 text-sm text-danger">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" class="btn btn-ink">{{ __('account.preferences.save') }}</button>

        @if ($saved)
            <p class="text-sm text-success" role="status">{{ __('account.preferences.saved') }}</p>
        @endif
    </form>
</div>

<?php

use App\Models\User;
use App\Services\Accounts\DeleteAccount;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

new class extends Component
{
    public string $password = '';

    public function delete(DeleteAccount $delete): void
    {
        /* The password check is a guessing target like the login form. */
        if (RateLimiter::tooManyAttempts($key = 'delete-account:'.auth()->id(), 5)) {
            $this->addError('password', __('auth.throttle', ['seconds' => RateLimiter::availableIn($key)]));

            return;
        }

        RateLimiter::hit($key, 60);

        $this->validate(['password' => ['required', 'current_password:web']]);

        /** @var User $user */
        $user = auth()->user();

        Auth::guard('web')->logout();
        $delete($user);

        session()->invalidate();
        session()->regenerateToken();

        $this->redirect('/');
    }
};
?>

<div>
    <h2 class="text-2xl">{{ __('account.delete.title') }}</h2>
    <p class="mt-1 mb-3 text-muted">{{ __('account.delete.intro') }}</p>

    <form wire:submit="delete" class="flex flex-col gap-2 sm:flex-row">
        <label for="delete-password" class="sr-only">{{ __('account.delete.password') }}</label>
        <input wire:model="password" id="delete-password" type="password" autocomplete="current-password" placeholder="{{ __('account.delete.password') }}" class="field">
        <button type="submit" class="btn btn-quiet shrink-0 text-danger!">{{ __('account.delete.confirm') }}</button>
    </form>
    @error('password')
        <p class="mt-2 text-sm text-danger">{{ $message }}</p>
    @enderror
</div>

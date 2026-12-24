<?php

use App\Clients\StagHttpClient;
use App\Models\User;
use Illuminate\Support\Str;
use Livewire\Component;

new class extends Component
{
    /** @var bool Only support the primary login method set by STAG admins. */
    protected const bool MAIN_LOGIN_METHOD_ONLY = true;

    /** @var bool URL Parameter flag for longer-lived token (ticket). */
    public bool $longLivedToken = true;

    /**
     * STAG sends the browser back to the callback with the ticket appended, so
     * the callback URL carries a one-time value only this browser knows.
     * Without it anyone could link their ticket into someone else's account by
     * getting them to open a link.
     */
    public function stagUrl(string $state): string
    {
        $callback = route('stag.authorize', array_filter(['state' => $state, 'long' => $this->longLivedToken ? 1 : null]));

        $url = StagHttpClient::loginUrl().'?originalURL='.urlencode($callback);

        if ($this->longLivedToken) {
            $url .= '&longTicket=1';
        }

        if (self::MAIN_LOGIN_METHOD_ONLY) {
            $url .= '&onlyMainLoginMethod=1';
        }

        return $url;
    }

    public function connect(): void
    {
        $state = Str::random(40);
        session()->put('stag_state', $state);

        $this->redirect($this->stagUrl($state));
    }

    public function disconnect(): void
    {
        $this->user()->update(['stag_token' => null, 'stag_token_valid_until' => null]);

        $this->redirectRoute('dashboard');
    }

    private function user(): User
    {
        return auth()->user();
    }
};
?>

<div>
    @php $user = auth()->user(); @endphp

    <h2 class="text-2xl">{{ __('account.stag.title') }}</h2>

    <p class="mt-1">
        @if ($user->hasValidStagToken())
            <span class="font-semibold text-success">{{ $user->stag_token_valid_until ? __('account.stag.connected_until', ['date' => $user->stag_token_valid_until->timezone('Europe/Prague')->translatedFormat('j. n. Y H:i')]) : __('account.stag.connected_until', ['date' => '?']) }}</span>
        @elseif ($user->stag_token !== null)
            <span class="font-semibold text-danger">{{ __('account.stag.expired') }}</span>
        @else
            <span class="font-semibold">{{ __('account.stag.missing') }}</span>
        @endif
    </p>
    <p class="mt-1 text-muted">{{ __('account.stag.intro') }}</p>

    <form wire:submit="connect" class="mt-4">
        <label for="longLivedToken" class="mb-3 flex min-h-11 items-center gap-2.5">
            <input wire:model="longLivedToken" id="longLivedToken" type="checkbox" class="size-5 shrink-0">
            {{ __('account.stag.long') }}
        </label>

        <div class="flex flex-wrap gap-3">
            <button type="submit" class="btn {{ $user->hasValidStagToken() ? 'btn-quiet' : 'btn-ink' }}">
                {{ $user->stag_token === null ? __('account.stag.connect') : __('account.stag.reconnect') }}
            </button>
            @if ($user->stag_token !== null)
                <button type="button" wire:click="disconnect" class="btn btn-quiet">{{ __('account.stag.disconnect') }}</button>
            @endif
        </div>
    </form>
</div>

<?php

use App\Models\User;
use Illuminate\Support\Collection;
use Laravel\Passport\Passport;
use Laravel\Passport\Token;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    /**
     * Revokes every token the client holds for the current user, refresh tokens
     * included, so it cannot quietly renew. The client has to go through the
     * consent screen again to reconnect.
     *
     * Scoped to the current user's tokens so a client id alone cannot revoke
     * someone else's connection.
     */
    public function disconnect(string $clientId): void
    {
        $tokenIds = $this->user()->oauthAccessTokens()
            ->where('client_id', $clientId)
            ->pluck('id');

        Passport::token()->newQuery()->whereKey($tokenIds)->update(['revoked' => true]);
        Passport::refreshToken()->newQuery()->whereIn('access_token_id', $tokenIds)->update(['revoked' => true]);

        unset($this->connections);
    }

    /**
     * Clients that can still reach the server as this user, one row each.
     *
     * A refresh revokes the old access token, so the unrevoked ones are the live
     * grants. An expired access token still counts while its refresh token lives.
     *
     * @return Collection<int, array{client_id: string, name: string, connected_at: \Illuminate\Support\Carbon}>
     */
    #[Computed]
    public function connections(): Collection
    {
        return $this->user()->oauthAccessTokens()
            ->where('revoked', false)
            ->with(['client', 'refreshToken'])
            ->latest()
            ->get()
            ->filter(fn (Token $token): bool => $token->client !== null && $this->isLive($token))
            ->unique('client_id')
            ->map(fn (Token $token): array => [
                'client_id' => $token->client_id,
                'name' => $token->client->name,
                'connected_at' => $token->created_at,
            ])
            ->values();
    }

    private function isLive(Token $token): bool
    {
        if ($token->expires_at?->isFuture()) {
            return true;
        }

        $refreshToken = $token->refreshToken;

        return $refreshToken !== null && ! $refreshToken->revoked && $refreshToken->expires_at?->isFuture();
    }

    private function user(): User
    {
        return auth()->user();
    }
};
?>

<div>
    <h2 class="mb-0.5 text-sm font-bold">Connected apps</h2>
    <p class="mb-3 text-sm text-neutral-700 dark:text-neutral-300">
        Clients that signed in through OAuth, like Claude.ai or ChatGPT. Add the server to one with
        <code class="text-xs">{{ route('mcp.stag') }}</code> as its URL.
    </p>

    @if ($this->connections->isEmpty())
        <p class="text-sm text-neutral-600 dark:text-neutral-400">None yet.</p>
    @else
        <ul class="divide-y divide-neutral-200 border-t border-neutral-200 dark:divide-neutral-800 dark:border-neutral-800">
            @foreach ($this->connections as $connection)
                <li wire:key="oauth-{{ $connection['client_id'] }}" class="flex items-center justify-between gap-3 py-2">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-medium">{{ $connection['name'] }}</p>
                        <p class="text-xs text-neutral-600 dark:text-neutral-400">
                            Last signed in {{ $connection['connected_at']->diffForHumans() }}
                        </p>
                    </div>

                    <button
                        wire:click="disconnect('{{ $connection['client_id'] }}')"
                        type="button"
                        class="shrink-0 cursor-pointer text-sm underline"
                    >Disconnect</button>
                </li>
            @endforeach
        </ul>
    @endif
</div>

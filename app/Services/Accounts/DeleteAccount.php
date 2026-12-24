<?php

namespace App\Services\Accounts;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Laravel\Passport\Passport;

/**
 * Removes a user and everything that lets anything act as them. Preferences
 * and onboarding answers cascade; telemetry and issue reports stay, with the
 * user id set to null.
 */
class DeleteAccount
{
    public function __invoke(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $accessTokens = $user->oauthAccessTokens()->pluck('id');

            Passport::refreshToken()->newQuery()->whereIn('access_token_id', $accessTokens)->delete();
            $user->oauthAccessTokens()->delete();
            Passport::authCode()->newQuery()->where('user_id', $user->id)->delete();
            $user->tokens()->delete();
            DB::table('sessions')->where('user_id', $user->id)->delete();

            $user->delete();
        });

        Cache::forget("demo_state:{$user->id}:registered");
    }
}

<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passport\Passport;
use Laravel\Passport\Token;
use Laravel\Sanctum\HasApiTokens;

/**
 * Sanctum's HasApiTokens serves the personal MCP tokens. Passport's trait of the
 * same name cannot sit beside it (both declare $accessToken, with different
 * types), and the Passport guard only needs withAccessToken(), which Sanctum's
 * untyped version already accepts. OAuth tokens are reached through
 * oauthAccessTokens() instead of Passport's tokens().
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable // implements MustVerifyEmail
{
    protected $fillable = [
        'name',
        'email',
        'email_verified_at',
        'password',
        'remember_token',
        'stag_token',
        'stag_token_valid_until',
    ];

    use HasApiTokens;

    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use Notifiable;

    /**
     * Whether this user holds a STAG token we believe is still usable.
     *
     * STAG never reports a ticket's expiry, so stag_token_valid_until is our own
     * estimate from the login flow. A null estimate is treated as still valid and
     * left for STAG to reject.
     */
    public function hasValidStagToken(): bool
    {
        /* The demo account answers from fixtures, so there is no ticket to lapse. */
        if ($this->is_demo) {
            return true;
        }

        if (blank($this->stag_token)) {
            return false;
        }

        return $this->stag_token_valid_until === null || $this->stag_token_valid_until->isFuture();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_demo' => 'boolean',
            'stag_token' => 'encrypted',
            'stag_token_valid_until' => 'datetime',
        ];
    }

    public function preferences(): HasOne
    {
        return $this->hasOne(UserPreferences::class);
    }

    public function onboardingSuggestion(): HasOne
    {
        return $this->hasOne(OnboardingSuggestion::class);
    }

    /**
     * Access tokens issued to OAuth clients (Claude.ai, ChatGPT and so on) on this
     * user's behalf. Personal tokens from the dashboard live in tokens().
     *
     * @return HasMany<Token, $this>
     */
    public function oauthAccessTokens(): HasMany
    {
        return $this->hasMany(Passport::tokenModel(), 'user_id');
    }
}

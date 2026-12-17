<?php

use App\Models\User;
use Illuminate\Support\Str;
use Laravel\Passport\Client;
use Laravel\Passport\Passport;
use Laravel\Passport\Token;
use Livewire\Livewire;

/**
 * Writes the rows Passport leaves behind after a client completes the flow:
 * an access token and the refresh token that renews it.
 */
function grantOAuthAccess(User $user, Client $client, array $accessToken = [], array $refreshToken = []): Token
{
    $token = Passport::token()->forceCreate([
        'id' => Str::random(80),
        'user_id' => $user->id,
        'client_id' => $client->id,
        'scopes' => ['mcp:use'],
        'revoked' => false,
        'expires_at' => now()->addDay(),
        ...$accessToken,
    ]);

    Passport::refreshToken()->forceCreate([
        'id' => Str::random(80),
        'access_token_id' => $token->id,
        'revoked' => false,
        'expires_at' => now()->addDays(90),
        ...$refreshToken,
    ]);

    return $token;
}

function oauthClient(string $name): Client
{
    return Passport::client()->forceCreate([
        'name' => $name,
        'secret' => null,
        'provider' => null,
        'redirect_uris' => ['https://client.example.com/callback'],
        'grant_types' => ['authorization_code', 'refresh_token'],
        'revoked' => false,
    ]);
}

it('lists each connected client once', function () {
    $user = User::factory()->create();
    $exampleAgent = oauthClient('Example Agent');
    grantOAuthAccess($user, $exampleAgent);
    grantOAuthAccess($user, $exampleAgent);
    grantOAuthAccess($user, oauthClient('Other Agent'));

    $connections = Livewire::actingAs($user)
        ->test('oauth-connections')
        ->assertSee('Example Agent')
        ->assertSee('Other Agent')
        ->get('connections');

    expect($connections)->toHaveCount(2);
});

it('keeps a client listed while its refresh token can renew an expired access token', function () {
    $user = User::factory()->create();
    grantOAuthAccess($user, oauthClient('Example Agent'), accessToken: ['expires_at' => now()->subHour()]);

    Livewire::actingAs($user)
        ->test('oauth-connections')
        ->assertSee('Example Agent');
});

it('leaves out clients that can no longer reach the server', function (array $accessToken, array $refreshToken) {
    $user = User::factory()->create();
    grantOAuthAccess($user, oauthClient('Example Agent'), $accessToken, $refreshToken);

    Livewire::actingAs($user)
        ->test('oauth-connections')
        ->assertDontSee('Example Agent')
        ->assertSee('None yet.');
})->with([
    'revoked access token' => [['revoked' => true], []],
    'expired access and refresh tokens' => [['expires_at' => now()->subHour()], ['expires_at' => now()->subHour()]],
    'expired access token, revoked refresh token' => [['expires_at' => now()->subHour()], ['revoked' => true]],
]);

it('does not list another user\'s connections', function () {
    grantOAuthAccess(User::factory()->create(), oauthClient('Example Agent'));

    Livewire::actingAs(User::factory()->create())
        ->test('oauth-connections')
        ->assertDontSee('Example Agent');
});

it('revokes the access and refresh tokens of the disconnected client only', function () {
    $user = User::factory()->create();
    $exampleAgent = oauthClient('Example Agent');
    $disconnected = grantOAuthAccess($user, $exampleAgent);
    $kept = grantOAuthAccess($user, oauthClient('Other Agent'));

    Livewire::actingAs($user)
        ->test('oauth-connections')
        ->call('disconnect', $exampleAgent->id)
        ->assertDontSee('Example Agent')
        ->assertSee('Other Agent');

    expect($disconnected->fresh()->revoked)->toBeTrue()
        ->and($disconnected->refreshToken()->first()->revoked)->toBeTrue()
        ->and($kept->fresh()->revoked)->toBeFalse()
        ->and($kept->refreshToken()->first()->revoked)->toBeFalse();
});

it('cannot disconnect a client from another user\'s account', function () {
    $other = User::factory()->create();
    $exampleAgent = oauthClient('Example Agent');
    $token = grantOAuthAccess($other, $exampleAgent);

    Livewire::actingAs(User::factory()->create())
        ->test('oauth-connections')
        ->call('disconnect', $exampleAgent->id);

    expect($token->fresh()->revoked)->toBeFalse()
        ->and($token->refreshToken()->first()->revoked)->toBeFalse();
});

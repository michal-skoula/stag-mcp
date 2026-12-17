<?php

use App\Models\User;
use Illuminate\Support\Str;

/**
 * The OAuth flow an MCP client like Claude.ai runs on its own: discover the
 * authorization server from the 401, register itself, send the user through the
 * consent screen, swap the code for tokens and call the server with them.
 */
const CLIENT_REDIRECT_URI = 'https://client.example.com/callback';

function mcpInitialize(): array
{
    return [
        'jsonrpc' => '2.0',
        'id' => 1,
        'method' => 'initialize',
        'params' => [
            'protocolVersion' => '2025-06-18',
            'capabilities' => [],
            'clientInfo' => ['name' => 'pest', 'version' => '1.0'],
        ],
    ];
}

/**
 * @return array{verifier: string, challenge: string}
 */
function pkcePair(): array
{
    $verifier = Str::random(64);

    return [
        'verifier' => $verifier,
        'challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
    ];
}

function registerOAuthClient(string $name = 'Claude'): string
{
    return test()->postJson('/oauth/register', [
        'client_name' => $name,
        'redirect_uris' => [CLIENT_REDIRECT_URI],
    ])->assertCreated()->json('client_id');
}

/**
 * @param  array{verifier: string, challenge: string}  $pkce
 */
function authorizeUrl(string $clientId, array $pkce): string
{
    return '/oauth/authorize?'.http_build_query([
        'client_id' => $clientId,
        'redirect_uri' => CLIENT_REDIRECT_URI,
        'response_type' => 'code',
        'scope' => 'mcp:use',
        'state' => 'xyz',
        'code_challenge' => $pkce['challenge'],
        'code_challenge_method' => 'S256',
    ]);
}

/**
 * Runs the consent screen and token exchange as $user. Signs the session out
 * afterwards, so the next request authenticates by its bearer token alone.
 *
 * @return array{access_token: string, refresh_token: string}
 */
function connectOAuthClient(User $user, string $clientId): array
{
    $pkce = pkcePair();

    $consent = test()->actingAs($user)->get(authorizeUrl($clientId, $pkce))->assertOk();

    $redirect = test()->post(route('passport.authorizations.approve'), [
        'auth_token' => $consent->viewData('authToken'),
    ])->assertRedirect()->headers->get('Location');

    parse_str((string) parse_url($redirect, PHP_URL_QUERY), $query);

    $tokens = test()->postJson('/oauth/token', [
        'grant_type' => 'authorization_code',
        'client_id' => $clientId,
        'redirect_uri' => CLIENT_REDIRECT_URI,
        'code_verifier' => $pkce['verifier'],
        'code' => $query['code'],
    ])->assertOk()->json();

    auth()->forgetGuards();

    return $tokens;
}

it('publishes protected resource metadata for the MCP endpoint', function () {
    $this->getJson('/.well-known/oauth-protected-resource/mcp/stag')
        ->assertOk()
        ->assertJson([
            'resource' => url('/mcp/stag'),
            'authorization_servers' => [url('/')],
            'scopes_supported' => ['mcp:use'],
        ]);
});

it('publishes authorization server metadata pointing at Passport', function () {
    $this->getJson('/.well-known/oauth-authorization-server')
        ->assertOk()
        ->assertJson([
            'authorization_endpoint' => route('passport.authorizations.authorize'),
            'token_endpoint' => route('passport.token'),
            'registration_endpoint' => url('/oauth/register'),
            'code_challenge_methods_supported' => ['S256'],
        ]);
});

it('registers a public client with the MCP scope', function () {
    $this->postJson('/oauth/register', [
        'client_name' => 'Claude',
        'redirect_uris' => [CLIENT_REDIRECT_URI],
    ])
        ->assertCreated()
        ->assertJson([
            'redirect_uris' => [CLIENT_REDIRECT_URI],
            'scope' => 'mcp:use',
            'token_endpoint_auth_method' => 'none',
        ]);
});

it('sends a signed-out user to the login page before the consent screen', function () {
    $clientId = registerOAuthClient();

    $this->get(authorizeUrl($clientId, pkcePair()))
        ->assertRedirect(route('login'));
});

it('names the client and where it will redirect on the consent screen', function () {
    $clientId = registerOAuthClient('Claude');

    $this->actingAs(User::factory()->withStagToken()->create(['email' => 'jana@example.com']))
        ->get(authorizeUrl($clientId, pkcePair()))
        ->assertOk()
        ->assertSee('Connect Claude')
        ->assertSee('client.example.com')
        ->assertSee('jana@example.com')
        ->assertDontSee('IS-STAG is not authorized');
});

it('warns on the consent screen when the user has not authorized STAG', function () {
    $clientId = registerOAuthClient();

    $this->actingAs(User::factory()->create())
        ->get(authorizeUrl($clientId, pkcePair()))
        ->assertOk()
        ->assertSee('IS-STAG is not authorized for your account yet');
});

it('escapes a self-registered client name on the consent screen', function () {
    $clientId = registerOAuthClient('<script>alert(1)</script>');

    $this->actingAs(User::factory()->create())
        ->get(authorizeUrl($clientId, pkcePair()))
        ->assertOk()
        ->assertSee('&lt;script&gt;', escape: false)
        ->assertDontSee('<script>alert(1)</script>', escape: false);
});

it('accepts an access token from the OAuth flow and resolves its user', function () {
    $user = User::factory()->create();
    $tokens = connectOAuthClient($user, registerOAuthClient());

    $this->withToken($tokens['access_token'])
        ->postJson(route('mcp.stag'), mcpInitialize())
        ->assertOk();

    expect(auth()->user()->is($user))->toBeTrue();
});

it('issues a working access token from a refresh token', function () {
    $clientId = registerOAuthClient();
    $tokens = connectOAuthClient(User::factory()->create(), $clientId);

    $refreshed = $this->postJson('/oauth/token', [
        'grant_type' => 'refresh_token',
        'client_id' => $clientId,
        'refresh_token' => $tokens['refresh_token'],
    ])->assertOk()->json();

    auth()->forgetGuards();

    $this->withToken($refreshed['access_token'])
        ->postJson(route('mcp.stag'), mcpInitialize())
        ->assertOk();
});

it('issues access tokens that expire after a day and refresh tokens that last 90 days', function () {
    $user = User::factory()->create();
    $tokens = connectOAuthClient($user, registerOAuthClient());

    /*
     * league/oauth2-server checks a JWT's expiry against the system clock, which
     * travel() does not move, so the lifetimes are read off what was issued.
     */
    $accessToken = $user->oauthAccessTokens()->with('refreshToken')->sole();

    expect($tokens['expires_in'])->toBeBetween(86_390, 86_400)
        ->and($accessToken->expires_at->diffInHours($accessToken->created_at, absolute: true))->toEqualWithDelta(24, 0.01)
        ->and($accessToken->refreshToken->expires_at->diffInDays($accessToken->created_at, absolute: true))->toEqualWithDelta(90, 0.01);
});

it('rejects an OAuth access token once it is revoked', function () {
    $user = User::factory()->create();
    $tokens = connectOAuthClient($user, registerOAuthClient());

    $user->oauthAccessTokens()->update(['revoked' => true]);

    $this->withToken($tokens['access_token'])
        ->postJson(route('mcp.stag'), mcpInitialize())
        ->assertUnauthorized();
});

it('records tool calls made over OAuth against the user', function () {
    config(['telemetry.enabled' => true]);
    $user = User::factory()->create();
    $tokens = connectOAuthClient($user, registerOAuthClient());

    $this->withToken($tokens['access_token'])
        ->postJson(route('mcp.stag'), [
            'jsonrpc' => '2.0',
            'id' => 2,
            'method' => 'tools/call',
            'params' => ['name' => 'list-notifications', 'arguments' => []],
        ])
        ->assertOk()
        ->assertJsonPath('result.isError', true);

    $this->assertDatabaseHas('tool_calls', ['user_id' => $user->id, 'tool' => 'list-notifications']);
});

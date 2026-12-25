<?php

/*
 * The OAuth discovery document carries absolute URLs, so a proxied request the
 * app takes for plain HTTP would send clients to http:// addresses.
 */
$discover = fn () => test()
    ->withHeaders(['X-Forwarded-Proto' => 'https', 'X-Forwarded-Host' => 'stag.example.com'])
    ->getJson('/.well-known/oauth-protected-resource/mcp/stag')
    ->assertOk()
    ->json('resource');

/* Loads the config file the way a boot with this TRUSTED_PROXIES would. */
$trust = function (?string $proxies): void {
    $_SERVER['TRUSTED_PROXIES'] = $proxies;
    config(['trustedproxy' => require config_path('trustedproxy.php')]);
};

afterEach(function (): void {
    unset($_SERVER['TRUSTED_PROXIES']);
});

it('believes the forwarded headers of a trusted proxy', function () use ($discover, $trust) {
    $trust('*');

    expect($discover())->toBe('https://stag.example.com/mcp/stag');
});

it('ignores forwarded headers when no proxy is trusted', function () use ($discover, $trust) {
    $trust(null);

    expect($discover())->toStartWith('http://')->not->toContain('stag.example.com');
});

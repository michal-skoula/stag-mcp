<?php

namespace App\Providers;

use App\Contracts\IssueReportDestination;
use App\Services\Reports\IssueReportManager;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Passport;

class AppServiceProvider extends ServiceProvider
{
    /** @var int Hours an OAuth access token lives. Clients refresh it on their own. */
    private const int OAUTH_ACCESS_TOKEN_HOURS = 24;

    /** @var int Days an OAuth refresh token lives, matching a long STAG ticket. */
    private const int OAUTH_REFRESH_TOKEN_DAYS = 90;

    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(IssueReportManager::class);
        $this->app->bind(IssueReportDestination::class, fn ($app) => $app->make(IssueReportManager::class)->driver());
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureOAuth();
        $this->configureRateLimits();
        $this->trustProxies();
    }

    /**
     * Behind a reverse proxy the app sees HTTP from the proxy's address. Read
     * from config, so it also works with a cached config.
     */
    private function trustProxies(): void
    {
        if (filled($proxies = config('app.trusted_proxies'))) {
            TrustProxies::at($proxies === '*' ? '*' : array_map(trim(...), explode(',', $proxies)));
        }
    }

    /**
     * The MCP limit protects STAG more than us: one tool call can cost several
     * STAG requests, so an agent stuck in a loop is cut off early.
     */
    private function configureRateLimits(): void
    {
        RateLimiter::for('mcp', fn (Request $request) => Limit::perMinute((int) config('services.stag.requests_per_minute'))
            ->by($request->user()?->getAuthIdentifier() ?? $request->ip()));

        RateLimiter::for('oauth', fn (Request $request) => Limit::perMinute(30)->by($request->ip()));
    }

    /**
     * Passport issues tokens to MCP clients that connect through OAuth.
     *
     * Its default lifetime is a year for both token kinds. An MCP client holds a
     * refresh token and renews quietly, so a short access token costs nothing and
     * limits what a leaked one is worth.
     */
    private function configureOAuth(): void
    {
        Passport::authorizationView('auth.oauth.authorize');

        Passport::tokensExpireIn(now()->addHours(self::OAUTH_ACCESS_TOKEN_HOURS));
        Passport::refreshTokensExpireIn(now()->addDays(self::OAUTH_REFRESH_TOKEN_DAYS));
    }
}

<?php

namespace App\Providers;

use App\Contracts\IssueReportDestination;
use App\Services\Reports\IssueReportManager;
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

<?php

namespace App\Support;

use App\Http\Middleware\SetSiteLocale;
use Illuminate\Support\Facades\Route;

/**
 * Links between the public pages, which exist once per language.
 */
final class Site
{
    /** The public page names, each routed at / and again under /en. */
    public const array PAGES = ['home', 'guides', 'self-hosting', 'privacy', 'terms', 'support', 'chat'];

    public static function route(string $page, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return route($locale === 'en' ? "en.{$page}" : $page);
    }

    /**
     * The same page in the other language: its own URL for a public page,
     * `?lang=` for an app page.
     */
    public static function switchTo(string $locale): string
    {
        $name = preg_replace('/^en\./', '', (string) Route::currentRouteName());

        if (in_array($name, self::PAGES, true)) {
            return self::route($name, $locale);
        }

        return request()->fullUrlWithQuery(['lang' => $locale]);
    }

    public static function otherLocale(): string
    {
        return app()->getLocale() === 'en' ? SetSiteLocale::LOCALES[0] : SetSiteLocale::LOCALES[1];
    }

    /** The URL people paste into their assistant. */
    public static function mcpUrl(): string
    {
        return route('mcp.stag');
    }
}

<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Picks the website language. A public page names its own (`locale:en`) and is
 * remembered, so signing in from the English site stays English. Other pages
 * use `?lang=`, then what was remembered, then the site default.
 *
 * Only the web routes run this: the MCP endpoint keeps the app's English.
 */
class SetSiteLocale
{
    public const array LOCALES = ['cs', 'en'];

    public function handle(Request $request, Closure $next, ?string $locale = null): Response
    {
        $chosen = $locale ?? $request->query('lang');

        if (! in_array($chosen, self::LOCALES, true)) {
            $chosen = $request->hasSession() ? $request->session()->get('locale') : null;
        } elseif ($request->hasSession()) {
            $request->session()->put('locale', $chosen);
        }

        app()->setLocale(in_array($chosen, self::LOCALES, true) ? $chosen : config('site.locale'));

        return $next($request);
    }
}

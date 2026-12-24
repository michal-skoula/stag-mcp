<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\OnboardingSuggestionController;
use App\Http\Controllers\SchoolController;
use App\Http\Controllers\StagAuthorizationController;
use App\Support\Site;
use Illuminate\Support\Facades\Route;

// The website chat, open to visitors. Its limits live in the controller.
Route::post('chat/messages', [ChatController::class, 'store'])->name('chat.messages');

/*
 * The public pages: Czech at the root, English under /en. Both get the same
 * names, the English ones prefixed with "en.".
 */
$paths = [
    'cs' => ['home' => '/', 'guides' => 'navody', 'self-hosting' => 'navody/vlastni-server', 'privacy' => 'soukromi', 'terms' => 'podminky', 'support' => 'podpora', 'chat' => 'chat'],
    'en' => ['home' => 'en', 'guides' => 'en/guides', 'self-hosting' => 'en/guides/self-hosting', 'privacy' => 'en/privacy', 'terms' => 'en/terms', 'support' => 'en/support', 'chat' => 'en/chat'],
];

foreach ($paths as $locale => $pages) {
    Route::middleware("locale:{$locale}")->group(function () use ($locale, $pages): void {
        foreach (Site::PAGES as $page) {
            Route::view($pages[$page], "pages.{$page}")->name($locale === 'en' ? "en.{$page}" : $page);
        }
    });
}

// The courseware skill, for people who install it into their agent by hand
Route::get('skills/reading-courseware/SKILL.md', fn () => response()->file(
    resource_path('skills/reading-courseware/SKILL.md'),
    ['Content-Type' => 'text/markdown; charset=UTF-8'],
))->name('skills.courseware');

// Domain verification for the ChatGPT app directory
Route::get('.well-known/openai-apps-challenge', function () {
    $token = config('site.openai_apps_challenge');

    abort_if(blank($token), 404);

    return response($token, 200, ['Content-Type' => 'text/plain']);
});

// Auth
Route::middleware('guest')->group(function (): void {
    Route::get('register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('register', [RegisteredUserController::class, 'store'])->middleware('throttle:10,1');

    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:10,1');
});

// App
Route::middleware('auth')->group(function (): void {
    Route::view('dashboard', 'dashboard')->name('dashboard');

    Route::view('settings', 'settings')->name('settings');

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});

// Stag
Route::middleware('auth')->group(function (): void {
    Route::get('stag/authorize', [StagAuthorizationController::class, 'authorize'])->name('stag.authorize');
    Route::post('stag/revoke', [StagAuthorizationController::class, 'revoke'])->name('stag.revoke');
});

// Onboarding
Route::middleware('auth')->prefix('onboarding/suggestions')->name('onboarding.suggestions.')->group(function (): void {
    Route::get('/', [OnboardingSuggestionController::class, 'show'])->name('show');
    Route::put('/', [OnboardingSuggestionController::class, 'update'])->name('update');
    Route::post('refresh', [OnboardingSuggestionController::class, 'refresh'])->name('refresh');
});

// Schools on IS/STAG, for the onboarding picker
Route::middleware('auth')->get('onboarding/schools', [SchoolController::class, 'index'])->name('onboarding.schools');

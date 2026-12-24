<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\OnboardingSuggestionController;
use App\Http\Controllers\SchoolController;
use App\Http\Controllers\StagAuthorizationController;
use Illuminate\Support\Facades\Route;

// The website chat, open to visitors. Its limits live in the controller.
Route::post('chat/messages', [ChatController::class, 'store'])->name('chat.messages');

// Auth
Route::middleware('guest')->group(function (): void {
    Route::get('register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('register', [RegisteredUserController::class, 'store']);

    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store']);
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

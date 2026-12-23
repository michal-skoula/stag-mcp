<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

it('creates a demo account that can sign in', function () {
    $this->artisan('demo:account', ['email' => 'Review@example.com', '--password' => 'a-long-password'])->assertSuccessful();

    $user = User::where('email', 'review@example.com')->sole();

    expect($user->is_demo)->toBeTrue()
        ->and(Hash::check('a-long-password', $user->password))->toBeTrue();
});

it('never turns a real account into a demo', function () {
    $user = User::factory()->create(['email' => 'real@example.com']);

    $this->artisan('demo:account', ['email' => 'real@example.com'])->assertFailed();

    expect($user->fresh()->is_demo)->toBeFalse();
});

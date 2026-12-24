<?php

use App\Jobs\PrefillOnboardingFromStag;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    Queue::fake();
    /* The connect button puts this in the session before leaving for STAG. */
    $this->withSession(['stag_state' => 'nonce']);
});

it('stores the ticket and a thirty minute expiry by default', function () {
    Carbon::setTestNow('2026-09-11 12:00:00');
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('stag.authorize', ['stagUserTicket' => 'a-ticket', 'state' => 'nonce']))
        ->assertOk();

    $user->refresh();

    expect($user->stag_token)->toBe('a-ticket')
        ->and($user->stag_token_valid_until->toDateTimeString())->toBe('2026-09-11 12:30:00');
});

it('stores a ninety day expiry when a long ticket was requested', function () {
    Carbon::setTestNow('2026-09-11 12:00:00');
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('stag.authorize', ['stagUserTicket' => 'a-ticket', 'long' => 1, 'state' => 'nonce']))
        ->assertOk();

    expect($user->refresh()->stag_token_valid_until->toDateTimeString())
        ->toBe('2026-12-10 12:00:00');
});

it('requires a ticket', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('stag.authorize'))
        ->assertSessionHasErrors('stagUserTicket');
});

it('clears the ticket and its expiry on revoke', function () {
    $user = User::factory()->withStagToken()->create();

    $this->actingAs($user)
        ->post(route('stag.revoke'))
        ->assertNoContent();

    $user->refresh();

    expect($user->stag_token)->toBeNull()
        ->and($user->stag_token_valid_until)->toBeNull();
});

it('turns guests away', function () {
    $this->get(route('stag.authorize', ['stagUserTicket' => 'a-ticket']))
        ->assertRedirect(route('login'));
});

it('queues the onboarding prefill when STAG is linked', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('stag.authorize', ['stagUserTicket' => 'a-ticket', 'state' => 'nonce']))
        ->assertOk();

    Queue::assertPushed(PrefillOnboardingFromStag::class, fn ($job) => $job->user->is($user));
});

it('does not queue the prefill when the ticket is missing', function () {
    $this->actingAs(User::factory()->create())->get(route('stag.authorize'));

    Queue::assertNothingPushed();
});

it('refuses a ticket this browser did not ask for', function (array $query) {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('stag.authorize', ['stagUserTicket' => 'someone-elses', ...$query]))
        ->assertForbidden();

    expect($user->refresh()->stag_token)->toBeNull();
    Queue::assertNothingPushed();
})->with([
    'no state' => [[]],
    'wrong state' => [['state' => 'guess']],
]);

it('uses the state once', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('stag.authorize', ['stagUserTicket' => 'a', 'state' => 'nonce']))->assertOk();
    $this->actingAs($user)->get(route('stag.authorize', ['stagUserTicket' => 'b', 'state' => 'nonce']))->assertForbidden();

    expect($user->refresh()->stag_token)->toBe('a');
});

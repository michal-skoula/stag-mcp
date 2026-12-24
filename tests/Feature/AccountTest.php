<?php

use App\Models\User;
use Laravel\Passport\Passport;
use Laravel\Sanctum\PersonalAccessToken;
use Livewire\Livewire;

it('shows the account page with every section', function () {
    $this->actingAs(User::factory()->withStagToken()->create())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSeeLivewire('stag-authorization')
        ->assertSeeLivewire('onboarding-review')
        ->assertSeeLivewire('preferences')
        ->assertSeeLivewire('delete-account')
        ->assertSee(route('mcp.stag'));
});

it('tells a demo account apart and never offers to connect STAG', function () {
    $this->actingAs(User::factory()->demo()->create())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('made up')
        ->assertDontSeeLivewire('stag-authorization')
        ->assertDontSeeLivewire('delete-account');
});

it('deletes the account and everything that can act as it', function () {
    $user = User::factory()->withStagToken()->create();
    $user->preferences()->create(['city' => 'Cheb']);
    $user->createToken('cli');
    Passport::token()->newQuery()->create(['id' => 'abc', 'user_id' => $user->id, 'client_id' => 'x', 'revoked' => false]);

    Livewire::actingAs($user)
        ->test('delete-account')
        ->set('password', 'password')
        ->call('delete')
        ->assertRedirect('/');

    expect(User::find($user->id))->toBeNull()
        ->and(Passport::token()->newQuery()->count())->toBe(0)
        ->and(PersonalAccessToken::count())->toBe(0);
});

it('keeps the account on a wrong password', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test('delete-account')
        ->set('password', 'nope')
        ->call('delete')
        ->assertHasErrors('password');

    expect(User::find($user->id))->not->toBeNull();
});

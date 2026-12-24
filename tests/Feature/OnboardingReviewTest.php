<?php

use App\Jobs\PrefillOnboardingFromStag;
use App\Models\User;
use App\Services\Onboarding\SuggestionStatus;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

beforeEach(function () {
    Queue::fake();
    Http::fake(['stag-ws.zcu.cz/ws/services/rest2/zakaznici/getSeznamProvozovanychWS*' => Http::response([])]);
});

function userWithSuggestions(): User
{
    $user = User::factory()->withStagToken()->create();
    $user->onboardingSuggestion()->create([
        'status' => SuggestionStatus::Ready,
        'suggestions' => [
            'programme' => ['value' => 'Softwarové inženýrství', 'guessed' => false],
            'study_start' => ['value' => 2025, 'guessed' => false],
            'city' => ['value' => 'Plzeň', 'guessed' => true],
        ],
    ]);

    return $user;
}

it('fills the form with what STAG suggested and says what is a guess', function () {
    Livewire::actingAs(userWithSuggestions())
        ->test('onboarding-review')
        ->assertSet('programme', 'Softwarové inženýrství')
        ->assertSet('studyStart', '2025')
        ->assertSet('city', 'Plzeň')
        ->assertSet('cityGuessed', true);
});

it('saves corrections and writes the city preference', function () {
    $user = userWithSuggestions();

    Livewire::actingAs($user)
        ->test('onboarding-review')
        ->set('city', 'Cheb')
        ->call('save')
        ->assertSet('saved', true)
        ->assertDispatched('city-saved');

    expect($user->preferences()->first()->city)->toBe('Cheb')
        ->and($user->onboardingSuggestion()->first()->confirmed)->toMatchArray(['city' => 'Cheb', 'study_start' => 2025]);
});

it('can ask STAG again after a failed read', function () {
    $user = User::factory()->withStagToken()->create();
    $user->onboardingSuggestion()->create(['status' => SuggestionStatus::Failed, 'failure' => 'x']);

    Livewire::actingAs($user)->test('onboarding-review')->call('retry')->assertSet('status', 'pending');

    Queue::assertPushed(PrefillOnboardingFromStag::class);
});

it('sends the browser to STAG with a one-time value only it knows', function () {
    $component = Livewire::actingAs(User::factory()->create())
        ->test('stag-authorization')
        ->call('connect');

    $state = session('stag_state');

    expect($state)->toBeString()->not->toBeEmpty();
    $component->assertRedirectContains('https://stag-ws.zcu.cz/ws/login?originalURL=');
    $component->assertRedirectContains(urlencode('state='.$state));
});

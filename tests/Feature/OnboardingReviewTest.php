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

it('keeps a cleared field cleared, preference included', function () {
    $user = userWithSuggestions();
    $user->preferences()->create(['city' => 'Plzeň']);

    Livewire::actingAs($user)->test('onboarding-review')->set('city', '')->call('save')->assertSet('saved', true);

    expect($user->preferences()->first()->city)->toBeNull();
    Livewire::actingAs($user->fresh())->test('onboarding-review')->assertSet('city', null)->assertSet('cityGuessed', false);
});

it('leaves a field with nothing to clear open for a later read', function () {
    $user = userWithSuggestions();

    Livewire::actingAs($user)->test('onboarding-review')->set('faculty', '')->call('save');

    expect($user->onboardingSuggestion()->first()->confirmed)->not->toHaveKey('faculty');
});

it('says which field is wrong and does not claim to have saved', function (string $field, int $length) {
    Livewire::actingAs(userWithSuggestions())
        ->test('onboarding-review')
        ->call('save')
        ->set($field, str_repeat('a', $length))
        ->call('save')
        ->assertSet('saved', false)
        ->assertHasErrors([$field => 'max'])
        ->assertSeeHtml('text-danger');
})->with([
    'programme' => ['programme', 256],
    'faculty' => ['faculty', 21],
    'city' => ['city', 256],
]);

<?php

use App\Models\User;
use App\Support\Site;

it('serves every public page in both languages', function (string $page) {
    $this->get(Site::route($page, 'cs'))->assertOk()->assertSee('<html lang="cs">', false);
    $this->get(Site::route($page, 'en'))->assertOk()->assertSee('<html lang="en">', false);
})->with(Site::PAGES);

it('keeps the English choice for the sign-in pages', function () {
    $this->get('/en')->assertOk();

    $this->get(route('login'))->assertSee('<html lang="en">', false);
});

it('switches an app page with a query parameter', function () {
    $this->get(route('login', ['lang' => 'cs']))->assertSee('Přihlášení');
    $this->get(route('login'))->assertSee('<html lang="cs">', false);
});

it('leaves the MCP endpoint in English whatever the site speaks', function () {
    config(['site.locale' => 'cs']);
    $token = User::factory()->create()->createToken('t')->plainTextToken;

    postStatelessMcp($token, 'tools/list')->assertOk();

    expect(app()->getLocale())->toBe('en');
});

it('serves the ChatGPT domain verification token only when set', function () {
    $this->get('/.well-known/openai-apps-challenge')->assertNotFound();

    config(['site.openai_apps_challenge' => 'abc123']);

    $this->get('/.well-known/openai-apps-challenge')->assertOk()->assertContent('abc123');
});

it('offers the courseware skill as a file', function () {
    $this->get(route('skills.courseware'))->assertOk()->assertHeader('Content-Type', 'text/markdown; charset=UTF-8');
});

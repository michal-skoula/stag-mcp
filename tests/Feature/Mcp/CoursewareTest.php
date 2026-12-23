<?php

use App\Mcp\Prompts\ReadCoursewarePrompt;
use App\Mcp\Servers\StagMcpServer;
use App\Mcp\Skills\ReadingCoursewareSkill;
use App\Models\User;

it('ships the courseware guide as a valid skill', function () {
    $skill = app(ReadingCoursewareSkill::class)->toArray();

    expect($skill['frontmatter']['name'])->toBe('reading-courseware')
        ->and($skill['resources'])->not->toBeEmpty();
});

it('hands the same guide to clients without skills, for the named subject', function () {
    StagMcpServer::actingAs(User::factory()->create())
        ->prompt(ReadCoursewarePrompt::class, ['subject' => 'KIV/PPA1'])
        ->assertOk()
        ->assertSee('course materials for KIV/PPA1')
        ->assertSee('courseware.zcu.cz')
        ->assertSee('Never ask for the password')
        ->assertDontSee('description: How to read');
});

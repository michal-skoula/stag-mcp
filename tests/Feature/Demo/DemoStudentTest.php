<?php

use App\Mcp\Servers\StagMcpServer;
use App\Mcp\Tools\ConfirmExamRegistrationTool;
use App\Mcp\Tools\GetGradesTool;
use App\Mcp\Tools\GetProfileTool;
use App\Mcp\Tools\GetStudyAdvisorTool;
use App\Mcp\Tools\GetTeacherTool;
use App\Mcp\Tools\GetTimetableTool;
use App\Mcp\Tools\ListExamDatesTool;
use App\Mcp\Tools\ListNotificationsTool;
use App\Mcp\Tools\ListRoomsTool;
use App\Mcp\Tools\MarkNotificationsReadTool;
use App\Mcp\Tools\PrepareExamRegistrationTool;
use App\Mcp\Tools\SearchSubjectsTool;
use App\Mcp\Tools\SearchTeachersTool;
use App\Models\User;
use App\Services\Demo\DemoData;
use App\Services\Teachers\TeacherDirectory;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\Fluent\AssertableJson;
use Tests\Fixtures\GradesFixtures;

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-11-09 10:00', 'Europe/Prague'));
    /* Only public endpoints may leave the building for the demo, and never with a ticket. */
    Http::fake([
        GradesFixtures::TYPY_HODNOCENI_URL => Http::response(GradesFixtures::typyHodnoceni()),
        'stag-ws.zcu.cz/ws/services/rest2/kalendar/getKalendarRoku*' => Http::response(['kalendarItem' => []]),
    ]);
    Http::preventStrayRequests();
});

afterEach(function () {
    Carbon::setTestNow();
    Http::assertNotSent(fn ($request) => $request->hasHeader('Cookie'));
});

function demo(): User
{
    return User::factory()->demo()->create();
}

it('answers every personal tool from made-up data', function (string $tool, array $arguments, string $expected) {
    StagMcpServer::actingAs(demo())
        ->tool($tool, $arguments)
        ->assertOk()
        ->assertSee($expected);
})->with([
    'profile' => [GetProfileTool::class, [], 'Jana'],
    'grades' => [GetGradesTool::class, ['all_years' => true], 'Programování v jazyce C'],
    'timetable' => [GetTimetableTool::class, [], 'KIV'],
    'exams' => [ListExamDatesTool::class, [], 'Vezměte si s sebou JIS kartu.'],
    'notifications' => [ListNotificationsTool::class, [], 'Zapsán zápočet'],
    'advisor' => [GetStudyAdvisorTool::class, [], 'Vzorná Alena'],
    'subjects' => [SearchSubjectsTool::class, ['name' => 'jazyce C'], '"code":"PC"'],
    'teachers' => [SearchTeachersTool::class, ['name' => 'ukazka'], 'ukazka@example.com'],
    'teacher' => [GetTeacherTool::class, ['teacher_id' => DemoData::HERALD], 'Ukázka'],
    'rooms' => [ListRoomsTool::class, ['building' => 'UC', 'room' => '336'], '"room":"336"'],
]);

it('keeps the made-up teachers out of the cache real users read', function () {
    StagMcpServer::actingAs(demo())->tool(SearchTeachersTool::class, ['name' => 'ukazka'])->assertOk();

    expect(Cache::has(TeacherDirectory::TEACHER_CACHE_PREFIX.'all'))->toBeFalse()
        ->and(Cache::has('demo:'.TeacherDirectory::TEACHER_CACHE_PREFIX.'all'))->toBeTrue()
        ->and(Cache::get(TeacherDirectory::SCOPE_INDEX_KEY, []))->toBe([]);
});

it('remembers a demo exam registration', function () {
    $user = demo();
    $token = null;

    StagMcpServer::actingAs($user)
        ->tool(PrepareExamRegistrationTool::class, ['term_id' => 9100002, 'action' => 'unregister'])
        ->assertHasErrors(['not registered']);

    StagMcpServer::actingAs($user)
        ->tool(PrepareExamRegistrationTool::class, ['term_id' => 9100007, 'action' => 'register'])
        ->assertOk()
        ->assertStructuredContent(function (AssertableJson $json) use (&$token) {
            $token = $json->toArray()['confirmation'];
            $json->etc();
        });

    StagMcpServer::actingAs($user)
        ->tool(ConfirmExamRegistrationTool::class, ['confirmation_token' => $token['token'], ...$token['restate']])
        ->assertOk();

    StagMcpServer::actingAs($user)
        ->tool(ListExamDatesTool::class, ['registered_only' => true])
        ->assertSee('"term_id":9100007');
});

it('refuses a full demo term the way STAG would', function () {
    $user = demo();
    $confirmation = null;

    StagMcpServer::actingAs($user)
        ->tool(PrepareExamRegistrationTool::class, ['term_id' => 9100005, 'action' => 'register'])
        ->assertOk()
        ->assertStructuredContent(function (AssertableJson $json) use (&$confirmation) {
            $confirmation = $json->toArray()['confirmation'];
            $json->etc();
        });

    StagMcpServer::actingAs($user)
        ->tool(ConfirmExamRegistrationTool::class, ['confirmation_token' => $confirmation['token'], ...$confirmation['restate']])
        ->assertHasErrors(['Termín je plný']);

    StagMcpServer::actingAs($user)
        ->tool(ListExamDatesTool::class, ['registered_only' => true])
        ->assertDontSee('"term_id":9100005');
});

it('counts the same earned credits in the grades as in the study record', function () {
    $earned = (int) simplexml_load_string(DemoData::studentRecordXml())->kredityZiskaneCelkem;

    StagMcpServer::actingAs(demo())
        ->tool(GetGradesTool::class, ['all_years' => true])
        ->assertStructuredContent(fn (AssertableJson $json) => $json
            ->where('summary.credits_earned', fn (int|float $credits) => (int) $credits === $earned)
            ->etc());
});

it('marks demo notifications read', function () {
    $user = demo();

    StagMcpServer::actingAs($user)->tool(MarkNotificationsReadTool::class, ['notification_ids' => [8800001]])->assertOk();

    StagMcpServer::actingAs($user)->tool(ListNotificationsTool::class, [])->assertDontSee('KIV/TI');
});

<?php

use App\Mcp\Servers\StagMcpServer;
use App\Mcp\Tools\GetClassGradesTool;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\Fluent\AssertableJson;
use Tests\Fixtures\GradesFixtures;

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-12-20'));
});

afterEach(function () {
    Carbon::setTestNow();
});

/**
 * A teacher who picked their teaching role in the preferences.
 */
function teacher(): User
{
    $user = User::factory()->withStagToken()->create();
    $user->preferences()->create(['stag_role' => 'VYUCUJICI', 'stag_role_teaches' => true]);

    return $user;
}

/**
 * One row shaped like znamky/getZnamkyByPredmet, with the health related
 * column the tool must never pass on.
 *
 * @return array<string, mixed>
 */
function rosterRow(string $osCislo, string $surname, array $overrides = []): array
{
    return array_merge(GradesFixtures::znamka(), [
        'os_cislo' => $osCislo,
        'jmeno' => 'Jan',
        'prijmeni' => $surname,
        'zdrSpecifikaUlevy' => 'CONFIDENTIAL',
        'nesplnene_prerekvizity' => 'N',
    ], $overrides);
}

function fakeRoster(array $rows): void
{
    Http::fake([
        'stag-ws.zcu.cz/ws/services/rest2/help/getStagUserListForActualUserV2*' => Http::response([
            'stagUserInfo' => [
                ['userName' => 'A25B0000P', 'role' => 'ST', 'osCislo' => 'A25B0000P', 'ucitIdno' => null],
                ['userName' => 'VYUCUJICI', 'role' => 'VY', 'osCislo' => null, 'ucitIdno' => 17098],
            ],
        ]),
        'stag-ws.zcu.cz/ws/services/rest2/znamky/getZnamkyByPredmet*' => Http::response(['student_na_predmetu' => $rows]),
        GradesFixtures::TYPY_HODNOCENI_URL => Http::response(GradesFixtures::typyHodnoceni()),
    ]);
}

it('is hidden from students', function () {
    StagMcpServer::actingAs(User::factory()->withStagToken()->create())
        ->tool(GetClassGradesTool::class, ['department' => 'KIV', 'code' => 'PPA1'])
        ->assertHasErrors();

    Http::assertNothingSent();
});

it('returns totals only unless the students are asked for', function () {
    fakeRoster([
        rosterRow('A25B0001P', 'Novák', ['stavAbsolvovani' => 'A', 'zk_hodnoceni' => '1']),
        rosterRow('A25B0002P', 'Adamec', ['stavAbsolvovani' => 'N', 'zk_hodnoceni' => '4']),
        rosterRow('A25B0003P', 'Bureš', ['stavAbsolvovani' => 'S', 'zk_hodnoceni' => '']),
    ]);

    StagMcpServer::actingAs(teacher())
        ->tool(GetClassGradesTool::class, ['department' => 'KIV', 'code' => 'PPA1'])
        ->assertOk()
        ->assertSee('"students":3')
        ->assertSee('"passed":1')
        ->assertSee('"failed":1')
        ->assertSee('"in_progress":1')
        ->assertSee('"students":null')
        ->assertDontSee('Novák')
        ->assertDontSee('CONFIDENTIAL');

    Http::assertSent(fn ($request) => str_contains($request->url(), 'getZnamkyByPredmet')
        && $request['stagUser'] === 'VYUCUJICI'
        && $request['rok'] === '2026'
        && $request['semestr'] === '%');
});

it('lists students sorted by surname without any accommodation data', function () {
    fakeRoster([
        rosterRow('A25B0001P', 'Novák'),
        rosterRow('A25B0002P', 'Adamec'),
    ]);

    StagMcpServer::actingAs(teacher())
        ->tool(GetClassGradesTool::class, ['department' => 'KIV', 'code' => 'PPA1', 'include_students' => true])
        ->assertOk()
        ->assertSee('"total":2')
        ->assertSee('Adamec Jan')
        ->assertDontSee('CONFIDENTIAL');
});

it('errors when STAG returns nobody', function () {
    fakeRoster([]);

    StagMcpServer::actingAs(teacher())
        ->tool(GetClassGradesTool::class, ['department' => 'KIV', 'code' => 'XYZ'])
        ->assertHasErrors(['returned no students']);
});

it('requires a subject', function () {
    StagMcpServer::actingAs(teacher())
        ->tool(GetClassGradesTool::class, [])
        ->assertHasErrors(['department is required', 'code is required']);
});

it('sorts accented surnames the Czech way', function () {
    fakeRoster([
        rosterRow('A25B0001P', 'Zelený'),
        rosterRow('A25B0002P', 'Černý'),
        rosterRow('A25B0003P', 'Čapek'),
        rosterRow('A25B0004P', 'Adamec'),
    ]);

    StagMcpServer::actingAs(teacher())
        ->tool(GetClassGradesTool::class, ['department' => 'KIV', 'code' => 'PPA1', 'include_students' => true])
        ->assertOk()
        ->assertStructuredContent(function (AssertableJson $json) {
            expect(array_column($json->toArray()['students'], 'name'))->toBe(['Adamec Jan', 'Čapek Jan', 'Černý Jan', 'Zelený Jan']);
            $json->etc();
        });
});

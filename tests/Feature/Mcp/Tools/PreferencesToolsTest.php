<?php

use App\Contracts\StagClient;
use App\Mcp\Concerns\ResolvesStagIdentity;
use App\Mcp\Servers\StagMcpServer;
use App\Mcp\Tools\GetPreferencesTool;
use App\Mcp\Tools\GetSubjectTool;
use App\Mcp\Tools\UpdatePreferencesTool;
use App\Models\User;
use App\Services\Stag\StagClientFactory;
use Illuminate\Support\Facades\Http;

const ROLE_LIST_URL = 'stag-ws.zcu.cz/ws/services/rest2/help/getStagUserListForActualUserV2*';

function fakeRoles(): void
{
    Http::fake([ROLE_LIST_URL => Http::response([
        'jmeno' => 'Jan',
        'prijmeni' => 'Novák',
        'stagUserInfo' => [
            ['userName' => 'A25B0001P', 'role' => 'ST', 'roleNazev' => 'Student', 'fakulta' => 'FAV', 'osCislo' => 'A25B0001P', 'ucitIdno' => null],
            ['userName' => 'NOVAKJ', 'role' => 'VY', 'roleNazev' => 'Vyučující', 'katedra' => 'KIV', 'osCislo' => null, 'ucitIdno' => 17098],
        ],
    ])]);
}

it('reports the defaults and every role on the account', function () {
    fakeRoles();

    StagMcpServer::actingAs(User::factory()->withStagToken()->create())
        ->tool(GetPreferencesTool::class, [])
        ->assertOk()
        ->assertSee('"language":"cs"')
        ->assertSee('"role":null')
        ->assertSee('"user_name":"NOVAKJ"')
        ->assertSee('"teaches":true');
});

it('still answers without a STAG ticket, with no roles', function () {
    StagMcpServer::actingAs(User::factory()->create())
        ->tool(GetPreferencesTool::class, [])
        ->assertOk()
        ->assertSee('"roles":null');

    Http::assertNothingSent();
});

it('saves a role the account holds and notes that it teaches', function () {
    fakeRoles();
    $user = User::factory()->withStagToken()->create();

    StagMcpServer::actingAs($user)
        ->tool(UpdatePreferencesTool::class, ['role' => 'novakj', 'language' => 'en', 'city' => 'Cheb'])
        ->assertOk()
        ->assertSee('"role":"NOVAKJ"')
        ->assertSee('"language":"en"')
        ->assertSee('"city":"Cheb"');

    expect($user->preferences()->first())
        ->stag_role->toBe('NOVAKJ')
        ->stag_role_teaches->toBeTrue();
});

it('goes back to automatic without asking STAG', function () {
    $user = User::factory()->create();
    $user->preferences()->create(['stag_role' => 'NOVAKJ', 'stag_role_teaches' => true]);

    StagMcpServer::actingAs($user)
        ->tool(UpdatePreferencesTool::class, ['role' => 'auto'])
        ->assertOk()
        ->assertSee('"role":null');

    expect($user->preferences()->first()->stag_role_teaches)->toBeFalse();
});

it('changes nothing when the role does not exist', function () {
    fakeRoles();
    $user = User::factory()->withStagToken()->create();

    StagMcpServer::actingAs($user)
        ->tool(UpdatePreferencesTool::class, ['role' => 'SOMEONE', 'language' => 'en'])
        ->assertHasErrors(["no STAG role named 'SOMEONE'"]);

    expect($user->preferences()->first())->toBeNull();
});

it('refuses an empty call and bad values', function (array $arguments, string $message) {
    StagMcpServer::actingAs(User::factory()->create())
        ->tool(UpdatePreferencesTool::class, $arguments)
        ->assertHasErrors([$message]);
})->with([
    'nothing to change' => [[], 'Pass at least one of'],
    'unknown language' => [['language' => 'de'], 'language must be'],
    'role without a ticket' => [['role' => 'NOVAKJ'], 'not authorized'],
]);

it('reads the study of the chosen role', function () {
    Http::fake([
        ROLE_LIST_URL => Http::response(['stagUserInfo' => [
            ['userName' => 'A20B0001P', 'role' => 'ST', 'osCislo' => 'A20B0001P'],
            ['userName' => 'A25B0002P', 'role' => 'ST', 'osCislo' => 'A25B0002P'],
        ]]),
        'stag-ws.zcu.cz/ws/services/rest2/student/getStudentInfo*' => Http::response([]),
    ]);
    $user = User::factory()->withStagToken()->create();
    $user->preferences()->create(['stag_role' => 'A25B0002P']);

    $this->actingAs($user);
    $resolver = new class
    {
        use ResolvesStagIdentity;

        public function read(StagClient $stag): ?string
        {
            return $this->resolveOsCislo($stag);
        }
    };

    expect($resolver->read(app(StagClientFactory::class)->for($user)))->toBe('A25B0002P');
});

it('asks STAG for English text once the preference says so', function () {
    Http::fake(['stag-ws.zcu.cz/ws/services/rest2/predmety/getPredmetInfo*' => Http::response([])]);
    $user = User::factory()->withStagToken()->create();
    $user->preferences()->create(['language' => 'en']);

    StagMcpServer::actingAs($user)->tool(GetSubjectTool::class, ['department' => 'KIV', 'code' => 'PPA1']);

    Http::assertSent(fn ($request) => $request['lang'] === 'en');
});

it('leaves the Czech default alone', function () {
    Http::fake(['stag-ws.zcu.cz/ws/services/rest2/predmety/getPredmetInfo*' => Http::response([])]);

    StagMcpServer::actingAs(User::factory()->withStagToken()->create())
        ->tool(GetSubjectTool::class, ['department' => 'KIV', 'code' => 'PPA1']);

    Http::assertSent(fn ($request) => ! isset($request['lang']));
});

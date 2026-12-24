<?php

namespace App\Services\Demo;

use App\Contracts\StagClient;
use App\Exceptions\StagException;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use SimpleXMLElement;

/**
 * STAG for the demo account: personal data comes from {@see DemoData}, public
 * data (the calendar, buildings, subject catalogue, study plans) from the
 * real STAG without any ticket. Nothing here can reach a real person's data.
 *
 * Writes change only the demo's own state, kept in the cache for an hour, so
 * a reviewer can register for an exam and see it stick.
 */
final readonly class DemoStagClient implements StagClient
{
    /** How long a demo change lasts before the demo resets itself. */
    private const int STATE_TTL_SECONDS = 3600;

    /** Endpoints STAG answers without a ticket, passed through as they are. */
    private const array PUBLIC_ENDPOINTS = [
        'mistnost/getBudovy',
        'kalendar/getAktualniObdobiInfo',
        'kalendar/getHarmonogramRoku',
        'kalendar/getKalendarRoku',
        'predmety/getPredmetInfo',
        'znamky/typyHodnoceni',
        'vsp/getStudijniPlan',
        'programy/getPlanInfo',
        'programy/getPlanyOboru',
        'programy/getStudijniProgramy',
        'programy/getStudijniProgramInfo',
        'programy/getOboryStudijnihoProgramu',
        'programy/getOblastiVzdelavaniProgramu',
        'zakaznici/getSeznamProvozovanychWS',
    ];

    /**
     * @param  StagClient  $public  A client without a ticket, for the public endpoints.
     */
    public function __construct(private User $user, private StagClient $public) {}

    public function get(string $path, array $query = []): array
    {
        if (in_array($path, self::PUBLIC_ENDPOINTS, true)) {
            return $this->public->get($path, $query);
        }

        return match ($path) {
            'help/getStagUserListForActualUserV2' => DemoData::identity(),
            'student/getStudentInfo' => DemoData::studentInfo(),
            'student/getStudentPredmetyAbsolvoval' => ['predmetAbsolvoval' => DemoData::subjectCatalogueOfStudent()],
            'znamky/getZnamkyByStudent' => ['student_na_predmetu' => DemoData::grades()],
            'programy/getPlanyStudenta' => ['planInfo' => [['oborIdno' => 4610, 'stplIdno' => DemoData::PLAN_ID, 'verze' => (string) (DemoData::academicYear() - 1)]]],
            'rozvrhy/getRozvrhByStudent' => ['rozvrhovaAkce' => DemoData::timetable(
                $this->date($query['datumOd'] ?? null, DemoData::today()),
                $this->date($query['datumDo'] ?? null, DemoData::today()->addDays(13)),
                $this->state('registered', DemoData::REGISTERED_AT_START),
            )],
            'terminy/getTerminyProStudenta' => ['termin' => $this->examTerms()],
            'terminy/getTerminyZkousek' => ['termin' => $this->searchExamTerms($query)],
            'oznameni/list' => $this->notifications($query),
            'predmety/getPredmetyByFakulta' => ['predmetKatedry' => DemoData::facultySubjects()],
            'predmety/getPredmetyByUcitel' => ['predmetUcitele' => DemoData::subjectsOfTeacher((int) ($query['ucitIdno'] ?? 0))],
            'mistnost/getMistnostiInfo' => ['mistnostInfo' => $this->rooms($query)],
            'ucitel/getUciteleKatedry' => ['ucitel' => DemoData::teachers((string) ($query['katedra'] ?? 'REK'))],
            'ucitel/getUcitelInfo' => DemoData::teacher((int) ($query['ucitIdno'] ?? 0)) ?? [],
            'ucitel/getGarant_ProgramOborByUcitIdno' => [],
            'vizitka/getVizitkaByUcitidno' => DemoData::businessCard((int) ($query['ucitidno'] ?? 0)),
            default => throw $this->unavailable($path),
        };
    }

    public function post(string $path, array $data = []): array
    {
        throw $this->unavailable($path);
    }

    public function put(string $path, array $query = []): array
    {
        if ($path !== 'oznameni/precteno') {
            throw $this->unavailable($path);
        }

        $read = [...$this->state('read', []), ...array_map(intval(...), (array) ($query['notiIdno'] ?? []))];
        $this->remember('read', array_values(array_unique($read)));

        return [];
    }

    public function getXml(string $path, array $query = []): SimpleXMLElement
    {
        if ($path !== 'vsp/getStudent') {
            throw $this->unavailable($path);
        }

        return simplexml_load_string(DemoData::studentRecordXml());
    }

    public function getText(string $path, array $query = []): string
    {
        $term = (int) ($query['termIdno'] ?? 0);

        [$key, $add] = match ($path) {
            'terminy/zapisStudentaNaTermin' => ['registered', true],
            'terminy/odhlasStudentaZTerminu' => ['registered', false],
            'terminy/zapisStudentaDoFronty' => ['queued', true],
            'terminy/odhlasStudentaZFronty' => ['queued', false],
            default => throw $this->unavailable($path),
        };

        /* A full term is refused, in STAG's own words. */
        if ($path === 'terminy/zapisStudentaNaTermin') {
            $refusal = collect($this->examTerms())->firstWhere('termIdno', $term)['textDuvoduProcNelzeZapsatOdepsat'] ?? null;

            if ($refusal !== null) {
                return $refusal;
            }
        }

        $current = $this->state($key, $key === 'registered' ? DemoData::REGISTERED_AT_START : []);
        $this->remember($key, array_values($add ? array_unique([...$current, $term]) : array_diff($current, [$term])));

        return 'OK';
    }

    public function cacheNamespace(): string
    {
        return 'demo:';
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function examTerms(): array
    {
        return DemoData::examTerms($this->state('registered', DemoData::REGISTERED_AT_START), $this->state('queued', []));
    }

    /**
     * The filters `getTerminyZkousek` takes, over the demo terms.
     *
     * @param  array<string, mixed>  $query
     * @return list<array<string, mixed>>
     */
    private function searchExamTerms(array $query): array
    {
        $registered = $this->state('registered', DemoData::REGISTERED_AT_START);

        return array_values(array_filter($this->examTerms(), function (array $term) use ($query, $registered): bool {
            return (! isset($query['katedra']) || strcasecmp($term['katedra'], (string) $query['katedra']) === 0)
                && (! isset($query['zkratka']) || strcasecmp($term['predmet'], (string) $query['zkratka']) === 0)
                && (! isset($query['ucitIdno']) || (int) $term['ucitIdno'] === (int) $query['ucitIdno'])
                && (! isset($query['termIdno']) || (int) $term['termIdno'] === (int) $query['termIdno'])
                && (! isset($query['rok']) || $term['rok'] === (string) $query['rok'])
                && (! isset($query['semestr']) || $term['semestr'] === $query['semestr'])
                && (! isset($query['osCislo']) || in_array((int) $term['termIdno'], $registered, true));
        }));
    }

    /**
     * @param  array<string, mixed>  $query
     * @return list<array<string, mixed>>
     */
    private function notifications(array $query): array
    {
        $rows = DemoData::notifications($this->state('read', []));

        if (($query['jenNeprectene'] ?? null) === 'true') {
            $rows = array_filter($rows, fn (array $row) => $row['precteno'] === null);
        }

        return array_values($rows);
    }

    /**
     * @param  array<string, mixed>  $query
     * @return list<array<string, mixed>>
     */
    private function rooms(array $query): array
    {
        return array_values(array_filter(DemoData::rooms(), fn (array $room) => (! isset($query['zkrBudovy']) || strcasecmp($room['zkrBudovy'], (string) $query['zkrBudovy']) === 0)
            && (! isset($query['cisloMistnosti']) || $room['cisloMistnosti'] === (string) $query['cisloMistnosti'])
            && (! isset($query['pracoviste']) || strcasecmp($room['katedra'], (string) $query['pracoviste']) === 0)));
    }

    private function date(?string $value, CarbonImmutable $default): CarbonImmutable
    {
        return $value === null ? $default : CarbonImmutable::createFromFormat('!j.n.Y', $value, 'Europe/Prague');
    }

    /**
     * @param  list<int>  $default
     * @return list<int>
     */
    private function state(string $key, array $default): array
    {
        return Cache::get($this->stateKey($key), $default);
    }

    /**
     * @param  list<int>  $value
     */
    private function remember(string $key, array $value): void
    {
        Cache::put($this->stateKey($key), $value, self::STATE_TTL_SECONDS);
    }

    private function stateKey(string $key): string
    {
        return "demo_state:{$this->user->id}:{$key}";
    }

    private function unavailable(string $path): StagException
    {
        return new StagException("The demo account has no data for this ({$path}). Connect a real STAG account to use it.");
    }
}

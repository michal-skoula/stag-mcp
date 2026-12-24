<?php

namespace App\Services\Demo;

use Carbon\CarbonImmutable;

/**
 * A made-up second-year Software Engineering student at FAV, shaped exactly
 * like STAG answers, for the website chat and for directory reviewers.
 *
 * Subject codes and names are the real ones from the public study plan, so
 * the public tools (subject detail, study plan) line up with the personal
 * data. Every person here is invented. Dates are relative to today, so there
 * is always an exam coming up and a week worth looking at.
 */
final class DemoData
{
    public const string OS_CISLO = 'A25B0000P';

    public const int PLAN_ID = 25230;

    public const int PROGRAMME_ID = 2210;

    /** Teacher ids far above anything STAG hands out. */
    public const int HERALD = 9000001;

    public const int LUCIE = 9000002;

    public const int TOMAS = 9000003;

    public const int ADVISOR = 9000004;

    /** @var array<int, array{jmeno: string, prijmeni: string, titulPred: ?string, titulZa: ?string, katedra: string, email: string, room: array{string, string}}> */
    private const array TEACHERS = [
        self::HERALD => ['jmeno' => 'Petr', 'prijmeni' => 'Ukázka', 'titulPred' => 'doc. Ing.', 'titulZa' => 'Ph.D.', 'katedra' => 'KIV', 'email' => 'ukazka@example.com', 'room' => ['UC', '304']],
        self::LUCIE => ['jmeno' => 'Lucie', 'prijmeni' => 'Vzorová', 'titulPred' => 'Ing.', 'titulZa' => 'Ph.D.', 'katedra' => 'KIV', 'email' => 'vzorova@example.com', 'room' => ['UC', '351']],
        self::TOMAS => ['jmeno' => 'Tomáš', 'prijmeni' => 'Příklad', 'titulPred' => 'Mgr.', 'titulZa' => null, 'katedra' => 'KMA', 'email' => 'priklad@example.com', 'room' => ['UN', '525']],
        self::ADVISOR => ['jmeno' => 'Alena', 'prijmeni' => 'Vzorná', 'titulPred' => null, 'titulZa' => null, 'katedra' => 'DAV', 'email' => 'vzorna@example.com', 'room' => ['UC', '157']],
    ];

    /**
     * Code => name, semester and year of the plan the student is on.
     *
     * @var array<string, array{string, int, string}>
     */
    private const array FIRST_YEAR = [
        'KIV/DB1' => ['Databázové systémy 1', 6, 'ZS'],
        'KIV/PPA' => ['Počítače a programování', 5, 'ZS'],
        'KIV/UVSI' => ['Úvod do studia informatiky', 2, 'ZS'],
        'KMA/LAA' => ['Lineární algebra', 5, 'ZS'],
        'KMA/MA1' => ['Matematická analýza 1', 6, 'ZS'],
        'KIV/ADT' => ['Aplikace datových struktur', 5, 'LS'],
        'KIV/IDT' => ['Implementace datových struktur', 5, 'LS'],
        'KIV/PCT' => ['Počítačová technika', 5, 'LS'],
        'KIV/ZPP' => ['Základy programátorské praxe', 3, 'LS'],
        'KMA/DMA' => ['Diskrétní matematika', 4, 'LS'],
        'UJP/AEP3' => ['Akademická angličtina 3', 4, 'ZS'],
    ];

    /** Grades earned in the first year, keyed by code. "S" is a zápočet only. */
    private const array GRADES = [
        'KIV/DB1' => '1', 'KIV/PPA' => '2', 'KIV/UVSI' => 'S', 'KMA/LAA' => '3', 'KMA/MA1' => '2',
        'KIV/ADT' => '2', 'KIV/IDT' => '1', 'KIV/PCT' => '3', 'KIV/ZPP' => 'S', 'KMA/DMA' => '2', 'UJP/AEP3' => '1',
    ];

    /** Physical education, taken in both semesters of the first year for a zápočet and one credit. */
    private const string PHYSICAL_EDUCATION = 'UTS/TV';

    /** @var array<string, array{string, int, string}> */
    private const array CURRENT = [
        'KIV/OKS' => ['Ověřování kvality software', 4, 'ZS'],
        'KIV/PC' => ['Programování v jazyce C', 6, 'ZS'],
        'KIV/TI' => ['Teoretická informatika', 6, 'ZS'],
        'KIV/UPG' => ['Úvod do počítačové grafiky', 5, 'ZS'],
        'KIV/WEB' => ['Webové aplikace', 4, 'ZS'],
        'KMA/PSA' => ['Pravděpodobnost a statistika A', 5, 'ZS'],
    ];

    /** @var array<string, array{string, int, string}> */
    private const array SUMMER = [
        'KIV/MNS' => ['Modelování a návrh software', 4, 'LS'],
        'KIV/PPG' => ['Paradigmata programování', 6, 'LS'],
        'KIV/UIR' => ['Umělá inteligence a rozpoznávání', 6, 'LS'],
        'KIV/UPP' => ['Úvod do paralelního programování', 4, 'LS'],
        'KIV/ZSW-E' => ['Základy softwarového inženýrství', 6, 'LS'],
    ];

    /** weekday (1 = Monday), from, to, subject, kind, building, room, teacher. */
    private const array WINTER_WEEK = [
        [1, '09:20', '11:00', 'KMA/PSA', 'Přednáška', 'UN', '101', self::TOMAS],
        [1, '11:10', '12:50', 'KIV/OKS', 'Cvičení', 'UC', '326', self::LUCIE],
        [2, '07:30', '09:10', 'KIV/PC', 'Cvičení', 'UC', '350', self::LUCIE],
        [2, '13:00', '15:30', 'KIV/TI', 'Přednáška', 'EP', '120', self::HERALD],
        [3, '09:20', '11:00', 'KIV/WEB', 'Přednáška', 'UP', '104', self::HERALD],
        [3, '11:10', '12:50', 'KIV/UPG', 'Cvičení', 'UC', '326', self::LUCIE],
        [4, '07:30', '09:10', 'KIV/TI', 'Cvičení', 'UC', '324', self::LUCIE],
        [4, '10:15', '12:45', 'KIV/PC', 'Přednáška', 'EP', '130', self::HERALD],
        [5, '08:25', '10:05', 'KIV/OKS', 'Přednáška', 'US', '217', self::HERALD],
    ];

    private const array SUMMER_WEEK = [
        [1, '09:20', '11:00', 'KIV/PPG', 'Přednáška', 'EP', '120', self::HERALD],
        [2, '11:10', '12:50', 'KIV/UIR', 'Přednáška', 'UP', '104', self::HERALD],
        [2, '13:00', '14:40', 'KIV/UIR', 'Cvičení', 'UC', '326', self::LUCIE],
        [3, '07:30', '09:10', 'KIV/UPP', 'Cvičení', 'UC', '350', self::LUCIE],
        [4, '09:20', '11:00', 'KIV/ZSW-E', 'Přednáška', 'US', '217', self::HERALD],
        [4, '13:00', '14:40', 'KIV/MNS', 'Cvičení', 'UC', '324', self::LUCIE],
    ];

    public static function today(): CarbonImmutable
    {
        return CarbonImmutable::today('Europe/Prague');
    }

    /** The starting year of the current academic year. */
    public static function academicYear(): int
    {
        $today = self::today();

        return $today->month >= 9 ? $today->year : $today->year - 1;
    }

    /**
     * @return array<string, mixed>
     */
    public static function identity(): array
    {
        return [
            'jmeno' => 'Jana',
            'prijmeni' => 'Ukázková',
            'titulPred' => null,
            'titulZa' => null,
            'email' => 'jana.ukazkova@example.com',
            'stagUserInfo' => [[
                'userName' => self::OS_CISLO,
                'role' => 'ST',
                'roleNazev' => 'Student',
                'fakulta' => 'FAV',
                'katedra' => null,
                'ucitIdno' => null,
                'osCislo' => self::OS_CISLO,
                'email' => 'jana.ukazkova@example.com',
            ]],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function studentInfo(): array
    {
        $advisor = self::TEACHERS[self::ADVISOR];

        return [
            'osCislo' => self::OS_CISLO,
            'userName' => 'ukazkova',
            'email' => 'jana.ukazkova@example.com',
            'stav' => 'S',
            'formaSp' => 'P',
            'typSp' => 'B',
            'rocnik' => '2',
            'nazevSp' => 'Softwarové inženýrství',
            'kodSp' => 'B0613A140037',
            'fakultaSp' => 'FAV',
            'stprIdno' => (string) self::PROGRAMME_ID,
            'oborKomb' => 'SWI23bp',
            'oborIdnos' => '4610',
            'studReferentkaPrijmeniJmeno' => $advisor['prijmeni'].' '.$advisor['jmeno'],
            'studReferentkaEmail' => $advisor['email'],
            'studReferentkaTelefon' => '377 000 000',
            'studReferentkaUcitidno' => (string) self::ADVISOR,
        ];
    }

    /**
     * The first year in the previous academic year, the second one now.
     *
     * @return list<array<string, mixed>>
     */
    public static function grades(): array
    {
        $last = (string) (self::academicYear() - 1);
        $now = (string) self::academicYear();
        $rows = [];

        foreach (self::FIRST_YEAR as $code => [, , $semester]) {
            $rows[] = self::gradeRow($code, $last, $semester, self::GRADES[$code]);
        }

        foreach (['ZS', 'LS'] as $semester) {
            $rows[] = self::gradeRow(self::PHYSICAL_EDUCATION, $last, $semester, 'S');
        }

        foreach (self::CURRENT as $code => [, , $semester]) {
            $rows[] = self::gradeRow($code, $now, $semester, null);
        }

        return $rows;
    }

    /**
     * Names and credits of every enrolled subject.
     *
     * @return list<array<string, mixed>>
     */
    public static function subjectCatalogueOfStudent(): array
    {
        $rows = [];

        foreach (['-1' => self::FIRST_YEAR, '0' => self::CURRENT] as $offset => $subjects) {
            foreach ($subjects as $code => [$name, $credits, $semester]) {
                [$department, $short] = explode('/', $code);
                $rows[] = [
                    'osCislo' => self::OS_CISLO,
                    'semestr' => $semester,
                    'rok' => (string) (self::academicYear() + (int) $offset),
                    'katedra' => $department,
                    'zkratka' => $short,
                    'absolvoval' => (string) $offset === '-1' ? 'A' : 'N',
                    'nazevPredmetu' => $name,
                    'pocetKreditu' => $credits,
                ];
            }
        }

        [$department, $short] = explode('/', self::PHYSICAL_EDUCATION);

        foreach (['ZS', 'LS'] as $semester) {
            $rows[] = [
                'osCislo' => self::OS_CISLO,
                'semestr' => $semester,
                'rok' => (string) (self::academicYear() - 1),
                'katedra' => $department,
                'zkratka' => $short,
                'absolvoval' => 'A',
                'nazevPredmetu' => 'Tělesná výchova',
                'pocetKreditu' => 1,
            ];
        }

        return $rows;
    }

    /**
     * `vsp/getStudent` as XML, consistent with {@see self::grades()}.
     */
    public static function studentRecordXml(): string
    {
        $subject = function (string $code, int $year, string $semester, int $credits, bool $passed, ?string $grade): string {
            [$department, $short] = explode('/', $code);

            return '<predmety>'
                ."<pracZkr>{$department}</pracZkr><zkrPredm>{$short}</zkrPredm>"
                ."<rokPlatnosti>{$year}</rokPlatnosti><semestr>{$semester}</semestr>"
                ."<statut>A</statut><kredity>{$credits}</kredity>"
                .'<uspesneAbsolvovany>'.($passed ? 'true' : 'false').'</uspesneAbsolvovany><uznano>false</uznano>'
                .'<praveStudovan>'.($passed ? 'false' : 'true').'</praveStudovan><zapsanProPristiRok>false</zapsanProPristiRok>'
                .($grade === null ? '' : "<znamkaHodnoceni>{$grade}</znamkaHodnoceni><znamkaPokus>1</znamkaPokus>")
                .'</predmety>';
        };

        $current = self::academicYear();
        $earned = 0;
        $firstYear = '';

        foreach (self::FIRST_YEAR as $code => [, $credits, $semester]) {
            $earned += $credits;
            $firstYear .= $subject($code, $current - 1, $semester, $credits, true, self::GRADES[$code]);
        }

        foreach (['ZS', 'LS'] as $semester) {
            $earned++;
            $firstYear .= $subject(self::PHYSICAL_EDUCATION, $current - 1, $semester, 1, true, 'S');
        }

        $secondYear = '';

        foreach (self::CURRENT as $code => [, $credits, $semester]) {
            $secondYear .= $subject($code, $current, $semester, $credits, false, null);
        }

        return '<?xml version="1.0" encoding="UTF-8"?>'
            .'<ns2:vspStudent xmlns:ns2="http://stag-ws.zcu.cz/">'
            .'<kredityNutnoZiskatProgram>180</kredityNutnoZiskatProgram>'
            ."<kredityZiskaneCelkem>{$earned}</kredityZiskaneCelkem><kredityUznaneCelkem>0</kredityUznaneCelkem>"
            .'<rokyStudia><rokPlatnosti>'.($current - 1).'</rokPlatnosti><rocnik>1</rocnik><obory><stplIdno>'.self::PLAN_ID."</stplIdno>{$firstYear}</obory></rokyStudia>"
            ."<rokyStudia><rokPlatnosti>{$current}</rokPlatnosti><rocnik>2</rocnik><obory><stplIdno>".self::PLAN_ID."</stplIdno>{$secondYear}</obory></rokyStudia>"
            .'</ns2:vspStudent>';
    }

    /**
     * Weekly classes in the teaching weeks and the registered exams, as
     * `rozvrhy/getRozvrhByStudent` returns them.
     *
     * @return list<array<string, mixed>>
     */
    public static function timetable(CarbonImmutable $from, CarbonImmutable $to, array $registeredTermIds): array
    {
        $events = [];
        $exams = collect(self::examTerms($registeredTermIds))->filter(fn (array $term) => $term['zapsan']);

        for ($date = $from; $date->lte($to); $date = $date->addDay()) {
            foreach (self::classesOn($date) as [, $start, $end, $code, $kind, $building, $room, $teacher]) {
                $events[] = self::event($date, $start, $end, $code, $kind, $building, $room, $teacher, 'R');
            }

            foreach ($exams as $term) {
                if ($term['datum']['value'] === $date->format('j.n.Y')) {
                    $code = $term['katedra'].'/'.$term['predmet'];
                    $events[] = self::event($date, substr($term['casOd'], 0, 5), substr($term['casDo'], 0, 5), $code, $term['typTerminu'], $term['budova'], $term['mistnost'], (int) $term['ucitIdno'], 'Z');
                }
            }
        }

        return $events;
    }

    /**
     * Exam terms in the coming weeks, as `terminy/getTerminyProStudenta`
     * returns them. Which ones the student is on comes from the demo state.
     *
     * @param  list<int>  $registeredTermIds
     * @param  list<int>  $queuedTermIds
     * @return list<array<string, mixed>>
     */
    public static function examTerms(array $registeredTermIds, array $queuedTermIds = []): array
    {
        $plan = [
            [9100001, 'KIV/PC', 'Zkouška', 3, '09:00', '11:00', 'UC', '350', self::HERALD, 14, 20],
            [9100002, 'KIV/PC', 'Zkouška', 17, '09:00', '11:00', 'UC', '350', self::HERALD, 6, 20],
            [9100003, 'KIV/OKS', 'Zkouška', 8, '08:00', '10:00', 'US', '217', self::HERALD, 58, 77],
            [9100004, 'KIV/WEB', 'Zkouška', 13, '10:00', '12:00', 'UP', '104', self::HERALD, 40, null],
            [9100005, 'KMA/PSA', 'Zápočet', 6, '13:00', '14:30', 'UN', '101', self::TOMAS, 25, 25],
            [9100006, 'KIV/TI', 'Zkouška', 21, '13:00', '15:00', 'EP', '120', self::LUCIE, 3, 40],
            [9100007, 'KIV/UPG', 'Zkouška', 24, '09:00', '12:00', 'UC', '326', self::LUCIE, 11, 24],
        ];

        return array_map(function (array $row) use ($registeredTermIds, $queuedTermIds) {
            [$id, $code, $type, $days, $start, $end, $building, $room, $teacher, $taken, $limit] = $row;
            [$department, $short] = explode('/', $code);
            $date = self::examDay(self::today()->addDays($days));
            $registered = in_array($id, $registeredTermIds, true);
            $full = $limit !== null && $taken >= $limit;
            $person = self::TEACHERS[$teacher];

            return [
                'termIdno' => $id,
                'ucitIdno' => $teacher,
                'ucitel' => ['ucitIdno' => $teacher, 'jmeno' => $person['jmeno'], 'prijmeni' => $person['prijmeni'], 'titulPred' => $person['titulPred'], 'titulZa' => $person['titulZa']],
                'predmet' => $short,
                'katedra' => $department,
                'rok' => (string) self::academicYear(),
                'semestr' => 'ZS',
                'datum' => ['value' => $date->format('j.n.Y')],
                'obsazeni' => (string) ($taken + ($registered ? 1 : 0)),
                'limit' => $limit === null ? null : (string) max($limit, $taken + ($registered ? 1 : 0)),
                'casOd' => $start.':00',
                'casDo' => $end.':00',
                'budova' => $building,
                'mistnost' => $room,
                'kontakt' => null,
                'poznamka' => $id === 9100001 ? 'Vezměte si s sebou JIS kartu.' : null,
                'opravny' => 'N',
                'deadlineDatumPrihlaseni' => ['value' => $date->subDay()->format('j.n.Y').' 12:00'],
                'deadlineDatumOdhlaseni' => ['value' => $date->subDay()->format('j.n.Y').' 12:00'],
                'zacatekPrihlasovani' => null,
                'platnost' => 'A',
                'typTerminu' => $type,
                'grteIdno' => null,
                'osCislo' => self::OS_CISLO,
                'zapsan' => $registered,
                'lzeZapsatOdepsat' => $registered || ! $full,
                'kodDuvoduProcNelzeZapsatOdepsat' => ! $registered && $full ? 'OBSAZENO' : null,
                'textDuvoduProcNelzeZapsatOdepsat' => ! $registered && $full ? 'Termín je plný' : null,
                'popisDuvoduProcNelzeZapsatOdepsat' => null,
                'frontaZapsan' => in_array($id, $queuedTermIds, true),
                'frontaLzeZapsatOdepsat' => $full && ! $registered,
                'frontaKodDuvoduProcNelzeZapsatOdepsat' => null,
                'frontaTextDuvoduProcNelzeZapsatOdepsat' => null,
                'frontaPopisDuvoduProcNelzeZapsatOdepsat' => null,
            ];
        }, $plan);
    }

    /** The terms the demo student starts out registered on. */
    public const array REGISTERED_AT_START = [9100001, 9100003, 9100004];

    /**
     * @param  list<int>  $read
     * @return list<array<string, mixed>>
     */
    public static function notifications(array $read): array
    {
        $now = self::today();
        $rows = [
            [8800001, 'Vypsán nový termín předmětu KIV/TI', 'Byl vypsán nový termín typu \'Zkouška\' pro předmět \'KIV/TI - Teoretická informatika\'.', 0, null],
            [8800002, 'Zapsán zápočet z KIV/OKS', 'Vyučující zapsal zápočet z předmětu KIV/OKS - Ověřování kvality software.', 2, null],
            [8800003, 'Zápis do letního semestru', 'Nezapomeňte si do konce zkouškového období upravit předměty pro letní semestr.', 5, 1],
        ];

        return array_map(function (array $row) use ($now, $read) {
            [$id, $subject, $message, $daysAgo, $readDaysAgo] = $row;
            $readAt = in_array($id, $read, true) ? $now : ($readDaysAgo !== null ? $now->subDays($readDaysAgo) : null);

            return [
                'notiIdno' => $id,
                'predmet' => $subject,
                'zprava' => $message,
                'odeslano' => ['value' => $now->subDays($daysAgo)->setTime(10, 15)->format('j.n.Y H:i')],
                'precteno' => $readAt === null ? null : ['value' => $readAt->setTime(18, 0)->format('j.n.Y H:i')],
                'url' => null,
            ];
        }, $rows);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function rooms(): array
    {
        $rooms = [
            ['UC', '304', 'Kancelář', 2, '3', 'KIV'],
            ['UC', '324', 'Učebna', 30, '3', 'KIV'],
            ['UC', '326', 'Laboratoř', 24, '3', 'KIV'],
            ['UC', '336', 'Laboratoř', 20, '3', 'KIV'],
            ['UC', '350', 'Laboratoř', 24, '3', 'KIV'],
            ['UC', '157', 'Kancelář', 2, '1', 'DAV'],
            ['UN', '101', 'Posluchárna', 150, '1', 'KMA'],
            ['UP', '104', 'Posluchárna', 200, '1', 'FAV'],
            ['EP', '120', 'Posluchárna', 250, '1', 'FEK'],
            ['EP', '130', 'Posluchárna', 120, '1', 'FEK'],
            ['US', '217', 'Učebna', 90, '2', 'KIV'],
        ];

        return array_map(fn (array $room) => [
            'zkrBudovy' => $room[0],
            'cisloMistnosti' => $room[1],
            'typ' => $room[2],
            'kapacita' => $room[3],
            'podlazi' => $room[4],
            'pracoviste' => $room[5],
            'katedra' => $room[5],
            'adresaBudovy' => 'Univerzitní, Plzeň',
            'poznamka' => null,
            'budovaGPSX' => 13.3523,
            'budovaGPSY' => 49.7265,
        ], $rooms);
    }

    /**
     * Directory rows, as `ucitel/getUciteleKatedry` returns them.
     *
     * @return list<array<string, mixed>>
     */
    public static function teachers(string $department): array
    {
        $rows = [];

        foreach (self::TEACHERS as $id => $teacher) {
            if (in_array($department, ['REK', 'FAV', $teacher['katedra']], true)) {
                $rows[] = self::teacher($id);
            }
        }

        return array_values(array_filter($rows));
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function teacher(int $id): ?array
    {
        $teacher = self::TEACHERS[$id] ?? null;

        return $teacher === null ? null : [
            'ucitIdno' => $id,
            'jmeno' => $teacher['jmeno'],
            'prijmeni' => $teacher['prijmeni'],
            'titulPred' => $teacher['titulPred'],
            'titulZa' => $teacher['titulZa'],
            'platnost' => 'A',
            'zamestnanec' => 'A',
            'katedra' => $teacher['katedra'],
            'pracovisteDalsi' => null,
            'email' => $teacher['email'],
            'telefon' => null,
            'telefon2' => null,
            'url' => null,
            'zkrBudovy' => $teacher['room'][0],
            'cisloMistnosti' => $teacher['room'][1],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function businessCard(int $id): array
    {
        $teacher = self::TEACHERS[$id] ?? null;

        return $teacher === null ? [] : [
            'info' => ['showMistnost' => 'A', 'www' => null, 'update' => self::today()->subMonths(2)->toDateString()],
            'tsLinky' => ['linky' => [['budova' => $teacher['room'][0], 'mistnost' => $teacher['room'][1], 'zkratkaPracoviste' => $teacher['katedra']]]],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function subjectsOfTeacher(int $id): array
    {
        $rows = [];

        foreach (self::CURRENT + self::SUMMER as $code => [$name]) {
            $lectures = collect(self::WINTER_WEEK)->merge(self::SUMMER_WEEK)
                ->filter(fn (array $class) => $class[3] === $code && $class[7] === $id);

            if ($lectures->isEmpty()) {
                continue;
            }

            [$department, $short] = explode('/', $code);
            $isLecturer = $lectures->contains(fn (array $class) => $class[4] === 'Přednáška');
            $isInstructor = $lectures->contains(fn (array $class) => $class[4] === 'Cvičení');

            $rows[] = [
                'katedra' => $department,
                'zkratka' => $short,
                'nazev' => $name,
                'rok' => (string) self::academicYear(),
                'garant' => $isLecturer ? 'ANO' : 'NE',
                'garantPodil' => $isLecturer ? 100 : null,
                'prednasejici' => $isLecturer ? 'ANO' : 'NE',
                'prednasejiciPodil' => $isLecturer ? 100 : null,
                'cvicici' => $isInstructor ? 'ANO' : 'NE',
                'cviciciPodil' => $isInstructor ? 100 : null,
                'seminarici' => 'NE',
                'seminariciPodil' => null,
                'examinator' => $isLecturer ? 'ANO' : 'NE',
            ];
        }

        return $rows;
    }

    /**
     * The plan's subjects, as `predmety/getPredmetyByFakulta` returns them.
     *
     * @return list<array<string, mixed>>
     */
    public static function facultySubjects(): array
    {
        $rows = [];

        foreach (self::FIRST_YEAR + self::CURRENT + self::SUMMER as $code => [$name, , $semester]) {
            [$department, $short] = explode('/', $code);
            $rows[] = [
                'katedra' => $department,
                'zkratka' => $short,
                'rok' => (string) self::academicYear(),
                'nazev' => $name,
                'maVyuku' => 'A',
                'vyukaZS' => $semester === 'ZS' ? 'A' : 'N',
                'vyukaLS' => $semester === 'LS' ? 'A' : 'N',
                'nabizetPrijezdyEcts' => 'N',
                'jazyk1' => 'CZ',
                'jazyk2' => null,
                'jazyk3' => null,
                'jazyk4' => null,
            ];
        }

        return $rows;
    }

    /**
     * @return list<array{int, string, string, string, string, string, string, int}>
     */
    private static function classesOn(CarbonImmutable $date): array
    {
        $month = $date->month;
        $day = $date->day;

        /* Roughly the ZČU teaching periods. */
        $week = match (true) {
            ($month === 9 && $day >= 21) || in_array($month, [10, 11], true) || ($month === 12 && $day <= 18) => self::WINTER_WEEK,
            ($month === 2 && $day >= 10) || in_array($month, [3, 4], true) || ($month === 5 && $day <= 15) => self::SUMMER_WEEK,
            default => [],
        };

        return array_values(array_filter($week, fn (array $class) => $class[0] === $date->dayOfWeekIso));
    }

    /**
     * Exams fall on working days, and not over the Christmas break: a date
     * inside it moves past New Year, keeping the gaps between terms.
     */
    private static function examDay(CarbonImmutable $date): CarbonImmutable
    {
        if (($date->month === 12 && $date->day >= 21) || ($date->month === 1 && $date->day <= 3)) {
            $date = $date->addDays(14);
        }

        return $date->isWeekend() ? $date->next('Monday') : $date;
    }

    /**
     * @return array<string, mixed>
     */
    private static function event(CarbonImmutable $date, string $from, string $to, string $code, string $kind, string $building, string $room, int $teacher, string $type): array
    {
        [$department, $short] = explode('/', $code);
        $person = self::TEACHERS[$teacher];
        $name = trim($person['titulPred'].' '.$person['jmeno'].' '.$person['prijmeni'].($person['titulZa'] ? ', '.$person['titulZa'] : ''));

        return [
            'datum' => ['value' => $date->format('j.n.Y')],
            'druhAkce' => $type,
            'typAkce' => $kind,
            'katedra' => $department,
            'predmet' => $short,
            'nazev' => (self::FIRST_YEAR + self::CURRENT + self::SUMMER)[$code][0],
            'hodinaSkutOd' => ['value' => $from],
            'hodinaSkutDo' => ['value' => $to],
            'budova' => $building,
            'mistnost' => $room,
            'vsichniUciteleUcitIdno' => (string) $teacher,
            'vsichniUciteleJmenaTitulySPodily' => "'{$name}' (100)",
            'tydenZkr' => 'K',
            'nekonaSe' => null,
            'kapacitaMistnosti' => null,
            'planObsazeni' => null,
            'obsazeni' => null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function gradeRow(string $code, string $year, string $semester, ?string $grade): array
    {
        [$department, $short] = explode('/', $code);
        $passed = $grade !== null;
        $numeric = $passed && $grade !== 'S';
        /* Exams at the end of the semester, in the calendar year after the winter one started. */
        $date = $semester === 'ZS' ? '20.1.'.((int) $year + 1) : '10.6.'.((int) $year + 1);
        $isExam = $grade !== 'S' && ! str_starts_with($code, 'UJP/') && ! str_starts_with($code, 'UTS/');

        return [
            'katedra' => $department,
            'zkratka' => $short,
            'rok' => $year,
            'semestr' => $semester,
            'os_cislo' => self::OS_CISLO,
            'jmeno' => 'Jana',
            'prijmeni' => 'Ukázková',
            'zk_tyhoidno' => $isExam || $numeric ? 1 : null,
            'zk_hodnidno' => $numeric ? (int) $grade : null,
            'zk_typ_hodnoceni' => $isExam || $numeric ? '1|2|3|4' : null,
            'zk_datum' => $numeric ? $date : '',
            'zk_hodnoceni' => $numeric ? $grade : '',
            'zk_body' => '',
            'zk_pokus' => $numeric ? '1' : '0',
            'zk_ucit_idno' => $numeric ? (string) self::HERALD : '',
            'zk_ucit_jmeno' => $numeric ? 'Ukázka Petr' : '',
            'zppzk_tyhoidno' => 2,
            'zppzk_hodnidno' => $passed ? 5 : null,
            'zppzk_typ_hodnoceni' => '',
            'zppzk_datum' => $passed ? $date : '',
            'zppzk_hodnoceni' => $passed ? 'S' : '',
            'zppzk_pokus' => $passed ? '1' : '0',
            'zppzk_ucit_idno' => $passed ? (string) self::LUCIE : '',
            'zppzk_ucit_jmeno' => $passed ? 'Vzorová Lucie' : '',
            'stavAbsolvovani' => $passed ? 'A' : 'S',
        ];
    }
}

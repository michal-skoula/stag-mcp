<?php

namespace App\Mcp\Tools;

use App\Contracts\StagClient;
use App\Exceptions\StagException;
use App\Mcp\Concerns\PaginatesResponses;
use App\Mcp\Concerns\RequiresStagLogin;
use App\Mcp\Concerns\ResolvesStagIdentity;
use App\Models\User;
use App\Services\Grades\ClassRoster;
use App\Services\Grades\GradeScales;
use App\Services\Stag\ReferenceData;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get-class-grades')]
#[Title('Get class grades')]
#[Description('For teachers: results of everyone enrolled in a subject the caller teaches, as totals (passed, failed, still open) and the spread of exam and zápočet grades. With include_students it also lists each student\'s personal number, name and results. Call it only when a teacher asks about their own class. Needs department and code; year and semester default to the current academic year and both semesters.')]
#[IsReadOnly]
#[IsOpenWorld(false)]
class GetClassGradesTool extends Tool
{
    use PaginatesResponses;
    use RequiresStagLogin;
    use ResolvesStagIdentity;

    // Docs: https://stag-ws.zcu.cz/ws/web?pp_locale=en&selectedTyp=REST&pp_reqType=render&pp_page=serviceList&addr=%2Fservices%2Frest2%2Fznamky

    /**
     * Only teachers get this tool: it lists other people's grades, so it shows
     * up once the user chose a teaching role in their preferences.
     */
    public function shouldRegister(): bool
    {
        $user = auth()->user();

        return $user instanceof User && (bool) $user->preferences?->stag_role_teaches;
    }

    protected function paginationDefault(): int
    {
        return 50;
    }

    protected function paginationMax(): int
    {
        return 500;
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'department' => $schema->string()->description('Department abbreviation of the subject, e.g. "KIV".')->required(),
            'code' => $schema->string()->description('Subject code, e.g. "PPA1".')->required(),
            'year' => $schema->anyOf([$schema->string(), $schema->integer()])
                ->description('Academic year as its starting year (2025 = 2025/2026). Defaults to the current one.'),
            'semester' => $schema->string()->enum(['winter', 'summer', 'both'])->description('Semester. Both when omitted.'),
            'include_students' => $schema->boolean()
                ->description('Also list every student with their personal number, name and results. Only when the teacher asks for individual students.')
                ->default(false),
            ...$this->paginationInputSchema($schema, 'students'),
        ];
    }

    /**
     * @return array<string, Type>
     */
    public function outputSchema(JsonSchema $schema): array
    {
        $nullableString = fn () => $schema->anyOf([$schema->string()])->nullable();
        $nullableInt = fn () => $schema->anyOf([$schema->integer()])->nullable();

        $distribution = fn (string $what) => $schema->array()->description("How many students hold each {$what} grade.")->items($schema->object([
            'grade' => $nullableString()->description('STAG grade, or null for none yet.'),
            'count' => $schema->integer(),
        ]));

        $assessment = $schema->anyOf([$schema->object([
            'grade' => $nullableString(),
            'date' => $nullableString()->description('ISO date.'),
            'attempt' => $nullableInt(),
            'points' => $nullableString(),
        ])])->nullable();

        return [
            'subject' => $schema->object([
                'department' => $schema->string(),
                'code' => $schema->string(),
                'year' => $schema->string(),
                'semester' => $schema->string(),
            ]),
            'summary' => $schema->object([
                'students' => $schema->integer()->description('Enrolments on the subject.'),
                'passed' => $schema->integer()->description('Passed or recognised.'),
                'failed' => $schema->integer()->description('Concluded without passing.'),
                'in_progress' => $schema->integer()->description('Still open.'),
                'exam_grades' => $distribution('exam'),
                'zapocet_grades' => $distribution('zápočet'),
            ]),
            'total' => $nullableInt()->description('Students in the list, set with include_students.'),
            'offset' => $nullableInt(),
            'count' => $nullableInt(),
            'students' => $schema->anyOf([$schema->array()->items($schema->object([
                'student_id' => $schema->string(),
                'name' => $schema->string(),
                'status' => $schema->string()->description('passed, failed, in_progress, recognised, ...'),
                'exam' => $assessment,
                'zapocet' => $assessment,
            ]))])->nullable()->description('Only with include_students.'),
        ];
    }

    /**
     * Handle the tool request.
     *
     * @throws StagException
     */
    protected function handleForStagUser(Request $request, StagClient $stag): ResponseFactory|Response
    {
        $validated = $request->validate([
            'department' => ['required', 'string', 'regex:/^[\pL\pN-]{1,20}$/u'],
            'code' => ['required', 'string', 'regex:/^[\pL\pN-]{1,20}$/u'],
            'year' => ['nullable', 'integer', 'min:1990', 'max:2100'],
            'semester' => ['nullable', 'string', Rule::in(['winter', 'summer', 'both'])],
            'include_students' => ['nullable', 'boolean'],
            ...$this->paginationRules(),
        ], [
            'department' => 'department is required and must be a department abbreviation, e.g. "KIV".',
            'code' => 'code is required and must be the subject code within the department, e.g. "PPA1".',
            'year' => 'year must be an academic year as its starting year, e.g. 2025 for 2025/2026.',
            'semester' => 'semester must be "winter", "summer" or "both".',
            'include_students' => 'include_students must be true or false.',
            ...$this->paginationMessages(),
        ]);

        $teacher = $this->resolveTeacherRole($stag);

        if ($teacher === null) {
            return Response::error('This account has no teaching role in STAG, so it cannot read class grades.');
        }

        $today = Carbon::today();
        $year = (string) ($validated['year'] ?? ($today->month >= 9 ? $today->year : $today->year - 1));
        $semester = $validated['semester'] ?? 'both';

        $rows = $stag->get('znamky/getZnamkyByPredmet', [
            'katedra' => $validated['department'],
            'zkratka' => $validated['code'],
            'rok' => $year,
            'semestr' => ['winter' => 'ZS', 'summer' => 'LS', 'both' => '%'][$semester],
            'stagUser' => $teacher['userName'],
        ])['student_na_predmetu'] ?? [];

        if ($rows === []) {
            return Response::error("STAG returned no students for {$validated['department']}/{$validated['code']} in {$year}. Check the subject and year, and that you teach it.");
        }

        $scales = GradeScales::fromPayload((new ReferenceData($stag))->gradingScales()->data);
        $roster = ClassRoster::build($rows, $scales);

        $response = [
            'subject' => [
                'department' => $validated['department'],
                'code' => $validated['code'],
                'year' => $year,
                'semester' => $semester,
            ],
            'summary' => $roster->summary(),
            'total' => null,
            'offset' => null,
            'count' => null,
            'students' => null,
        ];

        if ($validated['include_students'] ?? false) {
            $response = [...$response, ...$this->paginate($roster->students(), $validated, 'students')];
        }

        return Response::structured($response);
    }
}

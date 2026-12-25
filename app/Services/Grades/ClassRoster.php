<?php

namespace App\Services\Grades;

use App\Mcp\Enums\SubjectCompletionStatus;
use Collator;

/**
 * Every enrolment on one subject, from `znamky/getZnamkyByPredmet`.
 *
 * The rows carry far more than a teacher needs to ask about, including health
 * related accommodations (`zdrSpecifikaUlevy`) and prerequisite flags. Only
 * the personal number, the name and the assessments are ever kept.
 */
final readonly class ClassRoster
{
    /**
     * @param  list<array{student_id: string, name: string, status: string, exam: ?array<string, mixed>, zapocet: ?array<string, mixed>}>  $students
     */
    private function __construct(private array $students) {}

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    public static function build(array $rows, GradeScales $scales): self
    {
        $students = array_map(function (array $row) use ($scales) {
            $subject = Subject::fromRow($row + ['katedra' => '', 'zkratka' => '', 'rok' => '', 'semestr' => ''], [], $scales)->toArray();

            return [
                'student_id' => (string) ($row['os_cislo'] ?? ''),
                'name' => trim(($row['prijmeni'] ?? '').' '.($row['jmeno'] ?? '')),
                'status' => SubjectCompletionStatus::tryFrom((string) ($row['stavAbsolvovani'] ?? ''))?->status() ?? 'unknown',
                'exam' => self::trim($subject['exam']),
                'zapocet' => self::trim($subject['zapocet']),
            ];
        }, $rows);

        /* Czech collation, or "Černý" would sort after "Zelený". */
        $collator = new Collator('cs_CZ');

        usort($students, fn (array $a, array $b) => $collator->compare($a['name'], $b['name']) ?: strcmp($a['student_id'], $b['student_id']));

        return new self($students);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function students(): array
    {
        return $this->students;
    }

    /**
     * @return array<string, mixed>
     */
    public function summary(): array
    {
        $statuses = array_count_values(array_column($this->students, 'status'));

        return [
            'students' => count($this->students),
            'passed' => ($statuses['passed'] ?? 0) + ($statuses['recognised'] ?? 0),
            'failed' => $statuses['failed'] ?? 0,
            'in_progress' => $statuses['in_progress'] ?? 0,
            'exam_grades' => $this->distribution('exam'),
            'zapocet_grades' => $this->distribution('zapocet'),
        ];
    }

    /**
     * Students with no such assessment at all are left out: a subject without
     * an exam has no exam grades to spread.
     *
     * @return list<array{grade: ?string, count: int}>
     */
    private function distribution(string $assessment): array
    {
        $counts = [];

        foreach ($this->students as $student) {
            if ($student[$assessment] !== null) {
                $grade = $student[$assessment]['grade'] ?? '';
                $counts[$grade] = ($counts[$grade] ?? 0) + 1;
            }
        }

        ksort($counts, SORT_STRING);

        return array_map(
            fn (int|string $grade, int $count) => ['grade' => $grade === '' ? null : (string) $grade, 'count' => $count],
            array_keys($counts),
            array_values($counts),
        );
    }

    /**
     * @param  array<string, mixed>|null  $assessment
     * @return array<string, mixed>|null
     */
    private static function trim(?array $assessment): ?array
    {
        return $assessment === null ? null : [
            'grade' => $assessment['grade'],
            'date' => $assessment['date'],
            'attempt' => $assessment['attempt'],
            'points' => $assessment['points'],
        ];
    }
}

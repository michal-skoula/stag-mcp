<?php

namespace App\Services\StudyPlans;

/**
 * One study plan, from `vsp/getStudijniPlan` plus `programy/getPlanInfo`.
 *
 * vsp is the only place the subjects satisfying a block are listed, but its
 * own `pocetSemestru` is 0 on every plan and it has no plan name, so those
 * come from `getPlanInfo`. The raw payload is ~276 KB for a bachelor plan;
 * this keeps only what an audit or a reader needs, as plain arrays so the
 * repository can cache it.
 *
 * Each subject row is a slot with its own plan id rather than a subject code:
 * the same subject can sit twice in one block (`UTS/TV`, taken in two
 * semesters) and once in two blocks (`KIV/PRO`), so neither deduplicating
 * nor keying by code is safe.
 *
 * Two plan-level shapes need more than a flat list of blocks:
 *
 * - A plan with specialisations has one `skupinySegmentu` group per
 *   specialisation (`orIdno`), and the groups repeat the shared segments
 *   (the common A block, EU Track). Blocks are kept once by `blokIdno`, and
 *   a block found in only some groups gets a `track` naming the group.
 * - A segment's `minPocetAbsBBloku` says how many of its B blocks must be
 *   completed. When that is fewer than it has (Archeologie: 1 of 2), those
 *   blocks are alternatives and carry a `choice`.
 *
 * @phpstan-type Slot array{
 *     slot_id: int,
 *     code: string,
 *     name: ?string,
 *     name_en: ?string,
 *     credits: int,
 *     exam_type: ?string,
 *     hours: ?string,
 *     recommended_year: ?int,
 *     recommended_semester: ?string,
 *     state_exam: bool,
 *     prerequisites: list<string>,
 *     excludes: list<string>,
 *     replaces: list<string>,
 *     recommended_first: list<string>,
 * }
 * @phpstan-type Choice array{group: string, pick: int, of: int}
 * @phpstan-type Block array{
 *     id: int,
 *     segment: ?string,
 *     segment_en: ?string,
 *     track: ?string,
 *     name: ?string,
 *     name_en: ?string,
 *     statut: string,
 *     min_credits: ?int,
 *     max_credits: ?int,
 *     min_subjects: ?int,
 *     all_required: bool,
 *     choice: ?Choice,
 *     eu_track: bool,
 *     slots: list<Slot>,
 * }
 * @phpstan-type Plan array{
 *     id: int,
 *     name: ?string,
 *     semesters: ?int,
 *     credit_limit: ?int,
 *     valid_for: ?string,
 *     version: ?string,
 *     description_url: ?string,
 *     tracks: list<string>,
 *     blocks: list<Block>,
 * }
 */
final readonly class StudyPlan
{
    /**
     * @param  Plan  $plan
     */
    private function __construct(private array $plan) {}

    /**
     * @param  array<string, mixed>  $plan  `vsp/getStudijniPlan` as returned
     * @param  array<string, mixed>  $planInfo  `programy/getPlanInfo` as returned, or [] when refused
     */
    public static function fromStag(array $plan, array $planInfo): self
    {
        $groups = array_values(array_filter($plan['skupinySegmentu'] ?? [], 'is_array'));
        $tracks = self::trackNames($groups);
        $blocks = [];

        foreach ($groups as $groupIndex => $group) {
            foreach ($group['segmenty'] ?? [] as $segment) {
                $segmentName = self::text($segment['nazev'] ?? null) ?? self::nullIfBlank($segment['popis'] ?? null);
                $segmentNameEn = self::english($segment['nazev'] ?? null);
                $track = in_array(self::segmentKey($segment), $tracks['shared'], true) ? null : ($tracks['names'][$groupIndex] ?? null);
                $choice = self::choice($segment, $groupIndex);

                foreach ($segment['bloky'] ?? [] as $block) {
                    $id = (int) ($block['blokIdno'] ?? 0);
                    $key = $id > 0 ? "id:{$id}" : 'index:'.count($blocks);

                    $blocks[$key] ??= ['segment_en' => $segmentNameEn] + self::toBlock($block, $segmentName, $track, $choice);
                }
            }
        }

        return new self([
            'id' => (int) ($plan['stplIdno'] ?? $planInfo['stplIdno'] ?? 0),
            'name' => self::nullIfBlank($planInfo['nazev'] ?? null),
            'semesters' => self::positiveInt($planInfo['pocetSemestru'] ?? null),
            'credit_limit' => self::positiveInt($planInfo['limitKreditu'] ?? null),
            'valid_for' => self::nullIfBlank((string) ($plan['rokPlatnosti'] ?? $planInfo['rokPlatnosti'] ?? '')),
            'version' => self::nullIfBlank((string) ($plan['verze'] ?? $planInfo['verze'] ?? '')),
            'description_url' => self::nullIfBlank($plan['popisPlanuUrl'] ?? null),
            'tracks' => array_values(array_unique(array_filter($tracks['names']))),
            'blocks' => array_values($blocks),
        ]);
    }

    /**
     * @param  Plan  $plan  as produced by {@see toArray()}
     */
    public static function fromArray(array $plan): self
    {
        return new self($plan);
    }

    /**
     * @return Plan
     */
    public function toArray(): array
    {
        return $this->plan;
    }

    /**
     * The same plan with block and subject names in English where STAG has a
     * translation. STAG repeats the Czech name on untranslated plans.
     */
    public function translated(?string $language): self
    {
        if ($language !== 'en') {
            return $this;
        }

        $plan = $this->plan;

        foreach ($plan['blocks'] as &$block) {
            $block['name'] = $block['name_en'] ?? $block['name'];
            $block['segment'] = $block['segment_en'] ?? $block['segment'];

            foreach ($block['slots'] as &$slot) {
                $slot['name'] = $slot['name_en'] ?? $slot['name'];
            }
            unset($slot);
        }
        unset($block);

        return new self($plan);
    }

    public function id(): int
    {
        return $this->plan['id'];
    }

    public function name(): ?string
    {
        return $this->plan['name'];
    }

    /**
     * Specialisations the plan splits into, empty for a plan with one path.
     *
     * @return list<string>
     */
    public function tracks(): array
    {
        return $this->plan['tracks'];
    }

    /**
     * @return list<Block>
     */
    public function blocks(): array
    {
        return $this->plan['blocks'];
    }

    /**
     * With one group there are no tracks. With several, a segment present in
     * every group is shared, and each group is named after the segments only
     * it has ("FF-B-2026 SPSP-Sociologie, roč. 1,2,3,4").
     *
     * @param  list<array<string, mixed>>  $groups
     * @return array{shared: list<string>, names: array<int, ?string>}
     */
    private static function trackNames(array $groups): array
    {
        $segmentKeys = array_map(
            fn (array $group) => array_map(self::segmentKey(...), array_values(array_filter($group['segmenty'] ?? [], 'is_array'))),
            $groups,
        );

        if (count($groups) < 2) {
            return ['shared' => $segmentKeys[0] ?? [], 'names' => []];
        }

        $shared = array_values(array_intersect(...$segmentKeys));
        $names = [];

        foreach ($groups as $index => $group) {
            $own = array_filter(
                $group['segmenty'] ?? [],
                fn (mixed $segment) => is_array($segment) && ! in_array(self::segmentKey($segment), $shared, true),
            );
            $label = implode(', ', array_filter(array_map(
                fn (array $segment) => self::text($segment['nazev'] ?? null) ?? self::nullIfBlank($segment['popis'] ?? null),
                $own,
            )));

            $names[$index] = $label !== '' ? $label : 'Track '.($index + 1);
        }

        return ['shared' => $shared, 'names' => $names];
    }

    /**
     * @param  array<string, mixed>  $segment
     */
    private static function segmentKey(array $segment): string
    {
        $id = (int) ($segment['sespIdno'] ?? 0);

        return $id > 0 ? "id:{$id}" : 'name:'.($segment['popis'] ?? '');
    }

    /**
     * A segment needing fewer of its B blocks than it has makes them
     * alternatives. Needing all of them (or setting no number) is no choice.
     *
     * @param  array<string, mixed>  $segment
     * @return Choice|null
     */
    private static function choice(array $segment, int $groupIndex): ?array
    {
        $pick = self::positiveInt($segment['minPocetAbsBBloku'] ?? null);
        $of = count(array_filter($segment['bloky'] ?? [], fn (mixed $block) => is_array($block) && strtoupper((string) ($block['statut'] ?? '')) === 'B'));

        if ($pick === null || $pick >= $of) {
            return null;
        }

        return ['group' => self::segmentKey($segment).'@'.$groupIndex, 'pick' => $pick, 'of' => $of];
    }

    /**
     * @param  array<string, mixed>  $block
     * @param  Choice|null  $choice
     * @return Block
     */
    private static function toBlock(array $block, ?string $segmentName, ?string $track, ?array $choice): array
    {
        $statut = strtoupper((string) ($block['statut'] ?? 'C'));
        $name = self::text($block['nazev'] ?? null);
        $minSubjects = self::positiveInt($block['minPocetPredmetu'] ?? null);
        $slots = array_map(self::toSlot(...), $block['predmety'] ?? []);

        return [
            'id' => (int) ($block['blokIdno'] ?? 0),
            'segment' => $segmentName,
            'track' => $track,
            'name' => $name,
            'name_en' => self::english($block['nazev'] ?? null),
            'statut' => $statut,
            'min_credits' => self::positiveInt($block['minKred'] ?? null),
            /* Seen once in 45 plans, on a C block: at most 15 of its credits count. */
            'max_credits' => self::positiveInt($block['maxKred'] ?? null),
            'min_subjects' => $minSubjects,
            /*
             * A count rule below the number of slots makes it a pick-some block
             * ("Cizí jazyk - povinný" is A, 1 of several). Without a count rule
             * an A block means every subject in it.
             */
            'all_required' => $minSubjects !== null ? $minSubjects >= count($slots) : $statut === 'A',
            'choice' => $statut === 'B' ? $choice : null,
            'eu_track' => preg_match('/EU\s*Track/i', ($name ?? '').' '.($segmentName ?? '')) === 1,
            'slots' => $slots,
        ];
    }

    /**
     * `podminujiciPredmety` is mapped even though it is empty at ZČU on every
     * plan sampled: the school abolished prerequisites, the field still works,
     * and another STAG school may fill it.
     *
     * @param  array<string, mixed>  $row
     * @return Slot
     */
    private static function toSlot(array $row): array
    {
        $subject = $row['predmet'] ?? [];

        return [
            'slot_id' => (int) ($row['id'] ?? 0),
            'code' => self::code($row),
            'name' => self::text($subject['nazev'] ?? null),
            'name_en' => self::english($subject['nazev'] ?? null),
            'credits' => (int) ($row['kredity'] ?? $subject['kredity'] ?? 0),
            'exam_type' => self::nullIfBlank($subject['typZk'] ?? null),
            'hours' => self::nullIfBlank($subject['rozsah'] ?? null),
            'recommended_year' => self::positiveInt($row['doporucenyRocnik'] ?? null),
            'recommended_semester' => self::nullIfBlank($row['doporucenySemestr'] ?? null),
            'state_exam' => (bool) ($row['statnice'] ?? $subject['statnice'] ?? false),
            'prerequisites' => self::codes($subject['podminujiciPredmety'] ?? []),
            'excludes' => self::codes($subject['vyloucenePredmety'] ?? []),
            'replaces' => self::codes($subject['nahrazovanePredmety'] ?? []),
            'recommended_first' => self::codes($subject['doporucenePredmety'] ?? []),
        ];
    }

    /**
     * Built from `pracZkr`/`zkrPredm`, never from `zkratkaProZobrazeni`, which
     * carries presentation markup (`KIV<span>/</span>DB1`).
     *
     * @param  array<string, mixed>  $row
     */
    public static function code(array $row): string
    {
        return trim((string) ($row['pracZkr'] ?? '')).'/'.trim((string) ($row['zkrPredm'] ?? ''));
    }

    /**
     * @return list<string>
     */
    private static function codes(mixed $rows): array
    {
        return is_array($rows) ? array_values(array_unique(array_map(self::code(...), $rows))) : [];
    }

    /**
     * Free text comes as `{valueCs, valueEn}`. Czech is the default;
     * {@see self::translated()} swaps the English one in.
     */
    private static function text(mixed $value): ?string
    {
        return is_array($value) ? self::nullIfBlank($value['valueCs'] ?? null) : null;
    }

    private static function english(mixed $value): ?string
    {
        return is_array($value) ? self::nullIfBlank($value['valueEn'] ?? null) : null;
    }

    private static function positiveInt(mixed $value): ?int
    {
        return is_numeric($value) && (int) $value > 0 ? (int) $value : null;
    }

    private static function nullIfBlank(?string $value): ?string
    {
        $trimmed = $value === null ? '' : trim($value);

        return $trimmed === '' ? null : $trimmed;
    }
}

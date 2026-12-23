<?php

namespace App\Mcp\Concerns;

use App\Contracts\StagClient;
use App\Exceptions\StagException;
use App\Models\User;

/**
 * Resolves who the caller is via `help/getStagUserListForActualUserV2`.
 *
 * The V2 endpoint is a strict superset of the non-V2 one: the same
 * `stagUserInfo` array of role rows, plus the person's name, titles and email
 * at the top level. The singular `getStagUserForActualUser` is not an option,
 * as it 403s on an account holding more than one role rather than picking one.
 *
 * One STAG account can hold several roles (student, teacher, ...), each its own
 * row with its own login (`userName`). The role the user chose in their
 * preferences wins where it applies, otherwise the first row that has what the
 * tool needs.
 */
trait ResolvesStagIdentity
{
    /** @var array<string, mixed>|null */
    private ?array $resolvedIdentity = null;

    /**
     * The caller's full identity payload, fetched once per tool call.
     *
     * @return array<string, mixed>
     *
     * @throws StagException
     */
    protected function resolveIdentity(StagClient $stag): array
    {
        return $this->resolvedIdentity ??= $stag->get('help/getStagUserListForActualUserV2');
    }

    /**
     * The personal number of the study to read: the chosen role's if it is a
     * study, else the first study on the account.
     *
     * @throws StagException
     */
    protected function resolveOsCislo(StagClient $stag): ?string
    {
        return $this->preferredRoleRow($stag, 'osCislo')['osCislo'] ?? null;
    }

    /**
     * The teaching role to act as: the chosen role if it teaches, else the
     * first teaching role on the account.
     *
     * @return array<string, mixed>|null
     *
     * @throws StagException
     */
    protected function resolveTeacherRole(StagClient $stag): ?array
    {
        return $this->preferredRoleRow($stag, 'ucitIdno');
    }

    /**
     * @return array<string, mixed>|null
     *
     * @throws StagException
     */
    private function preferredRoleRow(StagClient $stag, string $requiredKey): ?array
    {
        $rows = array_values(array_filter(
            $this->resolveIdentity($stag)['stagUserInfo'] ?? [],
            fn (array $row) => ! empty($row[$requiredKey]),
        ));

        $preferred = $this->preferredRole();

        foreach ($rows as $row) {
            if ($preferred !== null && ($row['userName'] ?? null) === $preferred) {
                return $row;
            }
        }

        return $rows[0] ?? null;
    }

    private function preferredRole(): ?string
    {
        $user = auth()->user();

        return $user instanceof User ? $user->preferences?->stag_role : null;
    }
}

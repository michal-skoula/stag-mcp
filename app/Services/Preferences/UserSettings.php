<?php

namespace App\Services\Preferences;

use App\Contracts\StagClient;
use App\Exceptions\StagException;
use App\Models\User;
use InvalidArgumentException;

/**
 * Reads and changes what a user can set about how the tools behave: the role
 * to act as, the language and the city. The website and the preference tools
 * both go through here, so a role is validated against STAG the same way.
 */
class UserSettings
{
    /** The role value that goes back to picking automatically. */
    public const string AUTOMATIC_ROLE = 'auto';

    /**
     * Every STAG role on the account, marked with which one is selected.
     *
     * @return list<array{user_name: string, role: ?string, role_name: ?string, faculty: ?string, department: ?string, teaches: bool, selected: bool}>
     *
     * @throws StagException
     */
    public function roles(User $user, StagClient $stag): array
    {
        $selected = $user->preferences?->stag_role;
        $rows = $stag->get('help/getStagUserListForActualUserV2')['stagUserInfo'] ?? [];

        return array_values(array_map(fn (array $row) => [
            'user_name' => (string) $row['userName'],
            'role' => $row['role'] ?? null,
            'role_name' => $row['roleNazev'] ?? null,
            'faculty' => $row['fakulta'] ?? null,
            'department' => $row['katedra'] ?? null,
            'teaches' => ! empty($row['ucitIdno']),
            'selected' => $selected !== null && $selected === ($row['userName'] ?? null),
        ], array_filter($rows, fn (array $row) => ! empty($row['userName']))));
    }

    /**
     * Chooses the role to act as, or goes back to automatic.
     *
     * @throws InvalidArgumentException when the account holds no such role
     * @throws StagException
     */
    public function chooseRole(User $user, string $userName, StagClient $stag): void
    {
        if (strcasecmp($userName, self::AUTOMATIC_ROLE) === 0) {
            $this->save($user, ['stag_role' => null, 'stag_role_teaches' => false]);

            return;
        }

        foreach ($this->roles($user, $stag) as $role) {
            if (strcasecmp($role['user_name'], $userName) === 0) {
                $this->save($user, ['stag_role' => $role['user_name'], 'stag_role_teaches' => $role['teaches']]);

                return;
            }
        }

        throw new InvalidArgumentException("This account holds no STAG role named '{$userName}'. get-preferences lists the ones it does.");
    }

    public function setLanguage(User $user, string $language): void
    {
        $this->save($user, ['language' => $language]);
    }

    public function setCity(User $user, ?string $city): void
    {
        $this->save($user, ['city' => filled($city) ? trim($city) : null]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function save(User $user, array $attributes): void
    {
        $user->preferences()->updateOrCreate([], $attributes);
        $user->unsetRelation('preferences');
    }
}

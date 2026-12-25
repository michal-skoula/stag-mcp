<?php

namespace App\Mcp\Concerns;

use App\Exceptions\StagException;
use App\Models\User;
use App\Services\Observability\StagErrorReporter;
use App\Services\Preferences\UserSettings;
use App\Services\Stag\StagClientFactory;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;

/**
 * The preferences as both preference tools return them.
 */
trait DescribesPreferences
{
    /**
     * @return array<string, Type>
     */
    protected function preferencesSchema(JsonSchema $schema): array
    {
        $nullableString = fn () => $schema->anyOf([$schema->string()])->nullable();

        return [
            'language' => $schema->string()->enum(['cs', 'en'])->description('Language for the text STAG translates.'),
            'city' => $nullableString()->description('City list-buildings narrows to by default, or null.'),
            'role' => $nullableString()->description('user_name of the role the tools act as, or null when picked automatically.'),
            'roles' => $schema->anyOf([$schema->array()->items($schema->object([
                'user_name' => $schema->string()->description('STAG login of this role, the value update-preferences takes.'),
                'role' => $nullableString()->description('Role code, e.g. "ST" (student) or "VY" (teacher).'),
                'role_name' => $nullableString()->description("STAG's Czech name for the role."),
                'faculty' => $nullableString()->description('Faculty abbreviation.'),
                'department' => $nullableString()->description('Department abbreviation, set for teaching roles.'),
                'teaches' => $schema->boolean()->description('Whether this is a teaching role.'),
                'selected' => $schema->boolean()->description('Whether this role is the chosen one.'),
            ]))])->nullable()->description('Every role on the account, or null when STAG is not connected.'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function describePreferences(User $user): array
    {
        return [
            'language' => $user->preferences?->language ?? 'cs',
            'city' => $user->preferences?->city,
            'role' => $user->preferences?->stag_role,
            'roles' => $this->rolesOrNull($user),
        ];
    }

    /**
     * @return list<array<string, mixed>>|null
     */
    private function rolesOrNull(User $user): ?array
    {
        if (! $user->hasValidStagToken()) {
            return null;
        }

        try {
            return app(UserSettings::class)->roles($user, app(StagClientFactory::class)->for($user));
        } catch (StagException $e) {
            app(StagErrorReporter::class)->degraded($e, 'preference roles');

            return null;
        }
    }
}

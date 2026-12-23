<?php

namespace App\Mcp\Tools;

use App\Exceptions\StagException;
use App\Mcp\Concerns\DescribesPreferences;
use App\Models\User;
use App\Services\Preferences\UserSettings;
use App\Services\Stag\StagClientFactory;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('update-preferences')]
#[Title('Update preferences')]
#[Description('Changes the caller\'s saved settings for this server: language ("cs" or "en"), home city, or the STAG role the tools act as. Call it only when the user asks to change one of these. Pass only what changes. role takes a user_name from get-preferences, or "auto" to pick automatically again. An empty city clears it.')]
#[IsReadOnly(false)]
#[IsDestructive]
#[IsIdempotent]
#[IsOpenWorld(false)]
class UpdatePreferencesTool extends Tool
{
    use DescribesPreferences;

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'language' => $schema->string()->enum(['cs', 'en'])->description('Language for the text STAG translates.'),
            'city' => $schema->string()->description('Home city, e.g. "Plzeň" or "Cheb". An empty string clears it.'),
            'role' => $schema->string()->description('user_name of the role to act as, from get-preferences, or "auto".'),
        ];
    }

    /**
     * @return array<string, Type>
     */
    public function outputSchema(JsonSchema $schema): array
    {
        return $this->preferencesSchema($schema);
    }

    public function handle(
        Request $request,
        UserSettings $settings,
        StagClientFactory $clients,
        #[CurrentUser] ?User $user = null,
    ): ResponseFactory|Response {
        if ($user === null) {
            return Response::error('No authenticated user. The MCP client must send a bearer token.');
        }

        $validated = $request->validate([
            'language' => ['sometimes', 'string', Rule::in(['cs', 'en'])],
            'city' => ['sometimes', 'nullable', 'string', 'max:255'],
            'role' => ['sometimes', 'string', 'max:100'],
        ], [
            'language' => 'language must be "cs" or "en".',
            'city' => 'city must be a city name as text, e.g. "Plzeň", or an empty string to clear it.',
            'role' => 'role must be a user_name from get-preferences, or "auto".',
        ]);

        $given = array_intersect_key($request->all(), array_flip(['language', 'city', 'role']));

        if ($given === []) {
            return Response::error('Pass at least one of language, city or role.');
        }

        /* The role goes first: it can fail, and a failed call should change nothing. */
        if (isset($validated['role'])) {
            if (! $user->hasValidStagToken() && strcasecmp($validated['role'], UserSettings::AUTOMATIC_ROLE) !== 0) {
                return Response::error($user->stag_token === null
                    ? StagException::notAuthorized()->getMessage()
                    : StagException::ticketRejected()->getMessage());
            }

            try {
                $settings->chooseRole($user, $validated['role'], $clients->for($user));
            } catch (InvalidArgumentException|StagException $e) {
                return Response::error($e->getMessage());
            }
        }

        if (isset($validated['language'])) {
            $settings->setLanguage($user, $validated['language']);
        }

        if (array_key_exists('city', $given)) {
            $settings->setCity($user, $validated['city'] ?? null);
        }

        return Response::structured($this->describePreferences($user));
    }
}

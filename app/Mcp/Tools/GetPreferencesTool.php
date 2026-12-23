<?php

namespace App\Mcp\Tools;

use App\Mcp\Concerns\DescribesPreferences;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get-preferences')]
#[Title('Get preferences')]
#[Description('The caller\'s saved settings for this server: language, home city, and which STAG role the tools act as, with every role the account holds. Call it when the user asks which role or language is in use, or before update-preferences to see the valid role values. Takes no arguments.')]
#[IsReadOnly]
#[IsOpenWorld(false)]
class GetPreferencesTool extends Tool
{
    use DescribesPreferences;

    /**
     * @return array<string, Type>
     */
    public function outputSchema(JsonSchema $schema): array
    {
        return $this->preferencesSchema($schema);
    }

    public function handle(Request $request, #[CurrentUser] ?User $user = null): ResponseFactory|Response
    {
        if ($user === null) {
            return Response::error('No authenticated user. The MCP client must send a bearer token.');
        }

        return Response::structured($this->describePreferences($user));
    }
}

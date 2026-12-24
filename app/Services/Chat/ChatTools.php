<?php

namespace App\Services\Chat;

use App\Mcp\Servers\StagMcpServer;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

/**
 * The MCP server's tools as the website chat uses them: the same list, the same
 * validation and telemetry, but only the ones that change nothing.
 */
class ChatTools
{
    /** Read-only, but pointless or too sensitive for a chat on a website. */
    private const array EXCLUDED = ['get-class-grades', 'get-preferences', 'prepare-exam-registration'];

    /** A single tool result longer than this is cut, to bound the bill. */
    private const int MAX_RESULT_CHARS = 16_000;

    /** @var array<string, array{name: string, title: string, description: string, input_schema: array<string, mixed>}>|null */
    private ?array $tools = null;

    /**
     * @return array<string, array{name: string, title: string, description: string, input_schema: array<string, mixed>}> keyed by name
     */
    public function all(User $actor): array
    {
        return $this->tools ??= $this->actingAs($actor, function (): array {
            $tools = [];

            foreach ($this->request('tools/list', [])['result']['tools'] ?? [] as $tool) {
                $readOnly = ($tool['annotations']['readOnlyHint'] ?? false) === true;

                if ($readOnly && ! in_array($tool['name'], self::EXCLUDED, true)) {
                    $tools[$tool['name']] = [
                        'name' => $tool['name'],
                        'title' => $tool['title'] ?? $tool['name'],
                        'description' => $tool['description'] ?? '',
                        'input_schema' => $this->objectsStayObjects($tool['inputSchema']),
                    ];
                }
            }

            return $tools;
        });
    }

    /**
     * @param  array<string, mixed>|null  $arguments  null when the model sent broken JSON
     * @return array{content: string, is_error: bool}
     */
    public function run(User $actor, string $name, ?array $arguments): array
    {
        if (! isset($this->all($actor)[$name])) {
            return ['content' => "There is no tool named {$name}.", 'is_error' => true];
        }

        if ($arguments === null) {
            return ['content' => 'The arguments were not valid JSON. Call the tool again.', 'is_error' => true];
        }

        $response = $this->actingAs($actor, fn () => $this->request('tools/call', ['name' => $name, 'arguments' => (object) $arguments]));
        $result = $response['result'] ?? null;

        if ($result === null) {
            return ['content' => $response['error']['message'] ?? 'The tool failed.', 'is_error' => true];
        }

        $content = isset($result['structuredContent'])
            ? json_encode($result['structuredContent'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            : implode("\n", array_column($result['content'] ?? [], 'text'));

        if (mb_strlen($content) > self::MAX_RESULT_CHARS) {
            $content = mb_substr($content, 0, self::MAX_RESULT_CHARS).' …[cut off, ask for less]';
        }

        return ['content' => $content, 'is_error' => (bool) ($result['isError'] ?? false)];
    }

    /**
     * Decoding turned the empty `properties` of a tool without arguments into
     * a list, which model APIs reject.
     *
     * @param  array<string, mixed>  $schema
     * @return array<string, mixed>
     */
    private function objectsStayObjects(array $schema): array
    {
        foreach ($schema as $key => $value) {
            if ($key === 'properties' && $value === []) {
                $schema[$key] = (object) [];
            } elseif (is_array($value)) {
                $schema[$key] = $this->objectsStayObjects($value);
            }
        }

        return $schema;
    }

    /**
     * One JSON-RPC request against a fresh server instance.
     *
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    private function request(string $method, array $params): array
    {
        $transport = new InProcessTransport;
        $server = app()->make(StagMcpServer::class, ['transport' => $transport]);
        $server->start();
        $server->handle(json_encode(['jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => (object) $params]));

        return json_decode($transport->messages[array_key_last($transport->messages)] ?? '[]', true);
    }

    /**
     * Tools resolve the caller from the default guard, which for a visitor is
     * nobody and for the demo is not the signed-in user.
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    private function actingAs(User $actor, callable $callback): mixed
    {
        $guard = Auth::guard();
        $previous = $guard->user();
        $guard->setUser($actor);

        try {
            return $callback();
        } finally {
            $previous === null ? $guard->forgetUser() : $guard->setUser($previous);
        }
    }
}

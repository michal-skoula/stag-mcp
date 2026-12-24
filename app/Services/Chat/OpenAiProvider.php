<?php

namespace App\Services\Chat;

use Generator;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Any OpenAI-compatible chat completions API: OpenAI, OpenRouter, Ollama, vLLM.
 */
final readonly class OpenAiProvider implements LlmProvider
{
    public function __construct(
        private string $apiKey,
        private string $model,
        private string $baseUrl,
        private int $maxTokens,
    ) {}

    public function stream(string $system, array $messages, array $tools, bool $allowTools = true): Generator
    {
        /* OpenAI's own current models only take the newer name, most others only the old one. */
        $limit = str_contains($this->baseUrl, 'api.openai.com') ? 'max_completion_tokens' : 'max_tokens';

        $body = [
            'model' => $this->model,
            $limit => $this->maxTokens,
            'stream' => true,
            'messages' => [['role' => 'system', 'content' => $system], ...$this->toMessages($messages)],
        ];

        if ($tools !== []) {
            $body['tools'] = array_map(fn (array $tool): array => ['type' => 'function', 'function' => [
                'name' => $tool['name'],
                'description' => $tool['description'],
                'parameters' => $tool['input_schema'],
            ]], $tools);

            if (! $allowTools) {
                $body['tool_choice'] = 'none';
            }
        }

        try {
            $response = Http::withToken($this->apiKey)
                ->withOptions(['stream' => true])
                ->timeout(120)
                ->post(rtrim($this->baseUrl, '/').'/chat/completions', $body);
        } catch (ConnectionException $e) {
            throw new ChatException('Could not reach the chat API: '.$e->getMessage(), previous: $e);
        }

        if ($response->failed()) {
            throw new ChatException("Chat API answered {$response->status()}: ".mb_substr($response->body(), 0, 500));
        }

        $text = '';
        $calls = [];
        $finish = null;

        foreach (ServerSentEvents::read($response->toPsrResponse()->getBody()) as $event) {
            if (isset($event['error'])) {
                throw new ChatException('Chat API stream error: '.json_encode($event['error']));
            }

            $choice = $event['choices'][0] ?? null;

            if ($choice === null) {
                continue;
            }

            if (($content = $choice['delta']['content'] ?? null) !== null && $content !== '') {
                $text .= $content;

                yield $content;
            }

            foreach ($choice['delta']['tool_calls'] ?? [] as $delta) {
                $index = $delta['index'] ?? 0;
                $calls[$index] ??= ['id' => '', 'name' => '', 'arguments' => ''];
                $calls[$index]['id'] = $delta['id'] ?? $calls[$index]['id'];
                $calls[$index]['name'] .= $delta['function']['name'] ?? '';
                $calls[$index]['arguments'] .= $delta['function']['arguments'] ?? '';
            }

            $finish = $choice['finish_reason'] ?? $finish;
        }

        ksort($calls);
        $calls = array_values(array_map(function (array $call): array {
            $arguments = trim($call['arguments']) === '' ? [] : json_decode($call['arguments'], true);

            return [
                'id' => $call['id'] !== '' ? $call['id'] : 'call_'.Str::random(12),
                'name' => $call['name'],
                'arguments' => is_array($arguments) ? $arguments : null,
            ];
        }, $calls));

        return new LlmTurn($text, $calls, match (true) {
            $calls !== [] => 'tool_use',
            $finish === 'length' => 'length',
            $finish === 'content_filter' => 'refusal',
            default => 'end',
        });
    }

    /**
     * @param  list<array<string, mixed>>  $messages
     * @return list<array<string, mixed>>
     */
    private function toMessages(array $messages): array
    {
        $result = [];

        foreach ($messages as $message) {
            if ($message['role'] === 'tool') {
                foreach ($message['results'] as $tool) {
                    $result[] = ['role' => 'tool', 'tool_call_id' => $tool['id'], 'content' => $tool['content']];
                }

                continue;
            }

            $entry = ['role' => $message['role'], 'content' => $message['text']];
            $calls = ($message['turn'] ?? null)?->toolCalls ?? [];

            if ($calls !== []) {
                $entry['tool_calls'] = array_map(fn (array $call): array => [
                    'id' => $call['id'],
                    'type' => 'function',
                    'function' => ['name' => $call['name'], 'arguments' => json_encode((object) ($call['arguments'] ?? []))],
                ], $calls);
            }

            $result[] = $entry;
        }

        return $result;
    }
}

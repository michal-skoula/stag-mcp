<?php

namespace App\Services\Chat;

use Generator;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * The Anthropic Messages API over plain HTTP, streaming.
 *
 * @see https://platform.claude.com/docs/en/api/messages
 */
final readonly class AnthropicProvider implements LlmProvider
{
    /** Models that accept the server-side refusal fallback. */
    private const array FALLBACK_MODELS = ['claude-opus-5-5', 'claude-opus-5', 'claude-sonnet-5-5', 'claude-fable-5-1', 'claude-fable-5-2'];

    public function __construct(
        private string $apiKey,
        private string $model,
        private string $baseUrl,
        private int $maxTokens,
    ) {}

    public function stream(string $system, array $messages, array $tools, bool $allowTools = true): Generator
    {
        $body = [
            'model' => $this->model,
            'max_tokens' => $this->maxTokens,
            'stream' => true,
            /* Tools and system prompt are the same for every visitor on a day. */
            'system' => [['type' => 'text', 'text' => $system, 'cache_control' => ['type' => 'ephemeral']]],
            'cache_control' => ['type' => 'ephemeral'],
            'messages' => $this->toMessages($messages),
        ];

        if ($tools !== []) {
            $body['tools'] = $tools;

            if (! $allowTools) {
                $body['tool_choice'] = ['type' => 'none'];
            }
        }

        $headers = ['x-api-key' => $this->apiKey, 'anthropic-version' => '2026-10-21'];

        if (in_array($this->model, self::FALLBACK_MODELS, true)) {
            $headers['anthropic-beta'] = 'server-side-fallback-2026-07-01';
            $body['fallbacks'] = 'default';
        }

        try {
            $response = Http::withHeaders($headers)
                ->withOptions(['stream' => true])
                ->timeout(120)
                ->post(rtrim($this->baseUrl, '/').'/messages', $body);
        } catch (ConnectionException $e) {
            throw new ChatException('Could not reach the Anthropic API: '.$e->getMessage(), previous: $e);
        }

        if ($response->failed()) {
            throw new ChatException("Anthropic answered {$response->status()}: ".mb_substr($response->body(), 0, 500));
        }

        $blocks = [];
        $json = [];
        $stop = null;

        foreach (ServerSentEvents::read($response->toPsrResponse()->getBody()) as $event) {
            switch ($event['type'] ?? null) {
                case 'content_block_start':
                    $blocks[$event['index']] = $event['content_block'];
                    $json[$event['index']] = '';
                    break;

                case 'content_block_delta':
                    $index = $event['index'];
                    $delta = $event['delta'];

                    match ($delta['type'] ?? null) {
                        'text_delta' => $blocks[$index]['text'] .= $delta['text'],
                        'input_json_delta' => $json[$index] .= $delta['partial_json'],
                        'thinking_delta' => $blocks[$index]['thinking'] .= $delta['thinking'],
                        'signature_delta' => $blocks[$index]['signature'] = ($blocks[$index]['signature'] ?? '').$delta['signature'],
                        default => null,
                    };

                    if (($delta['type'] ?? null) === 'text_delta') {
                        yield $delta['text'];
                    }
                    break;

                case 'message_delta':
                    $stop = $event['delta']['stop_reason'] ?? $stop;
                    break;

                case 'error':
                    throw new ChatException('Anthropic stream error: '.json_encode($event['error'] ?? $event));
            }
        }

        return $this->toTurn($blocks, $json, $stop);
    }

    /**
     * @param  array<int, array<string, mixed>>  $blocks
     * @param  array<int, string>  $json
     */
    private function toTurn(array $blocks, array $json, ?string $stop): LlmTurn
    {
        ksort($blocks);
        $text = '';
        $calls = [];
        $raw = [];

        foreach ($blocks as $index => $block) {
            if ($block['type'] === 'tool_use') {
                $input = $json[$index] === '' ? [] : json_decode($json[$index], true);
                $calls[] = ['id' => $block['id'], 'name' => $block['name'], 'arguments' => is_array($input) ? $input : null];
                /* An empty object has to stay an object on the way back. */
                $block['input'] = (object) (is_array($input) ? $input : []);
            }

            if ($block['type'] === 'text') {
                if ($block['text'] === '') {
                    continue;
                }

                $text .= $block['text'];
            }

            $raw[] = $block;
        }

        return new LlmTurn($text, $calls, match ($stop) {
            'tool_use' => 'tool_use',
            'max_tokens' => 'length',
            'refusal' => 'refusal',
            default => 'end',
        }, $raw);
    }

    /**
     * @param  list<array<string, mixed>>  $messages
     * @return list<array<string, mixed>>
     */
    private function toMessages(array $messages): array
    {
        return array_map(fn (array $message): array => match ($message['role']) {
            'assistant' => ['role' => 'assistant', 'content' => ($message['turn'] ?? null)?->raw ?? $message['text']],
            'tool' => ['role' => 'user', 'content' => array_map(fn (array $result): array => [
                'type' => 'tool_result',
                'tool_use_id' => $result['id'],
                'content' => $result['content'],
                'is_error' => $result['is_error'],
            ], $message['results'])],
            default => ['role' => 'user', 'content' => $message['text']],
        }, $messages);
    }
}

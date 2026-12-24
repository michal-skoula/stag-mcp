<?php

namespace App\Services\Chat;

use Generator;

/**
 * A streaming LLM API with tool use.
 *
 * Messages are provider-neutral:
 *   ['role' => 'user', 'text' => string]
 *   ['role' => 'assistant', 'text' => string, 'turn' => ?LlmTurn]
 *   ['role' => 'tool', 'results' => list<['id' => string, 'name' => string, 'content' => string, 'is_error' => bool]>]
 */
interface LlmProvider
{
    /**
     * Yields the reply's text as it arrives and returns the finished turn.
     *
     * @param  list<array<string, mixed>>  $messages
     * @param  list<array{name: string, description: string, input_schema: array<string, mixed>}>  $tools
     * @param  bool  $allowTools  False to make the model answer in text. The tools are still
     *                            sent, because a history with tool calls is rejected without them.
     * @return Generator<int, string, mixed, LlmTurn>
     *
     * @throws ChatException
     */
    public function stream(string $system, array $messages, array $tools, bool $allowTools = true): Generator;
}

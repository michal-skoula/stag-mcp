<?php

namespace App\Services\Chat;

/**
 * One finished reply from the model.
 *
 * `raw` is the provider's own form of the reply, sent back as it was on the
 * next request. Anthropic requires that for thinking blocks.
 */
final readonly class LlmTurn
{
    /**
     * @param  list<array{id: string, name: string, arguments: ?array<string, mixed>}>  $toolCalls  arguments is null when the model sent broken JSON
     * @param  'end'|'tool_use'|'length'|'refusal'  $stop
     */
    public function __construct(
        public string $text,
        public array $toolCalls,
        public string $stop,
        public mixed $raw = null,
    ) {}
}

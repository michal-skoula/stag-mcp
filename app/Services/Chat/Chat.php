<?php

namespace App\Services\Chat;

use InvalidArgumentException;

/**
 * Whether the website chat is switched on, and the agent that runs it.
 */
class Chat
{
    public function enabled(): bool
    {
        return filled(config('chat.api_key')) && filled(config('chat.model'));
    }

    public function agent(): ChatAgent
    {
        return new ChatAgent($this->provider(), new ChatTools, max(2, (int) config('chat.max_steps')));
    }

    private function provider(): LlmProvider
    {
        $arguments = [
            'apiKey' => (string) config('chat.api_key'),
            'model' => (string) config('chat.model'),
            'maxTokens' => (int) config('chat.max_tokens'),
        ];

        return match (config('chat.provider')) {
            'anthropic' => new AnthropicProvider(...$arguments, baseUrl: config('chat.base_url') ?: 'https://api.anthropic.com/v1'),
            'openai' => new OpenAiProvider(...$arguments, baseUrl: config('chat.base_url') ?: 'https://api.openai.com/v1'),
            default => throw new InvalidArgumentException('CHAT_PROVIDER must be "anthropic" or "openai".'),
        };
    }
}

<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * One chat turn. The browser holds the conversation and sends it whole, so the
 * server never stores what visitors write.
 */
class ChatMessageRequest extends FormRequest
{
    /** Longest question a visitor can send. */
    public const int MAX_QUESTION = 600;

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'mode' => ['required', 'string', Rule::in(['demo', 'me'])],
            'messages' => ['required', 'array', 'min:1', 'max:12'],
            'messages.*.role' => ['required', 'string', Rule::in(['user', 'assistant'])],
            'messages.*.content' => ['required', 'string', 'max:8000'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [function ($validator): void {
            $messages = array_values((array) $this->input('messages', []));
            $last = end($messages);

            if (! is_array($last) || ($last['role'] ?? null) !== 'user' || mb_strlen((string) ($last['content'] ?? '')) > self::MAX_QUESTION) {
                $validator->errors()->add('messages', __('chat.too_long', ['max' => self::MAX_QUESTION]));
            }
        }];
    }

    /**
     * @return list<array{role: string, content: string}>
     */
    public function history(): array
    {
        $messages = array_values($this->validated('messages'));

        /* A conversation the model reads has to open with the user. */
        while ($messages !== [] && $messages[0]['role'] !== 'user') {
            array_shift($messages);
        }

        return array_map(fn (array $message) => ['role' => $message['role'], 'content' => $message['content']], $messages);
    }
}

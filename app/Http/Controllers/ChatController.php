<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChatMessageRequest;
use App\Models\User;
use App\Services\Chat\Chat;
use App\Services\Chat\ChatException;
use App\Services\Demo\DemoAccount;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\StreamedEvent;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * The "try it" chat: the demo student for anyone, or their own data for a
 * signed-in user with STAG connected. Answers stream as server-sent events.
 */
class ChatController extends Controller
{
    public function store(
        ChatMessageRequest $request,
        Chat $chat,
        DemoAccount $demo,
        #[CurrentUser] ?User $user = null,
    ): StreamedResponse|JsonResponse {
        if (! $chat->enabled()) {
            return response()->json(['message' => __('chat.disabled')], 404);
        }

        $mine = $request->validated('mode') === 'me';

        if ($mine && ($user === null || ! $user->hasValidStagToken())) {
            return response()->json(['message' => __('chat.connect_first')], 403);
        }

        if ($retry = $this->tooMany($request->ip(), $user)) {
            return response()->json(['message' => __('chat.limit', ['seconds' => $retry])], 429, ['Retry-After' => $retry]);
        }

        $actor = $mine ? $user : $demo->visitor();
        $history = $request->history();
        $locale = app()->getLocale();

        return response()->eventStream(function () use ($chat, $history, $actor, $locale) {
            /* An answer with several tool calls can outlast PHP's default 30 s. */
            set_time_limit(150);

            try {
                foreach ($chat->agent()->answer($history, $actor, $locale) as $event) {
                    yield new StreamedEvent(event: $event['type'], data: json_encode($event, JSON_UNESCAPED_UNICODE));
                }
            } catch (ChatException|Throwable $e) {
                report($e);

                yield new StreamedEvent(event: 'error', data: json_encode(['type' => 'error', 'message' => __('chat.failed')], JSON_UNESCAPED_UNICODE));
            }
        }, ['Cache-Control' => 'no-cache', 'X-Accel-Buffering' => 'no'], null);
    }

    /**
     * Seconds to wait when a limit is hit, or null after counting the message.
     * Visitors share a daily total on top of their own limits.
     */
    private function tooMany(?string $ip, ?User $user): ?int
    {
        $who = $user === null ? "guest:{$ip}" : "user:{$user->id}";
        $kind = $user === null ? 'guest' : 'user';

        $limits = [
            "chat:minute:{$who}" => [(int) config("chat.limits.{$kind}_per_minute"), 60],
            "chat:day:{$who}" => [(int) config("chat.limits.{$kind}_per_day"), 86400],
        ];

        if ($user === null) {
            $limits['chat:day:guests'] = [(int) config('chat.limits.guest_daily_total'), 86400];
        }

        foreach ($limits as $key => [$max, $seconds]) {
            /* A limit of zero closes the chat; the limiter alone would let the first one in. */
            if ($max <= 0) {
                return $seconds;
            }

            if (RateLimiter::tooManyAttempts($key, $max)) {
                return RateLimiter::availableIn($key);
            }
        }

        foreach ($limits as $key => [, $seconds]) {
            RateLimiter::hit($key, $seconds);
        }

        return null;
    }
}

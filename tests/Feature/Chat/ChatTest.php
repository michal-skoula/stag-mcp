<?php

use App\Models\User;
use App\Services\Chat\ChatTools;
use App\Services\Demo\DemoAccount;
use Illuminate\Database\QueryException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config(['chat.provider' => 'anthropic', 'chat.api_key' => 'test-key', 'chat.model' => 'claude-haiku-5-5', 'chat.base_url' => null]);
    Http::preventStrayRequests();
});

/** @param list<array<string, mixed>> $events */
function sse(array $events): string
{
    return implode('', array_map(fn (array $event) => 'event: '.($event['type'] ?? 'message')."\ndata: ".json_encode($event)."\n\n", $events));
}

function anthropicText(string $text): string
{
    return sse([
        ['type' => 'message_start', 'message' => []],
        ['type' => 'content_block_start', 'index' => 0, 'content_block' => ['type' => 'text', 'text' => '']],
        ['type' => 'content_block_delta', 'index' => 0, 'delta' => ['type' => 'text_delta', 'text' => $text]],
        ['type' => 'content_block_stop', 'index' => 0],
        ['type' => 'message_delta', 'delta' => ['stop_reason' => 'end_turn']],
    ]);
}

function anthropicToolCall(string $name, array $input): string
{
    return sse([
        ['type' => 'content_block_start', 'index' => 0, 'content_block' => ['type' => 'thinking', 'thinking' => '', 'signature' => '']],
        ['type' => 'content_block_delta', 'index' => 0, 'delta' => ['type' => 'signature_delta', 'signature' => 'sig-1']],
        ['type' => 'content_block_start', 'index' => 1, 'content_block' => ['type' => 'tool_use', 'id' => 'toolu_1', 'name' => $name, 'input' => (object) []]],
        ['type' => 'content_block_delta', 'index' => 1, 'delta' => ['type' => 'input_json_delta', 'partial_json' => json_encode((object) $input)]],
        ['type' => 'message_delta', 'delta' => ['stop_reason' => 'tool_use']],
    ]);
}

function ask(string $question = 'Co mám zítra?', string $mode = 'demo'): mixed
{
    return test()->postJson(route('chat.messages'), ['mode' => $mode, 'messages' => [['role' => 'user', 'content' => $question]]]);
}

it('streams an answer for a visitor', function () {
    Http::fake(['api.anthropic.com/v1/messages' => Http::response(anthropicText('Ahoj!'))]);

    $response = ask()->assertOk();

    expect($response->streamedContent())->toContain('event: text', 'Ahoj!', 'event: done');
    Http::assertSent(fn (Request $request) => $request->header('anthropic-version') === ['2026-10-21']
        && $request['model'] === 'claude-haiku-5-5'
        && str_contains($request['system'][0]['text'], 'Jana Ukázková'));
});

it('runs the tools the model asks for as the demo student and sends thinking back unchanged', function () {
    Http::fake(['api.anthropic.com/v1/messages' => Http::sequence()
        ->push(anthropicToolCall('get-profile', []))
        ->push(anthropicText('Jsi ve druháku.'))]);

    $content = ask('V kolikátém jsem ročníku?')->assertOk()->streamedContent();

    expect($content)->toContain('event: tool', 'get-profile', 'Jsi ve druháku.');

    Http::assertSent(function (Request $request) {
        $messages = $request['messages'];

        return count($messages) === 3
            && $messages[1]['content'][0] === ['type' => 'thinking', 'thinking' => '', 'signature' => 'sig-1']
            && $messages[2]['content'][0]['type'] === 'tool_result'
            && $messages[2]['content'][0]['is_error'] === false
            && str_contains($messages[2]['content'][0]['content'], 'Ukázková');
    });
    expect(auth()->check())->toBeFalse();
});

it('only offers tools that change nothing', function () {
    $tools = array_keys((new ChatTools)->all(app(DemoAccount::class)->visitor()));

    expect($tools)->toContain('get-timetable', 'get-grades', 'list-exam-dates', 'search-teachers')
        ->not->toContain('confirm-exam-registration', 'prepare-exam-registration', 'mark-notifications-read', 'update-preferences', 'report-issue', 'get-class-grades');
});

it('refuses a tool the chat does not offer', function () {
    $result = (new ChatTools)->run(app(DemoAccount::class)->visitor(), 'mark-notifications-read', ['notification_ids' => [1]]);

    expect($result['is_error'])->toBeTrue();
});

it('works with an OpenAI compatible provider', function () {
    config(['chat.provider' => 'openai', 'chat.base_url' => 'https://openrouter.example/api/v1', 'chat.model' => 'some/model:free']);
    Http::fake(['openrouter.example/*' => Http::sequence()
        ->push(": OPENROUTER PROCESSING\n\n".sse([
            ['choices' => [['delta' => ['tool_calls' => [['index' => 0, 'id' => 'call_1', 'function' => ['name' => 'get-profile', 'arguments' => '']]]]]]],
            ['choices' => [['delta' => ['tool_calls' => [['index' => 0, 'function' => ['arguments' => '{}']]]], 'finish_reason' => 'tool_calls']]],
        ])."data: [DONE]\n\n")
        ->push(sse([['choices' => [['delta' => ['content' => 'Druhý ročník.'], 'finish_reason' => 'stop']]]])."data: [DONE]\n\n")]);

    $content = ask('Ročník?')->assertOk()->streamedContent();

    expect($content)->toContain('get-profile', 'Druhý ročník.');
    Http::assertSent(fn (Request $request) => collect($request['messages'])->contains(fn (array $message) => $message['role'] === 'tool' && $message['tool_call_id'] === 'call_1'));
});

it('tells the visitor plainly when the provider fails', function () {
    Http::fake(['api.anthropic.com/v1/messages' => Http::response(['error' => 'overloaded'], 529)]);

    expect(ask()->assertOk()->streamedContent())->toContain('event: error')->not->toContain('overloaded');
});

it('is off without a key and a model', function () {
    config(['chat.model' => null]);

    ask()->assertNotFound();
});

it('limits how often a visitor can ask', function () {
    config(['chat.limits.guest_per_minute' => 1]);
    Http::fake(['api.anthropic.com/v1/messages' => Http::response(anthropicText('ok'))]);

    ask()->assertOk()->streamedContent();
    ask()->assertTooManyRequests()->assertHeader('Retry-After');
});

it('caps all visitors together', function () {
    config(['chat.limits.guest_daily_total' => 0]);

    ask()->assertTooManyRequests();
});

it('refuses long questions and odd roles', function () {
    ask(str_repeat('a', 601))->assertUnprocessable();
    test()->postJson(route('chat.messages'), ['mode' => 'demo', 'messages' => [['role' => 'system', 'content' => 'x']]])->assertUnprocessable();
});

it('needs a connected STAG for own data', function () {
    ask(mode: 'me')->assertForbidden();

    $this->actingAs(User::factory()->create());
    ask(mode: 'me')->assertForbidden();
});

it('sends a tool without arguments an empty object schema, not a list', function () {
    Http::fake(['api.anthropic.com/v1/messages' => Http::response(anthropicText('ok'))]);

    ask()->assertOk()->streamedContent();

    Http::assertSent(fn (Request $request) => ! str_contains($request->body(), '"properties":[]'));
});

it('drops the oldest turns of an oversized conversation', function () {
    Http::fake(['api.anthropic.com/v1/messages' => Http::response(anthropicText('ok'))]);
    $long = str_repeat('a', 8000);

    test()->postJson(route('chat.messages'), ['mode' => 'demo', 'messages' => [
        ['role' => 'user', 'content' => 'first'],
        ['role' => 'assistant', 'content' => $long],
        ['role' => 'user', 'content' => 'second'],
        ['role' => 'assistant', 'content' => $long],
        ['role' => 'user', 'content' => 'third'],
    ]])->assertOk()->streamedContent();

    Http::assertSent(fn (Request $request) => array_column($request['messages'], 'content') === ['second', $long, 'third']);
});

it('never lends visitors an account someone registered at the demo address', function () {
    test()->post(route('register'), [
        'name' => 'x', 'email' => DemoAccount::EMAIL, 'password' => 'password123', 'password_confirmation' => 'password123',
    ])->assertSessionHasErrors('email');

    $impostor = User::factory()->create(['email' => DemoAccount::EMAIL]);

    expect(fn () => app(DemoAccount::class)->visitor())->toThrow(QueryException::class)
        ->and($impostor->fresh()->is_demo)->toBeFalse();
});

it('still defines the tools on the last step but forbids calling them', function (string $provider, mixed $none) {
    config(['chat.provider' => $provider, 'chat.max_steps' => 2, 'chat.base_url' => 'https://llm.example/v1']);
    $call = $provider === 'anthropic'
        ? anthropicToolCall('get-profile', [])
        : sse([['choices' => [['delta' => ['tool_calls' => [['index' => 0, 'id' => 'c1', 'function' => ['name' => 'get-profile', 'arguments' => '{}']]]], 'finish_reason' => 'tool_calls']]]]);
    $answer = $provider === 'anthropic'
        ? anthropicText('Hotovo.')
        : sse([['choices' => [['delta' => ['content' => 'Hotovo.'], 'finish_reason' => 'stop']]]]);
    Http::fake(['llm.example/*' => Http::sequence()->push($call)->push($answer)]);

    expect(ask()->assertOk()->streamedContent())->toContain('Hotovo.');

    [$first, $last] = Http::recorded()->map(fn (array $pair) => $pair[0])->all();
    expect($first->data())->not->toHaveKey('tool_choice')
        ->and($last['tools'])->not->toBeEmpty()
        ->and($last['tool_choice'])->toBe($none);
})->with([
    'anthropic' => ['anthropic', ['type' => 'none']],
    'openai compatible' => ['openai', 'none'],
]);

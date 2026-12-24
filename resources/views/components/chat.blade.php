@props(['heading' => 'h2', 'suggestions' => true])

@php
    $chat = app(\App\Services\Chat\Chat::class);
    $canUseMine = auth()->user()?->hasValidStagToken() && ! auth()->user()->is_demo;
    $starters = [__('home.questions.days.0.1.0'), __('home.questions.days.1.1.0'), __('home.questions.days.2.1.0')];
    $strings = [
        'welcome' => __('chat.welcome'),
        'welcomeMine' => __('chat.welcome_mine'),
        'contextDemo' => __('chat.context_demo'),
        'contextMine' => __('chat.context_mine'),
        'thinking' => __('chat.thinking'),
        'checking' => __('chat.checking'),
        'failed' => __('chat.failed'),
        'you' => __('chat.you'),
        'tools' => __('chat.tools'),
    ];
@endphp

<section {{ $attributes->merge(['class' => 'chat flex flex-col overflow-hidden rounded-card border border-line bg-card text-text shadow-2xl shadow-black/20']) }}
         style="color-scheme: light dark" aria-labelledby="chat-title" id="chat">

    <header class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-3.5">
        <div>
            <{{ $heading }} id="chat-title" class="font-display text-xl">{{ __('chat.title') }}</{{ $heading }}>
            <p class="text-sm text-muted" data-chat-context>{{ $chat->enabled() ? __('chat.context_demo') : __('chat.recorded') }}</p>
        </div>

        @if ($chat->enabled())
            <div class="flex items-center gap-2">
                @if ($canUseMine)
                    <fieldset class="flex rounded-full border border-line p-1 text-sm">
                        <legend class="sr-only">{{ __('chat.source') }}</legend>
                        @foreach (['demo' => __('chat.demo_label'), 'me' => __('chat.mine_label')] as $value => $label)
                            <label class="cursor-pointer rounded-full px-3 py-1.5 has-checked:bg-ink has-checked:text-cream has-focus-visible:outline-2">
                                <input type="radio" name="chat-mode" value="{{ $value }}" class="sr-only" @checked($value === 'demo')>
                                {{ $label }}
                            </label>
                        @endforeach
                    </fieldset>
                @endif
                <button type="button" class="btn btn-quiet px-3.5 text-sm" data-chat-reset hidden>{{ __('chat.reset') }}</button>
            </div>
        @endif
    </header>

    @if ($chat->enabled())
        <div class="flex min-h-0 flex-1 flex-col"
             data-chat
             data-endpoint="{{ route('chat.messages', absolute: false) }}">
            <div class="min-h-0 flex-1 space-y-3 overflow-y-auto px-5 py-4" data-chat-log role="log" aria-live="polite" tabindex="0" aria-label="{{ __('chat.log') }}">
                <p class="max-w-[46ch] rounded-2xl rounded-tl-sm bg-paper-deep px-4 py-2.5" data-chat-welcome>{{ __('chat.welcome') }}</p>
            </div>

            @if ($suggestions)
                <ul class="flex flex-wrap gap-2 px-5 pb-3" data-chat-starters>
                    @foreach ($starters as $starter)
                        <li><button type="button" class="cursor-pointer rounded-full border border-line px-3.5 py-2 text-sm hover:bg-paper-deep" data-ask="{{ $starter }}">{{ $starter }}</button></li>
                    @endforeach
                </ul>
            @endif

            <form class="flex items-end gap-2 border-t border-line p-3" data-chat-form>
                <label class="sr-only" for="chat-input">{{ __('chat.input') }}</label>
                <textarea id="chat-input" rows="1" maxlength="{{ \App\Http\Requests\ChatMessageRequest::MAX_QUESTION }}" required
                          class="field max-h-40 min-h-11 flex-1 resize-none [field-sizing:content]"
                          placeholder="{{ __('chat.placeholder') }}"></textarea>
                <button type="submit" class="btn btn-ink">{{ __('chat.send') }}</button>
            </form>

            <p class="px-5 pb-3 text-xs text-muted">{{ __('chat.privacy') }}</p>

            <script type="application/json" data-chat-strings>{!! json_encode($strings, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) !!}</script>
        </div>
    @else
        <div class="flex-1 space-y-3 overflow-y-auto px-5 py-4">
            @foreach (__('chat.recording') as [$question, $answer])
                <p class="ml-auto w-fit max-w-[85%] rounded-2xl rounded-tr-sm bg-ink px-4 py-2.5 text-cream"><span class="sr-only">{{ __('chat.you') }}: </span>{{ $question }}</p>
                <p class="max-w-[46ch] rounded-2xl rounded-tl-sm bg-paper-deep px-4 py-2.5"><span class="sr-only">Stagsistent: </span>{{ $answer }}</p>
            @endforeach
        </div>
        <p class="border-t border-line px-5 py-3 text-sm text-muted">{{ __('chat.disabled_note') }}</p>
    @endif
</section>

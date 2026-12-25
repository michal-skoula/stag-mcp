<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Website chat
    |--------------------------------------------------------------------------
    |
    | The "try it" chat on the website. It needs an LLM API key and a model;
    | without both it is switched off and the site shows a recorded example.
    |
    |   anthropic   The Anthropic Messages API (CHAT_BASE_URL only for gateways).
    |   openai      Any OpenAI-compatible chat completions API: OpenAI,
    |               OpenRouter, a local Ollama or vLLM, ...
    |
    | Every message costs money. The limits below are what keeps a public demo
    | from running up a bill; CHAT_GUEST_DAILY_TOTAL caps all visitors together.
    |
    */

    'provider' => env('CHAT_PROVIDER', 'anthropic'),

    'api_key' => env('CHAT_API_KEY'),

    'model' => env('CHAT_MODEL'),

    'base_url' => env('CHAT_BASE_URL'),

    /* Most output one answer may use, thinking included. */
    'max_tokens' => (int) env('CHAT_MAX_TOKENS', 4000),

    /* Tool rounds one question may take before the answer has to come. */
    'max_steps' => (int) env('CHAT_MAX_STEPS', 6),

    'limits' => [
        'guest_per_minute' => (int) env('CHAT_GUEST_PER_MINUTE', 5),
        'guest_per_day' => (int) env('CHAT_GUEST_PER_DAY', 30),
        'guest_daily_total' => (int) env('CHAT_GUEST_DAILY_TOTAL', 300),
        'user_per_minute' => (int) env('CHAT_USER_PER_MINUTE', 10),
        'user_per_day' => (int) env('CHAT_USER_PER_DAY', 100),
    ],

];

<?php

return [

    /*
    |--------------------------------------------------------------------------
    | The website
    |--------------------------------------------------------------------------
    |
    | The public pages are Czech at / and English at /en. App pages (sign-in,
    | dashboard, consent) follow the visitor's choice and start in `locale`.
    |
    */

    'locale' => env('SITE_LOCALE', 'cs'),

    /* Who runs this server, named on the privacy, terms and support pages. */
    'operator' => env('SITE_OPERATOR'),

    'contact_email' => env('SITE_CONTACT_EMAIL'),

    /* The source code. The AGPL asks a hosted copy to offer it to its users. */
    'repository_url' => env('SITE_REPOSITORY_URL', 'https://github.com/michal-skoula/stag-mcp'),

    /* The published Docker image named in the self-hosting guide. */
    'docker_image' => env('SITE_DOCKER_IMAGE', 'ghcr.io/michal-skoula/stag-mcp:latest'),

    /* The LLM behind the website chat, named on the privacy page. */
    'chat_provider_name' => env('CHAT_PROVIDER_NAME'),

    /* Domain verification token for the ChatGPT app directory. */
    'openai_apps_challenge' => env('OPENAI_APPS_CHALLENGE'),

];

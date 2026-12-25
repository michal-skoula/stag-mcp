<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'stag' => [
        /*
         * The REST2 root of the school's STAG. Point it at another school's to
         * run the server there. Some tools assume ZČU, see the README.
         */
        'base_url' => env('STAG_BASE_URL', 'https://stag-ws.zcu.cz/ws/services/rest2'),

        /* MCP requests one user may make a minute before getting a 429. */
        'requests_per_minute' => (int) env('MCP_REQUESTS_PER_MINUTE', 120),

        /*
         * Exposes prepare-exam-registration and confirm-exam-registration,
         * which register and unregister students for exam terms in production
         * STAG. Verified against live STAG in December 2026; set to false to
         * make the server read-only for exams.
         */
        'exam_registration' => (bool) env('STAG_EXAM_REGISTRATION', true),
    ],

];

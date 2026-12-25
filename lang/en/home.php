<?php

return [
    'title' => 'Stagsistent: your timetable, exams and grades, one question away',
    'description' => 'Connect Claude or ChatGPT to IS/STAG and ask about your timetable, exam terms, grades, credits and rooms at ZČU in plain words.',
    'hero' => [
        'title' => 'Just <span class="highlight">ask</span> STAG.',
        'sub' => 'Stagsistent connects your AI assistant to IS/STAG. Instead of clicking through the portal, you ask: when is my exam, where is UC-336, how many credits am I missing.',
        'connect' => 'Add to Claude or ChatGPT',
        'try' => 'Try it without signing in',
    ],
    'questions' => [
        'title' => 'What you can ask',
        'sub' => 'Pick a question and see it answered from a made-up student\'s data.',
        'days' => [
            ['Monday', ['What do I have tomorrow and where?', 'When does the exam period start?']],
            ['Tuesday', ['When is my next exam?', 'Are there places left for the PC exam?']],
            ['Wednesday', ['How many credits am I still missing?', 'Which required subjects do I have left?']],
            ['Thursday', ['What grades did I get in first year?', 'Who teaches KIV/PC and how do I reach them?']],
            ['Friday', ['Do I have new notifications?', 'Where is room UC-336?']],
        ],
    ],
    'connect' => [
        'title' => 'Set it up in a few minutes',
        'steps' => [
            ['Create an account', 'An e-mail and a password are enough.'],
            ['Connect STAG', 'You sign in on the university\'s page. We never see your password, only a temporary STAG ticket, stored encrypted.'],
            ['Add the address to your assistant', 'Copy the address below into Claude or ChatGPT and approve the sign-in in your browser.'],
        ],
        'url' => 'Address for your assistant',
        'claude' => [
            'Open claude.ai, then Customize and Connectors.',
            'Click "+ Add" and choose "Add custom connector".',
            'Paste the address and confirm. The Stagsistent sign-in opens.',
            'Ask in a chat, for example "What do I have tomorrow?"',
        ],
        'claude_note' => 'Works on the free plan too, which allows one custom connector.',
        'chatgpt' => [
            'Open ChatGPT on the web and go to Plugins.',
            'Click "+" and choose "Add custom MCP server".',
            'Paste the address, keep OAuth, accept the warning and create the plugin.',
            'Install it and ask in a new chat.',
        ],
        'chatgpt_note' => 'If you do not see the option, turn on Developer mode in the settings. Availability depends on your plan.',
        'other' => 'Using Claude Code, Codex or another MCP client?',
        'other_link' => 'Guides for other clients',
    ],
    'safety' => [
        'title' => 'Your data stays yours',
        'items' => [
            ['We never see your password', 'You sign in on the university\'s own page. Stagsistent only gets a temporary STAG ticket and stores it encrypted.'],
            ['Nothing happens without you', 'It signs you up for an exam only after repeating the subject, date, time and room, and hearing yes.'],
            ['Disconnect any time', 'Your account page unlinks STAG and your assistant. You can delete the account whenever you like.'],
            ['The code is open', 'The whole project is AGPL licensed. Read it, or run your own server.'],
        ],
        'more' => 'Exactly what happens with your data',
    ],
    'faq' => [
        'title' => 'Common questions',
        'items' => [
            ['Is this an official university service?', 'No. Stagsistent is an independent project. It uses the IS/STAG web services the university offers to other apps too.'],
            ['What does it cost?', 'Stagsistent is free. You need your own assistant, Claude or ChatGPT, which has its own plan limits.'],
            ['Do Anthropic or OpenAI see my data?', 'Yes. What your assistant asks STAG for reaches it like anything else you type to it. Stagsistent sends only what the answer needs.'],
            ['Does it work at other schools?', 'This server only talks to the ZČU STAG. Another school can run its own, though a few things still assume ZČU.'],
            ['STAG says I am signed out after a while.', 'The STAG ticket expires. Reconnect on your account page and keep "Stay signed in longer" ticked.'],
            ['Can it read Courseware?', 'Courseware has no interface for apps. Your assistant can read a subject\'s public pages, and if a file needs a login, you sign in yourself in a browser. The assistant never gets your password.'],
        ],
    ],
];

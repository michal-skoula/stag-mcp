<?php

return [
    'title' => 'Stagsistent: rozvrh, zkoušky a známky na jednu otázku',
    'description' => 'Propoj Claude nebo ChatGPT s IS/STAG a ptej se normální češtinou na rozvrh, termíny zkoušek, známky, kredity a místnosti ZČU.',
    'hero' => [
        'title' => 'Zeptej se STAGu <span class="highlight">normálně</span>.',
        'sub' => 'Stagsistent propojí tvého AI asistenta s IS/STAG. Místo klikání po portálu napíšeš, co chceš vědět: kdy máš zkoušku, kde je UC-336 nebo kolik kreditů ti chybí.',
        'connect' => 'Přidat do Claude nebo ChatGPT',
        'try' => 'Zkusit bez přihlášení',
    ],
    'questions' => [
        'title' => 'Na co se můžeš ptát',
        'sub' => 'Vyber otázku a uvidíš, jak na ni odpoví z dat ukázkové studentky.',
        'days' => [
            ['Pondělí', ['Co mám zítra a kde?', 'Kdy začíná zkouškové?']],
            ['Úterý', ['Kdy mám další zkoušku?', 'Jsou na zkoušku z PC ještě místa?']],
            ['Středa', ['Kolik kreditů mi ještě chybí?', 'Které povinné předměty mi zbývají?']],
            ['Čtvrtek', ['Jaké mám známky z prváku?', 'Kdo učí KIV/PC a jak se mu ozvu?']],
            ['Pátek', ['Mám nějaké nové oznámení?', 'Kde najdu místnost UC-336?']],
        ],
    ],
    'connect' => [
        'title' => 'Připojíš to za pár minut',
        'steps' => [
            ['Založ si účet', 'Stačí e-mail a heslo.'],
            ['Propoj STAG', 'Přihlásíš se na stránce univerzity. Tvoje heslo k nám nejde, uložíme jen dočasný klíč ke STAGu, zašifrovaný.'],
            ['Přidej adresu do asistenta', 'Zkopíruj adresu níž a vlož ji do Claude nebo ChatGPT. Přihlášení potvrdíš v prohlížeči.'],
        ],
        'url' => 'Adresa pro tvého asistenta',
        'claude' => [
            'Otevři claude.ai, Přizpůsobit (Customize) a Konektory (Connectors).',
            'Klikni na „+ Add“ a vyber „Add custom connector“.',
            'Vlož adresu a potvrď. Otevře se přihlášení ke Stagsistentu.',
            'V chatu se zeptej třeba „Co mám zítra?“',
        ],
        'claude_note' => 'Jde to i v bezplatném tarifu, ten dovoluje jeden vlastní konektor.',
        'chatgpt' => [
            'Otevři ChatGPT na webu a jdi na Plugins.',
            'Klikni na „+“ a vyber „Add custom MCP server“.',
            'Vlož adresu, ověření nech OAuth, potvrď upozornění a vytvoř plugin.',
            'Nainstaluj ho a v novém chatu se zeptej.',
        ],
        'chatgpt_note' => 'Pokud tu volbu nevidíš, zapni v nastavení režim pro vývojáře (Developer mode). Dostupnost závisí na tarifu.',
        'other' => 'Používáš Claude Code, Codex nebo jiného klienta s MCP?',
        'other_link' => 'Návody pro ostatní klienty',
    ],
    'safety' => [
        'title' => 'Tvoje data zůstávají tvoje',
        'items' => [
            ['Heslo nikdy neuvidíme', 'Přihlašuješ se na stránce univerzity. Stagsistent dostane jen dočasný klíč ke STAGu a ukládá ho zašifrovaný.'],
            ['Nic neudělá bez tebe', 'Na zkoušku tě zapíše až potom, co ti zopakuje předmět, datum, čas a místnost a ty řekneš ano.'],
            ['Odpojíš se, kdy chceš', 'Na účtu zrušíš propojení se STAGem i s asistentem. Účet můžeš kdykoli smazat.'],
            ['Kód je otevřený', 'Celý projekt je pod licencí AGPL. Můžeš si ho projít nebo provozovat vlastní server.'],
        ],
        'more' => 'Jak přesně s daty nakládáme',
    ],
    'faq' => [
        'title' => 'Na co se lidi ptají',
        'items' => [
            ['Je to oficiální služba ZČU?', 'Ne. Stagsistent je nezávislý projekt. Používá webové služby IS/STAG, které univerzita nabízí i jiným aplikacím.'],
            ['Kolik to stojí?', 'Stagsistent je zdarma. Potřebuješ jen svého asistenta, Claude nebo ChatGPT, a ten má vlastní limity podle tarifu.'],
            ['Vidí moje data Anthropic nebo OpenAI?', 'Ano. Co si asistent ze STAGu vyžádá, dostane stejně jako cokoli, co mu sám napíšeš. Stagsistent mu posílá jen to, co potřebuje k odpovědi.'],
            ['Funguje to i na jiné škole?', 'Tenhle server mluví jen se STAGem ZČU. Jiná škola si může spustit vlastní, některé věci ale zatím počítají se ZČU.'],
            ['STAG mi po čase hlásí, že nejsem přihlášený.', 'Klíč ke STAGu vyprší. Na účtu se znovu propoj a nech zaškrtnuté „Ponechat přihlášení déle“.'],
            ['Umí to číst Courseware?', 'Courseware nemá pro aplikace žádné rozhraní. Asistent ale umí projít veřejné stránky předmětu, a když je potřeba přihlášení, přihlásíš se sám v prohlížeči. Heslo se k asistentovi nedostane.'],
        ],
    ],
];

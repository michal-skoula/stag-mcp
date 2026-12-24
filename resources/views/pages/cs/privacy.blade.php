@php
    $operator = config('site.operator') ?: 'provozovatel tohoto serveru';
    $email = config('site.contact_email');
    $llm = config('site.chat_provider_name') ?: 'poskytovatel jazykového modelu zvolený provozovatelem';
    $days = config('telemetry.retention_days');
@endphp

<x-site.article title="Soukromí" page="privacy" lead="Co Stagsistent o tobě ukládá, komu to předává a jak to smažeš.">
    <p><strong>Správcem údajů</strong> je {{ $operator }}@if ($email), <a href="mailto:{{ $email }}">{{ $email }}</a>@endif. Stagsistent je nezávislý projekt, neprovozuje ho Západočeská univerzita.</p>

    <h2>Co ukládáme</h2>
    <table>
        <thead><tr><th>Údaj</th><th>Proč</th><th>Jak dlouho</th></tr></thead>
        <tbody>
            <tr><td>Jméno, e-mail a otisk hesla</td><td>Přihlášení k účtu</td><td>Do smazání účtu</td></tr>
            <tr><td>Klíč ke STAGu (ticket), šifrovaně</td><td>Abychom za tebe mohli číst STAG. Heslo k univerzitě nevidíme.</td><td>Do odpojení nebo vypršení, nejvýš 90 dní</td></tr>
            <tr><td>Propojené aplikace a osobní tokeny</td><td>Aby se asistent mohl vracet bez nového přihlášení</td><td>Do odpojení</td></tr>
            <tr><td>Nastavení: jazyk, role, město</td><td>Aby odpovědi seděly tobě</td><td>Do smazání účtu</td></tr>
            <tr><td>Návrhy z STAGu po propojení: role, fakulta, program, rok nástupu, město</td><td>Předvyplnění nastavení</td><td>Do smazání účtu</td></tr>
            <tr><td>Statistiky: které nástroje a části STAGu se volaly, kdy a jak dlouho, s tvým interním číslem uživatele. Bez obsahu dotazů a odpovědí.</td><td>Provoz a oprava chyb</td><td>{{ $days }} dní</td></tr>
            <tr><td>Hlášení chyb, které sám odešleš přes asistenta. Osobní čísla a podobné údaje z něj mažeme.</td><td>Oprava chyb</td><td>Dokud je potřeba k opravě</td></tr>
            <tr><td>IP adresa</td><td>Omezení počtu požadavků</td><td>Nejvýš 24 hodin, plus běžné logy serveru</td></tr>
        </tbody>
    </table>
    <p>Data ze STAGu (rozvrh, známky, termíny a další) si neukládáme. Načítají se ve chvíli, kdy se na ně ty nebo tvůj asistent zeptáte. Mezipaměť drží jen údaje společné všem, například seznam vyučujících, budovy a akademický kalendář.</p>

    <h2>Komu se data dostanou</h2>
    <ul>
        <li><strong>Tvému asistentovi.</strong> Když ho propojíš, dostane Claude (Anthropic), ChatGPT (OpenAI) nebo jiný klient to, co si vyžádá. Dál s tím nakládá podle svých podmínek.</li>
        <li><strong>Chat na tomto webu</strong> posílá tvoje otázky a data potřebná k odpovědi k jazykovému modelu: {{ $llm }}. Konverzaci neukládáme.</li>
        <li><strong>IS/STAG</strong> Západočeské univerzity, odkud data čteme.</li>
        <li>Nikomu data neprodáváme a nepoužíváme reklamní ani analytické cookies.</li>
    </ul>

    <h2>Cookies</h2>
    <p>Jen ty nutné: relace po přihlášení, ochrana formulářů, volba jazyka a případně „zapamatovat si mě“. Písma servírujeme z vlastního serveru.</p>

    <h2>Tvoje možnosti</h2>
    <ul>
        <li>Na <a href="{{ route('dashboard') }}">účtu</a> odpojíš STAG, zrušíš přístup aplikacím a smažeš účet i se vším uloženým.</li>
        <li>Máš právo na přístup k údajům, jejich opravu a výmaz a na stížnost u <a href="https://uoou.gov.cz" rel="noopener">Úřadu pro ochranu osobních údajů</a>.</li>
    </ul>
</x-site.article>

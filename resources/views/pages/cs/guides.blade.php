@php
    use App\Support\Site;

    $url = Site::mcpUrl();
    $claudeCode = "claude mcp add --transport http stagsistent {$url}";
    $codex = "[mcp_servers.stagsistent]\nurl = \"{$url}\"";
    $token = "{\n  \"mcpServers\": {\n    \"stagsistent\": {\n      \"type\": \"http\",\n      \"url\": \"{$url}\",\n      \"headers\": { \"Authorization\": \"Bearer TVŮJ_TOKEN\" }\n    }\n  }\n}";
    $skill = "mkdir -p ~/.claude/skills/reading-courseware\ncurl -o ~/.claude/skills/reading-courseware/SKILL.md ".route('skills.courseware');
@endphp

<x-site.article
    title="Návody"
    page="guides"
    lead="Na co se ptát, jak Stagsistenta připojit a co od něj čekat."
    :contents="['otazky' => 'Na co se ptát', 'tipy' => 'Jak se ptát lépe', 'klienti' => 'Připojení', 'courseware' => 'Courseware', 'nastaveni' => 'Jazyk, role a město', 'meze' => 'Co neumí']">

    <h2 id="otazky">Na co se ptát</h2>
    <p>Piš, jak mluvíš. Asistent si sám vybere, co si ve STAGu najde. Tady je pár otázek na rozjezd, každou si můžeš zkopírovat nebo rovnou zkusit na ukázkových datech.</p>

    <h3>Rozvrh a den</h3>
    <x-site.prompts :prompts="['Co mám zítra a kde?', 'Mám v pátek odpoledne volno?', 'Udělej mi přehled příštího týdne po dnech.', 'Kdy začíná zkouškové a kdy končí semestr?']" />

    <h3>Zkoušky</h3>
    <x-site.prompts :prompts="['Které termíny zkoušek mám zapsané?', 'Jsou na zkoušku z PC ještě místa a do kdy se dá odhlásit?', 'Podle termínů zkoušek mi naplánuj, kdy se na co učit.', 'Zařaď mě do fronty na plný termín z LAA.']" />
    <p>Zapsat nebo odhlásit tě z termínu umí jen po potvrzení. Nejdřív ti zopakuje předmět, datum, čas a místnost a upozorní na uzávěrky, a teprve po tvém „ano“ to udělá. Zápis v chatu na tomto webu nefunguje, jen ve tvém vlastním asistentovi.</p>

    <h3>Známky, kredity a studijní plán</h3>
    <x-site.prompts :prompts="['Jaký mám studijní průměr?', 'Co mi chybí do konce studia?', 'Jak daleko mám k certifikátu Podnikání v IT?', 'Které volitelné předměty z mého plánu by se vešly do letního semestru?']" />

    <h3>Předměty a programy</h3>
    <x-site.prompts :prompts="['O čem je KIV/OS a co se chce u zkoušky?', 'Najdi předměty o strojovém učení na FAV.', 'Co se dá studovat na FAV po bakaláři?']" />

    <h3>Lidé, místnosti a oznámení</h3>
    <x-site.prompts :prompts="['Kdo je moje studijní referentka a kde sedí?', 'Jak kontaktovat cvičícího z KIV/PPA1?', 'Kde je UC-336 a jak se tam dostanu?', 'Co nového mi přišlo ve STAGu?']" />

    <h3>Spolu s dalšími nástroji</h3>
    <p>Když má tvůj asistent připojený i kalendář nebo poznámky, umí to spojit:</p>
    <x-site.prompts :prompts="['Přidej všechny moje zapsané zkoušky do Google Kalendáře.', 'Každé pondělí mi shrň, co mě ten týden čeká ve škole.']" />

    <h2 id="tipy">Jak se ptát lépe</h2>
    <ul>
        <li>Řekni, jak chceš odpověď: „v tabulce po dnech“, „jen to nejdůležitější“, „anglicky“.</li>
        <li>Když potřebuješ konkrétní předmět, napiš zkratku: KIV/PPA1 je jednoznačnější než „to programování“.</li>
        <li>Asistent neví nic, co neví STAG. Úřední hodiny referentky nebo podmínky zápočtu často najde jen na webu fakulty nebo katedry, klidně mu řekni, ať se tam podívá.</li>
        <li>Důležité termíny si ověř ve STAGu. Asistent může odpověď zkomolit.</li>
    </ul>

    <h2 id="klienti">Připojení v různých klientech</h2>
    <p>Všude stačí tahle adresa. Přihlášení proběhne v prohlížeči.</p>
    <x-site.copy :value="$url" label="Adresa serveru" class="not-prose mb-5" />

    <h3>Claude (web, aplikace, mobil)</h3>
    <ol>
        <li>Na <a href="https://claude.ai/customize/connectors" rel="noopener">claude.ai/customize/connectors</a> klikni na „+ Add“ a „Add custom connector“.</li>
        <li>Vlož adresu a potvrď přihlášení. V bezplatném tarifu jde mít jeden vlastní konektor.</li>
        <li>Konektor přidaný na webu funguje i v mobilní a desktopové aplikaci.</li>
    </ol>

    <h3>ChatGPT</h3>
    <ol>
        <li>Na webu otevři Plugins, klikni na „+“ a „Add custom MCP server“.</li>
        <li>Vlož adresu, ověření nech OAuth a vytvoř plugin. Pokud tu volbu nemáš, zapni v nastavení Developer mode.</li>
        <li>Plugin nainstaluj a v novém chatu ho vyber.</li>
    </ol>

    <h3>Claude Code</h3>
    <x-site.code :code="$claudeCode" />
    <p>Pak v Claude Code napiš <code>/mcp</code> a přihlas se.</p>

    <h3>Codex</h3>
    <x-site.code label="~/.codex/config.toml" :code="$codex" />
    <p>A spusť <code>codex mcp login stagsistent</code>.</p>

    <h3>Ostatní klienti s tokenem</h3>
    <p>Když klient neumí přihlášení přes prohlížeč, vytvoř si na <a href="{{ route('dashboard') }}">svém účtu</a> osobní token a pošli ho v hlavičce:</p>
    <x-site.code label="Konfigurace MCP" :code="$token" />

    <h2 id="courseware">Materiály z Courseware</h2>
    <p>Courseware nemá rozhraní pro aplikace, takže ho server sám číst neumí. Umí ale tvému asistentovi vysvětlit, jak na to: veřejné stránky předmětu si přečte sám, a když je potřeba přihlášení, otevře ti prohlížeč a <strong>přihlásíš se sám na stránce univerzity</strong>. Heslo se k asistentovi nedostane.</p>
    <x-site.prompts :prompts="['Najdi na Courseware materiály k přednáškám z KIV/WEB.', 'Co je potřeba k zápočtu z KIV/PPA1 podle Courseware?']" />
    <p>Klienti, kteří umí MCP skills nebo prompty, tenhle postup dostanou od serveru sami (prompt „Read course materials“). V Claude Code si ho můžeš nainstalovat i ručně:</p>
    <x-site.code :code="$skill" />

    <h2 id="nastaveni">Jazyk, role a město</h2>
    <p>Nastavíš je na <a href="{{ route('dashboard') }}">účtu</a>, nebo asistentovi prostě řekneš:</p>
    <x-site.prompts :prompts="['Posílej mi ze STAGu texty anglicky.', 'Nastav mi jako domovské město Cheb.', 'Používej moji roli vyučujícího.']" />
    <ul>
        <li><strong>Jazyk</strong> mění texty, které STAG umí přeložit: názvy předmětů, rozvrh a oznámení.</li>
        <li><strong>Role</strong> se hodí, když máš ve STAGu víc účtů, třeba student i vyučující. Vyučující pak má navíc přehled výsledků ve svých předmětech.</li>
        <li><strong>Město</strong> zužuje seznam budov na tvoje.</li>
    </ul>

    <h2 id="meze">Co Stagsistent neumí</h2>
    <ul>
        <li>Zapisovat předměty (předzápis), psát známky ani měnit studijní plán.</li>
        <li>Stahovat soubory ze STAGu nebo odevzdávat semestrální práce.</li>
        <li>Číst úřední hodiny referentek, protože je ve STAGu nikdo neudržuje.</li>
        <li>Fungovat s jiným STAGem než ZČU. Na to si můžeš spustit <a href="{{ Site::route('self-hosting') }}">vlastní server</a>.</li>
    </ul>
</x-site.article>

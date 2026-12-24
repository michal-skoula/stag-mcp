@php
    use App\Support\Site;

    $image = config('site.docker_image');
    $compose = <<<YAML
    services:
      stagsistent:
        image: {$image}
        restart: unless-stopped
        ports:
          - "127.0.0.1:8080:8080"
        environment:
          APP_URL: https://stag.example.com
          SITE_OPERATOR: Jméno provozovatele
          SITE_CONTACT_EMAIL: kontakt@example.com
        volumes:
          - data:/data

    volumes:
      data:
    YAML;
    $caddy = "stag.example.com {\n    reverse_proxy 127.0.0.1:8080\n}";
    $run = "docker compose up -d\ndocker compose logs -f";
    $update = "docker compose pull\ndocker compose up -d";
    $commands = "docker compose exec stagsistent php artisan mcp:token --user=ty@example.com\ndocker compose exec stagsistent php artisan telemetry:report\ndocker compose exec stagsistent php artisan demo:account recenze@example.com";
    $chat = "CHAT_PROVIDER: anthropic\nCHAT_API_KEY: sk-ant-...\nCHAT_MODEL: claude-haiku-5-5\nCHAT_PROVIDER_NAME: Anthropic";
@endphp

<x-site.article
    title="Vlastní server"
    page="self-hosting"
    lead="Stagsistenta si můžeš spustit sám. Potřebuješ server s Dockerem a doménu s HTTPS."
    :contents="['co' => 'Co budeš potřebovat', 'spusteni' => 'Spuštění', 'https' => 'HTTPS', 'nastaveni' => 'Nastavení', 'chat' => 'Chat na webu', 'sprava' => 'Správa', 'skola' => 'Jiná škola']">

    <h2 id="co">Co budeš potřebovat</h2>
    <ul>
        <li>Linux s Dockerem a Docker Compose. Stačí malý virtuál s 1 GB paměti.</li>
        <li>Doménu, která na něj míří, dostupnou z internetu na portu 443. Claude ani ChatGPT se na lokální adresu nepřipojí.</li>
    </ul>

    <h2 id="spusteni">Spuštění</h2>
    <p>Ulož jako <code>compose.yml</code> a uprav adresu a kontakt:</p>
    <x-site.code label="compose.yml" :code="$compose" />
    <x-site.code label="Terminál" :code="$run" />
    <p>Při prvním startu si kontejner sám vygeneruje šifrovací klíč i klíče pro přihlašování a vytvoří databázi. Všechno je ve svazku <code>data</code>. Ten zálohuj, bez klíče se uložené STAG klíče nedají rozšifrovat.</p>

    <h2 id="https">HTTPS</h2>
    <p>Před kontejner dej reverzní proxy, která se postará o certifikát. S <a href="https://caddyserver.com" rel="noopener">Caddy</a> stačí:</p>
    <x-site.code label="Caddyfile" :code="$caddy" />
    <p><code>APP_URL</code> musí být přesně veřejná adresa. Z ní se skládají odkazy pro přihlášení, takže se špatnou hodnotou se asistent nepřipojí.</p>

    <h2 id="nastaveni">Nastavení</h2>
    <p>Vše se nastavuje proměnnými prostředí.</p>
    <table>
        <thead><tr><th>Proměnná</th><th>K čemu je</th></tr></thead>
        <tbody>
            <tr><td><code>APP_URL</code></td><td>Veřejná adresa. Povinná.</td></tr>
            <tr><td><code>STAG_BASE_URL</code></td><td>REST rozhraní STAGu, výchozí je ZČU.</td></tr>
            <tr><td><code>STAG_EXAM_REGISTRATION</code></td><td><code>false</code> vypne zapisování na zkoušky.</td></tr>
            <tr><td><code>SITE_OPERATOR</code>, <code>SITE_CONTACT_EMAIL</code></td><td>Kdo server provozuje. Zobrazí se v soukromí a podpoře.</td></tr>
            <tr><td><code>TELEMETRY_ENABLED</code>, <code>TELEMETRY_RETENTION_DAYS</code></td><td>Statistiky používání bez obsahu dotazů.</td></tr>
            <tr><td><code>ISSUE_REPORT_DRIVER</code></td><td><code>none</code> schová hlášení chyb z asistenta.</td></tr>
            <tr><td><code>TRUSTED_PROXIES</code></td><td>Adresy proxy, kterým se věří. Výchozí <code>*</code> v Docker image, protože port je jen na localhostu.</td></tr>
            <tr><td><code>APP_KEY</code></td><td>Šifrovací klíč. Když ho nenastavíš, vygeneruje se do svazku.</td></tr>
        </tbody>
    </table>

    <h2 id="chat">Chat na webu</h2>
    <p>Chat je vypnutý, dokud nenastavíš klíč a model. Funguje s Anthropic API nebo s jakýmkoli API kompatibilním s OpenAI (OpenRouter, Ollama, vLLM), pak nastav <code>CHAT_PROVIDER=openai</code> a <code>CHAT_BASE_URL</code>.</p>
    <x-site.code label="environment" :code="$chat" />
    <p>Každá otázka něco stojí. Limity <code>CHAT_GUEST_PER_DAY</code> a <code>CHAT_GUEST_DAILY_TOTAL</code> hlídají, aby veřejná ukázka nevyrobila velký účet.</p>

    <h2 id="sprava">Správa</h2>
    <x-site.code label="Aktualizace" :code="$update" />
    <x-site.code label="Užitečné příkazy" :code="$commands" />

    <h2 id="skola">Jiná škola</h2>
    <p>STAG používá víc českých škol. Nastav <code>STAG_BASE_URL</code> na jejich rozhraní, třeba <code>https://stag-ws.example.cz/ws/services/rest2</code>. Některé části zatím počítají se ZČU: seznam kampusů, odhad města podle fakulty a pár číselníků. Víc v <a href="{{ config('site.repository_url') }}" rel="noopener">repozitáři</a>.</p>
    <p>Zdrojový kód je pod licencí AGPL 3.0. Když ho upravíš a provozuješ pro ostatní, musíš jim nabídnout i svoje změny.</p>
</x-site.article>

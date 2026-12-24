@php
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
          SITE_OPERATOR: Your name
          SITE_CONTACT_EMAIL: contact@example.com
        volumes:
          - data:/data

    volumes:
      data:
    YAML;
    $caddy = "stag.example.com {\n    reverse_proxy 127.0.0.1:8080\n}";
    $run = "docker compose up -d\ndocker compose logs -f";
    $update = "docker compose pull\ndocker compose up -d";
    $commands = "docker compose exec stagsistent php artisan mcp:token --user=you@example.com\ndocker compose exec stagsistent php artisan telemetry:report\ndocker compose exec stagsistent php artisan demo:account review@example.com";
    $chat = "CHAT_PROVIDER: anthropic\nCHAT_API_KEY: sk-ant-...\nCHAT_MODEL: claude-haiku-5-5\nCHAT_PROVIDER_NAME: Anthropic";
@endphp

<x-site.article
    title="Self-hosting"
    page="self-hosting"
    lead="You can run Stagsistent yourself. You need a server with Docker and a domain with HTTPS."
    :contents="['needs' => 'What you need', 'start' => 'Start it', 'https' => 'HTTPS', 'settings' => 'Settings', 'chat' => 'Website chat', 'ops' => 'Running it', 'school' => 'Another school']">

    <h2 id="needs">What you need</h2>
    <ul>
        <li>Linux with Docker and Docker Compose. A small VM with 1 GB of memory is enough.</li>
        <li>A domain pointing at it, reachable from the internet on port 443. Neither Claude nor ChatGPT can reach a local address.</li>
    </ul>

    <h2 id="start">Start it</h2>
    <p>Save this as <code>compose.yml</code> and change the address and contact:</p>
    <x-site.code label="compose.yml" :code="$compose" />
    <x-site.code label="Terminal" :code="$run" />
    <p>On first start the container generates its encryption key and sign-in keys and creates the database, all in the <code>data</code> volume. Back it up: without the key the stored STAG tickets cannot be read.</p>

    <h2 id="https">HTTPS</h2>
    <p>Put a reverse proxy in front that handles the certificate. With <a href="https://caddyserver.com" rel="noopener">Caddy</a> this is enough:</p>
    <x-site.code label="Caddyfile" :code="$caddy" />
    <p><code>APP_URL</code> has to be the exact public address. The sign-in links are built from it, so with a wrong value no assistant can connect.</p>

    <h2 id="settings">Settings</h2>
    <p>Everything is set with environment variables.</p>
    <table>
        <thead><tr><th>Variable</th><th>What it does</th></tr></thead>
        <tbody>
            <tr><td><code>APP_URL</code></td><td>Public address. Required.</td></tr>
            <tr><td><code>STAG_BASE_URL</code></td><td>The STAG REST root, ZČU by default.</td></tr>
            <tr><td><code>STAG_EXAM_REGISTRATION</code></td><td><code>false</code> turns exam registration off.</td></tr>
            <tr><td><code>SITE_OPERATOR</code>, <code>SITE_CONTACT_EMAIL</code></td><td>Who runs the server, shown on the privacy and support pages.</td></tr>
            <tr><td><code>TELEMETRY_ENABLED</code>, <code>TELEMETRY_RETENTION_DAYS</code></td><td>Usage statistics without question contents.</td></tr>
            <tr><td><code>ISSUE_REPORT_DRIVER</code></td><td><code>none</code> hides the problem report tool.</td></tr>
            <tr><td><code>TRUSTED_PROXIES</code></td><td>Proxies to trust. The image defaults to <code>*</code> because the port is bound to localhost.</td></tr>
            <tr><td><code>APP_KEY</code></td><td>Encryption key. Generated into the volume when unset.</td></tr>
        </tbody>
    </table>

    <h2 id="chat">Website chat</h2>
    <p>The chat is off until you set a key and a model. It works with the Anthropic API or any OpenAI-compatible one (OpenRouter, Ollama, vLLM); for those set <code>CHAT_PROVIDER=openai</code> and <code>CHAT_BASE_URL</code>.</p>
    <x-site.code label="environment" :code="$chat" />
    <p>Every question costs something. <code>CHAT_GUEST_PER_DAY</code> and <code>CHAT_GUEST_DAILY_TOTAL</code> keep a public demo from running up a bill.</p>

    <h2 id="ops">Running it</h2>
    <x-site.code label="Update" :code="$update" />
    <x-site.code label="Useful commands" :code="$commands" />

    <h2 id="school">Another school</h2>
    <p>Several Czech universities run STAG. Point <code>STAG_BASE_URL</code> at theirs, for example <code>https://stag-ws.example.cz/ws/services/rest2</code>. A few parts still assume ZČU: the campus list, the city guess from the faculty and some codebooks. See the <a href="{{ config('site.repository_url') }}" rel="noopener">repository</a>.</p>
    <p>The source code is under the AGPL 3.0. If you change it and run it for others, you have to offer them your changes.</p>
</x-site.article>

@php
    use App\Support\Site;

    $email = config('site.contact_email');
    $issues = rtrim(config('site.repository_url'), '/').'/issues';
@endphp

<x-site.article title="Podpora" page="support" lead="Když něco nefunguje, ozvi se.">
    <h2>Kontakt</h2>
    <ul>
        @if ($email)
            <li>E-mail: <a href="mailto:{{ $email }}">{{ $email }}</a></li>
        @endif
        <li><a href="{{ $issues }}" rel="noopener">Nahlásit chybu na GitHubu</a> (bez osobních údajů, je to veřejné)</li>
        <li>Nebo asistentovi napiš „nahlas tuhle chybu“. Pošle ji provozovateli bez tvých osobních čísel.</li>
    </ul>
    <p>Bezpečnostní problémy posílej prosím soukromě, ne do veřejných issues.</p>

    <h2>Časté potíže</h2>
    <h3>„Nejsi přihlášený do IS-STAG“</h3>
    <p>Klíč ke STAGu vypršel. Na <a href="{{ route('dashboard') }}">účtu</a> se znovu propoj a nech zaškrtnuté „Ponechat přihlášení déle“.</p>
    <h3>Asistent se nepřipojí</h3>
    <p>Zkontroluj adresu, musí být přesně <code>{{ Site::mcpUrl() }}</code>. V Claude konektor odeber a přidej znovu.</p>
    <h3>V ChatGPT volbu nevidím</h3>
    <p>Zapni v nastavení Developer mode. U některých tarifů nebo pracovních účtů to musí povolit správce.</p>
    <h3>Asistent říká něco jiného než STAG</h3>
    <p>Zeptej se ho, ať se do STAGu podívá znovu, a ověř to na portálu. Jestli je chyba v datech od nás, nahlas ji.</p>
</x-site.article>

@php
    use App\Support\Site;

    $email = config('site.contact_email');
    $issues = rtrim(config('site.repository_url'), '/').'/issues';
@endphp

<x-site.article title="Support" page="support" lead="If something does not work, get in touch.">
    <h2>Contact</h2>
    <ul>
        @if ($email)
            <li>E-mail: <a href="mailto:{{ $email }}">{{ $email }}</a></li>
        @endif
        <li><a href="{{ $issues }}" rel="noopener">Report a bug on GitHub</a> (public, so no personal data)</li>
        <li>Or tell your assistant to "report this problem". It reaches the operator without your student numbers.</li>
    </ul>
    <p>Please send security problems privately, not as public issues.</p>

    <h2>Common problems</h2>
    <h3>"You are not signed in to IS-STAG"</h3>
    <p>The STAG ticket expired. Reconnect on <a href="{{ route('dashboard') }}">your account</a> and keep "Stay signed in longer" ticked.</p>
    <h3>My assistant will not connect</h3>
    <p>Check the address, it must be exactly <code>{{ Site::mcpUrl() }}</code>. In Claude, remove the connector and add it again.</p>
    <h3>I do not see the option in ChatGPT</h3>
    <p>Turn on Developer mode in the settings. On some plans or work accounts an admin has to allow it.</p>
    <h3>The assistant disagrees with STAG</h3>
    <p>Ask it to look again and check the portal. If the data we return is wrong, report it.</p>
</x-site.article>

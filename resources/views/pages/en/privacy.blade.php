@php
    $operator = config('site.operator') ?: 'the operator of this server';
    $email = config('site.contact_email');
    $llm = config('site.chat_provider_name') ?: 'the language model provider the operator chose';
    $days = config('telemetry.retention_days');
@endphp

<x-site.article title="Privacy" page="privacy" lead="What Stagsistent stores about you, who gets it and how to delete it.">
    <p><strong>The data controller</strong> is {{ $operator }}@if ($email), <a href="mailto:{{ $email }}">{{ $email }}</a>@endif. Stagsistent is an independent project, not run by the University of West Bohemia.</p>

    <h2>What we store</h2>
    <table>
        <thead><tr><th>Data</th><th>Why</th><th>How long</th></tr></thead>
        <tbody>
            <tr><td>Name, e-mail and password hash</td><td>Signing in to your account</td><td>Until you delete the account</td></tr>
            <tr><td>Your STAG ticket, encrypted</td><td>To read STAG for you. We never see your university password.</td><td>Until disconnected or expired, at most 90 days</td></tr>
            <tr><td>Connected apps and personal tokens</td><td>So your assistant can come back without a new sign-in</td><td>Until disconnected</td></tr>
            <tr><td>Settings: language, role, city</td><td>Answers that fit you</td><td>Until you delete the account</td></tr>
            <tr><td>Suggestions read from STAG after connecting: roles, faculty, programme, start year, city</td><td>Prefilling your settings</td><td>Until you delete the account</td></tr>
            <tr><td>Statistics: which tools and STAG services were called, when and how long, with your internal user id. No question or answer contents.</td><td>Running and fixing the service</td><td>{{ $days }} days</td></tr>
            <tr><td>Problem reports you send through your assistant. Student numbers and similar identifiers are removed.</td><td>Fixing problems</td><td>As long as needed for the fix</td></tr>
            <tr><td>IP address</td><td>Limiting request rates</td><td>At most 24 hours, plus ordinary server logs</td></tr>
        </tbody>
    </table>
    <p>We do not keep your STAG data (timetable, grades, exam terms and so on). It is read when you or your assistant ask for it. Caches hold only data shared by everyone, such as the staff directory, buildings and the academic calendar.</p>

    <h2>Who gets data</h2>
    <ul>
        <li><strong>Your assistant.</strong> Once connected, Claude (Anthropic), ChatGPT (OpenAI) or another client receives what it asks for and handles it under its own terms.</li>
        <li><strong>The chat on this website</strong> sends your questions, and the data needed to answer them, to a language model: {{ $llm }}. We do not store the conversation.</li>
        <li><strong>IS/STAG</strong> of the University of West Bohemia, where the data comes from.</li>
        <li>We do not sell data and use no advertising or analytics cookies.</li>
    </ul>

    <h2>Cookies</h2>
    <p>Only necessary ones: your signed-in session, form protection, the language choice and "remember me" if you tick it. Fonts are served from our own server.</p>

    <h2>Your choices</h2>
    <ul>
        <li>On <a href="{{ route('dashboard') }}">your account</a> you can disconnect STAG, revoke apps and delete the account with everything stored.</li>
        <li>You may ask for access, correction and erasure, and complain to the <a href="https://uoou.gov.cz" rel="noopener">Czech Office for Personal Data Protection</a>.</li>
    </ul>
</x-site.article>

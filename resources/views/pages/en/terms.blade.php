@php $operator = config('site.operator') ?: 'the operator of this server'; @endphp

<x-site.article title="Terms of use" page="terms" lead="Short and plain.">
    <h2>The service</h2>
    <p>Stagsistent is run by {{ $operator }}. It connects AI assistants to IS/STAG of the University of West Bohemia. It is not an official university service and the university does not vouch for it.</p>

    <h2>No warranty</h2>
    <p>The service is free and provided as it is. STAG data can be out of date and a language model can summarise it wrongly. Check important things, exam dates and deadlines above all, in STAG itself. As far as the law allows, the operator is not liable for harm caused by wrong or missing information.</p>

    <h2>Your responsibility</h2>
    <ul>
        <li>Connect only your own STAG account and keep your sign-in safe.</li>
        <li>Exam registrations and cancellations you confirm happen in the real STAG, under university rules.</li>
        <li>Do not abuse the service: do not hammer STAG with automated queries, work around limits or collect data about other people.</li>
    </ul>

    <h2>Limits and ending</h2>
    <p>The operator may change, limit or stop the service at any time and block accounts that abuse it. You can delete your account whenever you like.</p>

    <h2>Source code</h2>
    <p>The code is available under the <a href="https://www.gnu.org/licenses/agpl-3.0.html" rel="noopener">GNU AGPL 3.0</a> in the <a href="{{ config('site.repository_url') }}" rel="noopener">project repository</a>.</p>
</x-site.article>

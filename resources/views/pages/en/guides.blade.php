@php
    use App\Support\Site;

    $url = Site::mcpUrl();
    $claudeCode = "claude mcp add --transport http stagsistent {$url}";
    $codex = "[mcp_servers.stagsistent]\nurl = \"{$url}\"";
    $token = "{\n  \"mcpServers\": {\n    \"stagsistent\": {\n      \"type\": \"http\",\n      \"url\": \"{$url}\",\n      \"headers\": { \"Authorization\": \"Bearer YOUR_TOKEN\" }\n    }\n  }\n}";
    $skill = "mkdir -p ~/.claude/skills/reading-courseware\ncurl -o ~/.claude/skills/reading-courseware/SKILL.md ".route('skills.courseware');
@endphp

<x-site.article
    title="Guides"
    page="guides"
    lead="What to ask, how to connect Stagsistent and what to expect from it."
    :contents="['ask' => 'What to ask', 'tips' => 'Ask better', 'klienti' => 'Connecting', 'courseware' => 'Courseware', 'preferences' => 'Language, role, city', 'limits' => 'What it cannot do']">

    <h2 id="ask">What to ask</h2>
    <p>Write the way you talk. The assistant decides what to look up in STAG. Here are a few questions to start with; copy one or try it on demo data.</p>

    <h3>Timetable</h3>
    <x-site.prompts :prompts="['What do I have tomorrow and where?', 'Am I free on Friday afternoon?', 'Give me next week day by day.', 'When does the exam period start and the semester end?']" />

    <h3>Exams</h3>
    <x-site.prompts :prompts="['Which exam terms am I signed up for?', 'Are there places left for the PC exam, and until when can I unregister?', 'Plan my revision around my exam dates.', 'Put me in the queue for the full LAA exam term.']" />
    <p>It registers or unregisters only after you confirm. It first repeats the subject, date, time and room and warns about deadlines, and acts only after your yes. Registration does not work in the chat on this website, only in your own assistant.</p>

    <h3>Grades, credits and the study plan</h3>
    <x-site.prompts :prompts="['What is my grade average?', 'What do I still need to graduate?', 'How far am I from the Business in IT certificate?', 'Which electives from my plan would fit the summer semester?']" />

    <h3>Subjects and programmes</h3>
    <x-site.prompts :prompts="['What is KIV/OS about and what does the exam ask?', 'Find subjects about machine learning at FAV.', 'What can I study at FAV after my bachelor?']" />

    <h3>People, rooms and notifications</h3>
    <x-site.prompts :prompts="['Who is my study advisor and where is their office?', 'How do I contact my KIV/PPA1 instructor?', 'Where is UC-336 and how do I get there?', 'Anything new in STAG?']" />

    <h3>With your other tools</h3>
    <p>If your assistant also has your calendar or notes connected, it can combine them:</p>
    <x-site.prompts :prompts="['Add all my registered exams to Google Calendar.', 'Every Monday, sum up what school has in store for me this week.']" />

    <h2 id="tips">Ask better</h2>
    <ul>
        <li>Say how you want the answer: "as a table by day", "just the essentials", "in Czech".</li>
        <li>For one subject use its code: KIV/PPA1 is clearer than "that programming one".</li>
        <li>The assistant knows nothing STAG does not. Office hours or credit requirements often live on faculty pages; tell it to look there.</li>
        <li>Check important dates in STAG. An assistant can garble an answer.</li>
    </ul>

    <h2 id="klienti">Connecting different clients</h2>
    <p>The same address works everywhere. You sign in through your browser.</p>
    <x-site.copy :value="$url" label="Server address" class="not-prose mb-5" />

    <h3>Claude (web, apps, mobile)</h3>
    <ol>
        <li>On <a href="https://claude.ai/customize/connectors" rel="noopener">claude.ai/customize/connectors</a> click "+ Add" and "Add custom connector".</li>
        <li>Paste the address and approve the sign-in. The free plan allows one custom connector.</li>
        <li>A connector added on the web also works in the mobile and desktop apps.</li>
    </ol>

    <h3>ChatGPT</h3>
    <ol>
        <li>On the web open Plugins, click "+" and "Add custom MCP server".</li>
        <li>Paste the address, keep OAuth and create the plugin. If you do not see the option, turn on Developer mode in the settings.</li>
        <li>Install the plugin and select it in a new chat.</li>
    </ol>

    <h3>Claude Code</h3>
    <x-site.code :code="$claudeCode" />
    <p>Then type <code>/mcp</code> in Claude Code and sign in.</p>

    <h3>Codex</h3>
    <x-site.code label="~/.codex/config.toml" :code="$codex" />
    <p>Then run <code>codex mcp login stagsistent</code>.</p>

    <h3>Other clients, with a token</h3>
    <p>For a client that cannot sign in through the browser, create a personal token on <a href="{{ route('dashboard') }}">your account</a> and send it in a header:</p>
    <x-site.code label="MCP configuration" :code="$token" />

    <h2 id="courseware">Course materials from Courseware</h2>
    <p>Courseware has no interface for apps, so the server cannot read it. It can tell your assistant how: it reads a subject's public pages, and when a file needs a login, it opens a browser and <strong>you sign in yourself on the university's page</strong>. The assistant never gets your password.</p>
    <x-site.prompts :prompts="['Find the lecture materials for KIV/WEB on Courseware.', 'What do I need for the KIV/PPA1 credit according to Courseware?']" />
    <p>Clients with MCP skills or prompts get these steps from the server (the "Read course materials" prompt). In Claude Code you can also install them by hand:</p>
    <x-site.code :code="$skill" />

    <h2 id="preferences">Language, role and city</h2>
    <p>Set them on <a href="{{ route('dashboard') }}">your account</a>, or just tell your assistant:</p>
    <x-site.prompts :prompts="['Send me STAG texts in English.', 'Set my home city to Cheb.', 'Use my teacher role.']" />
    <ul>
        <li><strong>Language</strong> changes the text STAG can translate: subject names, the timetable and notifications.</li>
        <li><strong>Role</strong> matters when you have several STAG logins, say student and teacher. A teacher also gets an overview of results in their subjects.</li>
        <li><strong>City</strong> narrows the building list to yours.</li>
    </ul>

    <h2 id="limits">What Stagsistent cannot do</h2>
    <ul>
        <li>Enrol you in subjects, write grades or change your study plan.</li>
        <li>Download files from STAG or hand in term papers.</li>
        <li>Read study office hours, because nobody keeps them in STAG.</li>
        <li>Work with another STAG than ZČU's. You can run <a href="{{ Site::route('self-hosting') }}">your own server</a> for that.</li>
    </ul>
</x-site.article>

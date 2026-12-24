@php $operator = config('site.operator') ?: 'provozovatel tohoto serveru'; @endphp

<x-site.article title="Podmínky použití" page="terms" lead="Krátce a srozumitelně.">
    <h2>Služba</h2>
    <p>Stagsistent provozuje {{ $operator }}. Propojuje AI asistenty s IS/STAG Západočeské univerzity. Není to oficiální služba univerzity ani ji univerzita nezaručuje.</p>

    <h2>Žádné záruky</h2>
    <p>Služba je zdarma a „tak, jak je“. Data ze STAGu mohou být neaktuální a jazykový model je může shrnout špatně. Důležité věci, hlavně termíny zkoušek a uzávěrky, si ověř přímo ve STAGu. Za škody způsobené chybnou nebo chybějící informací provozovatel neodpovídá v rozsahu, v jakém to zákon dovoluje.</p>

    <h2>Tvoje odpovědnost</h2>
    <ul>
        <li>Propoj jen svůj vlastní účet ve STAGu a chraň svoje přihlášení.</li>
        <li>Zápisy a odhlášení ze zkoušek, které potvrdíš, se provedou v ostrém STAGu a platí pro ně pravidla univerzity.</li>
        <li>Nezneužívej službu: nezatěžuj STAG automatizovanými dotazy, neobcházej limity a nesbírej údaje o jiných lidech.</li>
    </ul>

    <h2>Omezení a ukončení</h2>
    <p>Provozovatel může službu kdykoli změnit, omezit nebo vypnout a zablokovat účet, který ji zneužívá. Účet můžeš sám kdykoli smazat.</p>

    <h2>Zdrojový kód</h2>
    <p>Kód je dostupný pod licencí <a href="https://www.gnu.org/licenses/agpl-3.0.html" rel="noopener">GNU AGPL 3.0</a> v <a href="{{ config('site.repository_url') }}" rel="noopener">repozitáři projektu</a>.</p>
</x-site.article>

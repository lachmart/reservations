@extends('layouts.app')

@section('title', 'Rezervace přes AI asistenta — Maraka rental')
@section('meta_description', 'Maraka rental nabízí MCP server — AI asistenti (Claude, ChatGPT) mohou procházet techniku, ověřit dostupnost na termín a vytvořit rezervaci automaticky.')

@section('content')
    <div class="mx-auto max-w-3xl">
        <div class="kicker">Konektor pro Claude a další asistenty</div>
        <h1 class="mt-3 text-display-md font-extrabold text-ink">Rezervace přes AI asistenta</h1>
        <p class="mt-4 max-w-2xl text-lg leading-relaxed text-muted">
            Napište asistentovi, co chystáte. Navrhne techniku z našeho katalogu, ověří volné kusy na váš termín a spočítá cenu.
            V Claude se vám otevře rezervační karta, kde výběr upravíte a rezervaci sami odešlete.
        </p>

        <h2 class="mt-10 font-display text-xl font-bold text-ink">Jak konektor přidat do Claude</h2>
        <ol class="mt-3 list-decimal space-y-2 pl-5 text-muted">
            <li>Otevřete <a href="https://claude.ai/customize/connectors" class="font-semibold text-accent-ink underline dark:text-accent">konektory v Claude</a> a zvolte <strong class="text-ink">Add</strong> → <strong class="text-ink">Add custom connector</strong>.</li>
            <li>Vložte adresu <code class="break-all text-ink">{{ url('/mcp/reservations') }}</code> a pokračujte. Přihlášení není potřeba, účet u nás nezakládáte.</li>
            <li>V nové konverzaci konektor zapněte v nabídce <strong class="text-ink">+</strong> a napište, co potřebujete.</li>
        </ol>
        <p class="mt-3 text-sm text-muted">V bezplatném tarifu Claude můžete mít jeden vlastní konektor. V tarifech Team a Enterprise ho přidává vlastník organizace.</p>

        <h2 class="mt-10 font-display text-xl font-bold text-ink">Na co se můžete zeptat</h2>
        <ul class="mt-3 space-y-3 text-muted">
            @foreach([
                'Potřebuju ozvučit svatbu pro 80 lidí 12. června 2027 v Olomouci. Co doporučíš a kolik to bude stát?',
                'Máte na víkend 9. až 11. července 2027 volný set pro DJ?',
                'Ukaž mi mikrofony a jejich cenu za den. Dva bych si vyzvedl v Olomouci 5. června 2027.',
            ] as $prompt)
                <li class="rounded-xl border border-line bg-surface p-4 text-ink">„{{ $prompt }}“</li>
            @endforeach
        </ul>

        <h2 class="mt-10 font-display text-xl font-bold text-ink">Jak rezervace proběhne</h2>
        <p class="mt-2 text-muted">Tlačítko <strong class="text-ink">Odeslat rezervaci</strong> nám pošle skutečnou rezervaci. Technika je od té chvíle na váš termín blokovaná, ale rezervace čeká na naše potvrzení. Když vyplníte e-mail, přijde vám souhrn. Přes konektor se nic neplatí. Změnu nebo zrušení s námi domluvte telefonem nebo e-mailem, konektor hotovou rezervaci upravit neumí.</p>

        <h2 class="mt-10 font-display text-xl font-bold text-ink">Když něco nefunguje</h2>
        <ul class="mt-3 list-disc space-y-2 pl-5 text-muted">
            <li><strong class="text-ink">Karta se neotevřela:</strong> zkontrolujte, že je konektor v konverzaci zapnutý, a napište „ukaž mi rezervační kartu“. Asistenti bez podpory karet rezervaci založí přímo v konverzaci.</li>
            <li><strong class="text-ink">Technika není volná:</strong> uberte kusy, změňte termín, nebo nám zavolejte.</li>
            <li><strong class="text-ink">Příliš mnoho rezervací:</strong> na jeden kontakt jdou poslat tři za deset minut. Zkuste to později.</li>
            <li><strong class="text-ink">Nevíte, jestli rezervace odešla:</strong> neposílejte ji znovu a ozvěte se nám.</li>
        </ul>
        <p class="mt-3 text-muted">Podpora: <a href="mailto:{{ config('contact.email') }}" class="font-semibold text-accent-ink underline dark:text-accent">{{ config('contact.email') }}</a>, {{ config('contact.phone') }}. Co se děje s vašimi údaji, popisuje <a href="{{ route('privacy') }}" class="font-semibold text-accent-ink underline dark:text-accent">ochrana osobních údajů</a>.</p>

        <section lang="en" class="mt-10 rounded-2xl border border-line bg-surface p-6">
            <h2 class="font-display text-xl font-bold text-ink">In English</h2>
            <p class="mt-2 text-muted">This connector lets you rent sound, light and stage gear from Maraka rental in Olomouc, Czech Republic. Ask Claude for gear for your event: it searches the catalogue, checks availability for your dates and opens a booking card with the price in CZK. You review the selection and send the reservation yourself; we then confirm it. No sign-in and no payment in the chat. The card is in Czech.</p>
            <p class="mt-2 text-muted">Add <code class="break-all text-ink">{{ url('/mcp/reservations') }}</code> as a custom connector. Support: {{ config('contact.email') }}.</p>
        </section>

        <h2 class="mt-12 font-display text-xl font-bold text-ink">Pro vývojáře</h2>
        <p class="mt-2 text-muted">Veřejný server <a href="https://modelcontextprotocol.io" class="font-semibold text-accent-ink underline dark:text-accent">Model Context Protocol</a> (MCP) přes HTTP, bez přihlášení. Konfigurace pro Claude Code (<code>.mcp.json</code>):</p>
        <pre class="mt-3 overflow-x-auto rounded-xl border border-line bg-surface p-4 text-xs leading-relaxed text-ink"><code>{
  "mcpServers": {
    "maraka-rental": {
      "type": "http",
      "url": "{{ url('/mcp/reservations') }}"
    }
  }
}</code></pre>

        <h2 class="mt-10 font-display text-xl font-bold text-ink">Nástroje</h2>
        <ul class="mt-3 space-y-2 text-muted">
            <li><code class="text-ink">list-products</code> — výpis dostupné techniky</li>
            <li><code class="text-ink">check-product-availability</code> — dostupnost na termín</li>
            <li><code class="text-ink">create-reservation</code> — založení rezervace včetně položek; cenu spočítá server</li>
            <li><code class="text-ink">show-booking</code> — rezervační karta v konverzaci (klienti s podporou MCP Apps)</li>
        </ul>

        <h2 class="mt-10 font-display text-xl font-bold text-ink">Hotové sety</h2>
        <p class="mt-2 text-muted">Pro typické akce doporučte set: v <code>list-products</code> mají <code>is_bundle: true</code> a v <code>components</code> vidíte, co obsahují. Do rezervace se zadávají jako jedna položka.</p>
        <ul class="mt-3 space-y-1 text-muted">
            <li><a href="{{ url('/products/set-svatebni-obrad') }}" class="font-semibold text-ink hover:underline">Svatební obřad</a> — 1 300 Kč / den</li>
            <li><a href="{{ url('/products/set-proslovy-a-hudba') }}" class="font-semibold text-ink hover:underline">Proslovy a hudba</a> — 950 Kč / den</li>
            <li><a href="{{ url('/products/set-dj-party') }}" class="font-semibold text-ink hover:underline">DJ párty</a> — 1 390 Kč / den</li>
            <li><a href="{{ url('/products/set-ziva-kapela') }}" class="font-semibold text-ink hover:underline">Živá kapela</a> — 6 390 Kč / den</li>
            <li><a href="{{ url('/products/set-velky-zvuk-nexo') }}" class="font-semibold text-ink hover:underline">Velký zvuk Nexo</a> — 6 490 Kč / den</li>
            <li><a href="{{ url('/products/set-mixpult-sq5-stagebox') }}" class="font-semibold text-ink hover:underline">Mixpult SQ5 + stagebox</a> — 2 790 Kč / den</li>
        </ul>

        <h2 class="mt-10 font-display text-xl font-bold text-ink">Ukázka kompletní rezervace</h2>
        <p class="mt-2 text-muted">Každý krok je samostatný <code>POST {{ url('/mcp/reservations') }}</code> s JSON-RPC 2.0. Rezervace se uloží jen tehdy, když jsou dostupné všechny položky. Je nepotvrzená a nezaplacená, dokud ji nepotvrdíme.</p>
        <pre class="mt-3 overflow-x-auto rounded-xl border border-line bg-surface p-4 text-xs leading-relaxed text-ink"><code>// 1. initialize
{"jsonrpc":"2.0","id":1,"method":"initialize","params":{"protocolVersion":"2025-06-18","capabilities":{},"clientInfo":{"name":"my-agent","version":"1.0"}}}

// 2. katalog: id, cena za den, sety (is_bundle)
{"jsonrpc":"2.0","id":2,"method":"tools/call","params":{"name":"list-products","arguments":{}}}

// 3. dostupnost na termín (pro každou položku)
{"jsonrpc":"2.0","id":3,"method":"tools/call","params":{"name":"check-product-availability","arguments":{"product_id":12,"first_day":"2027-07-10","last_day":"2027-07-10"}}}

// 4. rezervace se všemi položkami najednou
{"jsonrpc":"2.0","id":4,"method":"tools/call","params":{"name":"create-reservation","arguments":{
  "name":"Jana Nováková","phone":"+420 777 123 456","email":"jana@example.com",
  "first_day":"2027-07-10","last_day":"2027-07-10",
  "event_type":"Svatba","event_place":"Olomouc","delivery_zone":"olomouc",
  "items":[{"product_id":12,"quantity":2},{"product_id":15,"quantity":2}]
}}}</code></pre>
        <p class="mt-3 text-sm text-muted">Termín jsou dny akce: <code>first_day</code> a <code>last_day</code>, oba včetně. Sobotní oslava je jeden den, pátek až neděle tři dny; předání a vrácení domluvíme a neúčtujeme. Stačí telefon, nebo e-mail. Cena v odpovědi je za techniku a dopravu podle zvoleného pásma (<code>delivery_zone</code>); instalaci nebo obsluhu (<code>service</code>) naceníme zvlášť. Popis serveru: <a href="{{ url('/mcp/server-card.json') }}" class="font-semibold text-accent-ink underline dark:text-accent">server-card.json</a>.</p>

        <div class="mt-12 rounded-2xl px-6 py-6" style="background:var(--ink)">
            <p class="font-display text-lg font-bold" style="color:var(--paper)">Raději napřímo?</p>
            <p class="mt-1 text-sm" style="color:color-mix(in oklab, var(--paper) 72%, transparent)">Zavolejte {{ config('contact.phone') }} nebo napište {{ config('contact.email') }}.</p>
        </div>
    </div>
@endsection

{{--
    The booking card shown inside a Claude conversation (App\Mcp\Resources\BookingApp).
    One self-contained document: no build step, nothing loaded from outside but photos.
    The host's variables set the neutral colours and the font; the accent is the website's.
--}}
<x-mcp::app :title="$title">
<x-slot:head>
@verbatim
<style>
:root {
    color-scheme: light dark;
    --bg: var(--color-background-primary, light-dark(#ffffff, #1f1f1e));
    --soft: var(--color-background-secondary, light-dark(#f5f5f2, #2a2a28));
    --ink: var(--color-text-primary, light-dark(#1a1a19, #f5f5f2));
    --muted: var(--color-text-secondary, light-dark(#565650, #b8b8b0));
    --line: var(--color-border-primary, light-dark(#d9d9d3, #4a4a46));
    --control: light-dark(#7d7d76, #8f8f87);
    --accent: light-dark(oklch(0.8 0.19 150), oklch(0.84 0.2 145));
    --accent-ink: light-dark(oklch(0.27 0.06 170), oklch(0.2 0.05 170));
    --focus: light-dark(oklch(0.45 0.12 155), oklch(0.84 0.2 145));
    --bad: light-dark(#a3271b, #ff9d8f);
}
* { box-sizing: border-box; }
[hidden] { display: none !important; }
body { margin: 0; background: var(--bg); color: var(--ink); font: 400 15px/1.45 var(--font-sans, system-ui, sans-serif); }
main { max-width: 640px; margin: 0 auto; padding: 16px; }
h1 { margin: 0 0 14px; font-size: 19px; line-height: 1.25; font-weight: 650; }
h1:focus { outline: none; }
p { margin: 0; }
button, input, select, textarea { font: inherit; color: inherit; }
:focus-visible { outline: 2px solid var(--focus); outline-offset: 2px; }

label { display: block; font-size: 13px; color: var(--muted); }
input, select, textarea { display: block; width: 100%; min-width: 0; min-height: 44px; margin-top: 4px; padding: 9px 11px; border: 1px solid var(--control); border-radius: 8px; background: var(--bg); font-size: 16px; color: var(--ink); }
textarea { min-height: 72px; resize: vertical; }
[aria-invalid="true"] { border-color: var(--bad); }
.pair { display: grid; grid-template-columns: repeat(auto-fit, minmax(136px, 1fr)); gap: 12px; }

.items { list-style: none; margin: 16px 0; padding: 0; border-top: 1px solid var(--line); }
.item { display: grid; grid-template-columns: 64px minmax(0, 1fr) auto; gap: 4px 12px; align-items: center; padding: 12px 0; border-bottom: 1px solid var(--line); }
.photo { width: 64px; height: 64px; border-radius: 8px; background: #fff; border: 1px solid var(--line); object-fit: contain; }
.photo.none { background: var(--soft); }
.name { color: inherit; font-weight: 600; text-decoration: none; overflow-wrap: anywhere; }
a.name:hover { text-decoration: underline; }
.meta { font-size: 13px; color: var(--muted); }
.off .photo, .off .name { opacity: .6; }
.warn { color: var(--bad); font-weight: 600; }
.stepper { display: flex; align-items: center; border: 1px solid var(--control); border-radius: 8px; }
.stepper button { width: 44px; height: 44px; border: 0; border-radius: 7px; background: none; font-size: 20px; cursor: pointer; }
.stepper button:hover:not(:disabled) { background: var(--soft); }
.stepper button:disabled { opacity: .35; cursor: default; }
.stepper output { min-width: 24px; text-align: center; font-weight: 600; font-variant-numeric: tabular-nums; }

.sum { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 6px 0; margin: 16px 0; font-variant-numeric: tabular-nums; }
.sum dt, .sum dd { margin: 0; }
.sum dd { padding-left: 16px; text-align: right; }
.sum .total { padding-top: 8px; border-top: 1px solid var(--line); font-size: 18px; font-weight: 650; }
.stale { opacity: .5; }
.note { margin: 12px 0; font-size: 13px; color: var(--muted); }
.alert { margin: 12px 0; padding: 10px 12px; border: 1px solid var(--bad); border-radius: 8px; color: var(--bad); }
.fields { display: grid; gap: 12px; }
.check { display: flex; align-items: center; gap: 10px; min-height: 44px; font-size: 15px; color: var(--ink); }
.check input { flex: none; width: 20px; min-height: 0; height: 20px; margin: 0; accent-color: var(--focus); }

.actions { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 16px; }
.btn { min-height: 44px; padding: 10px 18px; border: 1px solid var(--control); border-radius: 8px; background: none; font-weight: 600; cursor: pointer; }
.btn.main { flex: 1 1 180px; border-color: transparent; background: var(--accent); color: var(--accent-ink); }
.btn:disabled { background: var(--soft); border-color: var(--line); color: var(--muted); cursor: default; }
.alert .btn { margin-top: 8px; display: block; }

.bone { border-radius: 8px; background: var(--soft); animation: pulse 1.4s ease-in-out infinite alternate; }
@keyframes pulse { to { opacity: .45; } }
@media (prefers-reduced-motion: reduce) { .bone { animation: none; } }
@media (max-width: 420px) {
    .item { grid-template-columns: 56px minmax(0, 1fr); }
    .photo { width: 56px; height: 56px; }
    .stepper { grid-column: 2; justify-self: start; }
}
</style>
<script type="module">
createMcpApp(async (app) => {
    const $ = (id) => document.getElementById(id);
    const el = (tag, props = {}, ...children) => {
        const node = Object.assign(document.createElement(tag), props);
        node.append(...children);
        return node;
    };
    const money = (n) => new Intl.NumberFormat('cs-CZ', { maximumFractionDigits: 0 }).format(n) + ' Kč';
    const STEPS = ['loading', 'select', 'contact', 'done', 'message'];

    let quote = null;       // the last quote from the server
    let rows = [];          // one per product: { data, quantity, and its nodes }
    let cardId = null;
    let quoteRun = 0;       // only the newest quote may change the card
    let quoteTimer = null;
    let waiting = false;    // the shown price doesn't match the selection yet
    let failed = false;
    let sending = false;
    let opened = false;

    function show(step, focus = true) {
        STEPS.forEach((name) => { $(name).hidden = name !== step; });
        if (focus) $(step).querySelector('h1')?.focus();
    }

    function message(title, text) {
        $('message-title').textContent = title;
        $('message-text').textContent = text;
        show('message');
    }

    function alertBox(id, text) {
        $(id).textContent = text || '';
        $(id).hidden = !text;
    }

    const phone = () => quote?.contact?.phone ?? '';
    const chosen = () => rows.filter((row) => row.quantity > 0);
    const lines = () => chosen().map((row) => ({ product_id: row.data.product_id, quantity: row.quantity }));

    // ---- Step 1: products, days, price -------------------------------------

    function today() {
        const d = new Date();
        return [d.getFullYear(), d.getMonth() + 1, d.getDate()].map((n) => String(n).padStart(2, '0')).join('-');
    }

    /** What is wrong with the chosen days, or null. */
    function termProblem() {
        const first = $('first-day').value;
        const last = $('last-day').value;
        if (!first || !last) return 'Vyberte dny akce, ať ověříme volné kusy a spočítáme cenu.';
        if (first < today()) return 'První den akce už byl. Vyberte prosím pozdější.';
        if (last < first) return 'Poslední den akce je dřív než první.';
        return null;
    }

    function buildRows(items) {
        rows = items.map((data) => {
            const row = { data, quantity: data.quantity };
            const photo = data.image
                ? el('img', { className: 'photo', src: data.image, alt: '' })
                : el('div', { className: 'photo none' });
            photo.addEventListener('error', () => photo.replaceWith(el('div', { className: 'photo none' })));

            const name = data.url
                ? el('a', { className: 'name', href: data.url, textContent: data.name })
                : el('span', { className: 'name', textContent: data.name });
            if (data.url) {
                name.addEventListener('click', (event) => {
                    event.preventDefault();
                    app.openLink(data.url).catch(() => {});
                });
            }

            row.meta = el('p', { className: 'meta' });
            row.warn = el('p', { className: 'meta warn' });
            row.less = el('button', { type: 'button', textContent: '−' });
            row.more = el('button', { type: 'button', textContent: '+' });
            row.less.setAttribute('aria-label', 'Ubrat: ' + data.name);
            row.more.setAttribute('aria-label', 'Přidat: ' + data.name);
            row.count = el('output');
            row.less.addEventListener('click', () => step(row, -1));
            row.more.addEventListener('click', () => step(row, 1));

            const text = el('div', {}, name, row.meta);
            if (data.components.length) {
                text.append(el('p', {
                    className: 'meta',
                    textContent: 'Obsahuje: ' + data.components.map((c) => c.quantity + '× ' + c.name).join(', '),
                }));
            }
            text.append(row.warn);
            row.node = el('li', { className: 'item' }, photo, text, el('div', { className: 'stepper' }, row.less, row.count, row.more));
            return row;
        });
        $('items').replaceChildren(...rows.map((row) => row.node));
    }

    function step(row, change) {
        const next = row.quantity + change;
        if (next < 0 || (change > 0 && next > row.data.stock)) return;
        row.quantity = next;
        requote();
    }

    function render() {
        const problem = termProblem();
        const nothing = chosen().length === 0;
        const current = !waiting && !failed && !problem && !nothing && quote.term !== null;

        rows.forEach((row) => {
            const { data, quantity } = row;
            const free = current || quantity === 0 ? data.available : null;
            row.meta.textContent = (data.price_per_day === null ? 'Cenu potvrdíme' : money(data.price_per_day) + ' / den')
                + (problem || free === null ? ' · skladem ' + data.stock : ' · volné ' + free);
            row.warn.textContent = quantity > 0 && current && data.short
                ? (data.available >= quantity
                    ? 'Nestačí spolu s ostatními položkami'
                    : 'V tomto termínu ' + (data.available > 0 ? 'volné jen ' + data.available : 'není volné'))
                : (quantity > data.stock ? 'Skladem jen ' + data.stock : '');
            row.count.textContent = quantity;
            row.less.disabled = quantity === 0;
            row.more.disabled = quantity >= data.stock;
            row.node.classList.toggle('off', quantity === 0);
        });

        // Without days, show what one day costs.
        const perDay = chosen().reduce((sum, row) => sum + (row.data.price_per_day ?? 0) * row.quantity, 0);
        const priced = !problem && !nothing && quote.term !== null;
        const zone = quote.zones.find((z) => z.key === $('zone').value);
        $('rental-label').textContent = priced ? 'Technika, ' + quote.term.days_label : 'Technika za den';
        $('rental').textContent = money(priced ? quote.rental_price : perDay);
        $('delivery').textContent = !zone || zone.price === null ? 'potvrdíme' : money(zone.price);
        $('total').textContent = priced ? money(quote.total) : '–';
        $('sum').classList.toggle('stale', waiting || failed);
        $('sum').setAttribute('aria-busy', String(waiting));

        alertBox('quote-failed-text', failed ? 'Cenu a volné kusy se nepodařilo přepočítat.' : '');
        $('quote-failed').hidden = !failed;
        $('hint').textContent = nothing ? 'Vyberte aspoň jednu položku.' : (problem ?? '');
        $('hint').hidden = !$('hint').textContent;
        $('next').disabled = !(current && quote.can_book);
        $('next').textContent = waiting ? 'Přepočítávám…' : 'Pokračovat';
    }

    function requote(delay = 300) {
        clearTimeout(quoteTimer);
        const run = ++quoteRun;
        if (delay) alertBox('select-error', ''); // the customer has changed something
        failed = false;
        waiting = !termProblem() && chosen().length > 0;
        render();
        if (!waiting) return;

        quoteTimer = setTimeout(async () => {
            let next = null;
            try {
                const result = await withTimeout(app.callServerTool('quote-booking', {
                    items: lines(),
                    first_day: $('first-day').value,
                    last_day: $('last-day').value,
                    delivery_zone: $('zone').value,
                }), 30000);
                if (!result.isError) next = result.structuredContent ?? null;
            } catch { /* shown as failed below */ }
            if (run !== quoteRun) return;

            waiting = false;
            failed = next === null;
            if (next) {
                quote = { ...quote, ...next };
                next.items.forEach((data) => {
                    const row = rows.find((r) => r.data.product_id === data.product_id);
                    if (row) row.data = data;
                });
            }
            render();
        }, delay);
    }

    function withTimeout(promise, ms) {
        return Promise.race([promise, new Promise((_, reject) => setTimeout(() => reject(new Error('timeout')), ms))]);
    }

    $('first-day').addEventListener('change', () => {
        const first = $('first-day').value;
        $('last-day').min = first || today();
        if (first && (!$('last-day').value || $('last-day').value < first)) $('last-day').value = first;
        requote();
    });
    $('last-day').addEventListener('change', () => requote());
    $('zone').addEventListener('change', () => requote());
    $('retry').addEventListener('click', () => requote(0));
    $('next').addEventListener('click', () => {
        $('recap').textContent = quote.term.label + ' · ' + money(quote.total)
            + (quote.delivery_price === null ? ' + doprava, kterou potvrdíme' : '');
        alertBox('contact-error', '');
        show('contact');
    });

    // ---- Step 2: contact and sending ---------------------------------------

    function contactProblem() {
        ['name', 'phone', 'email'].forEach((id) => $(id).removeAttribute('aria-invalid'));
        const fail = (id, text) => {
            $(id).setAttribute('aria-invalid', 'true');
            $(id).focus();
            return text;
        };
        if (!$('name').value.trim()) return fail('name', 'Vyplňte prosím jméno.');
        if (!$('phone').value.trim() && !$('email').value.trim()) return fail('phone', 'Vyplňte telefon nebo e-mail, ať se vám můžeme ozvat.');
        if (!$('email').checkValidity()) return fail('email', 'E-mail nemá platný tvar.');
        return null;
    }

    function setSending(on) {
        sending = on;
        $('send').disabled = on;
        $('back').disabled = on;
        $('fields').disabled = on;
        $('send').textContent = on ? 'Odesílám…' : 'Odeslat rezervaci';
    }

    $('back').addEventListener('click', () => show('select'));

    $('form').addEventListener('submit', async (event) => {
        event.preventDefault();
        // Only the customer's own click or Enter may book, and only once.
        if (sending || !event.isTrusted) return;
        const problem = contactProblem();
        alertBox('contact-error', problem);
        if (problem) return;

        const booking = {
            items: lines(),
            first_day: quote.term.first_day,
            last_day: quote.term.last_day,
            delivery_zone: quote.delivery_zone,
            name: $('name').value.trim(),
            service: $('service').checked,
        };
        ['phone', 'email', 'event_place', 'event_type', 'note'].forEach((id) => {
            const value = $(id).value.trim();
            if (value) booking[id] = value;
        });

        setSending(true);
        let result;
        let created = null;
        try {
            result = await withTimeout(app.callServerTool('create-reservation', booking), 60000);
            if (!result.isError) created = JSON.parse(result.content[0].text);
        } catch { /* outcome unknown, see below */ }
        setSending(false);

        if (created?.id) return finish(created);

        const code = result?.isError ? result.structuredContent?.error : null;
        if (code === 'unavailable') {
            show('select');
            alertBox('select-error', 'Část techniky si mezitím rezervoval někdo jiný. Nic jsme neuložili, upravte prosím výběr.');
            requote(0);
        } else if (code === 'rate_limited') {
            alertBox('contact-error', 'Rezervaci teď nejde odeslat, přišlo jich moc za sebou. Zkuste to za chvíli, nebo zavolejte na ' + phone() + '.');
        } else if (code === 'invalid') {
            alertBox('contact-error', result.content?.[0]?.text ?? 'Zkontrolujte prosím vyplněné údaje.');
        } else {
            // It may have been saved: sending again could book twice.
            message('Nevíme, jestli rezervace dorazila',
                'Spojení se přerušilo při odesílání. Neposílejte ji prosím znovu. Podívejte se, jestli vám přišel e-mail s potvrzením, nebo zavolejte na ' + phone() + '.');
        }
    });

    // ---- Step 3: done ------------------------------------------------------

    function finish(created) {
        const done = {
            id: created.id,
            term: quote.term.label,
            price: created.price,
            openDelivery: created.delivery_price === null,
        };
        try { localStorage.setItem('booking-' + cardId, JSON.stringify(done)); } catch { /* storage may be off */ }
        showDone(done);

        // Claude learns what was booked, never the contact details.
        app.updateModelContext({
            content: [{
                type: 'text',
                text: 'The customer sent reservation no. ' + done.id + ' from the booking card. Term: ' + done.term
                    + '. Items: ' + chosen().map((row) => row.quantity + 'x ' + row.data.name).join(', ')
                    + '. Price: ' + done.price + ' CZK. It awaits confirmation by the rental company. Do not book it again.',
            }],
        }).catch(() => {});
    }

    function showDone(done) {
        $('done-id').textContent = done.id;
        $('done-term').textContent = done.term;
        $('done-price').textContent = money(done.price) + (done.openDelivery ? ' + doprava' : '');
        $('done-contact').textContent = 'Ozveme se vám a domluvíme předání. Kdyby cokoli, volejte ' + phone() + ' nebo pište na ' + (quote.contact?.email ?? '') + '.';
        show('done');
    }

    // ---- Start -------------------------------------------------------------

    app.onToolResult((result) => {
        if (opened) return;
        const data = result.structuredContent;
        if (result.isError || !data?.items) {
            message('Kartu se nepodařilo otevřít', 'Napište prosím Claudovi, ať to zkusí znovu.');
            return;
        }
        opened = true;
        quote = data;
        cardId = data.card_id;

        $('zone').replaceChildren(...data.zones.map((z) => el('option', {
            value: z.key,
            textContent: z.label + (z.price ? ' (' + money(z.price) + ')' : ''),
        })));
        $('zone').value = data.delivery_zone;
        $('event_type').append(...data.event_types.map((type) => el('option', { value: type, textContent: type })));
        $('event_type').value = data.event_type ?? '';
        $('event_place').value = data.event_place ?? '';
        $('first-day').min = today();
        $('first-day').value = data.term?.first_day ?? '';
        $('last-day').min = data.term?.first_day ?? today();
        $('last-day').value = data.term?.last_day ?? '';
        buildRows(data.items);

        // Reopened conversation: a card that has already booked stays done.
        let done = null;
        try { done = JSON.parse(localStorage.getItem('booking-' + cardId)); } catch { /* storage may be off */ }
        if (done) return showDone(done);

        render();
        show('select', false);
        // The conversation may be days old, so check the stock again.
        requote(0);
    });
    app.onToolCancelled(() => {
        if (!opened) message('Kartu se nepodařilo otevřít', 'Napište prosím Claudovi, ať to zkusí znovu.');
    });
    $('privacy').addEventListener('click', (event) => {
        event.preventDefault();
        app.openLink(event.currentTarget.href).catch(() => {});
    });
    app.autoResize();
});
</script>
@endverbatim
</x-slot:head>

<main>
    <section id="loading" aria-label="Načítám rezervaci" aria-busy="true">
        <div class="bone" style="height:24px;width:55%"></div>
        <div class="bone" style="height:44px;margin-top:16px"></div>
        <div class="bone" style="height:72px;margin-top:16px"></div>
        <div class="bone" style="height:72px;margin-top:12px"></div>
    </section>

    <section id="select" hidden>
        <h1 tabindex="-1">Technika na vaši akci</h1>
        <p id="select-error" class="alert" role="alert" hidden></p>
        <div class="pair">
            <label>První den akce <input id="first-day" type="date" required></label>
            <label>Poslední den akce <input id="last-day" type="date" required></label>
        </div>
        <ul id="items" class="items"></ul>
        <label>Doprava <select id="zone"></select></label>
        <dl id="sum" class="sum" aria-live="polite">
            <dt id="rental-label">Technika</dt><dd id="rental"></dd>
            <dt>Doprava</dt><dd id="delivery"></dd>
            <dt class="total">Celkem</dt><dd id="total" class="total"></dd>
        </dl>
        <div id="quote-failed" class="alert" role="alert" hidden>
            <span id="quote-failed-text"></span>
            <button id="retry" type="button" class="btn">Zkusit znovu</button>
        </div>
        <p id="hint" class="note" hidden></p>
        <div class="actions"><button id="next" type="button" class="btn main">Pokračovat</button></div>
    </section>

    <section id="contact" hidden>
        <h1 tabindex="-1">Kam se vám máme ozvat?</h1>
        <p id="recap" class="note"></p>
        <form id="form" novalidate>
            <fieldset id="fields" class="fields" style="border:0;margin:0;padding:0;min-width:0">
                <label>Jméno <input id="name" autocomplete="name" maxlength="255" required></label>
                <div class="pair">
                    <label>Telefon <input id="phone" type="tel" autocomplete="tel" maxlength="50"></label>
                    <label>E-mail <input id="email" type="email" autocomplete="email" maxlength="255"></label>
                </div>
                <p class="meta">Stačí telefon, nebo e-mail.</p>
                <div class="pair">
                    <label>Místo akce <input id="event_place" maxlength="255"></label>
                    <label>Typ akce <select id="event_type"><option value="">Nevybráno</option></select></label>
                </div>
                <label>Poznámka <textarea id="note" maxlength="1000" rows="2"></textarea></label>
                <label class="check"><input id="service" type="checkbox"> Chci i zapojení nebo obsluhu (naceníme zvlášť)</label>
            </fieldset>
            <p id="contact-error" class="alert" role="alert" hidden></p>
            <p class="note">Rezervaci vám potvrdíme a domluvíme předání techniky. <a id="privacy" href="{{ route('privacy') }}">Jak zacházíme s osobními údaji</a></p>
            <div class="actions">
                <button id="back" type="button" class="btn">Zpět</button>
                <button id="send" type="submit" class="btn main">Odeslat rezervaci</button>
            </div>
        </form>
    </section>

    <section id="done" hidden>
        <h1 tabindex="-1">Rezervace odeslaná</h1>
        <dl class="sum">
            <dt>Číslo rezervace</dt><dd id="done-id"></dd>
            <dt>Termín</dt><dd id="done-term"></dd>
            <dt>Cena</dt><dd id="done-price"></dd>
            <dt>Stav</dt><dd>čeká na potvrzení</dd>
        </dl>
        <p id="done-contact" class="note"></p>
    </section>

    <section id="message" hidden>
        <h1 id="message-title" tabindex="-1"></h1>
        <p id="message-text"></p>
    </section>
</main>
</x-mcp::app>

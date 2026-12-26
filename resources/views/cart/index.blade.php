@extends('layouts.app')

@section('title', 'Košík — Rezervace')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <a href="{{ route('products.index') }}" class="text-sm font-semibold text-accent-ink hover:underline dark:text-accent">← Pokračovat v prohlížení</a>
            <h1 class="mt-2 text-display-md font-extrabold text-ink">Rezervace</h1>
        </div>
        <div data-cart-part="clear">
            @if(count($items) > 0)
                <form method="post" action="{{ route('cart.clear') }}" onsubmit="return confirm('Opravdu vyprázdnit košík?');" data-cart-clear>
                    @csrf
                    @method('DELETE')
                    <button class="btn-ghost text-sm" type="submit">Vyprázdnit košík</button>
                </form>
            @endif
        </div>
    </div>

    <div id="cart-root" class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            {{-- Term --}}
            <section class="card">
                <div class="card-body">
                    <h2 class="card-title">Termín akce</h2>
                    <div id="cart-dates-form" class="mt-3">
                        @include('partials.term', ['term' => $term, 'action' => route('cart.setDates')])
                    </div>
                    {{-- The picker shows the term itself; this only asks for one. --}}
                    <div data-cart-part="term">
                        @unless($term)
                            <p class="mt-3 text-sm text-muted">Zadejte termín akce, ať vidíte dostupnost a cenu.</p>
                        @endunless
                    </div>
                </div>
            </section>

            {{-- Items --}}
            <section class="card" data-cart-part="items">
                <div class="card-body">
                    <h2 class="card-title">Položky</h2>
                    @if(count($items) === 0)
                        <div class="mt-4 rounded-lg border border-dashed border-line px-6 py-10 text-center">
                            <p class="text-muted">Košík je prázdný.</p>
                            <a href="{{ route('products.index') }}" class="btn-primary mt-4">Vybrat techniku</a>
                        </div>
                    @else
                        <ul role="list" class="mt-2 divide-y divide-[color:var(--line)]">
                            @foreach($items as $row)
                                @php($isBundle = ($row['type'] ?? 'product') === 'bundle')
                                {{-- On a narrow phone the quantity controls wrap below the name. --}}
                                <li class="flex flex-wrap items-start justify-between gap-x-4 gap-y-3 py-4">
                                    <div class="min-w-0 flex-1 basis-56">
                                        <div class="font-display font-bold text-ink">
                                            {{ $row['product']->name }}
                                            @if($isBundle)<span class="badge-accent ml-2">Set</span>@endif
                                        </div>
                                        <div class="mt-0.5 text-sm text-muted">{{ number_format((float) ($row['price_per_day'] ?? ($row['product']->price_per_day ?? 0)), 0, ',', ' ') }} Kč / den</div>
                                        @if($isBundle)
                                            <ul class="mt-1.5 space-y-0.5 text-xs text-faint">
                                                @foreach($row['components'] as $comp)<li>· {{ $comp->name }} × {{ (int) $comp->pivot->amount }}</li>@endforeach
                                            </ul>
                                        @endif
                                        @if(!is_null($row['available']))
                                            <div class="mt-1 text-xs text-faint">Dostupné v termínu: {{ $row['available'] }} ks</div>
                                        @endif
                                        @if(!empty($days))
                                            <div class="mt-1.5 text-sm font-semibold text-ink">Mezisoučet: {{ number_format((float) ($row['subtotal'] ?? 0), 0, ',', ' ') }} Kč
                                                <span class="text-xs font-normal text-faint">({{ $row['amount'] }} × {{ \App\Support\Czech::plural((int) $days, 'den', 'dny', 'dní') }})</span>
                                            </div>
                                        @endif
                                    </div>
                                    <div class="flex shrink-0 items-center gap-2">
                                        <form method="post" action="{{ $isBundle ? route('cart.updateBundle', $row['product']) : route('cart.update', $row['product']) }}" class="auto-submit-on-change">
                                            @csrf @method('PATCH')
                                            @php($__amount = (int) old('amount', $row['amount']))
                                            <div class="stepper" data-stepper>
                                                <button type="button" class="stepper-btn" data-step="-1" aria-label="Ubrat kus" @disabled($__amount <= 1)>−</button>
                                                <input type="number" min="1" name="amount" value="{{ $__amount }}" class="stepper-input" inputmode="numeric" aria-label="Množství">
                                                <button type="button" class="stepper-btn" data-step="1" aria-label="Přidat kus">+</button>
                                            </div>
                                        </form>
                                        <form method="post" action="{{ $isBundle ? route('cart.removeBundle', $row['product']) : route('cart.remove', $row['product']) }}" data-cart-remove>
                                            @csrf @method('DELETE')
                                            <button class="btn-danger px-2.5" type="submit" aria-label="Odstranit">
                                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6"/></svg>
                                            </button>
                                        </form>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </section>
        </div>

        {{-- Sidebar --}}
        <div class="space-y-6">
            <section class="card" data-cart-part="summary">
                <div class="card-body">
                    <h2 class="card-title">Souhrn</h2>
                    @if(!empty($days) && !is_null($total))
                        <div class="mt-3 space-y-2 text-sm">
                            <div class="flex items-center justify-between text-muted"><span>Placené dny akce</span><span class="font-semibold text-ink">{{ $days }}</span></div>
                            <div class="flex items-center justify-between text-muted"><span>Položek</span><span class="font-semibold text-ink">{{ array_sum(array_map(fn($r) => (int) $r['amount'], $items)) }}</span></div>
                            <div class="rule my-3"></div>
                            <div class="flex items-baseline justify-between gap-3"><span class="font-semibold text-ink">Půjčovné</span><span class="font-display text-2xl font-extrabold tabular-nums text-ink">{{ number_format((float) $total, 0, ',', ' ') }}&nbsp;Kč</span></div>
                            <div class="flex items-center justify-between gap-3 text-muted"><span>Doprava</span><span class="font-semibold tabular-nums text-ink" data-delivery-summary>dle volby níže</span></div>
                            <div class="flex items-baseline justify-between gap-3"><span class="font-semibold text-ink">Půjčovné a doprava</span><span class="font-display text-xl font-extrabold tabular-nums text-ink" data-grand-total data-rental-total="{{ (float) $total }}">{{ number_format((float) $total, 0, ',', ' ') }}&nbsp;Kč</span></div>
                            <p class="pt-1 text-xs leading-relaxed text-faint">Ceny jsou konečné, nejsme plátci DPH. Platíte za dny akce, předání a vrácení domluvíme zvlášť. Instalaci a obsluhu naceníme zvlášť, jen když o ně stojíte.</p>
                        </div>
                    @else
                        <p class="mt-2 text-sm text-muted">Pro zobrazení ceny nastavte termín výše.</p>
                    @endif
                </div>
            </section>

            <section class="card">
                <div class="card-body">
                    <h2 class="card-title">Dokončit rezervaci</h2>
                    <form method="post" action="{{ route('cart.checkout') }}" class="mt-3 space-y-3">
                        @csrf
                        @if($errors->hasAny(['name', 'phone', 'email', 'event_place', 'event_type', 'delivery_zone', 'note']))
                            <ul class="list-inside list-disc text-sm" style="color:oklch(0.55 0.17 28)">
                                @foreach(array_unique(array_merge($errors->get('name'), $errors->get('phone'), $errors->get('email'), $errors->get('event_place'), $errors->get('event_type'), $errors->get('note'))) as $message)
                                    <li>{{ $message }}</li>
                                @endforeach
                            </ul>
                        @endif
                        <div><label class="label" for="checkout-name">Jméno *</label><input id="checkout-name" type="text" name="name" value="{{ old('name') }}" class="field" required maxlength="255" autocomplete="name"></div>
                        <div><label class="label" for="checkout-phone">Telefon</label><input id="checkout-phone" type="tel" name="phone" value="{{ old('phone') }}" class="field" maxlength="50" autocomplete="tel"></div>
                        <div><label class="label" for="checkout-email">E-mail</label><input id="checkout-email" type="email" name="email" value="{{ old('email') }}" class="field" maxlength="255" autocomplete="email"></div>
                        <p class="text-xs text-faint">Vyplňte telefon nebo e-mail. Potvrzení posíláme e-mailem.</p>
                        <div>
                            <label class="label" for="checkout-event-type">Typ akce</label>
                            <select id="checkout-event-type" name="event_type" class="field">
                                <option value="">Vyberte…</option>
                                @foreach(\App\Services\ReservationBooking::EVENT_TYPES as $t)
                                    <option value="{{ $t }}" @selected(old('event_type') === $t)>{{ $t }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div><label class="label" for="checkout-event-place">Místo akce</label><input id="checkout-event-place" type="text" name="event_place" value="{{ old('event_place') }}" class="field" maxlength="255" placeholder="Obec, případně název sálu"></div>
                        @php($__zones = \App\Services\ReservationBooking::deliveryZones())
                        @php($__zoneSel = old('delivery_zone', array_key_first($__zones)))
                        <fieldset>
                            <legend class="label">Doprava</legend>
                            <div class="space-y-1.5">
                                @foreach($__zones as $key => $zone)
                                    <label class="flex items-start gap-2 text-sm text-ink">
                                        <input type="radio" name="delivery_zone" value="{{ $key }}" data-delivery-price="{{ $zone['price'] ?? '' }}" class="mt-1" @checked($__zoneSel === $key)>
                                        <span class="flex-1">{{ $zone['label'] }}</span>
                                        <span class="shrink-0 font-semibold">{{ is_null($zone['price']) ? 'dohodou' : ($zone['price'] > 0 ? number_format($zone['price'], 0, ',', ' ').' Kč' : 'zdarma') }}</span>
                                    </label>
                                @endforeach
                            </div>
                            <p class="mt-1 text-xs text-faint">Orientační cena za dovoz a odvoz. Konečnou potvrdíme.</p>
                        </fieldset>
                        <label class="flex items-start gap-2 text-sm text-ink">
                            <input type="hidden" name="service" value="0">
                            <input type="checkbox" name="service" value="1" class="mt-1" @checked(old('service') === '1')>
                            <span><span class="font-semibold">Chci i instalaci a zapojení, případně obsluhu</span><br><span class="text-muted">Za příplatek, cenu potvrdíme podle rozsahu.</span></span>
                        </label>
                        <div><label class="label" for="checkout-note">Poznámka</label><textarea id="checkout-note" name="note" class="field" rows="3" maxlength="1000">{{ old('note') }}</textarea></div>
                        <button class="btn-primary w-full py-3" type="submit" data-checkout-submit @disabled(count($items) === 0)>Odeslat rezervaci</button>
                        <p class="text-center text-xs text-faint">Ozveme se s potvrzením a domluvíme předání. Platí se hotově, nebo převodem na fakturu s QR kódem. Zálohu nevybíráme, o vratnou kauci si řekneme jen výjimečně a vždy předem. <a href="{{ route('privacy') }}" class="underline hover:text-ink">Jak zacházíme s osobními údaji</a>.</p>
                        @error('cart')<p class="text-sm" style="color:oklch(0.55 0.17 28)">{{ $message }}</p>@enderror
                        @error('dates')<p class="text-sm" style="color:oklch(0.55 0.17 28)">{{ $message }}</p>@enderror
                        @error('server')<p class="text-sm" style="color:oklch(0.55 0.17 28)">{{ $message }}</p>@enderror
                    </form>
                </div>
            </section>
        </div>
    </div>
    {{-- Changes to the items or the term are saved over AJAX; then only the
         parts marked data-cart-part are re-rendered, so what the customer has
         typed into the checkout form (and its choices) stays put. --}}
    <script>
        (function () {
            const root = document.getElementById('cart-root');
            if (!root) return;
            const toast = (msg, err) => window.showToast && window.showToast(msg, err);
            const setBadge = (count) => window.setCartCount && window.setCartCount(count);

            // Saves run one after another; the page refreshes once nothing is
            // waiting, so a quick run of clicks never shows a stale amount.
            let chain = Promise.resolve();
            let running = 0;
            const timers = new Map();
            const idle = () => running === 0 && timers.size === 0;
            function run(op) {
                running++;
                chain = chain.then(op).catch(() => {}).finally(() => { running--; if (idle()) refresh(); });
            }

            let seq = 0;
            async function refresh() {
                const mine = ++seq;
                let html;
                try {
                    const res = await fetch(window.location.href, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, cache: 'no-store' });
                    html = await res.text();
                } catch (e) { return; }
                // A newer refresh or another change came in meanwhile: it will refresh again.
                if (mine !== seq || !idle()) return;
                const doc = new DOMParser().parseFromString(html, 'text/html');
                document.querySelectorAll('[data-cart-part]').forEach((part) => {
                    const fresh = doc.querySelector('[data-cart-part="' + part.dataset.cartPart + '"]');
                    if (fresh) part.innerHTML = fresh.innerHTML;
                });
                const submit = document.querySelector('[data-checkout-submit]');
                const freshSubmit = doc.querySelector('[data-checkout-submit]');
                if (submit && freshSubmit) submit.disabled = freshSubmit.disabled;
                syncTerm(doc);
                window.updateDeliveryTotal && window.updateDeliveryTotal();
            }

            // The calendar shows the term the server has (emptying the cart forgets it).
            function syncTerm(doc) {
                const q = (d, n) => d.querySelector('#cart-dates-form input[name="' + n + '"]');
                const first = q(document, 'first_day'), last = q(document, 'last_day');
                const freshFirst = q(doc, 'first_day'), freshLast = q(doc, 'last_day');
                if (!first || !last || !freshFirst || !freshLast) return;
                if (first.value === freshFirst.value && last.value === freshLast.value) return;
                first.value = freshFirst.value;
                last.value = freshLast.value;
                const picker = document.querySelector('#cart-dates-form [data-rangepicker]');
                const toDate = (v) => { const [y, m, d] = v.split('-').map(Number); return new Date(y, m - 1, d); };
                if (picker && picker._flatpickr) {
                    if (first.value && last.value) window.applyTerm(picker, toDate(first.value), toDate(last.value));
                    else { picker._flatpickr.clear(); picker.value = ''; delete picker.dataset.applied; }
                }
            }

            function saveAmount(form) {
                const input = form.querySelector('input[name="amount"]');
                const amount = Math.max(1, parseInt(input && input.value, 10) || 1);
                return axios.patch(form.getAttribute('action'), { amount }, { headers: { Accept: 'application/json' } })
                    .then((r) => { setBadge(r.data.cart_count); toast(r.data.message || 'Množství bylo upraveno.'); })
                    .catch((e) => toast((e.response && e.response.data && e.response.data.message) || 'Nepodařilo se upravit množství.', true));
            }
            function schedule(form, delay) {
                const key = form.getAttribute('action');
                clearTimeout(timers.get(key));
                timers.set(key, setTimeout(() => { timers.delete(key); run(() => saveAmount(form)); }, delay));
            }

            root.addEventListener('input', (e) => {
                const form = e.target.closest('form.auto-submit-on-change');
                if (form && e.target.name === 'amount') schedule(form, 400);
            });
            root.addEventListener('change', (e) => {
                const form = e.target.closest('form.auto-submit-on-change');
                if (form && e.target.name === 'amount') schedule(form, 0);
            });
            root.addEventListener('submit', (e) => {
                const form = e.target;
                if (form.matches('form.auto-submit-on-change')) { e.preventDefault(); schedule(form, 0); return; }
                if (form.matches('form[data-cart-remove]')) {
                    e.preventDefault();
                    form.querySelector('button')?.setAttribute('disabled', '');
                    run(() => axios.delete(form.getAttribute('action'), { headers: { Accept: 'application/json' } })
                        .then((r) => { setBadge(r.data.cart_count); toast(r.data.message || 'Položka byla odebrána.'); })
                        .catch(() => toast('Položku se nepodařilo odebrat.', true)));
                }
            });

            // "Vyprázdnit košík" sits above the cart; its confirm() runs first and a
            // "Cancel" there has already prevented the submit.
            document.addEventListener('submit', (e) => {
                const form = e.target;
                if (!form.matches || !form.matches('form[data-cart-clear]') || e.defaultPrevented) return;
                e.preventDefault();
                form.querySelector('button')?.setAttribute('disabled', '');
                run(() => axios.delete(form.getAttribute('action'), { headers: { Accept: 'application/json' } })
                    .then((r) => { setBadge(r.data.cart_count); toast(r.data.message || 'Košík byl vyprázdněn.'); })
                    .catch(() => toast('Košík se nepodařilo vyprázdnit.', true)));
            });

            // The days picked in the calendar are saved at once (term:change from app.js).
            const datesForm = document.querySelector('#cart-dates-form form');
            datesForm && datesForm.addEventListener('term:change', (e) => {
                const { first, last } = e.detail || {};
                if (!first || !last) return;
                run(() => axios.post(datesForm.getAttribute('action'), { first_day: first, last_day: last }, { headers: { Accept: 'application/json' } })
                    .then(() => toast('Termín akce uložen.'))
                    .catch((err) => toast((err.response && err.response.data && err.response.data.message) || 'Termín se nepodařilo uložit.', true)));
            });
        })();
    </script>
    {{-- Delivery estimate in the summary; the summary is re-rendered after each change. --}}
    <script>
        (function () {
            const fmt = (n) => Math.round(n).toLocaleString('cs-CZ') + ' Kč';
            function update() {
                const sel = document.querySelector('input[name="delivery_zone"]:checked');
                const out = document.querySelector('[data-delivery-summary]');
                const grand = document.querySelector('[data-grand-total]');
                if (!sel || !out || !grand) return;
                const rental = parseFloat(grand.dataset.rentalTotal) || 0;
                const raw = sel.dataset.deliveryPrice;
                if (raw === '') { out.textContent = 'dohodou'; grand.textContent = fmt(rental) + ' + doprava'; return; }
                const d = parseFloat(raw) || 0;
                out.textContent = d > 0 ? fmt(d) : 'zdarma';
                grand.textContent = fmt(rental + d);
            }
            window.updateDeliveryTotal = update;
            document.addEventListener('change', (e) => { if (e.target.name === 'delivery_zone') update(); });
            update();
        })();
    </script>
@endsection

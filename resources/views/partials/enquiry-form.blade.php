{{-- Quick enquiry ("poptávka"). Anchor #poptavka is linked from the header,
     which points to this page's form thanks to the section below. --}}
@section('enquiry_form', '1')
@php($enquiryFields = ['enquiry', 'name', 'phone', 'email', 'event_date', 'guests', 'event_type', 'event_place', 'message'])
@php($enquiryErrors = $errors->hasAny($enquiryFields))
<section id="poptavka" class="scroll-mt-24 {{ $class ?? '' }}">
    <div class="grid gap-8 rounded-2xl border border-line bg-surface p-6 shadow-card sm:p-10 lg:grid-cols-5">
        <div class="lg:col-span-2">
            <div class="kicker">Nezávazná poptávka</div>
            <h2 class="mt-2 font-display text-display-md font-extrabold text-ink">Napište, co chystáte — set sestavíme za vás</h2>
            <p class="mt-3 leading-relaxed text-muted">
                Stačí datum, typ akce a přibližný počet hostů. Ozveme se s návrhem techniky a cenou, obvykle ještě týž den.
            </p>
            {{-- Shorter on a phone: the form comes sooner. --}}
            <p class="mt-3 hidden leading-relaxed text-muted sm:block">
                Na větší akce máme i profesionální techniku, kterou na webu nenajdete. Půjčujeme ji jen s naší obsluhou a sestavu připravíme individuálně podle vaší akce.
            </p>
            <p class="mt-4 text-sm text-muted">
                Raději voláte? <a href="tel:{{ preg_replace('/[^0-9+]/', '', config('contact.phone')) }}" class="font-semibold text-ink hover:text-accent-ink dark:hover:text-accent">{{ config('contact.phone') }}</a>
                <br>Nebo napište na <a href="mailto:{{ config('contact.email') }}" class="font-semibold text-ink hover:text-accent-ink dark:hover:text-accent">{{ config('contact.email') }}</a>
            </p>
        </div>

        <div class="lg:col-span-3">
            @if(session('enquiry_sent'))
                <div class="rounded-xl border border-line p-6" role="status">
                    <div class="font-display text-xl font-bold text-ink">Děkujeme, poptávku jsme přijali.</div>
                    <p class="mt-2 text-muted">Ozveme se vám co nejdříve.</p>
                </div>
            @else
                <form method="post" action="{{ route('enquiry.store') }}#poptavka" class="grid grid-cols-2 gap-4" data-enquiry-form>
                    @csrf
                    {{-- Honeypot for bots; hidden from people and screen readers --}}
                    <div class="hidden" aria-hidden="true">
                        <label>Web <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
                    </div>

                    @if($enquiryErrors)
                        <ul class="col-span-2 list-inside list-disc text-sm" style="color:oklch(0.55 0.17 28)" role="alert">
                            @foreach($enquiryFields as $f)
                                @error($f)<li>{{ $message }}</li>@enderror
                            @endforeach
                        </ul>
                    @endif

                    <label class="col-span-2 block">
                        <span class="text-sm font-semibold text-ink">Jméno *</span>
                        <input type="text" name="name" value="{{ old('name') }}" required maxlength="255" autocomplete="name" class="field mt-1">
                    </label>
                    <label class="col-span-2 block sm:col-span-1">
                        <span class="text-sm font-semibold text-ink">Telefon</span>
                        <input type="tel" name="phone" value="{{ old('phone') }}" maxlength="50" autocomplete="tel" aria-describedby="enquiry-contact-hint" class="field mt-1">
                    </label>
                    <label class="col-span-2 block sm:col-span-1">
                        <span class="text-sm font-semibold text-ink">E-mail</span>
                        <input type="email" name="email" value="{{ old('email') }}" maxlength="255" autocomplete="email" aria-describedby="enquiry-contact-hint" class="field mt-1">
                    </label>
                    <p id="enquiry-contact-hint" class="col-span-2 -mt-2 text-xs text-muted">Stačí telefon, nebo e-mail. Ozveme se tím, co vyplníte.</p>
                    <label class="block">
                        <span class="text-sm font-semibold text-ink">Datum akce</span>
                        <input type="date" name="event_date" value="{{ old('event_date') }}" class="field mt-1">
                    </label>
                    <label class="block">
                        <span class="text-sm font-semibold text-ink">Počet hostů</span>
                        <input type="number" name="guests" value="{{ old('guests') }}" min="1" max="100000" step="1" inputmode="numeric" placeholder="např. 80" class="field mt-1">
                    </label>
                    <label class="col-span-2 block sm:col-span-1">
                        <span class="text-sm font-semibold text-ink">Typ akce</span>
                        <select name="event_type" class="field mt-1">
                            <option value="">Vyberte…</option>
                            @foreach(\App\Services\ReservationBooking::EVENT_TYPES as $t)
                                <option value="{{ $t }}" @selected(old('event_type', $page['event_type'] ?? null) === $t)>{{ $t }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="col-span-2 block sm:col-span-1">
                        <span class="text-sm font-semibold text-ink">Místo akce</span>
                        <input type="text" name="event_place" value="{{ old('event_place') }}" maxlength="255" class="field mt-1" placeholder="Obec, případně název místa">
                    </label>
                    <label class="col-span-2 block">
                        <span class="text-sm font-semibold text-ink">Co potřebujete? *</span>
                        <textarea name="message" rows="4" required maxlength="3000" class="field mt-1" placeholder="{{ $page['message_placeholder'] ?? 'Např. svatba pro 120 hostů v sále, ozvučení pro DJ a proslovy, pár světel na parket.' }}">{{ old('message') }}</textarea>
                    </label>
                    <div class="col-span-2 flex flex-wrap items-center gap-3">
                        <button type="submit" class="btn-primary px-6">Odeslat poptávku</button>
                        <span class="text-xs text-faint">Nezávazné, nic neplatíte. <a href="{{ route('privacy') }}" class="underline hover:text-ink">Jak zacházíme s osobními údaji</a></span>
                    </div>
                </form>
                {{-- In the browser too: a phone or an e-mail (the server checks again). --}}
                <script>
                (function () {
                    var form = document.querySelector('form[data-enquiry-form]');
                    if (!form) return;
                    var phone = form.querySelector('input[name="phone"]'), email = form.querySelector('input[name="email"]');
                    function check() {
                        var none = !phone.value.trim() && !email.value.trim();
                        phone.setCustomValidity(none ? 'Vyplňte telefon, nebo e-mail.' : '');
                    }
                    phone.addEventListener('input', check);
                    email.addEventListener('input', check);
                    form.addEventListener('submit', function (e) { check(); if (!form.checkValidity()) { e.preventDefault(); form.reportValidity(); } });
                })();
                </script>
            @endif
        </div>
    </div>
</section>

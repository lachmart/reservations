{{-- The term picker: the days of the event, first and last included.
     Catalog: a GET form to the catalog that reloads it with the term.
     Live ($action given): a form the page saves itself on term:change
     (cart, product detail). See app.js and App\Support\Term. --}}
@php
    /** @var \App\Support\Term|null $term */
    $term = $term ?? null;
    $action = $action ?? null;
    $compact = $compact ?? false;
    $firstVal = $term?->firstDay()->toDateString() ?? '';
    $lastVal = $term?->lastDay()->toDateString() ?? '';
    $phone = config('contact.phone');
@endphp
<form method="{{ $action ? 'post' : 'get' }}" action="{{ $action ?? route('products.index') }}" class="js-term" data-term-scope @if($action) data-term-live @endif>
    @if($action)
        @csrf
    @else
        @foreach(request()->except(['first_day', 'last_day', 'start_date', 'end_date', 'page']) as $k => $v)
            @if(is_array($v))
                @foreach($v as $vv)<input type="hidden" name="{{ $k }}[]" value="{{ $vv }}">@endforeach
            @else
                <input type="hidden" name="{{ $k }}" value="{{ $v }}">
            @endif
        @endforeach
    @endif
    <input type="hidden" name="first_day" value="{{ $firstVal }}">
    <input type="hidden" name="last_day" value="{{ $lastVal }}">

    <div @class([
        'flex flex-col gap-2 border border-line p-2 sm:flex-row sm:items-stretch',
        'rounded-xl bg-surface p-1.5' => $compact,
        'rounded-2xl bg-surface shadow-card' => ! $compact,
    ])>
        <label class="flex flex-1 cursor-pointer items-center gap-3 rounded-xl px-3 py-2">
            <svg class="size-5 shrink-0 text-accent" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
            <span class="min-w-0 flex-1">
                <span class="block text-[0.65rem] font-semibold uppercase tracking-wide text-faint">Termín akce</span>
                <input type="text" data-rangepicker readonly placeholder="Vyberte den nebo dny akce"
                       value="{{ $term ? $term->label().' · '.$term->daysLabel() : '' }}"
                       aria-label="Termín akce: den, nebo první a poslední den akce"
                       class="w-full cursor-pointer bg-transparent text-sm font-semibold text-ink placeholder:font-medium placeholder:text-faint focus:outline-none">
            </span>
        </label>
        <button type="button" data-term-open @class(['shrink-0', 'btn-secondary' => $compact, 'btn-primary' => ! $compact])>
            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
            <span>Vybrat termín</span>
        </button>
    </div>

    <div class="mt-2 flex flex-wrap items-center gap-2">
        <span class="text-xs text-faint">Rychlá volba:</span>
        <button type="button" class="chip py-1" data-preset="tomorrow">Zítra · 1 den</button>
        <button type="button" class="chip py-1" data-preset="saturday">V sobotu · 1 den</button>
        <button type="button" class="chip py-1" data-preset="weekend">Pá–Ne · 3 dny</button>
        <button type="button" class="chip py-1" data-preset="week">7 dní</button>
    </div>
    <p class="mt-2 text-xs text-muted">
        Platíte za dny akce, předání a vrácení domluvíme zvlášť.
        Na dnešek <a href="tel:{{ preg_replace('/\s+/', '', $phone) }}" class="font-semibold text-accent-ink underline underline-offset-2 dark:text-accent">zavolejte {{ $phone }}</a>.
    </p>
    @if(session('term_reconfirm'))
        <p class="mt-2 text-sm font-semibold text-ink" role="status">Vyberte prosím termín znovu, nově jako dny akce. Položky v košíku zůstaly.</p>
    @endif
    @error('first_day')<p class="mt-2 text-sm" style="color:oklch(0.55 0.17 28)">{{ $message }}</p>@enderror
    @error('last_day')<p class="mt-1 text-sm" style="color:oklch(0.55 0.17 28)">{{ $message }}</p>@enderror
</form>
@once
<script>
(function () {
    // First and last day of a quick-pick term, from `today`. Online terms start
    // tomorrow at the earliest (today is arranged by phone), so "V sobotu" on a
    // Saturday is the next one, and "Pá–Ne" the next Friday after today.
    window.termPresetRange = function (preset, today) {
        var day = function (offset) { return new Date(today.getFullYear(), today.getMonth(), today.getDate() + offset); };
        var ahead = function (weekday) { return ((weekday - today.getDay() + 7) % 7) || 7; };
        if (preset === 'saturday') { var sat = day(ahead(6)); return [sat, sat]; }
        if (preset === 'weekend') { var fri = day(ahead(5)); return [fri, day(ahead(5) + 2)]; }
        if (preset === 'week') return [day(1), day(7)];
        return [day(1), day(1)];
    };
    document.addEventListener('click', function (ev) {
        var btn = ev.target.closest('form.js-term [data-preset]');
        if (!btn) return;
        var picker = btn.closest('form.js-term').querySelector('[data-rangepicker]');
        if (!picker || !window.applyTerm) return;
        var range = window.termPresetRange(btn.getAttribute('data-preset'), new Date());
        window.applyTerm(picker, range[0], range[1]);
    });
})();
</script>
@endonce

@extends('layouts.app')

@php
    $seoCat = $category;
    // Plain paging is its own page (page=N canonical to itself, page 1 to the clean URL).
    // A search, sort, tag filter or term only reshuffles the same catalog, so it points
    // to the clean list; search results are kept out of the index altogether.
    $seoFiltered = ($q ?? '') !== '' || ! empty($selectedTags) || ($sort ?? 'featured') !== 'featured'
        || request()->filled('first_day') || request()->filled('last_day');
    $seoParams = $seoCat ? ['category' => $seoCat->slug] : [];
    if (! $seoFiltered && $products->currentPage() > 1 && $products->currentPage() <= $products->lastPage()) {
        $seoParams['page'] = $products->currentPage();
    }
    $seoCanonical = route('products.index', $seoParams);
    $seoCopy = $seoCat ? config('seo.categories.'.$seoCat->slug) : null;
    // A guide page for the section, also on its subcategories (Zvuk → reproduktory).
    $seoGuide = $seoCopy['guide'] ?? ($seoCat?->parent ? config('seo.categories.'.$seoCat->parent->slug.'.guide') : null);
    $seoH1 = $seoCopy['h1'] ?? ($seoCat ? 'Pronájem: '.$seoCat->name : 'Pronájem zvukové a světelné techniky');
    $isSub = $seoCat && $seoCat->parent_id && $section;
@endphp
@section('title', $seoCopy['title'] ?? ($seoCat ? ('Pronájem: ' . $seoCat->name . ' — Maraka rental Olomouc') : 'Pronájem zvukové a světelné techniky Olomouc — katalog | Maraka rental'))
@section('meta_description', $seoCopy['meta_description'] ?? ($seoCat
    ? ('Pronájem: ' . $seoCat->name . ' pro akce v Olomouci a okolí. Vyberte termín a rezervujte online z ' . \App\Models\Product::inCategory($seoCat)->available()->count() . ' položek.')
    : 'Kompletní katalog zvukové a světelné techniky k zapůjčení — reproboxy, mikrofony, mixpulty, světla i kabeláž. Olomouc a okolí.'))
@section('canonical', $seoCanonical)
@if(($q ?? '') !== '')@section('robots', 'noindex, follow')@endif

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <div class="kicker">
                <a href="{{ route('products.index') }}" class="hover:underline">Katalog</a>
                @if($isSub)
                    <span aria-hidden="true">›</span>
                    <a href="{{ route('products.index', ['category' => $section->slug]) }}" class="hover:underline">{{ $section->name }}</a>
                @endif
            </div>
            <h1 class="mt-2 text-display-md font-extrabold text-ink">{{ $seoH1 }}</h1>
            @if(!empty($seoCopy['intro']))
                <p class="mt-3 max-w-2xl leading-relaxed text-muted">{{ $seoCopy['intro'] }}</p>
            @endif
            @if($seoGuide)
                <a href="{{ url($seoGuide['url']) }}" class="mt-3 inline-block font-semibold text-accent-ink underline underline-offset-4 hover:decoration-2 dark:text-accent">{{ $seoGuide['label'] }} →</a>
            @endif
        </div>
        <p class="text-sm text-muted">
            <span id="products-count" aria-live="polite">{{ \App\Support\Czech::plural($products->total(), 'položka', 'položky', 'položek') }}</span>
            · ceny za den akce, konečné, nejsme plátci DPH
            @if($term)
                · termín akce {{ $term->label() }} ({{ $term->daysLabel() }})
            @endif
        </p>
    </div>

    {{-- Rental term --}}
    <div class="mt-5">
        @include('partials.term', ['term' => $term])
    </div>

    {{-- Sections, then the chosen section's subcategories --}}
    <nav class="mt-6" aria-label="Kategorie techniky">
        {{-- Wraps on a phone, so every section is in view without a sideways swipe. --}}
        <div class="flex flex-wrap gap-x-1 border-b border-line">
            <a href="{{ route('products.index') }}" @class(['tab', 'tab-on' => ! $category]) aria-current="{{ $category ? 'false' : 'page' }}">Vše</a>
            @foreach($menu as $s)
                @php($on = $section?->id === $s->id)
                <a href="{{ route('products.index', ['category' => $s->slug]) }}" @class(['tab', 'tab-on' => $on]) aria-current="{{ $category?->id === $s->id ? 'page' : ($on ? 'true' : 'false') }}">
                    {{ $s->name }} <span class="tab-count">{{ $s->available_count }}</span>
                </a>
            @endforeach
        </div>
        @if($section && $section->children->isNotEmpty())
            <div class="mt-4 flex flex-wrap gap-2">
                <a href="{{ route('products.index', ['category' => $section->slug]) }}" @class(['chip', 'chip-on' => $category->id === $section->id]) aria-current="{{ $category->id === $section->id ? 'page' : 'false' }}">Vše</a>
                @foreach($section->children as $child)
                    @php($on = $category->id === $child->id)
                    <a href="{{ route('products.index', ['category' => $child->slug]) }}" @class(['chip', 'chip-on' => $on]) aria-current="{{ $on ? 'page' : 'false' }}">{{ $child->name }}</a>
                @endforeach
            </div>
        @endif
    </nav>

    {{-- Search and sort within the chosen category --}}
    <form id="products-filter-form" method="get" action="{{ route('products.index') }}" class="mt-6">
        @if($category)<input type="hidden" name="category" value="{{ $category->slug }}">@endif
        @foreach($selectedTags ?? [] as $tagId)<input type="hidden" name="tags[]" value="{{ $tagId }}">@endforeach
        @if($term)
            <input type="hidden" name="first_day" value="{{ $term->firstDay()->toDateString() }}">
            <input type="hidden" name="last_day" value="{{ $term->lastDay()->toDateString() }}">
        @endif
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
            <div class="relative flex-1">
                <svg class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-faint" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
                <input type="text" name="q" value="{{ $q ?? '' }}" placeholder="{{ $category ? 'Hledat v kategorii '.$category->name.'…' : 'Hledat techniku…' }}" class="field pl-9" autocomplete="off" aria-label="Hledat">
            </div>
            <select name="sort" class="field sm:w-48" aria-label="Řazení" autocomplete="off">
                <option value="featured" @selected(($sort ?? 'featured') === 'featured')>Doporučené</option>
                <option value="price_asc" @selected($sort === 'price_asc')>Nejlevnější</option>
                <option value="price_desc" @selected($sort === 'price_desc')>Nejdražší</option>
                <option value="name_asc" @selected($sort === 'name_asc')>Název A→Z</option>
                <option value="newest" @selected($sort === 'newest')>Nejnovější</option>
            </select>
        </div>
        <noscript><button type="submit" class="btn-primary mt-4">Filtrovat</button></noscript>
    </form>

    <div id="products-loading" class="mt-6 hidden text-sm text-faint">Načítám…</div>

    <div id="products-list" class="mt-8">
        @include('products._list', ['products' => $products])
    </div>

    @include('partials.enquiry-form', ['class' => 'mt-16'])

    <script>
        (function () {
            const form = document.getElementById('products-filter-form');
            const list = document.getElementById('products-list');
            const loading = document.getElementById('products-loading');
            const count = document.getElementById('products-count');
            if (!form || !list) return;

            // Search and sort reload only the list (and the count above it); the URL
            // follows, so Back/Forward, a reload and a shared link show the same thing.
            function formParams() {
                const params = new URLSearchParams();
                for (const [k, v] of new FormData(form)) if (v !== '') params.append(k, v);
                return params;
            }

            const here = () => location.href.split('#')[0];
            let shown = here();
            let seq = 0, controller = null;
            async function fetchList(url) {
                const mine = ++seq;
                shown = new URL(url, location.href).href.split('#')[0];
                if (controller) controller.abort();
                controller = new AbortController();
                loading.classList.remove('hidden');
                list.style.opacity = '0.5';
                try {
                    const res = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, cache: 'no-store', signal: controller.signal });
                    if (!res.ok) throw new Error(res.status);
                    const html = await res.text();
                    // An older, slower answer never overwrites a newer one.
                    if (mine !== seq) return;
                    list.innerHTML = html;
                    const label = list.querySelector('[data-products-count]');
                    if (count && label) count.textContent = label.textContent;
                } catch (e) {
                    if (mine !== seq) return; /* aborted for a newer request */
                }
                loading.classList.add('hidden');
                list.style.opacity = '1';
            }

            let timer = null;
            function update() {
                clearTimeout(timer);
                const qs = formParams().toString();
                const url = form.action + (qs ? '?' + qs : '');
                if (url !== location.href) history.pushState({ products: true }, '', url);
                fetchList(url);
            }

            form.addEventListener('submit', function (e) { e.preventDefault(); update(); });
            form.querySelector('input[name="q"]')?.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(update, 350); });
            form.querySelectorAll('select').forEach(el => el.addEventListener('change', update));

            // AJAX pagination
            list.addEventListener('click', function (e) {
                const a = e.target.closest('nav a[href], .pagination a[href]');
                if (!a || e.metaKey || e.ctrlKey || e.shiftKey) return;
                e.preventDefault();
                const href = a.getAttribute('href');
                history.pushState({ products: true }, '', href);
                fetchList(href);
                window.scrollTo({ top: list.offsetTop - 90, behavior: 'smooth' });
            });

            // Back/Forward: put the search and sort from the URL back into the fields too.
            window.addEventListener('popstate', function () {
                if (here() === shown) return; // only the #anchor changed
                clearTimeout(timer);
                const p = new URLSearchParams(location.search);
                const q = form.querySelector('input[name="q"]');
                const sort = form.querySelector('select[name="sort"]');
                if (q) q.value = p.get('q') || '';
                if (sort) sort.value = p.get('sort') || 'featured';
                fetchList(location.href);
            });

            // A picked term reloads the page (app.js submits the term form). Hand it the
            // current search, sort and filters rather than the ones the page loaded with.
            document.addEventListener('term:change', function (e) {
                const termForm = e.target.closest && e.target.closest('form.js-term');
                if (!termForm || termForm.method.toLowerCase() !== 'get') return;
                termForm.querySelectorAll('input[type="hidden"]').forEach(function (i) {
                    if (i.name !== 'first_day' && i.name !== 'last_day') i.remove();
                });
                for (const [k, v] of formParams()) {
                    if (k === 'first_day' || k === 'last_day') continue;
                    const i = document.createElement('input');
                    i.type = 'hidden'; i.name = k; i.value = v;
                    termForm.appendChild(i);
                }
            });
        })();
    </script>
@endsection

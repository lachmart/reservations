@extends('layouts.app')

@section('title', $product->name . ' — pronájem Olomouc | Maraka rental')
@section('meta_description', 'Pronájem ' . $product->name . ' za ' . number_format((float) $product->price_per_day, 0, ',', ' ') . ' Kč/den' . ($product->category ? ' — ' . $product->category->name : '') . '. Zkontrolujte dostupnost na váš termín a rezervujte online. Olomouc a okolí.')
@section('og_type', 'product')
@if($product->displayImageUrl())@section('og_image', $product->displayImageUrl())@endif

@php($seoPrice = number_format((float) $product->price_per_day, 2, '.', ''))
@push('schema')
{{-- Google requires an image for Product/merchant listings; a product without a
     photo gets no Product markup (only breadcrumbs) instead of an invalid item. --}}
@if($product->displayImageUrl())
<script type="application/ld+json">
{!! json_encode(array_filter([
    '@@context' => 'https://schema.org',
    '@type' => 'Product',
    'name' => $product->name,
    'description' => $product->description ? strip_tags($product->description) : ('Pronájem ' . $product->name . ' pro vaši akci.'),
    'image' => $product->displayImageUrl(),
    'category' => $product->category?->full_name,
    'offers' => [
        '@type' => 'Offer',
        'priceCurrency' => 'CZK',
        'price' => $seoPrice,
        'availability' => ((int) $product->stock > 0) ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
        'url' => route('products.show', $product),
        'priceSpecification' => [
            '@type' => 'UnitPriceSpecification',
            'price' => $seoPrice,
            'priceCurrency' => 'CZK',
            'unitCode' => 'DAY',
            'referenceQuantity' => ['@type' => 'QuantitativeValue', 'value' => 1, 'unitCode' => 'DAY'],
        ],
    ],
]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
</script>
@endif
<script type="application/ld+json">
{!! json_encode([
    '@@context' => 'https://schema.org',
    '@type' => 'BreadcrumbList',
    'itemListElement' => collect([
        ['name' => 'Domů', 'item' => url('/')],
        ['name' => 'Technika', 'item' => route('products.index')],
        $product->category?->parent ? ['name' => $product->category->parent->name, 'item' => route('products.index', ['category' => $product->category->parent->slug])] : null,
        $product->category ? ['name' => $product->category->name, 'item' => route('products.index', ['category' => $product->category->slug])] : null,
        ['name' => $product->name, 'item' => route('products.show', $product)],
    ])->filter()->values()->map(fn ($crumb, $i) => ['@type' => 'ListItem', 'position' => $i + 1] + $crumb)->all(),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
</script>
@endpush

@section('content')
    {{-- Thumbnails cover every photo, the main one included, so you can always go back to it. --}}
    @php($photos = $product->photos())
    @php($mainUrl = $product->displayImageUrl())
    @php($datesSet = !empty($start) && !empty($end))

    <a href="{{ route('products.index') }}" class="text-sm font-semibold text-accent-ink hover:underline dark:text-accent">← Zpět na techniku</a>

    <div class="mt-4 grid grid-cols-1 gap-10 lg:grid-cols-2">
        {{-- Gallery --}}
        <div>
            <div class="media-tile overflow-hidden rounded-2xl border border-line">
                @if(!empty($mainUrl))
                    <div id="product-image-viewport" class="relative aspect-square overflow-hidden">
                        <img id="product-main-image" src="{{ $mainUrl }}" alt="{{ $product->name }}" class="absolute inset-0 size-full cursor-zoom-in object-contain p-8 transition-transform duration-300 ease-out">
                    </div>
                @else
                    {{-- No photo: a compact illustrative icon instead of a big empty square. --}}
                    <div class="relative h-40 sm:h-48">
                        @include('partials.product-placeholder', ['kind' => $product->placeholderKind(), 'size' => 'size-16', 'label' => 'Ilustrační ikona'])
                    </div>
                @endif
            </div>
            @if($photos->count() > 1)
                <div id="product-thumbnails" class="mt-3 flex gap-2 overflow-x-auto">
                    @foreach($photos as $m)
                        <button type="button" class="media-tile shrink-0 overflow-hidden rounded-lg border border-line p-1 focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] aria-[current=true]:border-accent aria-[current=true]:ring-1 aria-[current=true]:ring-accent" data-full-url="{{ $m->getUrl() }}" aria-label="Fotka {{ $loop->iteration }} z {{ $photos->count() }}" @if($loop->first) aria-current="true" @endif>
                            <img src="{{ $m->getAvailableUrl(['preview']) }}" alt="" class="size-16 rounded object-contain">
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Info --}}
        <div data-product-card data-product-id="{{ $product->id }}">
            <div class="flex flex-wrap items-center gap-2">
                @if($product->category)<a href="{{ route('products.index', ['category' => $product->category->slug]) }}" class="badge-accent hover:underline">{{ $product->category->name }}</a>@endif
                @foreach(($product->tags ?? collect()) as $tag)<span class="badge">{{ $tag->name }}</span>@endforeach
            </div>
            <h1 class="mt-3 font-display text-display-md font-extrabold text-ink">{{ $product->name }}</h1>

            <div class="mt-5 flex items-baseline gap-2">
                <span class="font-display text-4xl font-extrabold text-ink">{{ number_format((float) ($product->price_per_day ?? 0), 0, ',', ' ') }}</span>
                <span class="text-lg font-semibold text-muted">Kč / den</span>
            </div>

            {{-- Term + availability --}}
            <div class="mt-6 rounded-2xl border border-line p-4" style="background:color-mix(in oklab, var(--ink) 3%, var(--surface))">
                <div class="text-xs font-semibold uppercase tracking-wide text-faint">Dostupnost podle termínu</div>
                <div id="availability-box" class="mt-1">
                    @if(isset($available))
                        <div class="font-display text-2xl font-extrabold text-ink">{{ $available }} <span class="text-base font-semibold text-muted">ks skladem</span></div>
                        <div class="text-xs text-faint">{{ $start ? \Carbon\Carbon::parse($start)->format('d.m.Y') : '' }} → {{ $end ? \Carbon\Carbon::parse($end)->format('d.m.Y') : '' }}</div>
                    @else
                        <div class="text-sm text-muted">Zadejte termín a uvidíte, kolik kusů je volných.</div>
                    @endif
                </div>

                <form id="product-availability-form" method="get" action="{{ route('products.show', $product) }}" class="mt-3" data-term-live>
                    <input id="start_date" type="hidden" name="start_date" value="{{ $start ? \Carbon\Carbon::parse($start)->format('Y-m-d') : '' }}">
                    <input id="end_date" type="hidden" name="end_date" value="{{ $end ? \Carbon\Carbon::parse($end)->format('Y-m-d') : '' }}">
                    <div class="flex flex-col gap-2 rounded-xl border border-line bg-surface p-1.5 sm:flex-row sm:items-center">
                        <label class="flex flex-1 cursor-pointer items-center gap-2 px-2.5 py-1.5">
                            <svg class="size-4 shrink-0 text-accent" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                            <input type="text" data-rangepicker readonly placeholder="Vyberte termín v kalendáři" class="w-full cursor-pointer bg-transparent text-sm font-semibold text-ink placeholder:font-medium placeholder:text-faint focus:outline-none">
                        </label>
                        <button type="button" data-term-open class="btn-secondary shrink-0"><svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg> Vybrat termín</button>
                    </div>
                </form>
            </div>

            {{-- Add to cart --}}
            @php($__cart = session('cart', []))
            @php($isBundle = method_exists($product,'isBundle') && $product->isBundle())
            @php($initialCount = (int) ($isBundle ? ($__cart['bundles'][$product->id] ?? 0) : ($__cart['items'][$product->id] ?? 0)))
            <form method="post" action="{{ route('cart.add') }}" class="add-to-cart-form mt-6 flex items-center gap-3">
                @csrf
                <input type="hidden" name="product_id" value="{{ $product->id }}">
                <div class="stepper self-stretch" data-stepper>
                    <button type="button" class="stepper-btn w-10" data-step="-1" aria-label="Ubrat kus" disabled>−</button>
                    <input type="number" name="amount" min="1" value="1" class="stepper-input" inputmode="numeric" aria-label="Množství">
                    <button type="button" class="stepper-btn w-10" data-step="1" aria-label="Přidat kus">+</button>
                </div>
                <button class="btn-primary flex-1 py-3 text-base" type="submit">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
                    Přidat do košíku
                </button>
            </form>
            <div data-in-cart-row class="mt-2 text-sm font-medium text-accent-ink dark:text-accent {{ $initialCount > 0 ? '' : 'hidden' }}">V košíku: <span id="product-count-{{ $product->id }}">{{ $initialCount }}</span> ks</div>

            @php($__inSets = $isBundle ? collect() : $product->bundles()->available()->get())
            @if($__inSets->isNotEmpty())
                <div class="mt-6 rounded-2xl border border-line p-4">
                    <div class="text-sm font-semibold text-ink">Je součástí {{ $__inSets->count() > 1 ? 'setů' : 'setu' }}</div>
                    <ul class="mt-2 space-y-1.5 text-sm">
                        @foreach($__inSets as $__set)
                            <li class="flex items-baseline justify-between gap-3">
                                <a href="{{ route('products.show', $__set) }}" class="font-semibold text-accent-ink hover:underline dark:text-accent">{{ $__set->name }}</a>
                                <span class="shrink-0 text-muted">{{ number_format((float) $__set->price_per_day, 0, ',', ' ') }} Kč / den</span>
                            </li>
                        @endforeach
                    </ul>
                    <p class="mt-2 text-xs text-faint">V setu je vše potřebné pro akci včetně stativů a kabelů, za nižší cenu než jednotlivě.</p>
                </div>
            @endif

            @if($isBundle)
                <div class="mt-8">
                    <div class="rule"></div>
                    <h2 class="mt-6 font-display text-lg font-bold text-ink">Co je v setu</h2>
                    <ul class="mt-3 divide-y divide-line rounded-xl border border-line">
                        @foreach($product->bundleItems as $child)
                            <li class="flex items-center justify-between gap-3 px-4 py-2.5 text-sm">
                                <a href="{{ route('products.show', $child) }}" class="font-semibold text-ink hover:text-accent-ink dark:hover:text-accent">{{ $child->name }}</a>
                                <span class="shrink-0 text-muted">{{ (int) $child->pivot->amount }}×</span>
                            </li>
                        @endforeach
                    </ul>
                    @php($__sum = $product->bundleItems->sum(fn ($c) => (float) $c->price_per_day * (int) $c->pivot->amount))
                    @if($__sum > (float) $product->price_per_day)
                        <p class="mt-2 text-sm text-muted">Jednotlivě by vyšlo na {{ number_format($__sum, 0, ',', ' ') }} Kč/den, v setu ušetříte {{ number_format($__sum - (float) $product->price_per_day, 0, ',', ' ') }} Kč/den.</p>
                    @endif
                </div>
            @endif

            @if(!empty($product->description))
                <div class="mt-8">
                    <div class="rule"></div>
                    <h2 class="mt-6 font-display text-lg font-bold text-ink">Popis</h2>
                    <div class="rich-text mt-2 whitespace-pre-line leading-relaxed text-muted">{!! $product->description !!}</div>
                </div>
            @endif

            @php($__manuals = $product->getMedia('manuals'))
            @php($__itemManuals = $isBundle
                ? $product->bundleItems->unique('id')->flatMap(fn ($child) => $child->getMedia('manuals')->map(fn ($m) => [
                    'media' => $m,
                    // "Návod k obsluze – Allen&Heath CQ-20B" would repeat the product name after the prefix.
                    'label' => $child->getMedia('manuals')->count() > 1 ? $child->name.': '.\Illuminate\Support\Str::before($m->name, ' – ') : 'Návod k obsluze – '.$child->name,
                ]))
                : collect())
            @if($__manuals->isNotEmpty() || $__itemManuals->isNotEmpty())
                <div class="mt-8">
                    <div class="rule"></div>
                    <h2 class="mt-6 font-display text-lg font-bold text-ink">Návod k obsluze</h2>
                    <p class="mt-1 text-sm text-muted">Jednoduchý návod v češtině pro rychlé zprovoznění.</p>
                    @php($__lists = array_filter([
                        ['title' => null, 'items' => $__manuals->map(fn ($m) => ['media' => $m, 'label' => $__manuals->count() > 1 ? $m->name : 'Návod k obsluze – '.$product->name])],
                        ['title' => 'Návody k jednotlivým kusům v setu', 'items' => $__itemManuals],
                    ], fn ($l) => $l['items']->isNotEmpty()))
                    @foreach($__lists as $__list)
                        @if($__list['title'])
                            <h3 class="mt-5 text-sm font-semibold text-ink">{{ $__list['title'] }}</h3>
                        @endif
                        <ul class="mt-3 divide-y divide-line rounded-xl border border-line">
                            @foreach($__list['items'] as $__item)
                                <li>
                                    <a href="{{ $__item['media']->getUrl() }}" target="_blank" rel="noopener" class="flex items-center justify-between gap-3 px-4 py-2.5 text-sm hover:bg-[var(--accent-soft)]">
                                        <span class="flex items-center gap-2 font-semibold text-ink">
                                            <svg class="h-4 w-4 shrink-0 text-accent-ink dark:text-accent" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M12 18v-6"/><path d="m9 15 3 3 3-3"/></svg>
                                            {{ $__item['label'] }}
                                        </span>
                                        <span class="shrink-0 text-muted">PDF · {{ $__item['media']->human_readable_size }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <script>
        (function () {
            // Image zoom (mouse-follow, up to natural size)
            const img = document.getElementById('product-main-image');
            const viewport = document.getElementById('product-image-viewport');
            if (img && viewport) {
                function scale() { const nw = img.naturalWidth || 0, cw = img.clientWidth || 0; return (!nw || !cw) ? 1 : Math.max(1, Math.min(2.4, nw / cw)); }
                function origin(e) { const r = viewport.getBoundingClientRect(); img.style.transformOrigin = `${((e.clientX-r.left)/r.width)*100}% ${((e.clientY-r.top)/r.height)*100}%`; }
                viewport.addEventListener('mouseenter', e => { origin(e); img.style.transform = `scale(${scale()})`; });
                viewport.addEventListener('mousemove', origin);
                viewport.addEventListener('mouseleave', () => { img.style.transformOrigin = 'center'; img.style.transform = 'scale(1)'; });
                const thumbs = document.querySelectorAll('#product-thumbnails [data-full-url]');
                thumbs.forEach(b => b.addEventListener('click', () => {
                    img.style.transform = 'scale(1)';
                    img.src = b.getAttribute('data-full-url');
                    thumbs.forEach(t => t.setAttribute('aria-current', t === b ? 'true' : 'false'));
                }));
            }

            // Availability: set term (session) + refresh box in place
            const form = document.getElementById('product-availability-form');
            if (form) {
                const s = form.querySelector('#start_date'), e = form.querySelector('#end_date');
                const box = document.getElementById('availability-box');
                async function refresh() {
                    if (!(s.value && e.value)) return;
                    try {
                        await axios.post("{{ route('cart.setDates') }}", { start_date: s.value, end_date: e.value });
                        const res = await fetch(`${form.action}?start_date=${encodeURIComponent(s.value)}&end_date=${encodeURIComponent(e.value)}`, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                        const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
                        const nb = doc.querySelector('#availability-box');
                        if (nb && box) box.innerHTML = nb.innerHTML;
                    } catch (_) {}
                }
                // Picking a range in the calendar applies it at once (term:change from app.js).
                form.addEventListener('term:change', refresh);
            }
        })();
    </script>
@endsection

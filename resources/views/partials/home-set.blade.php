{{-- A set on the homepage: its short name (the section already says these
     are sets), what is in it, the price per day and "add to cart". Stands
     and cables are summed up in one line. The catalogue keeps the full name. --}}
@php
    $__cart = session('cart', []);
    $count = (int) ($__cart['bundles'][$product->id] ?? 0);
    $media = $product->cardImageUrl();
    $accessories = ['stativy', 'kabely', 'dmx-kabely', 'stativy-na-svetla', 'distro'];
    // The main pieces, the costliest first (speakers and desks before mics).
    $parts = $product->bundleItems
        ->reject(fn ($c) => in_array($c->category?->slug, $accessories, true))
        ->sortBy([fn ($a, $b) => (float) $b->price_per_day <=> (float) $a->price_per_day, fn ($a, $b) => strcmp($a->name, $b->name)]);
    $hasStands = $product->bundleItems->contains(fn ($c) => in_array($c->category?->slug, ['stativy', 'stativy-na-svetla'], true));
    $hasCables = $product->bundleItems->contains(fn ($c) => in_array($c->category?->slug, ['kabely', 'dmx-kabely', 'distro'], true));
    $extras = collect([$hasStands ? 'stativy' : null, $hasCables ? 'kabely' : null])->filter()->implode(' a ');
@endphp
<article data-product-card data-product-id="{{ $product->id }}"
         class="group flex flex-col overflow-hidden rounded-xl border border-line bg-surface transition-[box-shadow,transform] duration-200 ease-out-quart hover:-translate-y-0.5 hover:shadow-lift">
    <a href="{{ route('products.show', $product) }}" class="media-tile relative block aspect-[4/3] overflow-hidden border-b border-line" tabindex="-1" aria-hidden="true">
        @if(!empty($media))
            <img src="{{ $media }}" alt="" loading="lazy" class="absolute inset-0 size-full object-contain p-5 transition-transform duration-300 ease-out-quart group-hover:scale-[1.04]">
        @else
            @include('partials.product-placeholder', ['kind' => 'package', 'size' => 'size-14'])
        @endif
    </a>
    <div class="flex flex-1 flex-col p-4">
        <h3><a href="{{ route('products.show', $product) }}" class="font-display text-lg font-extrabold leading-tight text-ink hover:text-accent-ink dark:hover:text-accent">{{ $product->shortName() }}</a></h3>
        <ul class="mt-2 space-y-0.5 text-sm leading-snug text-muted">
            @foreach($parts as $part)
                <li>@if((int) $part->pivot->amount > 1){{ (int) $part->pivot->amount }}×&nbsp;@endif{{ $part->name }}</li>
            @endforeach
            @if($extras !== '')
                <li class="text-faint">+ {{ $extras }}</li>
            @endif
        </ul>
        <div class="mt-auto flex items-end justify-between gap-3 pt-4">
            <div>
                <div class="whitespace-nowrap font-display text-lg font-extrabold tabular-nums text-ink">{{ number_format((float) $product->price_per_day, 0, ',', ' ') }}&nbsp;Kč <span class="text-sm font-semibold text-muted">/ den</span></div>
                <div data-in-cart-row class="text-xs font-medium text-accent-ink dark:text-accent {{ $count > 0 ? '' : 'hidden' }}">V košíku: <span id="product-count-{{ $product->id }}">{{ $count }}</span> ks</div>
            </div>
            <form method="post" action="{{ route('cart.add') }}" class="add-to-cart-form shrink-0">
                @csrf
                <input type="hidden" name="product_id" value="{{ $product->id }}">
                <input type="hidden" name="amount" value="1">
                <button type="submit" class="btn-primary px-3 py-2" aria-label="Přidat set {{ $product->shortName() }} do košíku">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                    <span>Přidat</span>
                </button>
            </form>
        </div>
    </div>
</article>
@include('partials.add-to-cart-js')

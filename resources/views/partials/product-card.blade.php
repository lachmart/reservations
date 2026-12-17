@php
    $__cart = session('cart', []);
    $isBundle = method_exists($product, 'isBundle') && $product->isBundle();
    $initialCount = (int) ($isBundle ? ($__cart['bundles'][$product->id] ?? 0) : ($__cart['items'][$product->id] ?? 0));
    $media = $product->cardImageUrl();
    $price = number_format((float) ($product->price_per_day ?? 0), 0, ',', ' ');
@endphp
<article data-product-card data-product-id="{{ $product->id }}"
         class="group flex flex-col overflow-hidden rounded-xl border border-line bg-surface transition-[box-shadow,transform] duration-200 ease-out-quart hover:-translate-y-0.5 hover:shadow-lift">
    <a href="{{ route('products.show', $product) }}" class="media-tile relative block aspect-[4/3] overflow-hidden border-b border-line">
        @if(!empty($media))
            <img src="{{ $media }}" alt="{{ $product->name }}" loading="lazy"
                 class="absolute inset-0 size-full object-contain p-5 transition-transform duration-300 ease-out-quart group-hover:scale-[1.04]">
        @else
            @include('partials.product-placeholder', ['kind' => $product->placeholderKind(), 'size' => 'size-14'])
        @endif
        @if($isBundle)
            <span class="absolute left-3 top-3 badge-accent">Set</span>
        @endif
    </a>
    <div class="flex flex-1 flex-col p-4">
        @if($product->category)
            <div class="text-xs font-semibold uppercase tracking-wide text-faint">{{ $product->category->name }}</div>
        @endif
        <a href="{{ route('products.show', $product) }}" class="mt-1 line-clamp-2 font-display text-[0.98rem] font-bold leading-tight text-ink hover:text-accent-ink dark:hover:text-accent">{{ $product->name }}</a>

        <div class="mt-auto flex items-end justify-between gap-2 pt-4">
            <div>
                <div class="font-display text-lg font-extrabold text-ink">{{ $price }} <span class="text-sm font-semibold text-muted">Kč/den</span></div>
                <div data-in-cart-row class="text-xs font-medium text-accent-ink dark:text-accent {{ $initialCount > 0 ? '' : 'hidden' }}">V košíku: <span id="product-count-{{ $product->id }}">{{ $initialCount }}</span> ks</div>
            </div>
            <form method="post" action="{{ route('cart.add') }}" class="add-to-cart-form shrink-0">
                @csrf
                <input type="hidden" name="product_id" value="{{ $product->id }}">
                <input type="hidden" name="amount" value="1">
                <button type="submit" class="btn-primary px-3 py-2" aria-label="Přidat {{ $product->name }} do košíku">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
                    <span class="hidden sm:inline">Přidat</span>
                </button>
            </form>
        </div>
    </div>
</article>
@include('partials.add-to-cart-js')

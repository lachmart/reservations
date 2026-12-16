@extends('layouts.app')

@section('title', config('seo.home.title'))
@section('meta_description', config('seo.home.meta_description'))
@push('schema')
<script type="application/ld+json">
{!! json_encode([
    '@@context' => 'https://schema.org',
    '@type' => 'FAQPage',
    'mainEntity' => collect(config('seo.faq'))->map(fn ($f) => [
        '@type' => 'Question',
        'name' => $f['q'],
        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']],
    ])->all(),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
</script>
@endpush

@section('full')
    {{-- Hero --}}
    <section class="relative overflow-hidden border-b border-line">
        <div class="wrap grid gap-10 py-14 sm:py-20 lg:grid-cols-12 lg:items-center">
            <div class="lg:col-span-7">
                <div class="kicker">Půjčovna zvuku a světel · Olomouc</div>
                <h1 class="mt-4 max-w-2xl text-display-xl font-extrabold text-ink">
                    Pronájem ozvučení a&nbsp;světel<br class="hidden sm:block"> pro vaši <span class="text-brand">akci</span><br class="hidden sm:block"> v&nbsp;Olomouci.
                </h1>
                <p class="mt-5 max-w-xl text-lg leading-relaxed text-muted">
                    Půjčujeme profesionální ozvučení, světla a pódiovou techniku na svatby, koncerty, plesy i firemní akce v Olomouci a okolí. Vyberte termín a rezervujte online, nebo nám pošlete poptávku a set sestavíme za vás.
                </p>

                <div class="mt-8 max-w-2xl">
                    @include('partials.term', ['variant' => 'hero', 'start' => session('cart.start_date'), 'end' => session('cart.end_date')])
                </div>

                <dl class="mt-10 flex flex-wrap gap-x-10 gap-y-4">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-faint">Položek k zapůjčení</dt>
                        <dd class="font-display text-2xl font-extrabold text-ink">{{ $productCount }}+</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-faint">Akce až pro</dt>
                        <dd class="font-display text-2xl font-extrabold text-ink">600 osob</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-faint">Rezervace</dt>
                        <dd class="font-display text-2xl font-extrabold text-ink">Online</dd>
                    </div>
                </dl>
            </div>

            <div class="lg:col-span-5">
                @php($heroProduct = $featured->first())
                @php($heroImg = $heroProduct ? $heroProduct->displayImageUrl() : null)
                @if($heroProduct)
                    <a href="{{ route('products.show', $heroProduct) }}" class="group relative mx-auto block max-w-md rounded-2xl border border-line bg-surface p-6 shadow-card transition-[transform,box-shadow] duration-200 ease-out-quart hover:-translate-y-0.5 hover:shadow-lift lg:ml-auto">
                        <div class="flex items-center justify-between">
                            <span class="badge-accent">Doporučujeme</span>
                            <span class="text-xs text-faint">Připraveno na scénu</span>
                        </div>
                        @if($heroImg)
                            <div class="media-tile my-6 overflow-hidden rounded-xl border border-line">
                                <img src="{{ $heroImg }}" alt="{{ $heroProduct->name }}" class="mx-auto h-56 w-full object-contain p-4 transition-transform duration-300 ease-out-quart group-hover:scale-[1.03]">
                            </div>
                        @else
                            <div class="my-6 grid h-56 place-items-center text-faint">Katalog techniky</div>
                        @endif
                        <div class="text-sm font-semibold uppercase tracking-wide text-faint">{{ optional($heroProduct->category)->name }}</div>
                        <div class="flex items-center justify-between gap-2">
                            <div class="font-display text-lg font-bold text-ink group-hover:text-accent-ink dark:group-hover:text-accent">{{ $heroProduct->name }}</div>
                            <span class="text-muted transition-transform group-hover:translate-x-0.5">→</span>
                        </div>
                    </a>
                @endif
            </div>
        </div>
    </section>

    {{-- Category tiles --}}
    <section class="wrap py-14">
        <div class="flex items-end justify-between">
            <h2 class="text-display-md font-extrabold text-ink">Co si u&nbsp;nás půjčíte</h2>
            <a href="{{ route('products.index') }}" class="hidden text-sm font-semibold text-accent-ink dark:text-accent hover:underline sm:inline">Celý katalog →</a>
        </div>
        {{-- With an odd number of sections the first one (Sety) is a wide tile, so the rows stay full. --}}
        @php($wideFirst = $categories->count() % 2 === 1)
        @php($cells = $categories->count() + ($wideFirst ? 1 : 0))
        <div @class(['mt-6 grid grid-cols-2 gap-4', 'lg:grid-cols-4' => $cells % 4 === 0, 'lg:grid-cols-3' => $cells % 4 !== 0])>
            @foreach($categories as $cat)
                @php($wide = $wideFirst && $loop->first)
                <a href="{{ route('products.index', ['category' => $cat->slug]) }}"
                   @class(['group relative flex flex-col overflow-hidden rounded-xl border border-line bg-surface transition-[box-shadow,transform] duration-200 ease-out-quart hover:-translate-y-0.5 hover:shadow-lift', 'col-span-2' => $wide])>
                    <div @class(['media-tile relative overflow-hidden border-b border-line', 'aspect-[5/2]' => $wide, 'aspect-[5/4]' => ! $wide])>
                        @php($imgs = $cat->sample_images ?? [])
                        @if(count($imgs) >= 3)
                            <div class="absolute inset-0 grid grid-cols-[3fr_2fr] grid-rows-2 gap-1 p-3 transition-transform duration-300 ease-out-quart group-hover:scale-[1.03]">
                                <img src="{{ $imgs[0] }}" alt="{{ $cat->name }}" loading="lazy" class="row-span-2 size-full min-h-0 object-contain p-1">
                                <img src="{{ $imgs[1] }}" alt="" loading="lazy" class="size-full min-h-0 object-contain p-1">
                                <img src="{{ $imgs[2] }}" alt="" loading="lazy" class="size-full min-h-0 object-contain p-1">
                            </div>
                        @elseif(count($imgs) === 2)
                            <div class="absolute inset-0 grid grid-cols-2 gap-1 p-4 transition-transform duration-300 ease-out-quart group-hover:scale-[1.03]">
                                <img src="{{ $imgs[0] }}" alt="{{ $cat->name }}" loading="lazy" class="size-full min-h-0 object-contain p-1">
                                <img src="{{ $imgs[1] }}" alt="" loading="lazy" class="size-full min-h-0 object-contain p-1">
                            </div>
                        @elseif(count($imgs) === 1)
                            <img src="{{ $imgs[0] }}" alt="{{ $cat->name }}" loading="lazy" class="absolute inset-0 size-full object-contain p-6 transition-transform duration-300 ease-out-quart group-hover:scale-105">
                        @else
                            @include('partials.product-placeholder', [
                                'kind' => match ($cat->slug) { 'sety' => 'package', 'zvuk' => 'speaker', 'svetla' => 'light', 'stage' => 'stand', 'distro' => 'power', 'pocitace' => 'laptop', default => 'generic' },
                                'size' => 'size-16',
                                'label' => $cat->name,
                            ])
                        @endif
                    </div>
                    <div class="flex items-center justify-between p-4">
                        <div>
                            <div class="font-display text-lg font-extrabold text-ink">{{ $cat->name }}</div>
                            <div class="text-sm text-muted">{{ $cat->available_count }} položek</div>
                        </div>
                        <span class="grid size-8 place-items-center rounded-full border border-line text-muted transition-colors group-hover:border-accent group-hover:text-accent-ink dark:group-hover:text-accent">→</span>
                    </div>
                </a>
            @endforeach
        </div>
    </section>

    {{-- Featured gear --}}
    @if($featured->count())
        <section class="border-y border-line" style="background:color-mix(in oklab, var(--ink) 3%, var(--paper))">
            <div class="wrap py-14">
                <div class="flex items-end justify-between">
                    <div>
                        <div class="kicker">Vybavení</div>
                        <h2 class="mt-2 text-display-md font-extrabold text-ink">Oblíbená technika</h2>
                    </div>
                    <a href="{{ route('products.index') }}" class="btn-secondary">Zobrazit vše</a>
                </div>
                <div class="mt-8 grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-4">
                    @foreach($featured as $product)
                        @include('partials.product-card', ['product' => $product])
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- How it works --}}
    <section class="wrap py-16">
        <h2 class="text-display-md font-extrabold text-ink">Rezervace ve třech krocích</h2>
        <div class="mt-8 grid gap-8 sm:grid-cols-3">
            @foreach([
                ['01', 'Vyberte termín', 'Zadejte datum od–do a uvidíte, co je na váš termín skladem.'],
                ['02', 'Sestavte set', 'Přidejte reproboxy, mikrofony, světla i kabeláž do košíku.'],
                ['03', 'Odešlete rezervaci', 'Vyplňte kontakt a my se vám ozveme s potvrzením a cenou.'],
            ] as [$n, $t, $d])
                <div>
                    <div class="font-display text-4xl font-extrabold text-brand">{{ $n }}</div>
                    <h3 class="mt-3 font-display text-xl font-bold text-ink">{{ $t }}</h3>
                    <p class="mt-2 max-w-xs leading-relaxed text-muted">{{ $d }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Events + area served: plain text that matches how people search --}}
    <section class="border-t border-line">
        <div class="wrap grid gap-10 py-16 lg:grid-cols-2">
            <div>
                <h2 class="text-display-md font-extrabold text-ink">Ozvučení a&nbsp;osvětlení na každou akci</h2>
                <p class="mt-4 max-w-xl leading-relaxed text-muted">
                    Ať chystáte svatbu, narozeninovou oslavu, ples, firemní večírek, koncert nebo festival, půjčíme vám techniku, která na akci opravdu stačí. Reproboxy, mixpulty, mikrofony, světla, výrobníky mlhy, truss i elektro rozvody máme skladem v Olomouci.
                </p>
                <ul class="mt-6 flex flex-wrap gap-2">
                    @foreach(['Svatby' => 'ozvuceni-svatby-olomouc', 'Oslavy a narozeniny' => null, 'Plesy' => null, 'Firemní akce' => 'ozvuceni-firemnich-akci-a-konferenci', 'Koncerty' => 'ozvuceni-kapely', 'Festivaly' => null, 'Divadlo' => null, 'Konference' => 'ozvuceni-firemnich-akci-a-konferenci'] as $event => $__link)
                        @if($__link)
                            <li><a href="{{ url($__link) }}" class="chip hover:text-ink">{{ $event }} →</a></li>
                        @else
                            <li class="chip">{{ $event }}</li>
                        @endif
                    @endforeach
                </ul>
                <p class="mt-6 text-sm text-muted">
                    Působíme v Olomouci a okolí: {{ implode(', ', array_slice(config('seo.area_served'), 1, -1)) }} a celý Olomoucký kraj.
                </p>
            </div>
            <div>
                <h2 class="text-display-md font-extrabold text-ink">Časté otázky</h2>
                <div class="mt-4 divide-y divide-line border-y border-line">
                    @foreach(config('seo.faq') as $faq)
                        <details class="group py-4">
                            <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-display font-bold text-ink">
                                {{ $faq['q'] }}
                                <span class="text-muted transition-transform group-open:rotate-45">+</span>
                            </summary>
                            <p class="mt-2 leading-relaxed text-muted">{{ $faq['a'] }}</p>
                            @isset($faq['link'])
                                <a href="{{ url($faq['link']['url']) }}" class="mt-2 inline-block text-sm font-semibold text-accent-ink hover:underline dark:text-accent">{{ $faq['link']['label'] }} →</a>
                            @endisset
                        </details>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    <div class="wrap pb-16">
        @include('partials.enquiry-form')
    </div>

    {{-- Contact CTA --}}
    @php($phone = config('contact.phone'))
    @php($phoneHref = preg_replace('/[^0-9+]/', '', $phone))
    @php($email = config('contact.email'))
    <section class="wrap pb-20">
        <div class="grid gap-8 rounded-2xl px-8 py-10 sm:px-10 lg:grid-cols-2 lg:items-center" style="background:var(--ink)">
            <div>
                <div class="kicker" style="color:var(--accent)">Poradíme vám</div>
                <h2 class="mt-3 font-display text-display-md font-extrabold" style="color:var(--paper)">Nevíte, co na akci potřebujete?</h2>
                <p class="mt-3 max-w-md leading-relaxed" style="color:color-mix(in oklab, var(--paper) 72%, transparent)">Zavolejte nebo napište — pomůžeme se sestavením ozvučení i osvětlení na míru vaší akci a prostoru.</p>
            </div>
            <div class="flex flex-col gap-3 sm:flex-row lg:justify-end">
                <a href="tel:{{ $phoneHref }}" class="group flex items-center gap-3 rounded-xl px-5 py-4 transition-colors" style="background:color-mix(in oklab, var(--paper) 10%, transparent)">
                    <span class="grid size-11 shrink-0 place-items-center rounded-full" style="background:var(--accent);color:var(--accent-ink)">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.9.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92Z"/></svg>
                    </span>
                    <span>
                        <span class="block text-xs font-semibold uppercase tracking-wide" style="color:color-mix(in oklab, var(--paper) 60%, transparent)">Zavolejte</span>
                        <span class="block whitespace-nowrap font-display text-lg font-bold" style="color:var(--paper)">{{ $phone }}</span>
                    </span>
                </a>
                <a href="mailto:{{ $email }}" class="group flex items-center gap-3 rounded-xl px-5 py-4 transition-colors" style="background:color-mix(in oklab, var(--paper) 10%, transparent)">
                    <span class="grid size-11 shrink-0 place-items-center rounded-full" style="background:var(--accent);color:var(--accent-ink)">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/></svg>
                    </span>
                    <span>
                        <span class="block text-xs font-semibold uppercase tracking-wide" style="color:color-mix(in oklab, var(--paper) 60%, transparent)">Napište</span>
                        <span class="block whitespace-nowrap font-display text-lg font-bold" style="color:var(--paper)">{{ $email }}</span>
                    </span>
                </a>
            </div>
        </div>
    </section>
@endsection

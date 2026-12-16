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
    {{-- Hero: a night stage seen from the sound desk. Dark in both themes. --}}
    <section class="relative isolate overflow-hidden" style="background:var(--stage);color:var(--stage-ink)">
        <div class="relative aspect-[16/10] w-full sm:aspect-[2/1] lg:absolute lg:inset-y-0 lg:right-0 lg:aspect-auto lg:w-[60%]">
            <img src="/images/akce/sal-1280.webp"
                 srcset="/images/akce/sal-800.webp 800w, /images/akce/sal-1280.webp 1279w"
                 sizes="(min-width: 1024px) 60vw, 100vw"
                 width="1279" height="963" fetchpriority="high"
                 alt="Zaplněný sál při koncertu, v popředí zvukařský pult a světla na pódiu"
                 class="absolute inset-0 size-full object-cover object-[50%_60%]">
            {{-- Fades the photo into the stage colour: down on phones, to the left on desktop. --}}
            <div class="absolute inset-0 lg:hidden" style="background:linear-gradient(to bottom, transparent 55%, var(--stage))"></div>
            <div class="absolute inset-0 hidden lg:block" style="background:linear-gradient(to right, var(--stage) 0%, color-mix(in oklab, var(--stage) 55%, transparent) 30%, transparent 62%)"></div>
        </div>

        <div class="wrap relative pb-12 pt-2 sm:pb-16 lg:pb-0 lg:pt-0">
            <div class="lg:flex lg:min-h-[min(38rem,calc(100svh-7.5rem))] lg:max-w-[34rem] lg:flex-col lg:justify-center lg:py-20 xl:max-w-[38rem]">
                <div class="kicker" style="color:var(--accent)">Půjčovna zvuku a světel · Olomouc</div>
                <h1 class="mt-4 text-[clamp(2.5rem,1.4rem+3.4vw,4.1rem)] font-extrabold leading-[0.98] tracking-[-0.02em]" style="color:var(--stage-ink)">
                    Pronájem ozvučení a&nbsp;světel pro vaši akci v&nbsp;Olomouci.
                </h1>
                <p class="mt-5 max-w-[34rem] text-lg leading-relaxed" style="color:var(--stage-muted)">
                    Reproboxy, mixpulty, mikrofony, světla i pódiovou techniku půjčujeme na svatby, koncerty, plesy i firemní akce. Vyberte techniku a termín a rezervujte online, nebo nám napište a sestavu navrhneme za vás.
                </p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('products.index') }}" class="btn-primary px-6 py-3 text-base">Prohlédnout katalog techniky →</a>
                    <a href="#poptavka" class="btn-stage px-6 py-3 text-base">Nezávazná poptávka</a>
                </div>
            </div>
        </div>

        {{-- Plain facts instead of big numbers. --}}
        <div class="relative border-t" style="border-color:var(--stage-line);background:color-mix(in oklab, var(--stage) 92%, black)">
            <ul class="wrap flex flex-wrap gap-x-8 gap-y-2 py-4 text-sm" style="color:var(--stage-muted)">
                <li><strong class="font-semibold" style="color:var(--stage-ink)">{{ $productCount }} položek</strong> skladem v Olomouci</li>
                <li>Akce až pro <strong class="font-semibold" style="color:var(--stage-ink)">600 lidí</strong></li>
                <li>Dovoz po Olomouci za <strong class="font-semibold" style="color:var(--stage-ink)">{{ number_format(config('contact.delivery_zones.olomouc.price'), 0, ',', ' ') }} Kč</strong></li>
                <li>Faktura na firmu</li>
            </ul>
        </div>
    </section>

    {{-- The landing pages, as big typographic rows rather than more cards. --}}
    <section class="wrap pb-6 pt-16 sm:pt-20">
        <div class="grid gap-10 lg:grid-cols-12">
            <div class="lg:col-span-4">
                <h2 class="text-display-lg font-extrabold text-ink">Na jakou akci?</h2>
                <p class="mt-4 max-w-sm leading-relaxed text-muted">Hotové sestavy, ceny a rady pro akce, na které půjčujeme nejčastěji.</p>
            </div>
            <ul class="grid gap-x-12 sm:grid-cols-2 lg:col-span-8">
                @foreach(config('landing.pages', []) as $__slug => $__page)
                    <li class="border-b border-line first:border-t sm:[&:nth-child(2)]:border-t">
                        <a href="{{ url($__slug) }}" class="group flex items-start justify-between gap-6 py-6">
                            <span>
                                <span class="block font-display text-2xl font-extrabold text-ink transition-colors group-hover:text-accent-ink dark:group-hover:text-accent sm:text-[1.7rem]">{{ $__page['kicker'] }}</span>
                                <span class="mt-2 block max-w-xs leading-relaxed text-muted">{{ $__page['teaser'] ?? '' }}</span>
                            </span>
                            <span class="mt-1 grid size-10 shrink-0 place-items-center rounded-full border border-line text-ink transition-[transform,border-color,background-color] duration-200 ease-out-quart group-hover:translate-x-1 group-hover:border-accent group-hover:bg-accent group-hover:text-accent-ink" aria-hidden="true">→</span>
                        </a>
                    </li>
                @endforeach
            </ul>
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
        @if($moreCategories->count())
            <p class="mt-6 flex flex-wrap items-baseline gap-x-6 gap-y-2 text-muted">
                <span class="text-sm font-semibold uppercase tracking-wide text-faint">Další technika</span>
                @foreach($moreCategories as $cat)
                    <a href="{{ route('products.index', ['category' => $cat->slug]) }}" class="font-display text-lg font-bold text-ink underline decoration-line decoration-2 underline-offset-4 transition-colors hover:decoration-accent">{{ $cat->name }} <span class="text-sm font-medium text-faint">{{ $cat->available_count }}</span></a>
                @endforeach
            </p>
        @endif
    </section>

    {{-- Ready-made sets: one per typical event --}}
    @if($sets->count())
        <section class="border-y border-line" style="background:color-mix(in oklab, var(--ink) 3%, var(--paper))">
            <div class="wrap py-16">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <h2 class="text-display-md font-extrabold text-ink">Hotové sety na akci</h2>
                        <p class="mt-2 max-w-xl text-muted">Cena je za den za celý set, se stativy a kabely. Co v setu je, najdete v detailu.</p>
                    </div>
                    <a href="{{ route('products.index', ['category' => 'sety']) }}" class="btn-secondary">Všechny sety</a>
                </div>
                <div class="mt-8 grid grid-cols-2 gap-4 lg:grid-cols-4">
                    @foreach($sets as $product)
                        @include('partials.product-card', ['product' => $product])
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- How it works, next to a stage lit by our moving heads --}}
    <section class="wrap py-16 sm:py-20">
        <div class="grid items-center gap-10 lg:grid-cols-12 lg:gap-16">
            <div class="relative aspect-[3/2] overflow-hidden rounded-xl lg:col-span-5" style="background:var(--stage)">
                <img src="/images/akce/svetla-800.webp"
                     srcset="/images/akce/svetla-800.webp 800w, /images/akce/svetla-1280.webp 1279w"
                     sizes="(min-width: 1024px) 40vw, 100vw"
                     width="1279" height="470" loading="lazy"
                     alt="Paprsky pohyblivých hlav nad pódiem"
                     class="absolute inset-0 size-full object-cover">
            </div>
            <div class="lg:col-span-7">
                <h2 class="text-display-md font-extrabold text-ink">Jak to probíhá</h2>
                <ol class="mt-6 divide-y divide-line border-y border-line">
                    @foreach([
                        ['Vyberte techniku a termín', 'Cena je za den. Zadejte termín a uvidíte, co je na něj volné.'],
                        ['Odešlete rezervaci, nebo poptávku', 'Ozveme se s potvrzením a cenou, obvykle ještě týž den. Nic se neplatí předem online.'],
                        ['Dovezeme, zapojíme, odvezeme', 'Dovoz po Olomouci stojí '.number_format(config('contact.delivery_zones.olomouc.price'), 0, ',', ' ').' Kč. Instalaci i zvukaře na celou akci naceníme zvlášť.'],
                    ] as $i => [$t, $d])
                        <li class="grid grid-cols-[3rem_1fr] gap-x-4 py-5 sm:grid-cols-[4rem_1fr]">
                            <span class="font-display text-2xl font-extrabold tabular-nums text-faint sm:text-3xl">{{ sprintf('%02d', $i + 1) }}</span>
                            <div>
                                <h3 class="font-display text-xl font-bold text-ink">{{ $t }}</h3>
                                <p class="mt-1 leading-relaxed text-muted">{{ $d }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>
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

    <div class="wrap pb-20">
        @include('partials.enquiry-form')
    </div>
@endsection

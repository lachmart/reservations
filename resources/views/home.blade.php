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
    {{-- Hero: a live band and dance floor. Dark in both themes. --}}
    <section class="relative isolate overflow-hidden" style="background:var(--stage);color:var(--stage-ink)">
        <div class="relative aspect-[16/10] w-full sm:aspect-[2/1] lg:absolute lg:inset-y-0 lg:right-0 lg:aspect-auto lg:w-[60%]">
            <img src="/images/akce/parket-1280.webp"
                 srcset="/images/akce/parket-800.webp 800w, /images/akce/parket-1280.webp 1280w"
                 sizes="(min-width: 1024px) 60vw, 100vw"
                 width="1280" height="964" fetchpriority="high"
                 alt="Tanečníci před kapelou v modrobílých paprscích pódiových světel"
                 class="absolute inset-0 size-full object-cover object-[50%_62%]">
            {{-- Fades the photo into the stage colour: down on phones, to the left on desktop. --}}
            <div class="absolute inset-0 lg:hidden" style="background:linear-gradient(to bottom, transparent 68%, var(--stage))"></div>
            <div class="absolute inset-0 hidden lg:block" style="background:linear-gradient(to right, var(--stage) 0%, color-mix(in oklab, var(--stage) 70%, transparent) 23%, transparent 48%)"></div>
        </div>

        <div class="wrap relative pb-12 pt-2 sm:pb-16 lg:pb-0 lg:pt-0">
            <div class="lg:flex lg:min-h-[min(34rem,calc(100svh-4rem))] lg:max-w-[34rem] lg:flex-col lg:justify-center lg:py-20 xl:max-w-[38rem]">
                <div class="kicker" style="color:var(--accent)">Olomouc a okolí</div>
                <h1 class="mt-4 text-[clamp(2.5rem,1.4rem+3.4vw,4.1rem)] font-extrabold leading-[0.98] tracking-[-0.02em]" style="color:var(--stage-ink)">
                    Pronájem ozvučení a&nbsp;světel
                </h1>
                <p class="mt-5 max-w-[34rem] text-lg leading-relaxed" style="color:var(--stage-muted)">
                    Techniku na svatbu, koncert nebo firemní akci si můžete půjčit samostatně. Zajistíme i dopravu, zapojení a obsluhu po celou dobu akce.
                </p>
                <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                    <a href="{{ route('products.index') }}" class="btn-primary px-6 py-3 text-base">Prohlédnout katalog techniky →</a>
                    <a href="#poptavka" class="btn-stage px-6 py-3 text-base">Poptat zajištění akce</a>
                </div>
            </div>
        </div>
    </section>

    {{-- The landing pages, as big typographic rows rather than more cards. --}}
    <section class="wrap pb-6 pt-16 sm:pt-20">
        <div class="grid gap-10 lg:grid-cols-12">
            <div class="lg:col-span-4">
                <h2 class="text-display-lg font-extrabold text-ink">Jak vybrat techniku</h2>
                <p class="mt-4 max-w-sm leading-relaxed text-muted">Doporučené sestavy, ceny a rady pro pořadatele.</p>
            </div>
            <ul class="grid gap-x-12 sm:grid-cols-2 lg:col-span-8">
                @foreach(config('landing.pages', []) as $__slug => $__page)
                    <li class="border-b border-line first:border-t sm:[&:nth-child(2)]:border-t sm:[&:last-child:nth-child(odd)]:col-span-2">
                        <a href="{{ url($__slug) }}" class="group flex items-start justify-between gap-6 py-6">
                            <span>
                                <span class="block font-display text-2xl font-extrabold text-ink transition-colors group-hover:text-accent-ink dark:group-hover:text-accent sm:text-[1.7rem]">{{ $__page['kicker'] }}</span>
                                <span class="mt-2 block leading-relaxed text-muted">{{ $__page['teaser'] ?? '' }}</span>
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

    <section id="reference" class="wrap scroll-mt-16 py-14 sm:py-16">
        <div class="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-3">
            <h2 class="text-display-md font-extrabold text-ink">Reference</h2>
            <a href="https://www.facebook.com/marakarental" class="font-semibold text-accent-ink underline decoration-1 underline-offset-4 hover:decoration-2 dark:text-accent">Další akce a fotky na Facebooku <span aria-hidden="true">↗</span></a>
        </div>
        <div class="mt-7 grid gap-x-10 gap-y-8 md:grid-cols-2 lg:gap-x-16">
            <article>
                <img src="/images/akce/mladec-800.webp"
                     srcset="/images/akce/mladec-800.webp 800w, /images/akce/mladec-1280.webp 1280w"
                     sizes="(min-width: 1280px) 576px, (min-width: 768px) 50vw, 100vw"
                     width="1280" height="965" loading="lazy"
                     alt="Kapela na venkovním pódiu v Mladči, barevné paprsky nad tanečníky"
                     class="aspect-[2/1] w-full rounded-xl object-cover object-[50%_30%]">
                <h3 class="mt-5 text-xl font-bold text-ink">Oslavy v Mladči</h3>
                <p class="mt-2 leading-relaxed text-muted">Každý rok zajišťujeme zvuk a světla pro oslavy v Mladči. Dne 25. července 2026 tu místní sbor dobrovolných hasičů oslavil 140 let od založení.</p>
            </article>
            <article>
                <img src="/images/akce/cimbalove-800.webp"
                     srcset="/images/akce/cimbalove-800.webp 800w, /images/akce/cimbalove-1280.webp 1280w"
                     sizes="(min-width: 1280px) 576px, (min-width: 768px) 50vw, 100vw"
                     width="1280" height="964" loading="lazy"
                     alt="Pódium s mikrofony a reproduktory připravené na festival Cimbálové"
                     class="aspect-[2/1] w-full rounded-xl object-cover object-[50%_35%]">
                <h3 class="mt-5 text-xl font-bold text-ink">Festival Cimbálové v Šumperku</h3>
                <p class="mt-2 leading-relaxed text-muted">Pro šumperský festival Cimbálové jsme opakovaně zajišťovali kompletní technickou produkci. Na fotografii je pódium připravené před vystoupením.</p>
            </article>
            @foreach([
                ['Městský ples ve Velké Bystřici', 'V lednu 2025 jsme už podruhé zajistili technickou produkci městského plesu.'],
                ['Skautský ples v Olomouci', 'Ve Slovanském domě jsme zajistili zvuk a světla pro kapelu S Band Kamila Stratila ml. i pro navazující večerní program.'],
                ['El Cachivache Quinteto v Olomouci', 'V Domě u parku jsme ozvučili a nasvítili večer argentinského tanga s kapelou z Buenos Aires.'],
                ['Olše Fest v Července', 'Pro první ročník festivalu jsme zajistili osvětlení pódia.'],
                ['Velká cena Mohelnice Truck Trial', 'Při závodech nákladních aut v terénu jsme opakovaně ozvučili celý areál Mohelnických lomů.'],
                ['100 let SK Loštice', 'Při oslavách stého výročí založení fotbalového klubu jsme pomohli s technickým zajištěním večerního kulturního programu.'],
                ['ZUŠ Open v Mohelnici', 'Pro mohelnickou část festivalu ZUŠ Open jsme dodali zvukovou techniku.'],
                ['SOŠka v Litovli', 'V areálu Střední odborné školy Litovel jsme ozvučili vystoupení pěti interpretů.'],
            ] as [$event, $work])
                <article class="border-t border-line pt-5">
                    <h3 class="text-xl font-bold text-ink">{{ $event }}</h3>
                    <p class="mt-2 leading-relaxed text-muted">{{ $work }}</p>
                </article>
            @endforeach
        </div>
        <div class="mt-8 border-t border-line pt-5">
            <h3 class="text-xl font-bold text-ink">Spolupráce s GroundSoundem</h3>
            <p class="mt-2 max-w-3xl leading-relaxed text-muted">Naši technici pomáhají GroundSoundu s technickým zajištěním olomouckých akcí. Patří mezi ně Olomoucký majáles, Academia Film Olomouc (AFO), Vánoční náplavka a Led&amp;Fest Tržnice.</p>
        </div>
    </section>

    {{-- How it works --}}
    <section class="border-t border-line">
        <div class="wrap grid items-center gap-10 py-14 lg:grid-cols-12 lg:gap-16">
            <div class="lg:col-span-6">
                <img src="/images/akce/podium-800.webp"
                     srcset="/images/akce/podium-800.webp 800w, /images/akce/podium-1280.webp 1279w"
                     sizes="(min-width: 1280px) 576px, (min-width: 1024px) 50vw, 100vw"
                     width="1279" height="512" loading="lazy"
                     alt="Kapela na pódiu v paprscích pohyblivých hlav"
                     class="w-full rounded-xl">
            </div>
            <div class="lg:col-span-6">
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

    <section class="border-t border-line">
        <div class="wrap grid gap-10 py-16 lg:grid-cols-2">
            <div id="o-nas" class="scroll-mt-24">
                <h2 class="text-display-md font-extrabold text-ink">O nás</h2>
                <p class="mt-4 max-w-xl leading-relaxed text-muted">
                    Za půjčovnou Maraka rental stojíme tři – Martin, Radim a Kamil. Začínali jsme na tanečních zábavách po celém Konicku, kam jsme jezdili s kapelami Za 3 kačky a Detox Rock.
                </p>
                <p class="mt-4 max-w-xl leading-relaxed text-muted">
                    Postupně přibyly městské plesy, koncerty, festivaly a sportovní závody. Za ta léta jsme se postarali také o řadu soukromých akcí, od rodinných oslav po svatby.
                </p>
                <p class="mt-6 text-sm text-muted">
                    Dnes v Olomouci provozujeme vlastní půjčovnu a s technikou vyjíždíme do celého kraje.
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

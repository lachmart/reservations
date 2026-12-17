@extends('layouts.app')

@section('title', config('seo.home.title'))
@section('meta_description', config('seo.home.meta_description'))
@push('schema')
<script type="application/ld+json">
{!! json_encode([
    '@@context' => 'https://schema.org',
    '@type' => 'FAQPage',
    'mainEntity' => collect($faq)->map(fn ($f) => [
        '@type' => 'Question',
        'name' => $f['q'],
        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']],
    ])->all(),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
</script>
@endpush

@section('full')
    {{-- Hero: our crew at the sound and light desks during a live gig, the
         band and crowd beyond. Dark in both themes. --}}
    <section class="relative isolate overflow-hidden" style="background:var(--stage);color:var(--stage-ink)">
        <div class="relative aspect-[16/10] w-full sm:aspect-[2/1] lg:absolute lg:inset-y-0 lg:right-0 lg:aspect-auto lg:w-[60%]">
            <img src="/images/akce/mixpult-1280.webp"
                 srcset="/images/akce/mixpult-800.webp 800w, /images/akce/mixpult-1280.webp 1280w"
                 sizes="(min-width: 1024px) 60vw, 100vw"
                 width="1280" height="960" fetchpriority="high"
                 alt="Zvukař a osvětlovač u mixážních pultů během koncertu, před nimi publikum a kapela v modrých paprscích světel"
                 class="absolute inset-0 size-full object-cover object-[50%_45%]">
            {{-- Fades the photo into the stage colour: down on phones, to the left on desktop. --}}
            <div class="absolute inset-0 lg:hidden" style="background:linear-gradient(to bottom, transparent 68%, var(--stage))"></div>
            <div class="absolute inset-0 hidden lg:block" style="background:linear-gradient(to right, var(--stage) 0%, color-mix(in oklab, var(--stage) 70%, transparent) 23%, transparent 48%)"></div>
        </div>

        <div class="wrap relative pb-12 pt-2 sm:pb-16 lg:pb-0 lg:pt-0">
            <div class="lg:flex lg:min-h-[min(34rem,calc(100svh-4rem))] lg:max-w-[34rem] lg:flex-col lg:justify-center lg:py-20 xl:max-w-[38rem]">
                <div class="kicker" style="color:var(--accent)">Půjčovna zvuku a světel</div>
                <h1 class="mt-4 text-[clamp(2.5rem,1.4rem+3.4vw,4.1rem)] font-extrabold leading-[0.98] tracking-[-0.02em]" style="color:var(--stage-ink)">
                    Pronájem ozvučení a&nbsp;světel v&nbsp;Olomouci
                </h1>
                <p class="mt-5 max-w-[34rem] text-lg leading-relaxed" style="color:var(--stage-muted)">
                    Techniku vám při předání ukážeme a&nbsp;vysvětlíme zapojení. Pokud chcete nechat zvuk a&nbsp;světla na nás, přivezeme vybavení a&nbsp;postaráme se o&nbsp;obsluhu po celou akci.
                </p>
                <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                    <a href="{{ route('products.index') }}" class="btn-primary px-6 py-3 text-base">Prohlédnout katalog techniky →</a>
                    <a href="#poptavka" class="btn-stage px-6 py-3 text-base">Poptat zajištění akce</a>
                </div>
            </div>
        </div>
    </section>

    {{-- "Co chystáte?": six event pages as a line-up poster, the names in the
         display face with green slashes between them (one per line on phones,
         no slashes). Each name stays whole on its line, and the order pairs a
         short name with a long one so the three lines come out about as long
         (measured in the browser with the fonts loaded). Only these six: the
         speaker page is linked from the Zvuk category and the footer, which
         lists every page in config order. The faint underline says they are
         links, as in "Další technika" below. --}}
    @php
        $__landing = config('landing.pages', []);
        $__lineup = collect(['ozvuceni-svatby-olomouc', 'ozvuceni-plesu', 'ozvuceni-sportovnich-akci', 'ozvuceni-oslav-a-vecirku', 'ozvuceni-firemnich-akci-a-konferenci', 'ozvuceni-kapely'])
            ->filter(fn ($slug) => isset($__landing[$slug]))
            ->mapWithKeys(fn ($slug) => [$slug => $__landing[$slug]]);
    @endphp
    <section class="wrap pb-6 pt-16 sm:pt-20">
        <h2 class="kicker font-sans">Co chystáte?</h2>
        <ul class="mt-5 space-y-2 font-display text-[1.9rem] sm:text-[clamp(2.1rem,1.25rem+2.9vw,3.6rem)] font-extrabold leading-[1.08] tracking-[-0.02em] text-ink sm:space-y-0 sm:leading-[1.14]">
            @foreach($__lineup as $__slug => $__page)
                <li class="sm:inline sm:whitespace-nowrap"><a href="{{ url($__slug) }}" class="underline decoration-line decoration-2 underline-offset-[0.12em] transition-colors hover:text-accent-ink hover:decoration-accent dark:hover:text-accent">{{ \App\Support\Czech::nbsp($__page['kicker']) }}</a>@unless($loop->last)<span class="hidden text-accent sm:inline" aria-hidden="true">&nbsp;/</span>@endunless</li>
            @endforeach
        </ul>
        <p class="mt-6 max-w-xl leading-relaxed text-muted">Doporučené sestavy, ceny a rady pro pořadatele.</p>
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
                        {{-- Sety show one set, not a collage of sets that all look alike. --}}
                        @php($imgs = $cat->slug === 'sety' ? array_slice($cat->sample_images ?? [], 0, 1) : ($cat->sample_images ?? []))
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
                            <div class="text-sm text-muted">{{ \App\Support\Czech::plural((int) $cat->available_count, 'položka', 'položky', 'položek') }}</div>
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
                        <p class="mt-2 max-w-xl text-muted">Cena je za den akce za celý set, se stativy a kabely. Ceny jsou konečné, nejsme plátci DPH.</p>
                    </div>
                    <a href="{{ route('products.index', ['category' => 'sety']) }}" class="btn-secondary">Všechny sety</a>
                </div>
                <div class="mt-8 grid grid-cols-2 gap-4 lg:grid-cols-4">
                    @foreach($sets as $product)
                        @include('partials.home-set', ['product' => $product])
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section id="reference" class="wrap grid scroll-mt-16 gap-x-16 gap-y-8 py-14 sm:py-16 lg:grid-cols-[1fr_2fr] lg:grid-rows-[auto_1fr] lg:items-start">
        <div>
            <h2 class="text-display-lg font-extrabold text-ink">Vybrané reference</h2>
            <p class="mt-4 max-w-xl leading-relaxed text-muted">Vedle těchto veřejných akcí zajišťujeme zvuk a světla také na svatbách, rodinných oslavách a firemních večírcích.</p>
            <a href="https://www.facebook.com/marakarental" class="mt-4 inline-block font-semibold text-accent-ink underline underline-offset-4 hover:decoration-2 dark:text-accent">Další ukázky naší práce na Facebooku <span aria-hidden="true">↗</span></a>
        </div>
        <ul class="divide-y divide-line border-y border-line lg:col-start-2 lg:row-span-2 lg:row-start-1">
            @foreach([
                ['Velká cena Mohelnice Truck Trial', 'Ozvučení celého areálu Mohelnických lomů'],
                ['Oslavy v Mladči', 'Každoroční ozvučení a osvětlení, v roce 2026 při 140. výročí založení SDH'],
                ['Olše Fest v Července', 'Osvětlení pódia na prvním ročníku festivalu'],
                ['El Cachivache Quinteto', 'Zvuk a světla pro večer argentinského tanga v olomouckém Domě u parku'],
                ['Festival Cimbálové v Šumperku', 'Kompletní technická produkce několika ročníků'],
                ['Městský ples ve Velké Bystřici', 'Technická produkce dvou ročníků plesu'],
                ['Skautský ples v Olomouci', 'Zvuk a světla pro S Band a navazující program ve Slovanském domě'],
                ['100 let SK Loštice', 'Spolupráce na technickém zajištění večerního programu'],
                ['ZUŠ Open v Mohelnici', 'Zvuková technika pro festival'],
                ['SOŠka v Litovli', 'Ozvučení pěti interpretů v areálu školy'],
            ] as [$event, $work])
                <li class="grid gap-x-6 gap-y-1 py-4 sm:grid-cols-[5fr_6fr] sm:items-baseline">
                    <span class="font-display text-lg font-bold leading-tight text-ink">{{ $event }}</span>
                    <span class="leading-snug text-muted">{{ $work }}</span>
                </li>
            @endforeach
        </ul>
        <div class="lg:col-start-1 lg:row-start-2">
            <h3 class="text-xl font-bold text-ink">Spolupráce s GroundSoundem</h3>
            <p class="mt-2 max-w-xl leading-relaxed text-muted">Pomáháme GroundSoundu s technickým zajištěním akcí v Olomouci. Patří mezi ně Olomoucký majáles, Academia Film Olomouc (AFO), Vánoční náplavka a Led&amp;Fest Tržnice.</p>
        </div>
    </section>

    {{-- How it works --}}
    <section class="border-t border-line">
        {{-- Two columns, not 12: eleven 4rem gaps overflowed with a larger text size. --}}
        <div class="wrap grid items-center gap-10 py-14 lg:grid-cols-2 lg:gap-16">
            <div>
                <img src="/images/akce/svetla-800.webp"
                     srcset="/images/akce/svetla-800.webp 800w, /images/akce/svetla-1280.webp 1280w"
                     sizes="(min-width: 1280px) 576px, (min-width: 1024px) 50vw, 100vw"
                     width="1280" height="960" loading="lazy"
                     alt="Pódium s trusy, pohyblivými hlavami a LED lištami v teplých paprscích světel"
                     class="w-full rounded-xl">
            </div>
            <div>
                <h2 class="text-display-md font-extrabold text-ink">Jak to probíhá</h2>
                <ol class="mt-6 divide-y divide-line border-y border-line">
                    @foreach([
                        ['Vyberte techniku a dny akce', 'Platíte za dny akce, sobotní oslava je jeden den. Zadejte termín a uvidíte, co je volné. Online rezervujete od zítřka, na dnešek nám zavolejte.'],
                        ['Domluvíme předání', 'Ozveme se s potvrzením, obvykle ještě týž den, a domluvíme, kdy si techniku v Olomouci vyzvednete a vrátíte. Předání neúčtujeme. Na přání techniku dovezeme, po Olomouci za '.\App\Support\PriceText::czk(config('contact.delivery_zones.olomouc.price')).'. Předem se nic neplatí.'],
                        ['Ukážeme zapojení a jsme na telefonu', 'Při předání vám techniku ukážeme a vysvětlíme zapojení. Když během akce něco nehraje, zavolejte nám. Instalaci i zvukaře na celou akci naceníme zvlášť.'],
                    ] as $i => [$t, $d])
                        <li class="grid grid-cols-[3rem_1fr] gap-x-4 py-5 sm:grid-cols-[4rem_1fr]">
                            <span class="font-display text-2xl font-extrabold tabular-nums text-faint sm:text-3xl">{{ sprintf('%02d', $i + 1) }}</span>
                            <div>
                                <h3 class="font-display text-xl font-bold text-ink">{{ $t }}</h3>
                                <p class="mt-1 leading-relaxed text-muted">{{ $d }}</p>
                                @if($loop->last && $manuals->isNotEmpty())
                                    <p class="mt-2 text-sm leading-relaxed text-muted">Návody v češtině máme k:
                                        @foreach($manuals as $__m)<a href="{{ route('products.show', $__m) }}" class="font-semibold text-accent-ink underline underline-offset-2 dark:text-accent">{{ $__m->name }}</a>{{ $loop->last ? '.' : ', ' }}@endforeach
                                    </p>
                                @endif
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
                    Jsme Martin, Radim a&nbsp;Kamil. Začínali jsme v&nbsp;roce 2016 na tanečních zábavách po Konicku, kam jsme jezdili s&nbsp;kapelami Za 3 kačky, Detox Rock a&nbsp;No Idea.
                </p>
                <p class="mt-4 max-w-xl leading-relaxed text-muted">
                    Postupně jsme přibrali městské plesy, koncerty, festivaly, sportovní akce a&nbsp;závody. Za ta léta jsme se postarali také o&nbsp;řadu soukromých akcí, od rodinných oslav po svatby.
                </p>
                <p class="mt-6 text-sm text-muted">
                    Dnes v&nbsp;Olomouci provozujeme vlastní půjčovnu. Techniku vám předáme a&nbsp;ukážeme, a&nbsp;když budete chtít, přivezeme ji a&nbsp;postaráme se o&nbsp;ni.
                </p>
            </div>
            <div>
                <h2 class="text-display-md font-extrabold text-ink">Časté otázky</h2>
                <div class="mt-4 divide-y divide-line border-y border-line">
                    @foreach($faq as $__faq)
                        <details class="group py-4">
                            <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-display font-bold text-ink">
                                {{ $__faq['q'] }}
                                <span class="text-muted transition-transform group-open:rotate-45">+</span>
                            </summary>
                            <p class="mt-2 leading-relaxed text-muted">{{ $__faq['a'] }}</p>
                            @isset($__faq['link'])
                                <a href="{{ url($__faq['link']['url']) }}" class="mt-2 inline-block text-sm font-semibold text-accent-ink hover:underline dark:text-accent">{{ $__faq['link']['label'] }} →</a>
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

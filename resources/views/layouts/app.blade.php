<!DOCTYPE html>
{{-- The public site is Czech only; don't follow APP_LOCALE (en on the server). --}}
<html lang="cs" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#f8fbfa" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#0e1715" media="(prefers-color-scheme: dark)">
    <link rel="icon" href="/favicon.ico" sizes="48x48">
    <link rel="icon" type="image/png" sizes="32x32" href="/images/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/images/favicon-16x16.png">
    <link rel="apple-touch-icon" href="/images/apple-touch-icon.png">
    <link rel="manifest" href="/site.webmanifest">
    {{-- Machine-readable entry points for AI assistants and agents --}}
    <link rel="alternate" type="text/plain" href="/llms.txt" title="llms.txt">
    <link rel="service-desc" type="application/json" href="{{ url('/mcp/server-card.json') }}" title="MCP server card">
    @php
        // @section('title', $value) escapes the value already; decode it so the
        // {{ }} below doesn't escape it twice ("Allen&amp;amp;Heath").
        $seoTitle = html_entity_decode(trim($__env->yieldContent('title')), ENT_QUOTES | ENT_HTML5, 'UTF-8') ?: 'Maraka rental — půjčovna ozvučení a světel Olomouc';
        $seoDesc = html_entity_decode(trim($__env->yieldContent('meta_description')), ENT_QUOTES | ENT_HTML5, 'UTF-8') ?: 'Půjčovna profesionální zvukové a světelné techniky pro akce až do 600 osob v Olomouci a okolí. Vyberte termín, sestavte si vybavení a rezervujte online.';
        // Same for the canonical URL: "?category=zvuk&page=2" must not come out as "&amp;amp;".
        $seoCanonical = html_entity_decode(trim($__env->yieldContent('canonical')), ENT_QUOTES | ENT_HTML5, 'UTF-8') ?: request()->url();
        $seoImage = trim($__env->yieldContent('og_image'));
        $seoType = trim($__env->yieldContent('og_type')) ?: 'website';
    @endphp
    <title>{{ $seoTitle }}</title>
    <meta name="description" content="{{ $seoDesc }}">
    <link rel="canonical" href="{{ $seoCanonical }}">
    @hasSection('robots')<meta name="robots" content="@yield('robots')">@endif

    {{-- Open Graph / social sharing --}}
    <meta property="og:site_name" content="Maraka rental">
    <meta property="og:locale" content="cs_CZ">
    <meta property="og:type" content="{{ $seoType }}">
    <meta property="og:title" content="{{ $seoTitle }}">
    <meta property="og:description" content="{{ $seoDesc }}">
    <meta property="og:url" content="{{ $seoCanonical }}">
    @if($seoImage)
        <meta property="og:image" content="{{ $seoImage }}">
        <meta name="twitter:card" content="summary_large_image">
    @else
        <meta name="twitter:card" content="summary">
    @endif
    <meta name="twitter:title" content="{{ $seoTitle }}">
    <meta name="twitter:description" content="{{ $seoDesc }}">
    @if($seoImage)<meta name="twitter:image" content="{{ $seoImage }}">@endif
    @hasSection('gsc_verification')<meta name="google-site-verification" content="@yield('gsc_verification')">@endif

    {{-- LocalBusiness structured data (sitewide) --}}
    @php
        $bizPhone = preg_replace('/[^0-9+]/', '', config('contact.phone'));
    @endphp
    <script type="application/ld+json">
    {!! json_encode([
        '@@context' => 'https://schema.org',
        '@type' => 'LocalBusiness',
        '@id' => config('app.url').'/#business',
        'name' => 'Maraka rental',
        'description' => 'Půjčovna profesionální zvukové a světelné techniky pro akce až do 600 osob.',
        'url' => config('app.url'),
        'telephone' => $bizPhone,
        'email' => config('contact.email'),
        'priceRange' => '$$',
        'founder' => ['@type' => 'Person', 'name' => config('contact.name')],
        'identifier' => ['@type' => 'PropertyValue', 'name' => 'IČO', 'value' => config('contact.ico')],
        'address' => [
            '@type' => 'PostalAddress',
            'streetAddress' => 'Černá cesta 96/31',
            'addressLocality' => 'Olomouc',
            'postalCode' => '779 00',
            'addressCountry' => 'CZ',
        ],
        'areaServed' => collect(config('seo.area_served'))->map(fn ($place) => [
            '@type' => str_contains($place, 'kraj') ? 'AdministrativeArea' : 'City',
            'name' => $place,
        ])->all(),
        'knowsAbout' => ['pronájem ozvučení', 'pronájem osvětlení', 'pronájem světel', 'ozvučení svateb', 'ozvučení koncertů', 'pódiová technika'],
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
    </script>
    @stack('schema')

    {{-- crossorigin: the font CSS is then fetched with CORS (Google sends
         Access-Control-Allow-Origin: *), so scripts may read its rules.
         flatpickr reads cssRules of the first stylesheet outside a try when
         it centres the calendar on narrow phones (~320 px), and a no-CORS
         cross-origin sheet threw "SecurityError: Cannot access rules". --}}
    <link rel="preconnect" href="https://fonts.googleapis.com" crossorigin>
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@87.5,500..800&family=Hanken+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet" crossorigin>
    @vite(['resources/css/app.css','resources/js/app.js'])

    <script>
        (function () {
            const stored = localStorage.getItem('theme');
            const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            if (stored === 'dark' || (!stored && prefersDark)) document.documentElement.classList.add('dark');
        })();
        function toggleTheme() {
            const isDark = document.documentElement.classList.toggle('dark');
            localStorage.setItem('theme', isDark ? 'dark' : 'light');
        }
    </script>
    <script>
        (function () {
            if (window.axios) return;
            const s = document.createElement('script');
            s.src = 'https://cdn.jsdelivr.net/npm/axios@1.7.7/dist/axios.min.js';
            s.async = true;
            s.onload = function () {
                const token = document.head.querySelector('meta[name="csrf-token"]');
                if (window.axios) {
                    window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
                    if (token) window.axios.defaults.headers.common['X-CSRF-TOKEN'] = token.content;
                }
            };
            document.head.appendChild(s);
        })();
        window.showToast = function (message, isError = false) {
            let box = document.getElementById('toast-box');
            if (!box) {
                box = document.createElement('div');
                box.id = 'toast-box';
                // Below the sticky header and click-through, so it never covers the cart button.
                box.style.cssText = 'position:fixed;top:4.75rem;right:1rem;left:auto;max-width:calc(100vw - 2rem);z-index:9999;display:flex;flex-direction:column;gap:.5rem;pointer-events:none';
                document.body.appendChild(box);
            }
            const t = document.createElement('div');
            t.textContent = message;
            t.style.cssText = 'border-radius:.6rem;padding:.7rem 1rem;font-size:.875rem;font-weight:600;box-shadow:0 10px 30px -12px rgba(0,0,0,.4);color:var(--accent-ink);' +
                'background:' + (isError ? 'oklch(0.72 0.15 30)' : 'var(--accent)') + ';transform:translateY(-6px);opacity:0;transition:all .25s cubic-bezier(0.25,1,0.5,1)';
            box.appendChild(t);
            requestAnimationFrame(() => { t.style.transform = 'translateY(0)'; t.style.opacity = '1'; });
            setTimeout(() => { t.style.opacity = '0'; t.style.transform = 'translateY(-6px)'; setTimeout(() => t.remove(), 250); }, 2800);
        };
    </script>
</head>
<body class="flex min-h-full flex-col">
    <header class="sticky top-0 z-40 border-b border-line bg-paper/95 backdrop-blur" style="background:color-mix(in oklab, var(--paper) 88%, transparent)">
        {{-- What the header shows follows its own width in rem (the hdr-* classes
             in app.css), so a larger text size switches it to the compact form
             instead of pushing the buttons past the edge. At the extreme (a narrow
             phone with very large text) the links wrap under the logo. --}}
        <div class="site-header wrap flex min-h-16 flex-wrap items-center justify-between gap-x-2">
            <a href="/" class="flex shrink-0 items-center" aria-label="Maraka rental – domů">
                <img src="/images/logo.png" alt="Maraka rental" width="569" height="128" class="hdr-logo dark:hidden">
                <img src="/images/logo-dark.png" alt="Maraka rental" width="569" height="128" class="hdr-logo hidden dark:block">
            </a>
            <nav class="flex flex-wrap items-center justify-end gap-1 self-stretch">
                <a href="/" class="nav-link hdr-md">Domů</a>
                <div class="flex items-center self-stretch" data-mega-trigger>
                    <a href="{{ route('products.index') }}" @class(['nav-link', 'pr-1' => $__menu->isNotEmpty()])>Technika</a>
                    @if($__menu->isNotEmpty())
                        <button type="button" class="nav-link px-1.5" aria-expanded="false" aria-controls="mega-menu" data-mega-toggle>
                            <span class="sr-only">Kategorie techniky</span>
                            <svg class="size-4 transition-transform duration-200" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                        </button>
                    @endif
                </div>
                <a href="{{ route('home') }}#reference" class="nav-link hdr-lg">Reference</a>
                <a href="{{ route('home') }}#o-nas" class="nav-link hdr-lg">O nás</a>
                {{-- To the page's own enquiry form when it has one (it sets the section), else the homepage's. --}}
                <a href="{{ View::hasSection('enquiry_form') ? '' : route('home') }}#poptavka" class="nav-link hdr-sm">Poptávka</a>
                <a href="tel:{{ preg_replace('/[^0-9+]/', '', config('contact.phone')) }}" class="btn-primary px-3 py-2 sm:ml-1 sm:px-4" aria-label="Zavolat {{ config('contact.phone') }}">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.9.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92Z"/></svg>
                    <span class="hdr-lg">{{ config('contact.phone') }}</span>
                    <span class="hdr-sm-only">Zavolat</span>
                </a>
                @php($__cart = session('cart', []))
                @php($__cartCount = \App\Support\CartCount::of((array) $__cart))
                <a href="{{ route('cart.index') }}" id="nav-cart-link" class="btn-secondary px-3 py-2 sm:ml-1 sm:px-4" aria-label="Košík{{ $__cartCount > 0 ? ' ('.\App\Support\Czech::plural($__cartCount, 'položka', 'položky', 'položek').')' : '' }}">
                    <svg class="size-4" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
                    <span class="hdr-sm">Košík</span>
                    <span data-cart-count aria-hidden="true" class="inline-flex min-w-5 items-center justify-center rounded-full bg-accent px-1.5 text-xs font-bold text-accent-ink {{ $__cartCount > 0 ? '' : 'hidden' }}">{{ $__cartCount }}</span>
                </a>
                {{-- One place that shows a new cart count: the badge, and the link's
                     label for screen readers ("Košík (3 položky)"). --}}
                <script>
                    window.setCartCount = function (count) {
                        var n = Math.max(0, parseInt(count, 10) || 0);
                        var link = document.getElementById('nav-cart-link');
                        if (!link) return;
                        var badge = link.querySelector('[data-cart-count]');
                        if (badge) { badge.textContent = String(n); badge.classList.toggle('hidden', n === 0); }
                        var word = n === 1 ? 'položka' : (n >= 2 && n <= 4 ? 'položky' : 'položek');
                        link.setAttribute('aria-label', n > 0 ? 'Košík (' + n + ' ' + word + ')' : 'Košík');
                    };
                </script>
            </nav>
        </div>

        {{-- Category menu: the sets, then sections with their subcategories, then the rest --}}
        @if($__menu->isNotEmpty())
            @php($__sety = $__sets->isNotEmpty() ? $__menu->firstWhere('slug', 'sety') : null)
            @php($__withSubs = $__menu->filter(fn ($s) => $s->children->isNotEmpty()))
            @php($__plain = $__menu->filter(fn ($s) => $s->children->isEmpty() && $s !== $__sety))
            @php($__cols = ($__sety ? 1 : 0) + $__withSubs->sum(fn ($s) => $s->children->count() > 6 ? 2 : 1) + ($__plain->isNotEmpty() ? 1 : 0))
            <div id="mega-menu" class="absolute inset-x-0 top-full hidden max-h-[calc(100dvh-4rem)] overflow-y-auto border-b border-line bg-paper shadow-lift" data-mega>
                <div @class(['wrap grid grid-cols-2 gap-x-8 gap-y-6 py-6 md:grid-cols-4', 'lg:grid-cols-5' => $__cols >= 5])>
                    @if($__sety)
                        <div>
                            <a href="{{ route('products.index', ['category' => $__sety->slug]) }}" class="font-display text-base font-extrabold text-ink hover:text-accent-ink dark:hover:text-accent">{{ $__sety->name }}</a>
                            <ul class="mt-2 space-y-1">
                                @foreach($__sets as $__p)
                                    <li>
                                        <a href="{{ route('products.show', $__p) }}" class="flex items-baseline justify-between gap-3 py-0.5 text-sm text-muted hover:text-ink">
                                            <span>{{ \Illuminate\Support\Str::of($__p->name)->before(' (')->replaceStart('Set ', '') }}</span>
                                            <span class="shrink-0 tabular-nums text-faint">{{ number_format((float) $__p->price_per_day, 0, ',', ' ') }} Kč</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    @foreach($__withSubs as $__s)
                        @php($__wide = $__s->children->count() > 6)
                        <div @class(['md:col-span-2' => $__wide])>
                            <a href="{{ route('products.index', ['category' => $__s->slug]) }}" class="font-display text-base font-extrabold text-ink hover:text-accent-ink dark:hover:text-accent">{{ $__s->name }}</a>
                            <ul @class(['mt-2 space-y-1', 'md:columns-2 md:gap-x-8' => $__wide])>
                                @foreach($__s->children as $__c)
                                    <li><a href="{{ route('products.index', ['category' => $__c->slug]) }}" class="block py-0.5 text-sm text-muted hover:text-ink">{{ $__c->name }}</a></li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                    @if($__plain->isNotEmpty())
                        <div>
                            <div class="text-xs font-semibold uppercase tracking-wide text-faint">{{ $__withSubs->isNotEmpty() ? 'Další' : 'Kategorie' }}</div>
                            <ul class="mt-2 space-y-1.5">
                                @foreach($__plain as $__s)
                                    <li><a href="{{ route('products.index', ['category' => $__s->slug]) }}" class="font-display text-base font-extrabold text-ink hover:text-accent-ink dark:hover:text-accent">{{ $__s->name }}</a></li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
                <div class="wrap border-t border-line py-3">
                    <a href="{{ route('products.index') }}" class="text-sm font-semibold text-accent-ink dark:text-accent hover:underline">Celý katalog →</a>
                </div>
            </div>
            <script>
                (function () {
                    const panel = document.getElementById('mega-menu');
                    const trigger = document.querySelector('[data-mega-trigger]');
                    const toggle = document.querySelector('[data-mega-toggle]');
                    if (!panel || !trigger || !toggle) return;
                    let closeTimer = null;
                    let hoverOpenedAt = 0;
                    const isOpen = () => !panel.classList.contains('hidden');
                    function setOpen(open) {
                        clearTimeout(closeTimer);
                        panel.classList.toggle('hidden', !open);
                        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                        toggle.querySelector('svg').classList.toggle('rotate-180', open);
                    }
                    const focusables = () => Array.from(panel.querySelectorAll('a[href], button:not([disabled])'));
                    toggle.addEventListener('click', function (e) {
                        // The hover that led to this click already opened it: keep it open.
                        if (isOpen() && Date.now() - hoverOpenedAt < 700) return;
                        setOpen(!isOpen());
                        // Opened from the keyboard (no pointer position): the panel sits
                        // after the cart in the page, so take focus into it right away.
                        if (isOpen() && e.detail === 0) { const first = focusables()[0]; if (first) first.focus(); }
                    });
                    // Tab from the toggle goes into the open panel; out of its last link
                    // on to the nav item after "Technika", and Shift+Tab back to the toggle.
                    toggle.addEventListener('keydown', function (e) {
                        if (e.key === 'Tab' && !e.shiftKey && isOpen()) { const first = focusables()[0]; if (first) { e.preventDefault(); first.focus(); } }
                    });
                    panel.addEventListener('keydown', function (e) {
                        if (e.key !== 'Tab') return;
                        const items = focusables();
                        if (e.shiftKey && document.activeElement === items[0]) { e.preventDefault(); toggle.focus(); return; }
                        if (!e.shiftKey && document.activeElement === items[items.length - 1]) {
                            const navItems = Array.from(trigger.parentElement.querySelectorAll('a[href], button')).filter((el) => el.offsetParent !== null);
                            const next = navItems[navItems.indexOf(toggle) + 1];
                            if (next) { e.preventDefault(); setOpen(false); next.focus(); }
                        }
                    });
                    // Mouse: open on hover, with a short grace period to reach the panel.
                    if (window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
                        [trigger, panel].forEach(function (el) {
                            el.addEventListener('mouseenter', function () {
                                if (!isOpen()) hoverOpenedAt = Date.now();
                                setOpen(true);
                            });
                            el.addEventListener('mouseleave', function () { closeTimer = setTimeout(function () { setOpen(false); }, 200); });
                        });
                    }
                    document.addEventListener('keydown', function (e) {
                        if (e.key === 'Escape' && isOpen()) { setOpen(false); toggle.focus(); }
                    });
                    document.addEventListener('click', function (e) {
                        if (isOpen() && !panel.contains(e.target) && !trigger.contains(e.target)) setOpen(false);
                    });
                    panel.addEventListener('focusout', function (e) {
                        if (e.relatedTarget && !panel.contains(e.relatedTarget) && !trigger.contains(e.relatedTarget)) setOpen(false);
                    });
                })();
            </script>
        @endif
    </header>

    <main class="flex-1">
        @hasSection('full')
            @yield('full')
        @else
            <div class="wrap py-8 sm:py-12">
                @if($errors->any())
                    <div class="mb-6 rounded-lg border border-line bg-surface p-4 text-sm" style="color:oklch(0.55 0.16 30)">
                        <ul class="list-inside list-disc">
                            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                        </ul>
                    </div>
                @endif
                @yield('content')
            </div>
        @endif
    </main>

    @if(session('success'))
        <script>window.showToast && window.showToast(@json(session('success')), false);</script>
    @endif

    <footer class="mt-16 border-t border-line">
        @php($phone = config('contact.phone'))
        @php($phoneHref = preg_replace('/[^0-9+]/', '', $phone))
        @php($email = config('contact.email'))
        @php($addrParts = array_map('trim', explode(',', config('contact.address'))))
        @php($addrCity = array_pop($addrParts))
        @php($footHead = 'text-xs font-semibold uppercase tracking-wide text-faint')
        {{-- Five even columns on desktop: brand, contact, address, site links, event pages.
             On a phone the two link lists sit side by side. --}}
        <div class="wrap grid grid-cols-2 gap-x-8 gap-y-10 py-12 lg:grid-cols-[1.3fr_1fr_1fr_0.9fr_1.2fr]">
            <div class="col-span-2 lg:col-span-1">
                <img src="/images/logo.png" alt="Maraka rental" width="569" height="128" loading="lazy" class="h-10 w-auto dark:hidden">
                <img src="/images/logo-dark.png" alt="Maraka rental" width="569" height="128" loading="lazy" class="hidden h-10 w-auto dark:block">
                <p class="mt-3 max-w-xs text-sm leading-relaxed text-muted">Pronájem profesionální zvukové a&nbsp;světelné techniky pro akce až do 600&nbsp;osob.</p>
            </div>
            <div class="col-span-2 sm:col-span-1">
                <div class="{{ $footHead }}">Kontakt</div>
                <ul class="mt-3 space-y-2 text-sm">
                    <li><a href="tel:{{ $phoneHref }}" class="font-semibold text-ink hover:text-accent-ink dark:hover:text-accent">{{ $phone }}</a></li>
                    <li><a href="mailto:{{ $email }}" class="text-muted hover:text-ink">{{ $email }}</a></li>
                    <li class="text-muted">{{ config('contact.hours') }}</li>
                </ul>
            </div>
            <div class="col-span-2 sm:col-span-1">
                <div class="{{ $footHead }}">Sídlo</div>
                <address class="mt-3 space-y-2 text-sm not-italic text-muted">
                    <div class="text-ink">{{ config('contact.name') }}</div>
                    <div>{{ implode(', ', $addrParts) }}<br>{{ $addrCity }}</div>
                    <div>IČO: {{ config('contact.ico') }}</div>
                </address>
            </div>
            <nav aria-label="Web">
                <div class="{{ $footHead }}">Web</div>
                <ul class="mt-3 space-y-2 text-sm text-muted">
                    <li><a href="{{ route('products.index') }}" class="hover:text-ink">Katalog techniky</a></li>
                    <li><a href="{{ route('home') }}#reference" class="hover:text-ink">Reference</a></li>
                    <li><a href="{{ route('home') }}#o-nas" class="hover:text-ink">O nás</a></li>
                    <li><a href="{{ View::hasSection('enquiry_form') ? '' : route('home') }}#poptavka" class="hover:text-ink">Poptávka</a></li>
                    <li><a href="{{ route('ai.index') }}" class="hover:text-ink">Rezervace přes AI</a></li>
                    <li><a href="{{ route('privacy') }}" class="hover:text-ink">Ochrana osobních údajů</a></li>
                </ul>
            </nav>
            <nav aria-label="Podle akce">
                <div class="{{ $footHead }}">Podle akce</div>
                <ul class="mt-3 space-y-2 text-sm text-muted">
                    @foreach(config('landing.pages', []) as $__slug => $__page)
                        <li><a href="{{ url($__slug) }}" class="hover:text-ink">{{ $__page['nav_label'] }}</a></li>
                    @endforeach
                </ul>
            </nav>
        </div>
        <div class="wrap"><div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-3 border-t border-line py-5 text-xs text-faint">
            <span>&copy; {{ date('Y') }} {{ config('contact.name') }} · Maraka rental</span>
            <button type="button" onclick="toggleTheme()" class="inline-flex items-center gap-2 hover:text-ink" aria-label="Přepnout téma">
                <svg class="size-4 dark:hidden" viewBox="0 0 24 24" fill="currentColor"><path d="M21.64 13.65A9 9 0 1 1 10.35 2.36a7 7 0 1 0 11.29 11.29Z"/></svg>
                <svg class="hidden size-4 dark:block" viewBox="0 0 24 24" fill="currentColor"><path d="M12 5a1 1 0 0 0 1-1V1h-2v3a1 1 0 0 0 1 1Zm0 14a1 1 0 0 0-1 1v3h2v-3a1 1 0 0 0-1-1Zm7-7a1 1 0 0 0 1-1h3V8h-3a1 1 0 0 0-1 1Zm-14 0a1 1 0 0 0-1-1H1v2h3a1 1 0 0 0 1-1Zm10.95-7.05 1.82-1.82-1.41-1.41-1.82 1.82 1.41 1.41ZM6.76 19.16l-1.82 1.82 1.41 1.41 1.82-1.82-1.41-1.41ZM18 12a6 6 0 1 1-12 0 6 6 0 0 1 12 0Z"/></svg>
                <span>Přepnout téma</span>
            </button>
        </div></div>
    </footer>
</body>
</html>

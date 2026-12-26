<?php

/*
 * Search-focused copy for the public catalogue.
 *
 * Category pages are keyed by category slug. Each entry targets the phrases
 * people actually type when they want to rent (e.g. "pronájem ozvučení
 * Olomouc"), instead of the bare category name. Categories without an entry
 * fall back to generic copy built from the category name.
 */

return [
    // Towns we deliver to / serve; used in copy and LocalBusiness areaServed.
    'area_served' => ['Olomouc', 'Prostějov', 'Přerov', 'Šternberk', 'Litovel', 'Uničov', 'Hranice', 'Olomoucký kraj'],

    'home' => [
        'title' => 'Pronájem ozvučení a osvětlení Olomouc | Maraka rental',
        'meta_description' => 'Půjčovna ozvučení, světel a pódiové techniky v Olomouci. Aparatura pro svatby, koncerty, plesy i firemní akce až do 600 osob. Rezervace online nebo po telefonu.',
    ],

    'categories' => [
        'zvuk' => [
            'title' => 'Pronájem ozvučení Olomouc — reproboxy, mixpulty, mikrofony | Maraka rental',
            'h1' => 'Pronájem ozvučení',
            'meta_description' => 'Půjčte si ozvučení na svatbu, koncert, ples nebo firemní akci v Olomouci a okolí. Aktivní reproboxy, subwoofery, digitální mixpulty a mikrofony. Rezervace online.',
            'intro' => 'Ozvučení pro malou oslavu i koncert pro 600 lidí: aktivní reproboxy dB Technologies a JBL, výkonné reproduktory Nexo se subwoofery, digitální mixpulty Allen&Heath a Behringer, mikrofony i kabely. Nevíte, kolik výkonu potřebujete? Zavolejte nám a sestavu navrhneme podle sálu a počtu hostů.',
            // Also shown on the Zvuk subcategories (reproboxy, subwoofery…).
            'guide' => ['url' => '/pronajem-reproduktoru-olomouc', 'label' => 'Jak vybrat reproduktor a kolik stojí'],
        ],
        'svetla' => [
            'title' => 'Pronájem světel a osvětlení Olomouc — LED, wash, výrobníky mlhy | Maraka rental',
            'h1' => 'Pronájem světel a osvětlení',
            'meta_description' => 'Půjčovna světelné techniky v Olomouci: LED wash a spot světla, divadelní reflektory, výrobníky mlhy a hazeru, DMX pulty Avolites. Na svatby, plesy, koncerty i divadlo.',
            'intro' => 'Světla na pódium, do sálu i ven. Půjčujeme barevná i bílá LED světla, divadelní reflektory, výrobník mlhy (hazer) a světelné pulty Avolites s DMX kabely. Poradíme s výběrem i s nastavením.',
        ],
        'stage' => [
            'title' => 'Pronájem pódiové techniky — truss, stojany, konstrukce | Maraka rental',
            'h1' => 'Pronájem pódiové techniky a konstrukcí',
            'meta_description' => 'Půjčovna pódiové techniky v Olomouci: truss konstrukce, zdvižné stojany a příslušenství pro zavěšení světel a ozvučení na akcích.',
            'intro' => 'Truss konstrukce a zdvižné stojany, na které pověsíte světla i reproduktory. Hodí se ke zvuku a světlům na koncert, ples nebo firemní akci.',
        ],
        'distro' => [
            'title' => 'Pronájem elektro rozvodů a kabelů — 32A, 16A, prodlužky | Maraka rental',
            'h1' => 'Pronájem elektro rozvodů a kabeláže',
            'meta_description' => 'Půjčte si silové kabely 32A a 16A, rozbočovače, powerboxy a prodlužovací bubny pro napájení techniky na akcích v Olomouci a okolí.',
            'intro' => 'Kabely a rozvody, kterými bezpečně přivedete proud k pódiu i na venkovní akci: silové kabely Titanex 32A a 16A, redukce, powerbox a prodlužovací bubny v různých délkách.',
        ],

        // Newer sections and subcategories (Zvuk › …).
        'sety' => [
            'title' => 'Hotové sety ozvučení a světel k pronájmu — svatba, DJ, kapela | Maraka rental',
            'h1' => 'Hotové sety ozvučení a světel',
            'meta_description' => 'Ozvučení na svatbu, oslavu nebo pro kapelu v jednom balíčku: reproduktory, stativy, mikrofony, kabely a u větších setů i světla. Olomouc a okolí.',
            'intro' => 'V setu je všechno, co na akci potřebujete, i se stativy a kabely, a vyjde levněji než stejné kusy jednotlivě. Vybírejte podle typu akce a počtu hostů.',
        ],
        'reproboxy-aktivni' => [
            'title' => 'Pronájem aktivních reproboxů Olomouc — dB Technologies, JBL | Maraka rental',
            'h1' => 'Pronájem aktivních reproboxů',
            'meta_description' => 'Aktivní reproboxy dB Technologies Opera a JBL Eon Compact na baterii k pronájmu. Bez zesilovače, stačí zapojit. Na oslavy, proslovy i DJ v Olomouci a okolí.',
            'intro' => 'Aktivní reproduktory mají zesilovač v sobě. Stačí je zapojit do zásuvky a připojit mixpult, mobil nebo mikrofon. JBL Eon Compact hraje i na baterii, třeba na obřad venku.',
        ],
        'reproboxy-pasivni' => [
            'title' => 'Pronájem reproboxů Nexo PS10 a PS15 Olomouc | Maraka rental',
            'h1' => 'Pronájem pasivních reproboxů Nexo',
            'meta_description' => 'Výkonné pasivní reproduktory Nexo PS10 a PS15 k pronájmu pro kapely a velké akce venku až pro 600 lidí. Se zesilovačovým rackem a subwoofery. Olomouc a okolí.',
            'intro' => 'Pasivní reproduktory Nexo potřebují zesilovač, proto je půjčujeme i se zesilovači v racku a se subwoofery. Pro kapelu je nejjednodušší set Živá kapela, kde je všechno pohromadě. Na velkou akci venku, až pro 600 lidí, je set Velký zvuk Nexo.',
        ],
        'subwoofery' => [
            'title' => 'Pronájem subwooferů Olomouc | Maraka rental',
            'h1' => 'Pronájem subwooferů',
            'meta_description' => 'Subwoofery MT18 k pronájmu pro kapely, DJ a taneční parket. Se zesilovačovým rackem a reproduktory Nexo. Olomouc a okolí.',
            'intro' => 'Bez subwooferu chybí basy a hudba na parketu zní ploše. Pasivní subwoofery MT18 půjčujeme i se zesilovači v racku.',
        ],
        'mixpulty' => [
            'title' => 'Pronájem mixpultů Olomouc — Allen&Heath SQ5, CQ-20B, XR18 | Maraka rental',
            'h1' => 'Pronájem mixpultů',
            'meta_description' => 'Digitální mixpulty Allen&Heath SQ5 se stageboxem a CQ-20B, XR18 ovládaný z tabletu a malý ZEDi-8 k pronájmu. Pro kapely, konference i proslovy v Olomouci.',
            'intro' => 'Od malého ZEDi-8 na proslovy po digitální SQ5 pro kapelu. CQ-20B a XR18 ovládáte z tabletu nebo notebooku. K SQ5 půjčujeme i stagebox, takže od pódia k mixpultu vede jediný kabel.',
        ],
        'mikrofony' => [
            'title' => 'Pronájem mikrofonů Olomouc — Shure, Sennheiser, bezdrátové | Maraka rental',
            'h1' => 'Pronájem mikrofonů',
            'meta_description' => 'Mikrofony k pronájmu: sE Electronics V7 a Shure SM58 na zpěv, bezdrátové Sennheiser a AKG, Audix na bicí a kondenzátorové mikrofony na nástroje. Olomouc a okolí.',
            'intro' => 'Na zpěv a proslovy sE Electronics V7 a Shure SM58, na moderování bezdrátové Sennheiser a AKG, na bicí Audix a na nástroje kondenzátorové AKG C1000 a sE8. Stativy a kabely k nim najdete v sekci Zvuk.',
        ],
        'pocitace' => [
            'title' => 'Pronájem notebooků se softwarem pro zvukaře | Maraka rental',
            'h1' => 'Pronájem notebooků',
            'meta_description' => 'Notebooky s Windows, macOS a Ubuntu s nainstalovaným softwarem pro ovládání zvukové techniky: NEXO Dory a NeMo, Allen&Heath CQ a SQ, Rane Drag Net.',
            'intro' => 'Notebooky se softwarem pro nastavení a ovládání zvukové techniky na akci. Hodí se k našim mixpultům Allen&Heath a reproduktorům Nexo. Co je na kterém nainstalované, najdete v popisu.',
        ],
    ],

    // Shown on the homepage as an FAQ section and emitted as FAQPage schema.
    'faq' => [
        [
            'q' => 'Kolik stojí pronájem ozvučení na svatbu nebo oslavu?',
            'a' => 'Platíte za dny akce. Hotové sety stojí za den: Proslovy a hudba z mobilu {cena:set-proslovy-a-hudba}, Svatební obřad (dva reproduktory na baterii, klopové mikrofony DJI a drátový mikrofon) {cena:set-svatebni-obrad}, DJ párty s mixpultem a světly {cena:set-dj-party}, Mixpult SQ5 se stageboxem {cena:set-mixpult-sq5-stagebox}, Živá kapela (dva reproduktory Nexo, dva subwoofery, mixpult, bezdrátový mikrofon a osm světel) {cena:set-ziva-kapela} a Velký zvuk Nexo (dva reproduktory Nexo PS15 a čtyři subwoofery) {cena:set-velky-zvuk-nexo}. Dopravu si vyberete zvlášť, instalaci a obsluhu naceníme jen na přání. Ceny jsou konečné, nejsme plátci DPH.',
            'link' => ['url' => '/ozvuceni-svatby-olomouc', 'label' => 'Sety pro svatby a oslavy'],
        ],
        [
            'q' => 'Jak se počítají dny?',
            'a' => 'Podle dnů akce. Sobotní oslava je jeden den, i když techniku vyzvednete v pátek a vrátíte v neděli: Set Proslovy a hudba tedy vyjde na {cena:set-proslovy-a-hudba}. Akce od pátku do neděle jsou tři dny. Předání a vrácení s vámi domluvíme a neúčtujeme je.',
        ],
        [
            'q' => 'Kde si techniku vyzvednu?',
            'a' => 'Techniku vydáváme ze dvou skladů v Olomouci, vždy po domluvě. Kde a kdy si ji vyzvednete, upřesníme po rezervaci. Na přání ji dovezeme a po akci odvezeme.',
        ],
        [
            'q' => 'Dovezete a zapojíte techniku?',
            'a' => 'Ano. Dovoz a odvoz stojí v Olomouci {doprava:olomouc}, do 25 km (Šternberk, Prostějov, Přerov, Litovel) {doprava:okoli}, do 50 km {doprava:region}, dál podle domluvy. Instalaci a zapojení, případně obsluhu technikem po celou akci, naceníme zvlášť podle rozsahu.',
        ],
        [
            'q' => 'Zvládnu techniku zapojit sám?',
            'a' => 'Ano. Při předání vám techniku ukážeme a vysvětlíme zapojení. K části vybavení máme jednoduché návody v češtině, najdete je u produktu. Když během akce něco nehraje, zavolejte nám.',
        ],
        [
            'q' => 'Půjčíte techniku ještě dnes?',
            'a' => 'Podle toho, co je volné. Zavolejte nám a výdej domluvíme. Online lze rezervovat od zítřka.',
        ],
        [
            'q' => 'Jak se platí?',
            'a' => 'Ceny jsou konečné, nejsme plátci DPH. Platit můžete hotově, nebo převodem na fakturu s QR kódem. Zálohu nevybíráme. Vratnou kauci potřebujeme jen výjimečně. Vždy vám o ní řekneme předem a po vrácení a kontrole techniky ji hned vrátíme.',
        ],
        [
            'q' => 'Pro kolik lidí ozvučení zvládne?',
            'a' => 'Máme techniku pro akce od pár desítek hostů až po koncerty a plesy do 600 osob.',
        ],
        [
            'q' => 'Máte i techniku, která není na webu?',
            'a' => 'Ano. Na větší akce máme i profesionální techniku, kterou na webu nenabízíme, protože ji půjčujeme jen s naší obsluhou. Sestavu i cenu připravíme individuálně podle prostoru, programu a počtu hostů.',
            'link' => ['url' => '/#poptavka', 'label' => 'Nezávazná poptávka'],
        ],
        [
            'q' => 'Jak rezervace funguje?',
            'a' => 'Vyberte dny akce, přidejte techniku do košíku a odešlete rezervaci, nebo nám jen pošlete poptávku. Ozveme se s potvrzením a domluvíme předání. Předem nic neplatíte.',
        ],
    ],
];

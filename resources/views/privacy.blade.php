@extends('layouts.app')

@section('title', 'Ochrana osobních údajů — Maraka rental')
@section('meta_description', 'Jaké osobní údaje Maraka rental zpracovává při rezervaci a poptávce, proč, komu je předává, jak dlouho je uchovává a jaká máte práva.')

@php($link = 'font-semibold text-accent-ink underline dark:text-accent')
@php($h2 = 'mt-10 font-display text-xl font-bold text-ink')
@php($email = config('contact.email'))

@section('content')
    <div class="mx-auto max-w-3xl leading-relaxed text-muted">
        <h1 class="text-display-md font-extrabold text-ink">Ochrana osobních údajů</h1>
        <p class="mt-4 text-lg">Vaše údaje používáme k tomu, abychom vyřídili poptávku nebo rezervaci. Neprodáváme je a neposíláme vám reklamní e-maily.</p>
        <p class="mt-2 text-sm">Platí od 22. prosince 2026.</p>

        <h2 class="{{ $h2 }}">Kdo údaje zpracovává</h2>
        <p class="mt-2">Správcem je {{ config('contact.name') }}, IČO {{ config('contact.ico') }}, {{ config('contact.address') }}. S čímkoli kolem osobních údajů pište na <a href="mailto:{{ $email }}" class="{{ $link }}">{{ $email }}</a> nebo volejte {{ config('contact.phone') }}.</p>

        <h2 class="{{ $h2 }}">Jaké údaje a proč</h2>
        <ul class="mt-3 list-disc space-y-3 pl-5">
            <li><strong class="text-ink">Rezervace:</strong> jméno, telefon nebo e-mail, termín, místo a typ akce, vybraná technika, doprava a poznámka. Potřebujeme je k uzavření a splnění smlouvy o pronájmu.</li>
            <li><strong class="text-ink">Poptávka:</strong> jméno, telefon nebo e-mail, zpráva a údaje o akci, které vyplníte, a stránka, ze které jste ji poslali. Potřebujeme je k přípravě nabídky, o kterou žádáte.</li>
            <li><strong class="text-ink">Faktury a účetnictví:</strong> fakturační údaje. Ukládá nám to zákon.</li>
            <li><strong class="text-ink">Provoz a zabezpečení webu:</strong> IP adresa, údaje o prohlížeči a technické záznamy. Máme oprávněný zájem na tom, aby web fungoval a nikdo ho nezneužíval.</li>
        </ul>
        <p class="mt-3">Bez jména a telefonu nebo e-mailu vám nemůžeme rezervaci ani nabídku potvrdit. O rezervacích nerozhoduje automat, každou potvrzujeme osobně.</p>

        <h2 class="{{ $h2 }}">Rezervace přes AI asistenta</h2>
        <p class="mt-2">Když rezervujete přes <a href="{{ route('ai.index') }}" class="{{ $link }}">náš konektor</a> v Claude nebo jiném asistentovi, dostaneme jen to, co asistent nebo rezervační karta odešle našemu serveru: hledanou techniku, termín, údaje o akci a při odeslání rezervace i kontakt. Vaši konverzaci nevidíme a neukládáme.</p>
        <p class="mt-2">Údaje zároveň zpracovává provozovatel asistenta podle vlastních zásad, u Claude je to společnost Anthropic. Po odeslání karty se do konverzace vrací číslo rezervace, termín, technika a cena, ne váš kontakt.</p>

        <h2 class="{{ $h2 }}">Komu údaje předáváme</h2>
        <ul class="mt-3 list-disc space-y-2 pl-5">
            <li>poskytovateli webhostingu a e-mailu (Váš Hosting), u kterého web běží,</li>
            <li>společnosti Anthropic, když nám se správou rezervací a poptávek pomáhá asistent Claude; údaje přitom může zpracovávat i v USA,</li>
            <li>úřadům, pokud nám to ukládá zákon.</li>
        </ul>
        <p class="mt-3">Web načítá písma z Google Fonts a na některých stránkách skript ze služby jsDelivr. Tyto služby přitom dostanou vaši IP adresu a mohou ji zpracovávat i mimo Evropskou unii. Kontakt z formuláře jim neposíláme.</p>

        <h2 class="{{ $h2 }}">Jak dlouho je uchováváme</h2>
        <p class="mt-2">Poptávky a rezervace uchováváme po dobu potřebnou k jejich vyřízení a k řešení případných nároků z pronájmu. Účetní doklady uchováváme po dobu, kterou stanoví zákon. O dřívější smazání můžete kdykoli požádat; smažeme vše, co nemusíme uchovat ze zákona nebo kvůli nevyřešeným nárokům.</p>

        <h2 class="{{ $h2 }}">Cookies</h2>
        <p class="mt-2">Používáme jen nezbytné cookies: drží košík a chrání formuláře. Platnost mají dvě hodiny od poslední návštěvy. V prohlížeči si dále pamatujeme zvolený světlý nebo tmavý vzhled. Reklamní ani analytické cookies nepoužíváme.</p>

        <h2 class="{{ $h2 }}">Vaše práva</h2>
        <p class="mt-2">Můžete chtít přístup ke svým údajům, jejich opravu, výmaz, omezení zpracování nebo přenos a vznést námitku proti zpracování z oprávněného zájmu. Stačí napsat na <a href="mailto:{{ $email }}" class="{{ $link }}">{{ $email }}</a>, odpovíme nejpozději do jednoho měsíce. Stížnost můžete podat u <a href="https://uoou.gov.cz" class="{{ $link }}">Úřadu pro ochranu osobních údajů</a>.</p>
    </div>
@endsection

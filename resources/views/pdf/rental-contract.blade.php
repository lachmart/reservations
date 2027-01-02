@php
    /** @var \App\Support\RentalContract $contract */
    $r = $contract->reservation;
    $term = \App\Support\Term::tryFromInterval($r->start_date, $r->end_date);
    $money = fn (float $amount) => \App\Support\RentalContract::money($amount);
    $t = fn (string $text) => \App\Support\Czech::nbsp($text);
    $logo = public_path('images/logo.png');
    $deposit = $contract->deposit;
@endphp
<!doctype html>
<html lang="cs">
<head>
<meta charset="utf-8">
<title>Smlouva o nájmu techniky č. {{ $r->id }}</title>
<style>
    @page { margin: 11mm 14mm 13mm; }
    * { box-sizing: border-box; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 8.3pt; color: #1c1917; line-height: 1.32; }
    table { width: 100%; border-collapse: collapse; }
    .head td { vertical-align: middle; padding: 0 0 7px; }
    h1 { font-size: 14pt; margin: 0; text-align: right; }
    h2 { font-size: 9pt; margin: 8px 0 2px; }
    p { margin: 0 0 2px; }
    .muted { color: #78716c; }
    .label { font-size: 7.2pt; text-transform: uppercase; letter-spacing: .04em; color: #78716c; }
    .parties td { vertical-align: top; width: 50%; padding: 5px 8px; border: 1px solid #d6d3d1; }
    .fill { display: inline-block; border-bottom: 1px solid #78716c; height: 13px; }
    .money td { border: 1px solid #d6d3d1; padding: 4px 8px; }
    .money .sum { text-align: right; font-weight: bold; white-space: nowrap; width: 110px; }
    .money .how { width: 205px; }
    .box { display: inline-block; width: 9px; height: 9px; border: 1.1px solid #44403c; margin-left: 5px; }
    ol { margin: 0; padding-left: 16px; }
    li { margin-bottom: 1.5px; }
    .sign { margin-top: 10px; page-break-inside: avoid; }
    .sign td { width: 33.3%; padding: 0 12px 0 0; font-size: 7.3pt; color: #78716c; vertical-align: top; }
    .line { border-bottom: 1px solid #78716c; height: 25px; margin-bottom: 2px; }
    .return { margin-top: 9px; border: 1px solid #d6d3d1; padding: 5px 8px 7px; page-break-inside: avoid; }
    .foot { position: fixed; bottom: -9mm; left: 0; right: 0; font-size: 7.2pt; color: #a8a29e; text-align: center; }
</style>
</head>
<body>
<div class="foot">Maraka rental · {{ config('contact.phone') }} · {{ config('contact.email') }}</div>

<table class="head">
    <tr>
        <td>
            @if (is_file($logo))
                <img src="data:image/png;base64,{{ base64_encode(file_get_contents($logo)) }}" alt="Maraka rental" style="height: 30px;">
            @else
                <strong style="font-size: 14pt;">Maraka rental</strong>
            @endif
        </td>
        <td><h1>Smlouva o nájmu techniky č. {{ $r->id }}</h1></td>
    </tr>
</table>

<table class="parties">
    <tr>
        <td>
            <div class="label">Pronajímatel</div>
            <strong>{{ config('contact.name') }}</strong> (Maraka rental)<br>
            IČO {{ config('contact.ico') }}, neplátce DPH<br>
            {{ config('contact.address') }}<br>
            {{ config('contact.phone') }}, {{ config('contact.email') }}
        </td>
        <td>
            <div class="label">Nájemce</div>
            <strong>{{ $r->name }}</strong><br>
            {{ collect([$r->phone, $r->email])->filter()->implode(', ') }}<br>
            Adresa <span class="fill" style="width: 205px;"></span><br>
            Číslo OP / IČO <span class="fill" style="width: 163px;"></span>
        </td>
    </tr>
</table>

<h2>1. Co se pronajímá a na jak dlouho</h2>
<ol>
    <li>{{ $t('Pronajímatel přenechává nájemci k dočasnému užívání techniku:') }} <strong>{{ $contract->subject() }}</strong>. {{ $t("Přesný seznam včetně příslušenství je ve výpůjčním listu č. {$r->id}, který je přílohou smlouvy.") }}</li>
    <li>Akce: <strong>{{ $term?->label() }}</strong>@if ($r->event_type || $r->event_place), {{ collect([$r->event_type, $r->event_place])->filter()->implode(', ') }}@endif. {{ $t('Nájem trvá od převzetí techniky do jejího vrácení.') }}</li>
    <li>Vrácení nejpozději dne <span class="fill" style="width: 95px;"></span> v <span class="fill" style="width: 55px;"></span> hodin, místo <span class="fill" style="width: 190px;"></span></li>
</ol>

<h2>2. Cena a kauce</h2>
<table class="money">
    <tr>
        <td>Nájemné{{ (float) $r->delivery_price > 0 ? ' včetně dopravy' : '' }}@if ($contract->transportIsOpen()) <span class="muted">(bez dopravy, její cenu strany dohodnou zvlášť)</span>@endif</td>
        <td class="sum">{{ $money($contract->price()) }}</td>
        <td class="how">@if ($r->is_paid)Zaplaceno předem @else Zaplaceno: <span class="box"></span> hotově <span class="box"></span> převodem @endif</td>
    </tr>
    <tr>
        <td>Vratná kauce</td>
        <td class="sum">@if (is_null($deposit))<span class="fill" style="width: 60px;"></span> Kč @elseif ($deposit > 0){{ $money($deposit) }}@else nevybírá se @endif</td>
        <td class="how">@if (is_null($deposit) || $deposit > 0)Složena: <span class="box"></span> hotově <span class="box"></span> převodem @endif</td>
    </tr>
</table>
<p style="margin-top: 3px;">@if (! $r->is_paid){{ $t('Nájemné se platí při převzetí.') }} @endif
@if (is_null($deposit) || $deposit > 0){{ $t('Kauce se skládá při převzetí a pronajímatel ji vrátí hned po vrácení a kontrole techniky. Může z ní odečíst jen prokázanou škodu a dlužné částky podle této smlouvy.') }}@endif</p>

<h2>3. Povinnosti nájemce</h2>
<ol>
    <li>{{ $t('Techniku používá jen k domluvené akci, s běžnou péčí a podle pokynů pronajímatele. Chrání ji před deštěm, vlhkem, politím a pádem a nenechává ji bez dozoru na místě přístupném cizím lidem.') }}</li>
    <li>{{ $t('Zajistí, aby ji obsluhoval člověk, který s takovou technikou umí zacházet. Obsluhu ani technickou podporu během akce pronajímatel neposkytuje, pokud se strany nedohodnou jinak.') }}</li>
    <li>{{ $t('Bez souhlasu pronajímatele techniku nepůjčí ani nepřenechá nikomu dalšímu, nerozebírá ji a neopravuje.') }}</li>
    <li>{{ $t('Závadu, poškození, ztrátu nebo krádež oznámí pronajímateli bez zbytečného odkladu, krádež také Policii ČR.') }}</li>
    <li>{{ $t('Techniku vrátí včas, kompletní a ve stavu, v jakém ji převzal, s přihlédnutím k běžnému opotřebení.') }}</li>
</ol>

<h2>4. Škoda, závady a pozdní vrácení</h2>
<ol>
    <li>{{ $t('Nájemce odpovídá za poškození, ztrátu a krádež techniky od převzetí do vrácení. Uhradí účelně vynaložené náklady na opravu. Když oprava není možná nebo se nevyplatí, a při ztrátě či krádeži, uhradí obvyklou cenu věci v době škody.') }}</li>
    <li>{{ $t('Nájemce neodpovídá za běžné opotřebení, za závady, které technika měla už při převzetí, ani za škodu, kterou způsobil pronajímatel.') }}</li>
    <li>{{ $t('Když technika přestane fungovat bez zavinění nájemce, pronajímatel ji podle možností vymění, jinak vrátí poměrnou část nájemného. Zákonná práva nájemce tím nejsou dotčena.') }}</li>
    <li>{{ $t('Při pozdním vrácení zaplatí nájemce za každý započatý den prodlení denní nájemné') }} <strong>{{ $money($contract->dailyRent()) }}</strong>{{ $t(', pokud se strany předem nedohodnou na prodloužení.') }}</li>
</ol>

<h2>5. Závěrečná ustanovení</h2>
<p>{{ $t('Co smlouva neupravuje, řídí se občanským zákoníkem. Osobní údaje pronajímatel použije jen k plnění této smlouvy a k uplatnění nároků z ní. Spotřebitel může případný spor řešit mimosoudně u České obchodní inspekce (coi.gov.cz). Smlouva je ve dvou vyhotoveních, každá strana dostane jedno. Nájemce podpisem potvrzuje, že si smlouvu přečetl a souhlasí s ní.') }}</p>

<table class="sign">
    <tr>
        <td><div class="line"></div>Místo a datum</td>
        <td><div class="line"></div>Za pronajímatele (jméno a podpis)</td>
        <td style="padding-right: 0;"><div class="line"></div>Nájemce (podpis)</td>
    </tr>
</table>

@if (is_null($deposit) || $deposit > 0)
    <div class="return">
        <strong>Vrácení kauce</strong> <span class="muted">(vyplní se při vrácení techniky)</span><br>
        Vráceno <span class="fill" style="width: 75px;"></span> Kč
        &nbsp; dne <span class="fill" style="width: 85px;"></span>
        &nbsp; podpis nájemce <span class="fill" style="width: 150px;"></span><br>
        Důvod případné srážky <span class="fill" style="width: 385px;"></span>
    </div>
@endif
</body>
</html>

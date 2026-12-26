<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <title>Potvrzení rezervace</title>
</head>
<body style="font-family: Arial, sans-serif; color:#0f172a;">
<h2>Potvrzení rezervace</h2>
<p>Děkujeme za Vaši rezervaci. Níže najdete souhrn:</p>
@php($__term = \App\Support\Term::tryFromInterval($reservation->start_date, $reservation->end_date))
<ul>
    @if($__term)
        <li>Termín akce: {{ $__term->label() }} ({{ $__term->daysLabel() }})</li>
    @endif
    @php($__zone = config('contact.delivery_zones.'.$reservation->delivery_zone))
    @php($__delivery = (float) ($reservation->delivery_price ?? 0))
    <li>Půjčovné: {{ number_format((float) $reservation->price - $__delivery, 0, ',', ' ') }} Kč</li>
    @if($reservation->delivery && ! is_null($reservation->delivery_price))
        <li>{{ $__zone['label'] ?? 'Dovoz a odvoz' }}: {{ number_format($__delivery, 0, ',', ' ') }} Kč</li>
        <li><strong>Půjčovné a doprava: {{ number_format((float) $reservation->price, 0, ',', ' ') }} Kč</strong></li>
    @elseif($reservation->delivery)
        <li>Dovoz a odvoz: ano (cenu podle místa potvrdíme)</li>
    @else
        <li>Doprava: ne, vyzvednutí osobně</li>
    @endif
    @if($reservation->service)
        <li>Instalace, zapojení nebo obsluha: ano (cenu potvrdíme podle rozsahu)</li>
    @endif
    @if(!empty($reservation->event_type))
        <li>Typ akce: {{ $reservation->event_type }}</li>
    @endif
    @if(!empty($reservation->event_place))
        <li>Místo akce: {{ $reservation->event_place }}</li>
    @endif
</ul>

<h3>Kontakt</h3>
<ul>
    <li>Jméno: {{ $reservation->name }}</li>
    @if(!empty($reservation->phone))
        <li>Telefon: {{ $reservation->phone }}</li>
    @endif
    @if(!empty($reservation->email))
        <li>E-mail: {{ $reservation->email }}</li>
    @endif
</ul>

@if($reservation->reservationItems && $reservation->reservationItems->count())
    <h3>Položky rezervace</h3>
    <ul>
        @foreach($reservation->reservationItems as $item)
            <li>
                {{ optional($item->product)->name ?? ('Produkt #' . $item->product_id) }}
                — množství: {{ (int) $item->amount }} ks
            </li>
        @endforeach
    </ul>
@endif

@if(!empty($reservation->note))
<p>Poznámka: {{ $reservation->note }}</p>
@endif
<p>Ceny jsou konečné, nejsme plátci DPH. Platíte za dny akce; předání a vrácení techniky s vámi domluvíme. Platit můžete hotově, nebo převodem na fakturu s QR kódem. Zálohu nevybíráme. Vratnou kauci potřebujeme jen výjimečně, třeba na Silvestra nebo u citlivé techniky, a vždy vám o ní řekneme předem.</p>
<p>V případě dotazů nás neváhejte kontaktovat na {{ config('contact.phone') }}.</p>
<p>S pozdravem,<br>Rezervační tým</p>
</body>
</html>

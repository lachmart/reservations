<?php

namespace App\Support;

use App\Models\Reservation;

/**
 * The one-page rental contract (smlouva o nájmu) printed from a reservation.
 * The rental sheet is its annex and lists the gear piece by piece. The
 * customer's address and ID card number are written in by hand at the handover
 * and never stored.
 */
class RentalContract
{
    /** @param  float|null  $deposit  Refundable deposit in CZK; null leaves a line to fill in by hand, 0 means none. */
    public function __construct(
        public readonly Reservation $reservation,
        public readonly ?float $deposit = null,
    ) {}

    /** Booked products by name, sets as one entry: "Mixpult, 2× Reproduktor". */
    public function subject(): string
    {
        return collect((new RentalSheet($this->reservation))->rows())
            ->where('kind', '!=', 'part')
            ->map(fn (array $row) => ($row['amount'] > 1 ? $row['amount'].'× ' : '').$row['name'])
            ->implode(', ');
    }

    /** What the customer pays for the rental, transport included when it is priced. */
    public function price(): float
    {
        return (float) $this->reservation->price;
    }

    /** Transport was ordered but its price is still open, so price() is without it. */
    public function transportIsOpen(): bool
    {
        return (bool) $this->reservation->delivery && is_null($this->reservation->delivery_price);
    }

    /** Rent per billed day without transport; charged for each day of a late return. */
    public function dailyRent(): float
    {
        $days = Term::tryFromInterval($this->reservation->start_date, $this->reservation->end_date)?->days() ?? 1;

        return round(max(0, $this->price() - (float) $this->reservation->delivery_price) / $days, 2);
    }

    /** "2 000 Kč", with decimals only when there are any. */
    public static function money(float $amount): string
    {
        $decimals = fmod(round($amount, 2), 1.0) === 0.0 ? 0 : 2;

        return number_format($amount, $decimals, ',', "\u{00A0}")."\u{00A0}Kč";
    }

    public function filename(): string
    {
        return "smlouva-{$this->reservation->id}.pdf";
    }
}

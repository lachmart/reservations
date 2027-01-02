<?php

namespace Tests\Feature;

use App\Filament\Resources\ReservationResource\Pages\EditReservation;
use App\Filament\Resources\ReservationResource\Pages\ListReservations;
use App\Filament\Resources\ReservationResource\Pages\ViewReservation;
use App\Models\Product;
use App\Models\Reservation;
use App\Models\User;
use App\Support\RentalContract;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RentalContractTest extends TestCase
{
    use RefreshDatabase;

    private function reservation(array $attributes = []): Reservation
    {
        $reservation = Reservation::factory()->create($attributes + [
            'name' => 'Jana Nováková',
            'email' => 'jana@example.com',
            'phone' => '777 123 456',
            'start_date' => '2026-12-31 00:00',
            'end_date' => '2027-01-01 00:00',
            'price' => 2000,
            'note' => '',
            'event_place' => 'Morkovice',
            'event_type' => 'Oslava / narozeniny',
            'delivery' => false,
            'delivery_price' => 0,
            'is_active' => true,
            'is_paid' => false,
        ]);
        $mixer = Product::factory()->create(['name' => 'Mixpult SQ5', 'price_per_day' => 2000, 'stock' => 1]);
        $reservation->reservationItems()->create(['product_id' => $mixer->id, 'amount' => 1]);

        return $reservation;
    }

    private function text(RentalContract $contract): string
    {
        $html = view('pdf.rental-contract', ['contract' => $contract])->render();

        return preg_replace('/[\s\x{00A0}]+/u', ' ', html_entity_decode(strip_tags($html)));
    }

    public function test_the_contract_has_the_customer_gear_term_and_money(): void
    {
        $reservation = $this->reservation();
        $text = $this->text(new RentalContract($reservation, 3000));

        foreach (["Smlouva o nájmu techniky č. {$reservation->id}", 'Jana Nováková', '777 123 456', 'Mixpult SQ5',
            'čt 31. 12. 2026', 'Morkovice', '2 000 Kč', '3 000 Kč', 'Vrácení kauce', "výpůjčním listu č. {$reservation->id}"] as $expected) {
            $this->assertStringContainsString($expected, $text);
        }
    }

    public function test_without_a_deposit_there_is_nothing_to_return(): void
    {
        $text = $this->text(new RentalContract($this->reservation(), 0));

        $this->assertStringContainsString('nevybírá se', $text);
        $this->assertStringNotContainsString('Vrácení kauce', $text);
    }

    public function test_daily_rent_is_per_event_day_without_transport(): void
    {
        $reservation = $this->reservation(['end_date' => '2027-01-02 00:00', 'price' => 4600, 'delivery' => true, 'delivery_price' => 600]);

        $this->assertSame(2000.0, (new RentalContract($reservation))->dailyRent());
    }

    public function test_open_transport_price_is_said_in_the_contract(): void
    {
        $text = $this->text(new RentalContract($this->reservation(['delivery' => true, 'delivery_price' => null])));

        $this->assertStringContainsString('bez dopravy', $text);
    }

    public function test_admin_gets_a_pdf_and_guests_do_not(): void
    {
        $reservation = $this->reservation();
        $url = route('filament.admin.rental-contract', ['reservation' => $reservation, 'kauce' => 3000]);

        $this->get($url)->assertRedirect('/admin/login');

        $response = $this->actingAs(User::factory()->create())->get($url)->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_reservation_pages_offer_the_contract_with_a_deposit(): void
    {
        $this->actingAs(User::factory()->create());
        $reservation = $this->reservation();
        $url = route('filament.admin.rental-contract', ['reservation' => $reservation, 'kauce' => 3000]);

        foreach ([ViewReservation::class, EditReservation::class] as $page) {
            Livewire::test($page, ['record' => $reservation->getKey()])
                ->callAction('rentalContract', ['deposit' => 3000])
                ->assertHasNoActionErrors()
                ->assertRedirect($url);
        }
        Livewire::test(ListReservations::class)
            ->callAction(TestAction::make('rentalContract')->table($reservation), ['deposit' => 3000])
            ->assertRedirect($url);
    }
}

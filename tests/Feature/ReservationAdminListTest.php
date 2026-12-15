<?php

namespace Tests\Feature;

use App\Filament\Resources\ReservationResource\Pages\ListReservations;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ReservationAdminListTest extends TestCase
{
    use RefreshDatabase;

    public function test_reservations_are_listed_newest_first(): void
    {
        $this->actingAs(User::factory()->create());

        $make = fn (string $created) => Reservation::factory()->create([
            'phone' => '1', 'start_date' => '2027-07-06 10:00', 'end_date' => '2027-07-07 10:00',
            'is_active' => true, 'is_paid' => false, 'created_at' => $created,
        ]);
        $middle = $make('2026-12-10 10:00');
        $oldest = $make('2026-11-01 10:00');
        $newest = $make('2026-12-14 10:00');

        Livewire::test(ListReservations::class)
            ->assertCanSeeTableRecords([$newest, $middle, $oldest], inOrder: true);
    }
}

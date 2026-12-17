<?php

namespace Tests\Feature;

use App\Enums\EnquiryStatus;
use App\Models\Enquiry;
use App\Models\Reservation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnquiryModelTest extends TestCase
{
    use RefreshDatabase;

    private function reservation(): Reservation
    {
        return Reservation::factory()->create([
            'phone' => '1', 'start_date' => '2027-07-06 10:00', 'end_date' => '2027-07-07 10:00',
            'is_active' => true, 'is_paid' => false,
        ]);
    }

    public function test_a_new_enquiry_has_status_new(): void
    {
        $enquiry = Enquiry::create(['name' => 'Jana', 'phone' => '777', 'message' => 'Svatba']);

        $this->assertSame(EnquiryStatus::New, $enquiry->status);
        $this->assertSame(EnquiryStatus::New, $enquiry->fresh()->status);
    }

    public function test_reservation_defaults_come_from_the_enquiry(): void
    {
        $enquiry = Enquiry::factory()->create([
            'name' => 'Jan Huryta',
            'phone' => '775859171',
            'email' => 'jan@example.com',
            'event_date' => '2026-12-12',
            'event_type' => 'Oslava / narozeniny',
            'event_place' => 'Malá Morávka',
            'message' => 'Potřeboval bych 2x eon compact',
        ]);

        $this->assertSame([
            'name' => 'Jan Huryta',
            'phone' => '775859171',
            'email' => 'jan@example.com',
            'event_type' => 'Oslava / narozeniny',
            'event_place' => 'Malá Morávka',
            'note' => "Poptávka #{$enquiry->id}: Potřeboval bych 2x eon compact",
            // The event day as a whole-day term (see Term).
            'start_date' => '2026-12-12 00:00:00',
            'end_date' => '2026-12-13 00:00:00',
            'is_active' => true,
            'is_paid' => false,
        ], $enquiry->reservationDefaults());
    }

    public function test_without_an_event_date_the_term_stays_empty(): void
    {
        $defaults = Enquiry::factory()->create(['event_date' => null])->reservationDefaults();

        $this->assertNull($defaults['start_date']);
        $this->assertNull($defaults['end_date']);
    }

    public function test_a_long_message_is_cut_to_fit_the_reservation_note(): void
    {
        $note = Enquiry::factory()->create(['message' => str_repeat('a', 3000)])->reservationDefaults()['note'];

        $this->assertSame(1000, mb_strlen($note));
        $this->assertStringEndsWith('…', $note);
    }

    public function test_mark_converted_links_the_reservation_and_closes_the_enquiry(): void
    {
        $enquiry = Enquiry::factory()->create();
        $reservation = $this->reservation();

        $enquiry->markConverted($reservation);
        $enquiry->refresh();

        $this->assertSame($reservation->id, $enquiry->reservation_id);
        $this->assertSame(EnquiryStatus::Handled, $enquiry->status);
        $this->assertTrue($enquiry->reservation->is($reservation));
    }

    public function test_deleting_the_reservation_unlinks_the_enquiry(): void
    {
        $enquiry = Enquiry::factory()->create();
        $reservation = $this->reservation();
        $enquiry->markConverted($reservation);

        $reservation->delete();

        $this->assertNull($enquiry->fresh()->reservation_id);
        $this->assertSame(EnquiryStatus::Handled, $enquiry->fresh()->status);
    }
}

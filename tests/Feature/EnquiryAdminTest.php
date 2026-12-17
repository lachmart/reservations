<?php

namespace Tests\Feature;

use App\Enums\EnquiryStatus;
use App\Filament\Resources\EnquiryResource;
use App\Filament\Resources\EnquiryResource\Pages\EditEnquiry;
use App\Filament\Resources\EnquiryResource\Pages\ViewEnquiry;
use App\Filament\Resources\ReservationResource\Pages\CreateReservation;
use App\Models\Enquiry;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class EnquiryAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    private function reservation(): Reservation
    {
        return Reservation::factory()->create([
            'phone' => '1', 'start_date' => '2027-07-06 10:00', 'end_date' => '2027-07-07 10:00',
            'is_active' => true, 'is_paid' => false,
        ]);
    }

    public function test_enquiry_pages_render_and_there_is_no_create_page(): void
    {
        $enquiry = Enquiry::factory()->create(['name' => 'Jan Huryta', 'message' => 'Potřeboval bych 2x eon compact']);

        $this->get('/admin/enquiries')->assertOk()->assertSee('Jan Huryta');
        $this->get("/admin/enquiries/{$enquiry->id}")->assertOk()->assertSee('Potřeboval bych 2x eon compact');
        $this->get("/admin/enquiries/{$enquiry->id}/edit")->assertOk();
        $this->get('/admin/enquiries/create')->assertNotFound();
    }

    public function test_navigation_badge_counts_new_enquiries(): void
    {
        $this->assertNull(EnquiryResource::getNavigationBadge());

        Enquiry::factory()->count(2)->create();
        Enquiry::factory()->create(['status' => EnquiryStatus::Handled]);

        $this->assertSame('2', EnquiryResource::getNavigationBadge());
    }

    public function test_enquiry_can_be_marked_handled_and_rejected(): void
    {
        $enquiry = Enquiry::factory()->create();

        Livewire::test(ViewEnquiry::class, ['record' => $enquiry->id])->callAction('markHandled');
        $this->assertSame(EnquiryStatus::Handled, $enquiry->fresh()->status);

        Livewire::test(ViewEnquiry::class, ['record' => $enquiry->id])->callAction('reject');
        $this->assertSame(EnquiryStatus::Rejected, $enquiry->fresh()->status);
    }

    public function test_create_reservation_is_offered_until_the_enquiry_is_converted(): void
    {
        $enquiry = Enquiry::factory()->create();

        Livewire::test(ViewEnquiry::class, ['record' => $enquiry->id])
            ->assertActionVisible('createReservation');

        $enquiry->markConverted($this->reservation());

        Livewire::test(ViewEnquiry::class, ['record' => $enquiry->id])
            ->assertActionHidden('createReservation');
    }

    public function test_edit_changes_only_status_and_note(): void
    {
        $enquiry = Enquiry::factory()->create(['name' => 'Jan Huryta']);

        Livewire::test(EditEnquiry::class, ['record' => $enquiry->id])
            ->fillForm(['status' => EnquiryStatus::Rejected->value, 'admin_note' => 'Spam'])
            ->call('save')
            ->assertHasNoFormErrors();

        $enquiry->refresh();
        $this->assertSame(EnquiryStatus::Rejected, $enquiry->status);
        $this->assertSame('Spam', $enquiry->admin_note);
        $this->assertSame('Jan Huryta', $enquiry->name);
    }

    public function test_new_reservation_is_prefilled_from_the_enquiry_and_linked(): void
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

        Livewire::withQueryParams(['enquiry' => $enquiry->id])
            ->test(CreateReservation::class)
            ->assertSchemaStateSet([
                'name' => 'Jan Huryta',
                'phone' => '775859171',
                'email' => 'jan@example.com',
                'event_type' => 'Oslava / narozeniny',
                'event_place' => 'Malá Morávka',
                'note' => "Poptávka #{$enquiry->id}: Potřeboval bych 2x eon compact",
                // The event day as a whole-day term (see Term).
                'start_date' => '2026-12-12 00:00:00',
                'end_date' => '2026-12-13 00:00:00',
            ])
            ->fillForm(['price' => 1000])
            ->call('create')
            ->assertHasNoFormErrors();

        $reservation = Reservation::sole();
        $this->assertSame('Jan Huryta', $reservation->name);
        $this->assertSame(1000.0, (float) $reservation->price);

        $enquiry->refresh();
        $this->assertSame($reservation->id, $enquiry->reservation_id);
        $this->assertSame(EnquiryStatus::Handled, $enquiry->status);
    }

    public function test_an_already_converted_enquiry_does_not_prefill_a_new_reservation(): void
    {
        $enquiry = Enquiry::factory()->create(['name' => 'Jan Huryta']);
        $first = $this->reservation();
        $enquiry->markConverted($first);

        Livewire::withQueryParams(['enquiry' => $enquiry->id])
            ->test(CreateReservation::class)
            ->assertSchemaStateSet(['name' => null])
            ->assertSet('enquiryId', null);

        $this->assertSame($first->id, $enquiry->fresh()->reservation_id);
    }

    public function test_plain_new_reservation_is_not_linked_to_any_enquiry(): void
    {
        $enquiry = Enquiry::factory()->create();

        Livewire::test(CreateReservation::class)
            ->fillForm([
                'name' => 'Petr', 'phone' => '777', 'price' => 500, 'note' => 'x',
                'start_date' => '2027-07-06 10:00:00', 'end_date' => '2027-07-07 10:00:00',
                'is_active' => true, 'is_paid' => false,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertNull($enquiry->fresh()->reservation_id);
        $this->assertSame(EnquiryStatus::New, $enquiry->fresh()->status);
    }
}

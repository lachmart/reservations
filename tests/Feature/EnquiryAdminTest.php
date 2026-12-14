<?php

namespace Tests\Feature;

use App\Enums\EnquiryStatus;
use App\Filament\Resources\EnquiryResource;
use App\Filament\Resources\EnquiryResource\Pages\EditEnquiry;
use App\Filament\Resources\EnquiryResource\Pages\ViewEnquiry;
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
}

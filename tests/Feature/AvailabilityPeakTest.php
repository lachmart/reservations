<?php

namespace Tests\Feature;

use App\Exceptions\ItemsUnavailable;
use App\Models\Category;
use App\Models\Product;
use App\Models\Reservation;
use App\Models\ReservationItem;
use App\Services\ReservationBooking;
use App\Support\Term;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Availability is the stock minus the most units out at the same time, not
 * minus every reservation that touches the term.
 */
class AvailabilityPeakTest extends TestCase
{
    use RefreshDatabase;

    private Product $speaker;

    protected function setUp(): void
    {
        parent::setUp();
        $category = Category::factory()->create(['name' => 'Zvuk', 'slug' => 'zvuk']);
        $this->speaker = Product::factory()->create(['name' => 'dB Technologies Opera 12', 'price_per_day' => 500, 'stock' => 2, 'category_id' => $category->id]);
    }

    /** A reservation of $units speakers on the given event days. */
    private function book(string $first, string $last, int $units = 1, ?Product $product = null): void
    {
        $term = Term::fromDays($first, $last);
        $reservation = Reservation::create([
            'name' => 'Test', 'email' => '', 'phone' => '777', 'note' => '',
            'start_date' => $term->startString(), 'end_date' => $term->endString(),
            'price' => 0, 'is_active' => true, 'is_paid' => false,
        ]);
        ReservationItem::create(['reservation_id' => $reservation->id, 'product_id' => ($product ?? $this->speaker)->id, 'amount' => $units]);
    }

    private function free(string $first, string $last): int
    {
        $term = Term::fromDays($first, $last);

        return $this->speaker->availableForRange($term->startString(), $term->endString());
    }

    public function test_one_on_saturday_and_one_on_sunday_leave_one_free_for_the_weekend(): void
    {
        $this->book('2027-07-10', '2027-07-10');   // Saturday
        $this->book('2027-07-11', '2027-07-11');   // Sunday

        $this->assertSame(1, $this->free('2027-07-10', '2027-07-11'));
        $this->assertSame(1, $this->free('2027-07-09', '2027-07-11'));
        $this->assertSame(1, $this->free('2027-07-10', '2027-07-10'));
    }

    public function test_a_saturday_doesnt_block_friday_or_sunday(): void
    {
        $this->book('2027-07-10', '2027-07-10', 2);

        $this->assertSame(0, $this->free('2027-07-10', '2027-07-10'));
        $this->assertSame(2, $this->free('2027-07-09', '2027-07-09'));
        $this->assertSame(2, $this->free('2027-07-11', '2027-07-11'));
        $this->assertSame(0, $this->free('2027-07-09', '2027-07-11'));
    }

    public function test_bookings_on_the_same_day_add_up(): void
    {
        $this->book('2027-07-10', '2027-07-10');
        $this->book('2027-07-09', '2027-07-11');

        $this->assertSame(0, $this->free('2027-07-10', '2027-07-10'));
        $this->assertSame(1, $this->free('2027-07-11', '2027-07-11'));
        $this->assertSame(2, $this->free('2027-07-12', '2027-07-12'));
    }

    public function test_a_set_and_a_standalone_unit_share_the_stock(): void
    {
        // Bundles are stored as their physical units, so a set's speaker
        // counts like any other speaker out that day.
        $set = Product::factory()->create(['name' => 'Set Proslovy a hudba', 'price_per_day' => 950, 'stock' => 1, 'category_id' => $this->speaker->category_id]);
        $set->bundleItems()->attach($this->speaker->id, ['amount' => 1]);

        (new ReservationBooking)->book(['name' => 'Svatba', 'phone' => '777'], Term::fromDays('2027-07-10', '2027-07-10')->startString(), Term::fromDays('2027-07-10', '2027-07-10')->endString(), [$this->speaker->id => 1], [$set->id => 1]);
        $this->book('2027-07-10', '2027-07-10');

        $this->assertSame(0, $this->free('2027-07-10', '2027-07-10'));
        $this->assertSame(2, $this->free('2027-07-11', '2027-07-11'));
    }

    public function test_the_final_save_uses_the_same_check(): void
    {
        $this->book('2027-07-10', '2027-07-10');
        $this->book('2027-07-11', '2027-07-11');
        $weekend = Term::fromDays('2027-07-10', '2027-07-11');

        $reservation = (new ReservationBooking)->book(['name' => 'Oslava', 'phone' => '777'], $weekend->startString(), $weekend->endString(), [$this->speaker->id => 1]);
        $this->assertSame(1000.0, (float) $reservation->price);   // 2 days × 500

        $this->expectException(ItemsUnavailable::class);
        (new ReservationBooking)->book(['name' => 'Druhá', 'phone' => '777'], $weekend->startString(), $weekend->endString(), [$this->speaker->id => 1]);
    }
}

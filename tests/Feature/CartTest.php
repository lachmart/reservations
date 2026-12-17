<?php

namespace Tests\Feature;

use App\Mail\ReservationCreated;
use Illuminate\Support\Facades\Mail;

use App\Models\Product;
use App\Models\Reservation;
use App\Models\ReservationItem;
use App\Support\Term;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Run migrations
        $this->artisan('migrate');
    }

    /** A cart's term as the session keeps it: event days $first..$last (see CartTerm). */
    private function term(string $first, string $last): array
    {
        $term = Term::fromDays($first, $last);

        return ['start_date' => $term->startString(), 'end_date' => $term->endString(), 'term' => 2];
    }

    public function test_set_dates_stores_the_event_days_and_validates(): void
    {
        $saturday = now('Europe/Prague')->next(Carbon::SATURDAY)->toDateString();
        $sunday = now('Europe/Prague')->next(Carbon::SATURDAY)->addDay()->toDateString();

        // One Saturday: one day, stored as midnight to midnight after it.
        $this->post(route('cart.setDates'), ['first_day' => $saturday, 'last_day' => $saturday])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('cart.start_date', $saturday.' 00:00:00')
            ->assertSessionHas('cart.end_date', $sunday.' 00:00:00');

        $this->postJson(route('cart.setDates'), ['first_day' => $saturday, 'last_day' => $sunday])
            ->assertOk()->assertJsonPath('days', 2)->assertJsonPath('last_day', $sunday);

        // The last day before the first.
        $this->post(route('cart.setDates'), ['first_day' => $sunday, 'last_day' => $saturday])
            ->assertSessionHasErrors('last_day');

        // Today is arranged by phone.
        $this->post(route('cart.setDates'), ['first_day' => now('Europe/Prague')->toDateString(), 'last_day' => now('Europe/Prague')->toDateString()])
            ->assertSessionHasErrors('first_day');
    }

    public function test_one_day_and_a_weekend_are_billed_per_event_day(): void
    {
        $set = Product::factory()->create(['stock' => 1, 'price_per_day' => 950]);
        Mail::fake();

        foreach ([['2027-07-10', '2027-07-10', 950], ['2027-07-17', '2027-07-18', 1900], ['2027-07-23', '2027-07-25', 2850]] as [$first, $last, $price]) {
            $this->withSession(['cart' => $this->term($first, $last) + ['items' => [$set->id => 1], 'bundles' => []]]);
            $this->post(route('cart.checkout'), ['name' => 'Jana', 'phone' => '777', 'delivery_zone' => 'pickup'])
                ->assertSessionHasNoErrors()->assertRedirect(route('cart.thankyou'));
            $this->assertEquals($price, (float) Reservation::latest('id')->first()->price, "{$first}..{$last}");
        }
    }

    public function test_a_cart_from_before_event_days_asks_for_the_term_again_and_keeps_its_items(): void
    {
        $product = Product::factory()->create(['stock' => 5, 'price_per_day' => 100]);
        // No 'term' mark: the end was the return day, so the days are unclear.
        $this->withSession(['cart' => [
            'start_date' => '2027-07-10', 'end_date' => '2027-07-11',
            'items' => [$product->id => 2], 'bundles' => [],
        ]]);

        $this->get(route('cart.index'))->assertOk()
            ->assertSee('Vyberte prosím termín znovu')
            ->assertSee($product->name);
        $this->assertNull(session('cart.start_date'));
        $this->assertSame(2, session('cart.items.'.$product->id));

        $this->post(route('cart.checkout'), ['name' => 'Jana', 'phone' => '777'])->assertSessionHasErrors('dates');
        $this->assertDatabaseCount('reservations', 0);
    }

    public function test_cart_shows_the_event_days_not_the_return_day(): void
    {
        $product = Product::factory()->create(['stock' => 5, 'price_per_day' => 950]);
        $this->withSession(['cart' => $this->term('2027-07-10', '2027-07-10') + ['items' => [$product->id => 1], 'bundles' => []]]);

        $this->get(route('cart.index'))->assertOk()
            ->assertSee('so 10. 7. 2027')
            ->assertDontSee('ne 11. 7.')
            ->assertSee('Ceny jsou konečné, nejsme plátci DPH.');
    }

    public function test_add_simple_product_via_json_respects_availability(): void
    {
        // Create simple product with stock
        $product = Product::factory()->create([
            'stock' => 5,
            'price_per_day' => 100,
        ]);

        // Set dates in session so availability is checked
        $this->withSession([
            'cart' => [
                ...$this->term('2027-09-01', '2027-09-01'),
                'items' => [],
                'bundles' => [],
            ],
        ]);

        // Add within availability
        $resp = $this->postJson(route('cart.add'), [
            'product_id' => $product->id,
            'amount' => 3,
        ]);
        $resp->assertOk()->assertJsonPath('status', 'ok')
            ->assertJsonPath('product_id', $product->id)
            ->assertJsonPath('product_count', 3);
        $this->assertEquals(3, session('cart.items.' . $product->id));

        // Exceed availability
        $resp2 = $this->postJson(route('cart.add'), [
            'product_id' => $product->id,
            'amount' => 3,
        ]);
        $resp2->assertStatus(422);
        $resp2->assertJsonPath('status', 'error');
    }

    public function test_update_and_remove_keep_bundle_contribution(): void
    {
        // Create child product and bundle product
        $child = Product::factory()->create([
            'stock' => 10,
            'price_per_day' => 50,
        ]);
        $bundle = Product::factory()->create([
            'stock' => 999,
            'price_per_day' => 70,
        ]);
        // Attach child to bundle with amount 2
        \DB::table('bundle_items')->insert([
            'bundle_product_id' => $bundle->id,
            'product_id' => $child->id,
            'amount' => 2,
        ]);

        // Put one bundle and 1 standalone child in cart
        $this->withSession([
            'cart' => [
                ...$this->term('2027-09-01', '2027-09-01'),
                'items' => [
                    $child->id => 3, // 2 from bundle + 1 standalone
                ],
                'bundles' => [
                    $bundle->id => 1,
                ],
            ],
        ]);

        // Update child standalone amount to 2 (should set total to bundle(2)+standalone(2)=4)
        $resp = $this->patch(route('cart.update', $child), [
            'amount' => 2,
        ]);
        $resp->assertSessionHasNoErrors();
        $this->assertEquals(4, session('cart.items.' . $child->id));

        // Remove child: should keep bundle contribution (2)
        $resp2 = $this->delete(route('cart.remove', $child));
        $resp2->assertSessionHasNoErrors();
        $this->assertEquals(2, session('cart.items.' . $child->id));

        // Remove bundle: child should be reduced accordingly (down to 0 and removed)
        $resp3 = $this->delete(route('cart.removeBundle', $bundle));
        $resp3->assertSessionHasNoErrors();
        $this->assertNull(session('cart.items.' . $child->id));
        $this->assertNull(session('cart.bundles.' . $bundle->id));
    }

    public function test_checkout_creates_reservation_and_clears_cart(): void
    {
        $product = Product::factory()->create([
            'stock' => 5,
            'price_per_day' => 100,
        ]);

        // Event days 1 and 2 September: 2 days.
        $this->withSession([
            'cart' => [
                ...$this->term('2027-09-01', '2027-09-02'),
                'items' => [
                    $product->id => 2,
                ],
                'bundles' => [],
            ],
        ]);

        Mail::fake();

        $resp = $this->post(route('cart.checkout'), [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'phone' => '123',
            'note' => 'test',
        ]);

        $resp->assertRedirect(route('cart.thankyou'));
        $this->assertDatabaseCount('reservations', 1);
        $this->assertDatabaseHas('reservation_items', [
            'product_id' => $product->id,
            'amount' => 2,
        ]);

        // Price = 100 * 2 (qty) * 2 (days) = 400.00
        $reservation = Reservation::first();
        $this->assertEquals(400.00, (float) $reservation->price);

        // Cart cleared
        $this->assertNull(session('cart'));

        // Email sent
        Mail::assertSent(ReservationCreated::class, function ($mail) {
            return $mail->hasTo('john@example.com');
        });
    }

    public function test_checkout_sends_owner_a_separate_copy(): void
    {
        config(['contact.owner_notify' => ['owner@example.com', 'second@example.com']]);
        $product = Product::factory()->create(['stock' => 5, 'price_per_day' => 100]);
        $this->withSession(['cart' => [
            ...$this->term('2027-09-01', '2027-09-02'),
            'items' => [$product->id => 1],
            'bundles' => [],
        ]]);
        Mail::fake();

        $this->post(route('cart.checkout'), [
            'name' => 'John Doe', 'email' => 'john@example.com', 'phone' => '123',
        ])->assertRedirect(route('cart.thankyou'));

        // Customer copy carries no hidden owner address…
        Mail::assertSent(ReservationCreated::class, fn ($m) => $m->hasTo('john@example.com') && ! $m->hasBcc('owner@example.com'));
        // …the owner gets their own message.
        Mail::assertSent(ReservationCreated::class, fn ($m) => $m->hasTo('owner@example.com') && $m->hasTo('second@example.com') && ! $m->hasTo('john@example.com'));
        Mail::assertSent(ReservationCreated::class, 2);
    }

    public function test_checkout_with_phone_only_stores_event_details_and_notifies_owner(): void
    {
        config(['contact.owner_notify' => ['owner@example.com']]);
        $product = Product::factory()->create(['stock' => 5, 'price_per_day' => 100]);
        $this->withSession(['cart' => [
            ...$this->term('2027-07-06', '2027-07-06'),
            'items' => [$product->id => 2],
            'bundles' => [],
        ]]);
        Mail::fake();

        $this->post(route('cart.checkout'), [
            'name' => 'Jana',
            'phone' => '777 123 456',
            'event_type' => 'Svatba',
            'event_place' => 'Šternberk',
            'delivery' => '1',
        ])->assertSessionHasNoErrors()->assertRedirect(route('cart.thankyou'));

        $reservation = Reservation::firstOrFail();
        $this->assertSame('', $reservation->email);
        $this->assertSame('Svatba', $reservation->event_type);
        $this->assertSame('Šternberk', $reservation->event_place);
        $this->assertTrue($reservation->delivery);
        $this->assertSame('web', $reservation->source);
        $this->assertEquals(200.00, (float) $reservation->price);

        // No customer address, so only the owner copy goes out.
        Mail::assertSent(ReservationCreated::class, 1);
        Mail::assertSent(ReservationCreated::class, fn ($m) => $m->hasTo('owner@example.com'));
    }

    public function test_checkout_requires_phone_or_email(): void
    {
        $product = Product::factory()->create(['stock' => 5]);
        $this->withSession(['cart' => [
            ...$this->term('2027-07-06', '2027-07-06'),
            'items' => [$product->id => 1],
            'bundles' => [],
        ]]);

        $this->post(route('cart.checkout'), ['name' => 'Jana'])
            ->assertSessionHasErrors(['phone', 'email']);
        $this->assertDatabaseCount('reservations', 0);
    }

    public function test_checkout_fails_without_saving_when_stock_ran_out(): void
    {
        $product = Product::factory()->create(['stock' => 1]);
        Reservation::factory()->create([
            'start_date' => '2027-07-06 00:00:00', 'end_date' => '2027-07-08 00:00:00',
            'phone' => '', 'is_active' => true, 'is_paid' => false,
        ])->reservationItems()->create(['product_id' => $product->id, 'amount' => 1]);

        $this->withSession(['cart' => [
            ...$this->term('2027-07-06', '2027-07-06'),
            'items' => [$product->id => 1],
            'bundles' => [],
        ]]);

        $this->post(route('cart.checkout'), ['name' => 'Jana', 'phone' => '1'])
            ->assertSessionHasErrors('cart');
        $this->assertDatabaseCount('reservations', 1);
    }

    public function test_cart_page_offers_event_details_and_delivery(): void
    {
        $product = Product::factory()->create(['stock' => 5, 'price_per_day' => 100]);
        $this->withSession(['cart' => [
            ...$this->term('2027-07-06', '2027-07-06'),
            'items' => [$product->id => 1],
            'bundles' => [],
        ]]);

        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee('name="event_place"', false)
            ->assertSee('name="event_type"', false)
            ->assertSee('name="delivery_zone"', false)
            ->assertSee('Dovoz a odvoz')
            ->assertSee('name="service"', false)
            ->assertDontSee('type="email" name="email" value="" class="field" required', false);
    }
}

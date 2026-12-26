<?php

namespace Tests\Feature;

use App\Mail\ReservationCreated;
use App\Models\Product;
use App\Models\Reservation;
use App\Support\Term;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Every way into a reservation takes the event days and bills per day:
 * the public MCP server, the JSON cart, and what the customer gets by e-mail.
 */
class EventDaysChannelsTest extends TestCase
{
    use RefreshDatabase;

    private function tool(string $name, array $arguments): TestResponse
    {
        return $this->postJson('/mcp/reservations', [
            'jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/call',
            'params' => ['name' => $name, 'arguments' => $arguments],
        ]);
    }

    private function payload(TestResponse $response): array
    {
        $response->assertOk()->assertJsonPath('result.isError', false);

        return json_decode($response->json('result.content.0.text'), true);
    }

    public function test_mcp_books_one_saturday_as_one_day(): void
    {
        Mail::fake();
        $set = Product::factory()->create(['name' => 'Set Proslovy a hudba', 'stock' => 2, 'price_per_day' => 950]);

        $free = $this->payload($this->tool('check-product-availability', ['product_id' => $set->id, 'first_day' => '2027-07-10', 'last_day' => '2027-07-10']));
        $this->assertSame(2, $free['available']);
        $this->assertSame(1, $free['days']);

        $booked = $this->payload($this->tool('create-reservation', [
            'name' => 'Jana', 'phone' => '777', 'delivery_zone' => 'pickup',
            'first_day' => '2027-07-10', 'last_day' => '2027-07-10',
            'items' => [['product_id' => $set->id, 'quantity' => 1]],
        ]));

        $this->assertSame(950.0, (float) $booked['price']);
        $this->assertSame(1, $booked['days']);
        $this->assertSame('2027-07-10', $booked['first_day']);
        $this->assertSame('2027-07-10', $booked['last_day']);
        $this->assertSame('so 10. 7. 2027', $booked['term']);

        // Friday and Sunday stay free; Friday to Sunday is three days.
        $this->assertSame(2, $this->payload($this->tool('check-product-availability', ['product_id' => $set->id, 'first_day' => '2027-07-11', 'last_day' => '2027-07-11']))['available']);
        $weekend = $this->payload($this->tool('create-reservation', [
            'name' => 'Petr', 'phone' => '777', 'delivery_zone' => 'pickup',
            'first_day' => '2027-07-09', 'last_day' => '2027-07-11',
            'items' => [['product_id' => $set->id, 'quantity' => 1]],
        ]));
        $this->assertSame(2850.0, (float) $weekend['price']);
    }

    public function test_mcp_refuses_half_a_term(): void
    {
        $p = Product::factory()->create(['stock' => 1, 'price_per_day' => 100]);

        $this->tool('check-product-availability', ['product_id' => $p->id, 'first_day' => '2027-07-10'])
            ->assertJsonPath('result.isError', true);
        $this->tool('check-product-availability', ['product_id' => $p->id, 'first_day' => '2027-07-11', 'last_day' => '2027-07-10'])
            ->assertJsonPath('result.isError', true);
        $this->tool('check-product-availability', ['product_id' => $p->id])
            ->assertJsonPath('result.isError', true);
    }

    public function test_json_cart_books_through_the_shared_service(): void
    {
        Mail::fake();
        $speaker = Product::factory()->create(['stock' => 1, 'price_per_day' => 500]);
        $saturday = now('Europe/Prague')->next('Saturday')->toDateString();
        $sunday = now('Europe/Prague')->next('Saturday')->addDay()->toDateString();

        $this->postJson('/api/cart/dates', ['first_day' => $saturday, 'last_day' => $sunday])
            ->assertOk()->assertJsonPath('days', 2);
        $this->postJson('/api/cart/add', ['product_id' => $speaker->id, 'amount' => 1])->assertOk();
        $this->getJson('/api/cart')->assertJsonPath('days', 2)->assertJsonPath('first_day', $saturday)->assertJsonPath('last_day', $sunday);

        $this->postJson('/api/cart/checkout', ['name' => 'Jana', 'email' => 'jana@example.com', 'phone' => '777'])
            ->assertCreated()->assertJsonPath('days', 2)->assertJsonPath('price', 1000);

        $r = Reservation::firstOrFail();
        $this->assertSame('api', $r->source);
        Mail::assertSent(ReservationCreated::class, fn ($m) => $m->hasTo('jana@example.com'));

        // The only unit is out that weekend: the next checkout is refused.
        $this->postJson('/api/cart/dates', ['first_day' => $saturday, 'last_day' => $saturday])->assertOk();
        $this->postJson('/api/cart/add', ['product_id' => $speaker->id, 'amount' => 1])->assertStatus(422);
    }

    public function test_confirmation_shows_the_event_day_not_the_return_day(): void
    {
        $term = Term::fromDays('2027-07-10', '2027-07-10');
        $reservation = Reservation::create([
            'name' => 'Jana', 'email' => 'jana@example.com', 'phone' => '', 'note' => '',
            'start_date' => $term->startString(), 'end_date' => $term->endString(),
            'price' => 950, 'is_active' => true, 'is_paid' => false,
        ]);

        $html = (new ReservationCreated($reservation))->render();

        $this->assertStringContainsString('Termín akce: so 10. 7. 2027 (1 den)', $html);
        $this->assertStringNotContainsString('11. 7.', $html);
        $this->assertStringContainsString('nejsme plátci DPH', $html);
        $this->assertStringNotContainsString('Dobrý den', $html);
        $this->assertStringNotContainsString('bez zálohy a kauce', $html);
    }
}

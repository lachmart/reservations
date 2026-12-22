<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Reservation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * The booking card shown inside a Claude conversation: show-booking opens it,
 * quote-booking re-prices it, create-reservation books.
 */
class McpBookingCardTest extends TestCase
{
    use RefreshDatabase;

    private const SATURDAY = ['first_day' => '2027-06-12', 'last_day' => '2027-06-12'];

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        RateLimiter::clear('mcp-create-reservation:127.0.0.1');
    }

    private function rpc(string $method, array $params = [], string $server = 'reservations', array $headers = []): TestResponse
    {
        return $this->postJson("/mcp/{$server}", [
            'jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => (object) $params,
        ], $headers);
    }

    private function tool(string $name, array $arguments): TestResponse
    {
        return $this->rpc('tools/call', ['name' => $name, 'arguments' => $arguments])->assertOk();
    }

    /** The data the card gets from a successful call. */
    private function card(string $name, array $arguments): array
    {
        return $this->tool($name, $arguments)
            ->assertJsonPath('result.isError', false)
            ->json('result.structuredContent');
    }

    private function line(Product $product, int $quantity = 1): array
    {
        return ['product_id' => $product->id, 'quantity' => $quantity];
    }

    private function product(string $name, int $stock, float $price): Product
    {
        return Product::factory()->create(['name' => $name, 'stock' => $stock, 'price_per_day' => $price]);
    }

    private function contact(array $overrides = []): array
    {
        return array_merge(['name' => 'Jana Nováková', 'phone' => '+420 777 123 456'], self::SATURDAY, $overrides);
    }

    public function test_quote_equals_the_price_of_the_reservation(): void
    {
        $speaker = $this->product('Nexo PS15', 4, 1000);
        $mic = $this->product('Shure SM58', 4, 100);
        $set = $this->product('Set Proslovy', 0, 900);
        $set->bundleItems()->attach($speaker->id, ['amount' => 1]);
        $set->bundleItems()->attach($mic->id, ['amount' => 2]);

        $booking = [
            'items' => [$this->line($set), $this->line($speaker, 2)],
            'first_day' => '2027-06-11',
            'last_day' => '2027-06-13',
            'delivery_zone' => 'okoli',
        ];

        $quote = $this->card('quote-booking', $booking);

        // 3 days * (900 + 2 * 1000), plus the zone.
        $this->assertSame(8700.0, (float) $quote['rental_price']);
        $this->assertSame(1000.0, (float) $quote['delivery_price']);
        $this->assertSame(9700.0, (float) $quote['total']);
        $this->assertSame(3, $quote['term']['days']);
        $this->assertTrue($quote['can_book']);
        $this->assertTrue($quote['items'][0]['is_bundle']);
        $this->assertCount(2, $quote['items'][0]['components']);

        // Quoting saves and sends nothing.
        $this->assertDatabaseCount('reservations', 0);
        Mail::assertNothingOutgoing();

        $created = json_decode($this->tool('create-reservation', $booking + $this->contact())->json('result.content.0.text'), true);
        $this->assertSame((float) $quote['total'], (float) $created['price']);
    }

    public function test_a_part_shared_by_a_set_and_an_item_is_counted_once(): void
    {
        $speaker = $this->product('Nexo PS15', 4, 1000);
        $mic = $this->product('Shure SM58', 9, 100);
        $set = $this->product('Set DJ', 0, 1800);
        $set->bundleItems()->attach($speaker->id, ['amount' => 2]);

        $quote = $this->card('quote-booking', self::SATURDAY + [
            'items' => [$this->line($set), $this->line($speaker, 3), $this->line($mic)],
        ]);

        // 2 in the set + 3 on their own is more than 4: both rows are short.
        $this->assertSame([true, true, false], array_column($quote['items'], 'short'));
        $this->assertSame([2, 4, 9], array_column($quote['items'], 'available'));
        $this->assertFalse($quote['can_book']);
    }

    public function test_units_out_in_the_term_are_not_available(): void
    {
        $speaker = $this->product('Nexo PS15', 4, 1000);
        $this->tool('create-reservation', $this->contact(['items' => [$this->line($speaker, 3)]]))
            ->assertJsonPath('result.isError', false);

        $quote = $this->card('quote-booking', self::SATURDAY + ['items' => [$this->line($speaker, 2)]]);

        $this->assertSame(1, $quote['items'][0]['available']);
        $this->assertSame(4, $quote['items'][0]['stock']);
        $this->assertTrue($quote['items'][0]['short']);
    }

    public function test_card_opens_without_a_term(): void
    {
        $speaker = $this->product('Nexo PS15', 4, 1000);

        $card = $this->card('show-booking', ['items' => [$this->line($speaker)], 'event_type' => 'Svatba']);

        $this->assertNull($card['term']);
        $this->assertNull($card['total']);
        $this->assertNull($card['items'][0]['available']);
        $this->assertFalse($card['can_book']);
        $this->assertSame('Svatba', $card['event_type']);
        $this->assertNotEmpty($card['card_id']);
        $this->assertSame('olomouc', $card['delivery_zone']);

        // Re-pricing needs the days.
        $this->tool('quote-booking', ['items' => [$this->line($speaker)]])->assertJsonPath('result.isError', true);
    }

    public function test_transport_without_a_price_stays_out_of_the_total(): void
    {
        $speaker = $this->product('Nexo PS15', 4, 1000);

        $quote = $this->card('quote-booking', self::SATURDAY + ['items' => [$this->line($speaker)], 'delivery_zone' => 'dal']);

        $this->assertNull($quote['delivery_price']);
        $this->assertSame(1000.0, (float) $quote['total']);
    }

    public function test_bad_input_is_refused(): void
    {
        $speaker = $this->product('Nexo PS15', 4, 1000);

        $unknown = $this->tool('show-booking', ['items' => [['product_id' => 999999, 'quantity' => 1]]]);
        $unknown->assertJsonPath('result.isError', true);
        $this->assertStringContainsString('999999', $unknown->json('result.content.0.text'));

        $this->tool('show-booking', ['items' => []])->assertJsonPath('result.isError', true);
        $this->tool('show-booking', ['items' => array_fill(0, 9, $this->line($speaker))])->assertJsonPath('result.isError', true);
        $this->tool('show-booking', ['items' => [$this->line($speaker)], 'first_day' => '2027-06-12'])->assertJsonPath('result.isError', true);
    }

    public function test_tools_are_linked_to_the_card(): void
    {
        $tools = collect($this->rpc('tools/list')->assertOk()->json('result.tools'))->keyBy('name');

        $this->assertStringStartsWith('ui://', $tools['show-booking']['_meta']['ui']['resourceUri']);
        $this->assertSame(['model', 'app'], $tools['show-booking']['_meta']['ui']['visibility']);
        $this->assertSame(['app'], $tools['quote-booking']['_meta']['ui']['visibility']);
        $this->assertTrue($tools['quote-booking']['annotations']['readOnlyHint']);

        // The connector directory wants a title and a read/write hint on every tool.
        foreach ($tools as $tool) {
            $this->assertNotEmpty($tool['title']);
            $this->assertArrayHasKey('readOnlyHint', $tool['annotations']);
        }
        $this->assertFalse($tools['create-reservation']['annotations']['readOnlyHint']);
        $this->assertFalse($tools['create-reservation']['annotations']['destructiveHint']);

        config(['mcp.token' => 'secret']);
        $admin = $this->rpc('tools/list', ['per_page' => 100], 'admin', ['Authorization' => 'Bearer secret'])->assertOk();
        $this->assertStringNotContainsString('-booking"', $admin->getContent());
    }

    public function test_card_document_allows_only_the_photo_origin(): void
    {
        config(['filesystems.disks.public.url' => 'https://photos.example.com/storage']);
        \Illuminate\Support\Facades\Storage::forgetDisk('public');

        $uri = $this->rpc('resources/list')->assertOk()->json('result.resources.0.uri');
        $content = $this->rpc('resources/read', ['uri' => $uri])->assertOk()->json('result.contents.0');

        $this->assertSame('text/html;profile=mcp-app', $content['mimeType']);
        $this->assertSame(['resourceDomains' => ['https://photos.example.com']], $content['_meta']['ui']['csp']);
        $this->assertStringContainsString('Odeslat rezervaci', $content['text']);
        $this->assertDoesNotMatchRegularExpression('/<(script|link|img)[^>]+(src|href)=/i', $content['text']);
        $this->assertStringNotContainsString('innerHTML', $content['text']);
        $this->assertDoesNotMatchRegularExpression('/\b(bedn|topy)/iu', $content['text']);
    }

    public function test_server_card_leaves_out_the_card_only_tool(): void
    {
        $names = array_column($this->getJson('/mcp/server-card.json')->assertOk()->json('tools'), 'name');

        $this->assertContains('show-booking', $names);
        $this->assertNotContains('quote-booking', $names);
    }

    public function test_one_contact_can_book_three_times_in_ten_minutes(): void
    {
        $speaker = $this->product('Nexo PS15', 100, 1000);
        $items = ['items' => [$this->line($speaker)]];

        // A failed booking doesn't count.
        $this->tool('create-reservation', $this->contact(['items' => [$this->line($speaker, 500)]]))
            ->assertJsonPath('result.structuredContent.error', 'unavailable');

        foreach (['+420 777 123 456', '777123456', '00420 777-123-456'] as $phone) {
            $this->tool('create-reservation', $this->contact($items + ['phone' => $phone]))->assertJsonPath('result.isError', false);
        }

        $this->tool('create-reservation', $this->contact($items + ['phone' => '777 123 456', 'email' => 'jana@example.com']))
            ->assertJsonPath('result.isError', true)
            ->assertJsonPath('result.structuredContent.error', 'rate_limited');
        $this->assertSame(3, Reservation::count());

        // Someone else is not affected.
        $this->tool('create-reservation', $this->contact($items + ['phone' => '608 000 111']))->assertJsonPath('result.isError', false);
    }

    public function test_missing_contact_has_its_own_error_code(): void
    {
        $speaker = $this->product('Nexo PS15', 4, 1000);

        $this->tool('create-reservation', ['name' => 'Jana', 'items' => [$this->line($speaker)]] + self::SATURDAY)
            ->assertJsonPath('result.isError', true)
            ->assertJsonPath('result.structuredContent.error', 'invalid');
    }
}

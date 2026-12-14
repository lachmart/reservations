<?php

namespace Tests\Feature;

use App\Enums\EnquiryStatus;
use App\Models\Enquiry;
use App\Models\Reservation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class McpAdminEnquiriesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        config(['mcp.token' => 'secret']);
    }

    private function callAdmin(string $tool, array $arguments): TestResponse
    {
        return $this->withToken('secret')->postJson('/mcp/admin', [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'tools/call',
            'params' => ['name' => $tool, 'arguments' => $arguments],
        ]);
    }

    /** Decoded JSON payload of a successful tool result. */
    private function payload(TestResponse $response): array
    {
        $response->assertOk()->assertJsonPath('result.isError', false);

        return json_decode($response->json('result.content.0.text'), true);
    }

    private function errorText(TestResponse $response): string
    {
        $response->assertOk()->assertJsonPath('result.isError', true);

        return (string) $response->json('result.content.0.text');
    }

    private function reservation(): Reservation
    {
        return Reservation::factory()->create([
            'phone' => '1', 'start_date' => '2027-07-06 10:00', 'end_date' => '2027-07-07 10:00',
            'is_active' => true, 'is_paid' => false,
        ]);
    }

    public function test_admin_server_lists_the_enquiry_tools(): void
    {
        $names = collect($this->withToken('secret')->postJson('/mcp/admin', [
            'jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list', 'params' => [],
        ])->assertOk()->json('result.tools'))->pluck('name');

        foreach (['list-enquiries', 'get-enquiry', 'update-enquiry'] as $tool) {
            $this->assertContains($tool, $names);
        }
    }

    public function test_list_enquiries_filters_searches_and_shortens_the_message(): void
    {
        $old = Enquiry::factory()->create(['name' => 'Jan Huryta', 'email' => 'jan.huryta03@example.com', 'message' => str_repeat('x', 500)]);
        $new = Enquiry::factory()->create(['name' => 'Jana Nováková']);
        Enquiry::factory()->create(['name' => 'Petr', 'status' => EnquiryStatus::Rejected]);

        $all = $this->payload($this->callAdmin('list-enquiries', []));
        $this->assertSame(3, $all['count']);

        $fresh = $this->payload($this->callAdmin('list-enquiries', ['status' => 'new']));
        $this->assertSame([$new->id, $old->id], array_column($fresh['enquiries'], 'id'));

        $found = $this->payload($this->callAdmin('list-enquiries', ['search' => 'huryta']));
        $this->assertSame([$old->id], array_column($found['enquiries'], 'id'));
        $this->assertSame(201, mb_strlen($found['enquiries'][0]['message']));
        $this->assertArrayNotHasKey('admin_note', $found['enquiries'][0]);

        $this->assertStringContainsString('Unknown status', $this->errorText(
            $this->callAdmin('list-enquiries', ['status' => 'done'])
        ));
    }

    public function test_get_enquiry_returns_every_field(): void
    {
        $enquiry = Enquiry::factory()->create([
            'event_date' => '2026-12-12', 'message' => str_repeat('y', 500), 'admin_note' => 'Volal jsem',
        ]);

        $data = $this->payload($this->callAdmin('get-enquiry', ['id' => $enquiry->id]));

        $this->assertSame($enquiry->id, $data['id']);
        $this->assertSame('2026-12-12', $data['event_date']);
        $this->assertSame(str_repeat('y', 500), $data['message']);
        $this->assertSame('Volal jsem', $data['admin_note']);
        $this->assertSame('new', $data['status']);
        $this->assertNull($data['reservation_id']);
        $this->assertNotNull($data['received_at']);

        $this->assertStringContainsString('No enquiry found', $this->errorText(
            $this->callAdmin('get-enquiry', ['id' => 999])
        ));
    }

    public function test_update_enquiry_changes_only_the_given_fields(): void
    {
        $enquiry = Enquiry::factory()->create(['admin_note' => 'Původní']);
        $reservation = $this->reservation();

        $data = $this->payload($this->callAdmin('update-enquiry', ['id' => $enquiry->id, 'status' => 'rejected']));
        $this->assertSame(['status'], $data['changed_fields']);
        $this->assertSame(EnquiryStatus::Rejected, $enquiry->fresh()->status);
        $this->assertSame('Původní', $enquiry->fresh()->admin_note);

        $this->payload($this->callAdmin('update-enquiry', [
            'id' => $enquiry->id, 'admin_note' => 'Spam', 'reservation_id' => $reservation->id,
        ]));
        $this->assertSame('Spam', $enquiry->fresh()->admin_note);
        $this->assertSame($reservation->id, $enquiry->fresh()->reservation_id);
    }

    public function test_update_enquiry_rejects_bad_input(): void
    {
        $enquiry = Enquiry::factory()->create();

        $this->errorText($this->callAdmin('update-enquiry', ['id' => $enquiry->id, 'status' => 'done']));
        $this->errorText($this->callAdmin('update-enquiry', ['id' => $enquiry->id, 'reservation_id' => 999]));
        $this->assertStringContainsString('No fields', $this->errorText($this->callAdmin('update-enquiry', ['id' => $enquiry->id])));
        $this->assertStringContainsString('No enquiry found', $this->errorText($this->callAdmin('update-enquiry', ['id' => 999, 'status' => 'handled'])));

        $this->assertSame(EnquiryStatus::New, $enquiry->fresh()->status);
    }

    private function booking(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Jan Huryta',
            'phone' => '775859171',
            'start_date' => '2026-12-11 14:00',
            'end_date' => '2026-12-13 12:00',
            'delivery_zone' => 'pickup',
            'price' => 1000,
        ], $overrides);
    }

    public function test_create_reservation_from_an_enquiry_links_and_closes_it(): void
    {
        $enquiry = Enquiry::factory()->create();

        $data = $this->payload($this->callAdmin('create-reservation', $this->booking(['enquiry_id' => $enquiry->id])));

        $enquiry->refresh();
        $this->assertSame($data['id'], $enquiry->reservation_id);
        $this->assertSame(EnquiryStatus::Handled, $enquiry->status);
        $this->assertSame($enquiry->id, $data['enquiry_id']);
    }

    public function test_create_reservation_refuses_a_converted_or_missing_enquiry(): void
    {
        $enquiry = Enquiry::factory()->create();
        $first = $this->reservation();
        $enquiry->markConverted($first);

        $error = $this->errorText($this->callAdmin('create-reservation', $this->booking(['enquiry_id' => $enquiry->id])));
        $this->assertStringContainsString("already linked to reservation #{$first->id}", $error);

        $this->assertStringContainsString('No enquiry found', $this->errorText(
            $this->callAdmin('create-reservation', $this->booking(['enquiry_id' => 999]))
        ));

        $this->assertDatabaseCount('reservations', 1);
    }

    public function test_extra_items_on_create_update_and_get(): void
    {
        $data = $this->payload($this->callAdmin('create-reservation', $this->booking([
            'extra_items' => [['name' => 'Redukce jack 6,3 mm – XLR', 'amount' => 1]],
        ])));
        $this->assertSame([['name' => 'Redukce jack 6,3 mm – XLR', 'amount' => 1]], $data['extra_items']);
        $this->assertNull($data['enquiry_id']);

        $id = $data['id'];
        $this->assertSame(
            [['name' => 'Redukce jack 6,3 mm – XLR', 'amount' => 1]],
            Reservation::find($id)->extra_items,
        );

        $this->payload($this->callAdmin('update-reservation', [
            'id' => $id,
            'extra_items' => [['name' => 'Gaffa páska', 'amount' => 2]],
        ]));
        $this->assertSame(
            [['name' => 'Gaffa páska', 'amount' => 2]],
            $this->payload($this->callAdmin('get-reservation', ['id' => $id]))['extra_items'],
        );

        $this->payload($this->callAdmin('update-reservation', ['id' => $id, 'extra_items' => []]));
        $this->assertSame([], $this->payload($this->callAdmin('get-reservation', ['id' => $id]))['extra_items']);

        $this->errorText($this->callAdmin('update-reservation', [
            'id' => $id, 'extra_items' => [['name' => 'Bez počtu']],
        ]));
    }
}

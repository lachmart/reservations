<?php

namespace Tests\Feature;

use App\Mail\EnquiryReceived;
use App\Models\Enquiry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use RuntimeException;
use Tests\TestCase;

/**
 * An enquiry is confirmed when it was saved, mailed, or both. Only when both
 * fail is it not confirmed: the visitor keeps what they wrote and gets the
 * phone number. The log never carries their details.
 */
class EnquiryDeliveryTest extends TestCase
{
    use RefreshDatabase;

    private function send(array $overrides = []): TestResponse
    {
        return $this->from(route('home'))->post(route('enquiry.store'), $overrides + [
            'name' => 'Jana Nováková',
            'email' => 'jana@example.com',
            'event_date' => '2027-06-12',
            'event_type' => 'Oslava / narozeniny',
            'guests' => '80',
            'message' => 'Narozeniny na zahradě.',
        ]);
    }

    private function failSaving(): void
    {
        Enquiry::creating(fn () => throw new RuntimeException('database down for jana@example.com'));
    }

    private function failMail(): void
    {
        Mail::shouldReceive('to')->andThrow(new RuntimeException('smtp down'));
    }

    public function test_saved_and_mailed(): void
    {
        Mail::fake();

        $this->send()->assertSessionHas('enquiry_sent');

        $this->assertSame(80, Enquiry::sole()->guests);
        Mail::assertSent(EnquiryReceived::class, fn ($m) => str_contains($m->render(), 'Počet hostů'));
    }

    public function test_saved_but_not_mailed_is_still_confirmed(): void
    {
        $this->failMail();

        $this->send()->assertSessionHas('enquiry_sent')->assertSessionHasNoErrors();
        $this->assertDatabaseCount('enquiries', 1);
    }

    public function test_mailed_but_not_saved_is_still_confirmed(): void
    {
        Mail::fake();
        $this->failSaving();

        $this->send()->assertSessionHas('enquiry_sent');
        Mail::assertSent(EnquiryReceived::class);
    }

    public function test_neither_saved_nor_mailed_is_not_confirmed_and_keeps_the_input(): void
    {
        $this->failSaving();
        $this->failMail();

        $this->send()
            ->assertRedirect(route('home'))
            ->assertSessionMissing('enquiry_sent')
            ->assertSessionHasErrors('enquiry')
            ->assertSessionHasInput('message', 'Narozeniny na zahradě.')
            ->assertSessionHasInput('guests', '80');
        $this->assertStringContainsString(config('contact.phone'), session('errors')->first('enquiry'));
    }

    /** Everything written to the log, as one string per call. */
    private function spyLog(): \ArrayObject
    {
        $lines = new \ArrayObject;
        foreach (['info', 'warning', 'error'] as $level) {
            Log::shouldReceive($level)->andReturnUsing(function (string $message, array $context = []) use ($lines, $level) {
                $lines[] = $level.' '.$message.' '.json_encode($context, JSON_UNESCAPED_UNICODE);
            });
        }

        return $lines;
    }

    private function assertNoPersonalDetails(\ArrayObject $lines): void
    {
        $this->assertNotEmpty($lines);
        foreach ($lines as $line) {
            foreach (['jana@example.com', 'Nováková', 'zahradě'] as $detail) {
                $this->assertStringNotContainsString($detail, $line);
            }
        }
    }

    public function test_a_failed_enquiry_logs_no_personal_details(): void
    {
        $lines = $this->spyLog();
        $this->failSaving();
        $this->failMail();

        $this->send();

        $this->assertNoPersonalDetails($lines);
    }

    public function test_a_received_enquiry_logs_no_personal_details(): void
    {
        Mail::fake();
        $lines = $this->spyLog();

        $this->send()->assertSessionHas('enquiry_sent');

        $this->assertNoPersonalDetails($lines);
    }

    public function test_guests_must_be_a_number(): void
    {
        Mail::fake();

        $this->send(['guests' => 'hodně'])->assertSessionHasErrors('guests');
        $this->send(['guests' => ''])->assertSessionHasNoErrors();
    }
}

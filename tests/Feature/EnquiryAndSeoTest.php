<?php

namespace Tests\Feature;

use App\Enums\EnquiryStatus;
use App\Filament\Resources\EnquiryResource;
use App\Mail\EnquiryReceived;
use App\Models\Category;
use App\Models\Enquiry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class EnquiryAndSeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_enquiry_is_emailed_to_the_business(): void
    {
        Mail::fake();

        $this->from(route('home'))->post(route('enquiry.store'), [
            'name' => 'Jana Nováková',
            'phone' => '+420 777 111 222',
            'event_date' => '2027-06-12',
            'event_type' => 'Svatba',
            'message' => 'Svatba pro 120 hostů.',
        ])->assertRedirect(route('home'))->assertSessionHas('enquiry_sent');

        Mail::assertSent(EnquiryReceived::class, fn ($m) => $m->hasTo(config('contact.owner_notify')[0])
            && $m->hasTo(config('contact.email'))
            && $m->enquiry['name'] === 'Jana Nováková');
    }

    public function test_enquiry_reply_to_is_the_customer(): void
    {
        $mail = (new EnquiryReceived([
            'name' => 'Petr', 'email' => 'petr@example.com', 'message' => 'Ples',
        ]))->build();

        $this->assertTrue($mail->hasReplyTo('petr@example.com'));
    }

    public function test_enquiry_needs_phone_or_email(): void
    {
        Mail::fake();

        $this->from(route('home'))->post(route('enquiry.store'), [
            'name' => 'Bez kontaktu',
            'message' => 'Ahoj',
        ])->assertSessionHasErrors(['phone', 'email']);

        Mail::assertNothingSent();
        $this->assertDatabaseCount('enquiries', 0);
    }

    public function test_honeypot_silently_drops_bots(): void
    {
        Mail::fake();

        $this->from(route('home'))->post(route('enquiry.store'), [
            'name' => 'Bot', 'email' => 'bot@example.com', 'message' => 'spam', 'website' => 'http://spam',
        ])->assertRedirect(route('home'));

        Mail::assertNothingSent();
        $this->assertDatabaseCount('enquiries', 0);
    }

    private function sendEnquiry(): \Illuminate\Testing\TestResponse
    {
        return $this->from(route('home'))->post(route('enquiry.store'), [
            'name' => 'Jana Nováková',
            'phone' => '+420 777 111 222',
            'event_date' => '2027-06-12',
            'event_type' => 'Svatba',
            'event_place' => 'Olomouc',
            'message' => 'Svatba pro 120 hostů.',
        ]);
    }

    public function test_enquiry_is_saved_and_the_mail_links_to_the_admin(): void
    {
        Mail::fake();

        $this->sendEnquiry()->assertRedirect(route('home'))->assertSessionHas('enquiry_sent');

        $enquiry = Enquiry::sole();
        $this->assertSame('Jana Nováková', $enquiry->name);
        $this->assertSame('+420 777 111 222', $enquiry->phone);
        $this->assertSame('2027-06-12', $enquiry->event_date->toDateString());
        $this->assertSame('Olomouc', $enquiry->event_place);
        $this->assertSame('Svatba pro 120 hostů.', $enquiry->message);
        $this->assertSame(route('home'), $enquiry->page);
        $this->assertSame(EnquiryStatus::New, $enquiry->status);

        $adminUrl = EnquiryResource::getUrl('view', ['record' => $enquiry]);
        Mail::assertSent(EnquiryReceived::class, fn ($m) => $m->enquiry['admin_url'] === $adminUrl
            && str_contains($m->render(), $adminUrl));
    }

    public function test_enquiry_stays_saved_when_the_mail_fails(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('mail down'));

        $this->sendEnquiry()->assertRedirect(route('home'))->assertSessionHas('enquiry_sent');

        $this->assertDatabaseCount('enquiries', 1);
    }

    public function test_enquiry_is_still_mailed_when_saving_fails(): void
    {
        Mail::fake();
        Enquiry::creating(fn () => throw new \RuntimeException('db down'));

        $this->sendEnquiry()->assertRedirect(route('home'))->assertSessionHas('enquiry_sent');

        $this->assertDatabaseCount('enquiries', 0);
        Mail::assertSent(EnquiryReceived::class, fn ($m) => $m->enquiry['name'] === 'Jana Nováková'
            && $m->enquiry['admin_url'] === null);
    }

    public function test_homepage_targets_rental_searches(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('<html lang="cs"', false)
            ->assertSee('<title>'.e(config('seo.home.title')).'</title>', false)
            ->assertSee('Pronájem ozvučení a&nbsp;světel v&nbsp;Olomouci', false)
            ->assertSee('"@type":"FAQPage"', false)
            ->assertSee('id="poptavka"', false)
            ->assertSee('<a href="'.route('products.index').'" class="btn-primary px-6 py-3 text-base">Prohlédnout katalog techniky →</a>', false);
    }

    public function test_gear_rented_only_with_our_crew_is_mentioned_in_the_faq_and_the_enquiry_form(): void
    {
        $note = 'profesionální techniku, kterou na webu nenajdete';

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('"name":"Máte i techniku, která není na webu?"', false)
            ->assertSee($note);
        $this->get(route('products.index'))->assertOk()->assertSee($note);
    }

    public function test_category_page_uses_search_copy(): void
    {
        Category::factory()->create(['slug' => 'zvuk', 'name' => 'Zvuk']);

        $this->get(route('products.index', ['category' => 'zvuk']))
            ->assertOk()
            ->assertSee(e(config('seo.categories.zvuk.title')), false)
            ->assertSee('Pronájem ozvučení</h1>', false)
            ->assertDontSee('Pronájem Zvuk');
    }
}

<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Support\Czech;
use App\Support\Maintenance;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Regressions from the site audit of 16 Dec 2026: the cart keeping a half-filled
 * checkout form, the catalog count and canonicals, landing-page enquiries and
 * wedding copy, and card-sized product photos.
 */
class SiteAuditFixesTest extends TestCase
{
    use RefreshDatabase;

    private function xpath(string $html): DOMXPath
    {
        $doc = new DOMDocument;
        @$doc->loadHTML('<?xml encoding="utf-8">'.$html);

        return new DOMXPath($doc);
    }

    // --- Cart -------------------------------------------------------------

    public function test_cart_refreshes_only_its_parts_and_never_the_checkout_form(): void
    {
        $product = Product::factory()->create(['name' => 'Shure SM58', 'price_per_day' => 100, 'stock' => 5]);
        $this->postJson(route('cart.add'), ['product_id' => $product->id, 'amount' => 1])->assertOk();

        $x = $this->xpath($this->get(route('cart.index'))->assertOk()->getContent());

        $parts = [];
        foreach ($x->query('//*[@data-cart-part]') as $el) {
            $parts[] = $el->getAttribute('data-cart-part');
        }
        $this->assertSame(['clear', 'term', 'items', 'summary'], $parts);

        // The checkout form and its fields sit outside every refreshed part.
        $checkout = $x->query('//form[@action="'.route('cart.checkout').'"]');
        $this->assertSame(1, $checkout->length);
        $this->assertSame(0, $x->query('ancestor::*[@data-cart-part]', $checkout->item(0))->length);
        $this->assertSame(0, $x->query('//*[@data-cart-part]//*[@name="delivery_zone" or @name="note" or @name="service"]')->length);
        // Removing an item and emptying the cart go over AJAX.
        $this->assertSame(1, $x->query('//form[@data-cart-remove]')->length);
        $this->assertSame(1, $x->query('//*[@data-cart-part="clear"]//form[@data-cart-clear]')->length);
    }

    public function test_removing_items_answers_json_for_the_cart_page(): void
    {
        $a = Product::factory()->create(['price_per_day' => 100, 'stock' => 5]);
        $b = Product::factory()->create(['price_per_day' => 200, 'stock' => 5]);
        $this->postJson(route('cart.add'), ['product_id' => $a->id, 'amount' => 2])->assertOk();
        $this->postJson(route('cart.add'), ['product_id' => $b->id, 'amount' => 1])->assertOk();

        $this->deleteJson(route('cart.remove', $a))
            ->assertOk()
            ->assertJson(['status' => 'ok', 'cart_count' => 1]);

        $this->get(route('cart.index'))->assertOk()
            ->assertSee($b->name)
            ->assertDontSee($a->name)
            ->assertDontSee('data-checkout-submit disabled', false);

        $this->deleteJson(route('cart.remove', $b))->assertOk()->assertJson(['cart_count' => 0]);
        $this->get(route('cart.index'))->assertOk()->assertSee('Košík je prázdný.');

        // A plain form post still redirects.
        $this->delete(route('cart.remove', $a))->assertRedirect();
    }

    public function test_emptying_the_cart_answers_json(): void
    {
        $product = Product::factory()->create(['price_per_day' => 100, 'stock' => 5]);
        $this->postJson(route('cart.add'), ['product_id' => $product->id, 'amount' => 2])->assertOk();

        $this->deleteJson(route('cart.clear'))->assertOk()->assertJson(['status' => 'ok', 'cart_count' => 0]);

        $this->get(route('cart.index'))->assertOk()
            ->assertSee('Košík je prázdný.')
            ->assertDontSee('<form method="post" action="'.route('cart.clear').'"', false);
        $this->delete(route('cart.clear'))->assertRedirect();
    }

    public function test_removing_a_set_answers_json(): void
    {
        $child = Product::factory()->create(['price_per_day' => 100, 'stock' => 5]);
        $set = Product::factory()->create(['price_per_day' => 150, 'stock' => 5]);
        $set->bundleItems()->attach($child->id, ['amount' => 2]);
        $this->postJson(route('cart.add'), ['product_id' => $set->id, 'amount' => 1])->assertOk();

        $this->deleteJson(route('cart.removeBundle', $set))->assertOk()->assertJson(['status' => 'ok', 'cart_count' => 0]);
        $this->deleteJson(route('cart.removeBundle', $set))->assertNotFound();
    }

    // --- Catalog ----------------------------------------------------------

    public function test_czech_plural(): void
    {
        $forms = ['položka', 'položky', 'položek'];
        $this->assertSame('0 položek', Czech::plural(0, ...$forms));
        $this->assertSame('1 položka', Czech::plural(1, ...$forms));
        $this->assertSame('2 položky', Czech::plural(2, ...$forms));
        $this->assertSame('4 položky', Czech::plural(4, ...$forms));
        $this->assertSame('5 položek', Czech::plural(5, ...$forms));
        $this->assertSame('22 položek', Czech::plural(22, ...$forms));
    }

    public function test_catalog_count_comes_with_the_ajax_list(): void
    {
        Product::factory()->create(['name' => 'Shure SM58', 'stock' => 3]);
        Product::factory()->create(['name' => 'Shure SM58 Beta', 'stock' => 3]);
        Product::factory()->count(3)->create(['stock' => 1]);

        $this->get(route('products.index'))->assertOk()
            ->assertSee('<span id="products-count" aria-live="polite">5 položek</span>', false);

        $this->get(route('products.index', ['q' => 'SM58']), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()
            ->assertSee('<span hidden data-products-count>2 položky</span>', false);

        $this->get(route('products.index', ['q' => 'nic-takoveho']), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()
            ->assertSee('<span hidden data-products-count>0 položek</span>', false);
    }

    public function test_catalog_pages_have_their_own_canonical(): void
    {
        $zvuk = Category::factory()->create(['name' => 'Zvuk', 'slug' => 'zvuk']);
        Product::factory()->count(13)->create(['category_id' => $zvuk->id, 'stock' => 1]);

        $canonical = fn (string $url) => $this->xpath($this->get($url)->assertOk()->getContent())
            ->query('//link[@rel="canonical"]')->item(0)->getAttribute('href');

        $this->assertSame(route('products.index'), $canonical(route('products.index')));
        $this->assertSame(route('products.index'), $canonical(route('products.index', ['page' => 1])));
        $this->assertSame(route('products.index', ['page' => 2]), $canonical(route('products.index', ['page' => 2])));
        $this->assertSame(
            url('/products?category=zvuk&page=2'),
            $canonical(route('products.index', ['category' => 'zvuk', 'page' => 2])),
        );
        // The raw HTML has the & escaped exactly once.
        $this->get(route('products.index', ['category' => 'zvuk', 'page' => 2]))
            ->assertSee('<link rel="canonical" href="'.url('/products?category=zvuk&amp;page=2').'">', false);

        // A sort or a term only reorders the same list: canonical is the clean URL.
        $this->assertSame(route('products.index', ['category' => 'zvuk']), $canonical(route('products.index', ['category' => 'zvuk', 'sort' => 'price_asc', 'page' => 2])));
        $this->assertSame(route('products.index'), $canonical(route('products.index', ['page' => 2, 'start_date' => '2027-01-08', 'end_date' => '2027-01-10'])));

        // Search results stay out of the index; plain pages don't get a robots tag.
        $this->get(route('products.index', ['q' => 'shure']))->assertSee('<meta name="robots" content="noindex, follow">', false);
        $this->get(route('products.index', ['page' => 2]))->assertDontSee('name="robots"', false);
    }

    public function test_category_sections_wrap_instead_of_scrolling(): void
    {
        Category::factory()->create(['name' => 'Zvuk', 'slug' => 'zvuk']);

        $nav = $this->xpath($this->get(route('products.index'))->getContent())
            ->query('//nav[@aria-label="Kategorie techniky"]/div')->item(0);

        $this->assertStringContainsString('flex-wrap', $nav->getAttribute('class'));
        $this->assertStringNotContainsString('overflow-x-auto', $nav->getAttribute('class'));
    }

    // --- Landing pages and enquiries ---------------------------------------

    public function test_landing_pages_preselect_their_event_type(): void
    {
        $this->get('/ozvuceni-svatby-olomouc')->assertOk()->assertSee('value="Svatba" selected', false)->assertSee('obřad na zahradě bez elektřiny');
        $this->get('/ozvuceni-firemnich-akci-a-konferenci')->assertOk()->assertSee('value="Firemní akce" selected', false)->assertSee('konference pro 100 lidí')->assertDontSee('svatba pro 120 hostů');
        $this->get('/ozvuceni-kapely')->assertOk()->assertSee('value="Koncert" selected', false)->assertDontSee('svatba pro 120 hostů');
        $this->get('/pronajem-reproduktoru-olomouc')->assertOk()->assertDontSee('" selected', false)->assertDontSee('svatba pro 120 hostů');
    }

    public function test_a_failed_enquiry_keeps_the_customers_own_event_type(): void
    {
        // The customer cleared the preselected type and left out the name.
        $this->from('/ozvuceni-svatby-olomouc')->post(route('enquiry.store'), [
            'phone' => '777 123 456', 'event_type' => '', 'message' => 'Ozvučení obřadu',
        ])->assertRedirect()->assertSessionHasErrors('name');
        $this->get('/ozvuceni-svatby-olomouc')->assertOk()
            ->assertDontSee('value="Svatba" selected', false)
            ->assertSee('Ozvučení obřadu');

        // …or picked another one.
        $this->from('/ozvuceni-svatby-olomouc')->post(route('enquiry.store'), [
            'phone' => '777 123 456', 'event_type' => 'Oslava / narozeniny', 'message' => 'Oslava',
        ])->assertSessionHasErrors('name');
        $this->get('/ozvuceni-svatby-olomouc')->assertOk()
            ->assertSee('value="Oslava / narozeniny" selected', false)
            ->assertDontSee('value="Svatba" selected', false);
    }

    public function test_header_enquiry_link_goes_to_the_form_on_the_page(): void
    {
        $this->get('/ozvuceni-firemnich-akci-a-konferenci')->assertSee('<a href="#poptavka" class="nav-link', false);
        $this->get(route('products.index'))->assertSee('<a href="#poptavka" class="nav-link', false);
        $this->get(route('home'))->assertSee('<a href="#poptavka" class="nav-link', false);
        // No form on the cart page: the homepage's.
        $this->get(route('cart.index'))->assertSee('<a href="'.route('home').'#poptavka" class="nav-link', false);
    }

    public function test_wedding_page_tells_the_battery_set_from_the_mains_one(): void
    {
        // The FAQ's prices come from the catalogue ({cena:…}); without the sets
        // the price answer is left out, so put them in.
        $sety = Category::factory()->create(['name' => 'Sety', 'slug' => 'sety']);
        foreach (['set-svatebni-obrad' => 1300, 'set-proslovy-a-hudba' => 950, 'set-dj-party' => 1390, 'set-ziva-kapela' => 6390] as $slug => $price) {
            Product::factory()->create(['name' => $slug, 'slug' => $slug, 'price_per_day' => $price, 'stock' => 1, 'category_id' => $sety->id]);
        }

        $html = $this->get('/ozvuceni-svatby-olomouc')->assertOk()->getContent();
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
        $faq = collect($m[1])->map(fn ($json) => json_decode($json, true))
            ->flatMap(fn ($ld) => $ld['@graph'] ?? [$ld])
            ->firstWhere('@type', 'FAQPage')['mainEntity'];
        $answers = collect($faq)->pluck('acceptedAnswer.text', 'name');

        $price = $answers['Kolik stojí ozvučení svatby?'];
        $this->assertStringNotContainsString('od 950', $price);
        $this->assertStringContainsString('Set Svatební obřad', $price);
        $this->assertStringContainsString("1\u{00A0}300\u{00A0}Kč", $price);
        $this->assertStringContainsString("950\u{00A0}Kč za den a potřebuje zásuvku", $price);
        $this->assertStringContainsString('bez subwooferu', $price);
        $this->assertStringContainsString('hraje na baterii', $answers['Zapojíte techniku i venku, třeba na zahradě?']);
        $this->assertStringContainsString('k setu DJ párty vám ho na přání doplníme za příplatek', $answers['Potřebuju na svatbu subwoofer?']);
    }

    // --- Product photos -----------------------------------------------------

    public function test_cards_use_a_card_sized_photo_and_fall_back_to_the_original(): void
    {
        Storage::fake('public');
        $product = Product::factory()->create(['name' => 'Nexo PS10R2', 'price_per_day' => 500, 'stock' => 2]);
        $media = $product->addMedia(UploadedFile::fake()->image('nexo.jpg', 2400, 1600))->toMediaCollection('avatar');

        $this->assertTrue($media->hasGeneratedConversion('card'));
        [$w, $h] = getimagesize(Storage::disk('public')->path($media->getPathRelativeToRoot('card')));
        $this->assertSame([800, 533], [$w, $h]);

        $this->get(route('products.index'))->assertSee($media->getUrl('card'), false)->assertDontSee('src="'.$media->getUrl().'"', false);
        // The product page keeps the original for zooming.
        $this->get(route('products.show', $product))->assertSee('id="product-main-image" src="'.$media->getUrl().'"', false);

        // A photo whose card copy hasn't been made yet shows the original.
        $media->markAsConversionNotGenerated('card')->save();
        $this->assertSame($media->getUrl(), $product->fresh()->cardImageUrl());
    }

    public function test_a_set_without_a_photo_shows_its_main_components_card_photo(): void
    {
        Storage::fake('public');
        $speaker = Product::factory()->create(['name' => 'JBL Eon Compact One', 'price_per_day' => 500, 'stock' => 2]);
        $mic = Product::factory()->create(['name' => 'Shure SM58', 'price_per_day' => 100, 'stock' => 2]);
        $micPhoto = $mic->addMedia(UploadedFile::fake()->image('mic.jpg', 1600, 1600))->toMediaCollection('avatar');
        $speakerPhoto = $speaker->addMedia(UploadedFile::fake()->image('jbl.jpg', 1600, 1600))->toMediaCollection('avatar');
        $set = Product::factory()->create(['name' => 'Set Svatební obřad', 'price_per_day' => 1300, 'stock' => 2]);
        $set->bundleItems()->attach([$speaker->id => ['amount' => 2], $mic->id => ['amount' => 1]]);

        $this->assertSame($speakerPhoto->getUrl('card'), $set->fresh()->cardImageUrl());
        $this->assertSame($speakerPhoto->getUrl(), $set->fresh()->displayImageUrl());
        $this->get(route('products.index'))->assertSee($speakerPhoto->getUrl('card'), false);
        $this->assertNotSame($micPhoto->getUrl('card'), $set->fresh()->cardImageUrl());
    }

    public function test_avif_photos_keep_their_original_on_cards(): void
    {
        if (! function_exists('imageavif')) {
            $this->markTestSkipped('GD without AVIF.');
        }
        Storage::fake('public');
        // A transparent AVIF, like the Shure SM58 photo that got a black box.
        $im = imagecreatetruecolor(1000, 1000);
        imagesavealpha($im, true);
        imagefill($im, 0, 0, imagecolorallocatealpha($im, 0, 0, 0, 127));
        $path = tempnam(sys_get_temp_dir(), 'avif').'.avif';
        imageavif($im, $path);

        $product = Product::factory()->create(['price_per_day' => 100, 'stock' => 3]);
        $media = $product->addMedia($path)->toMediaCollection('avatar');

        $this->assertFalse($media->fresh()->hasGeneratedConversion('card'));
        $this->assertSame($media->getUrl(), $product->fresh()->cardImageUrl());

        // Even if a card copy was made before (production), the original is shown.
        $media->markAsConversionGenerated('card')->save();
        $this->assertSame($media->getUrl(), $product->fresh()->cardImageUrl());
    }

    public function test_images_task_makes_missing_card_photos(): void
    {
        Storage::fake('public');
        $product = Product::factory()->create(['price_per_day' => 500, 'stock' => 2]);
        $media = $product->addMedia(UploadedFile::fake()->image('old.jpg', 1200, 900))->toMediaCollection('avatar');
        Storage::disk('public')->delete($media->getPathRelativeToRoot('card'));
        $media->markAsConversionNotGenerated('card')->save();

        $result = app(Maintenance::class)->run('images');

        $this->assertTrue($result['ok'], $result['output']);
        $this->assertTrue($media->fresh()->hasGeneratedConversion('card'));
        Storage::disk('public')->assertExists($media->getPathRelativeToRoot('card'));
    }

    public function test_product_without_photo_promises_nothing(): void
    {
        $product = Product::factory()->create(['name' => 'Nexo rack', 'price_per_day' => 500, 'stock' => 1]);

        $this->get(route('products.show', $product))->assertOk()
            ->assertDontSee('Fotka bude doplněna')
            ->assertSee('Ilustrační ikona');
        $this->get(route('products.index'))->assertOk()->assertDontSee('Fotka bude doplněna');
    }
}

<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Support\PriceText;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * FAQ answers name prices as {cena:slug} / {doprava:zone} tokens, filled from
 * the catalogue and config/contact.php, so a price-list change can't leave a
 * stale price in the text.
 */
class PriceTextTest extends TestCase
{
    use RefreshDatabase;

    private const NB = "\u{00A0}";

    private function product(string $slug, int $price, int $stock = 1): Product
    {
        $category = Category::first() ?? Category::factory()->create(['name' => 'Sety', 'slug' => 'sety']);

        return Product::factory()->create(['name' => $slug, 'slug' => $slug, 'price_per_day' => $price, 'stock' => $stock, 'category_id' => $category->id]);
    }

    public function test_fills_product_and_delivery_prices(): void
    {
        $this->product('set-dj-party', 1390);

        $this->assertSame(
            'Set DJ párty stojí 1'.self::NB.'390'.self::NB.'Kč, dovoz v Olomouci '.config('contact.delivery_zones.olomouc.price').self::NB.'Kč.',
            PriceText::fill('Set DJ párty stojí {cena:set-dj-party}, dovoz v Olomouci {doprava:olomouc}.'),
        );
    }

    public function test_an_answer_whose_price_is_missing_is_left_out(): void
    {
        $this->product('set-dj-party', 1390);
        $this->product('set-vyprodany', 900, stock: 0);

        $faq = PriceText::faq([
            ['q' => 'Kolik stojí DJ párty?', 'a' => 'Stojí {cena:set-dj-party}.'],
            ['q' => 'A smazaný set?', 'a' => 'Stojí {cena:set-smazany}.'],
            ['q' => 'A vyprodaný?', 'a' => 'Stojí {cena:set-vyprodany}.'],
            ['q' => 'A doprava dál?', 'a' => 'Stojí {doprava:dal}.'],
            ['q' => 'Bez ceny?', 'a' => 'Ano.'],
        ], 'a');

        $this->assertSame(['Kolik stojí DJ párty?', 'Bez ceny?'], array_column($faq, 'q'));
        $this->assertSame('Stojí 1'.self::NB.'390'.self::NB.'Kč.', $faq[0]['a']);
    }

    public function test_faq_texts_in_config_have_no_hard_coded_prices(): void
    {
        $answers = array_merge(
            array_column(config('seo.faq'), 'a'),
            collect(config('landing.pages'))->flatMap(fn ($p) => array_column($p['faq'] ?? [], 1))->all(),
            collect(config('landing.pages'))->flatMap(fn ($p) => array_column($p['sections'] ?? [], 1))->all(),
        );

        foreach ($answers as $answer) {
            // A range ("10 000–20 000 Kč") is a rough quote for a service, not a price-list price.
            $withoutRanges = preg_replace('/\d[\d\x{00A0} ]*–[\d\x{00A0} ]*\d\s*Kč/u', '', $answer);
            $this->assertDoesNotMatchRegularExpression('/\d\s*Kč/u', $withoutRanges, 'Write prices as {cena:slug} or {doprava:zone}: '.$answer);

            preg_match_all('/\{doprava:([a-z0-9-]+)\}/', $answer, $zones);
            foreach ($zones[1] as $zone) {
                $this->assertIsNumeric(config("contact.delivery_zones.{$zone}.price"), "Unknown or unpriced delivery zone {$zone}");
            }
        }
    }

    public function test_homepage_and_landing_page_show_catalogue_prices(): void
    {
        foreach (['set-proslovy-a-hudba' => 990, 'set-svatebni-obrad' => 1300, 'set-dj-party' => 1390, 'set-mixpult-sq5-stagebox' => 2790, 'set-ziva-kapela' => 6390, 'set-velky-zvuk-nexo' => 6490, 'db-technologies-opera-12' => 500] as $slug => $price) {
            $this->product($slug, $price);
        }

        // A price change in the catalogue (950 → 990) shows up in the text.
        $this->get('/')->assertOk()
            ->assertSee('Proslovy a hudba z mobilu 990'.self::NB.'Kč', false)
            ->assertDontSee('{cena:', false);

        $this->get('/pronajem-reproduktoru-olomouc')->assertOk()
            ->assertSee('Opera 12 stojí 500'.self::NB.'Kč za den', false)
            ->assertSee('stojí 990'.self::NB.'Kč za den', false)
            ->assertDontSee('{cena:', false);
    }
}

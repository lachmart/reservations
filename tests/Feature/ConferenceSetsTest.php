<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConferenceSetsTest extends TestCase
{
    use RefreshDatabase;

    private const CABLE = 'XLR - XLR (Sommer cable + Neutrik) - 10m';

    private const POWER = 'Titanex 3G1,5 H07RN-F, vidlice Legrand, PES ABB 4.zás, délka 10m';

    private const CATALOG = [
        'dB Technologies Opera 12' => [500, 6],
        'Konig&Meyer 21450 black' => [50, 2],
        'Allen&Heath ZEDi-8' => [200, 1],
        'Sennheiser XSW 2-835 B' => [300, 1],
        'AKG WMS40 Mini Dual' => [250, 1],
        self::CABLE => [10, 10],
        self::POWER => [10, 6],
        'Cameo Flat Pro 12 RGBWA' => [200, 8],
        'Varytec LED Studio 150 2900K' => [250, 2],
        'Gravity LS TBTV 28' => [100, 2],
    ];

    private const BASIC = 'database/migrations/2026_12_16_100000_create_conference_basic_set.php';

    private const COMPLETE = 'database/migrations/2026_12_16_100001_create_conference_complete_set.php';

    private Category $sety;

    private function seedCatalog(array $except = []): void
    {
        $this->sety = Category::factory()->create(['name' => 'Sety', 'slug' => 'sety']);
        $zvuk = Category::factory()->create(['name' => 'Zvuk', 'slug' => 'zvuk']);
        foreach (array_diff_key(self::CATALOG, array_flip($except)) as $name => [$price, $stock]) {
            Product::factory()->create(['name' => $name, 'price_per_day' => $price, 'stock' => $stock, 'category_id' => $zvuk->id]);
        }
    }

    private function runMigration(string $migration): void
    {
        (require base_path($migration))->up();
    }

    private function parts(Product $set): array
    {
        return $set->bundleItems->mapWithKeys(fn ($c) => [$c->name => (int) $c->pivot->amount])->all();
    }

    public function test_basic_set_is_sound_and_three_wireless_mics_for_1590(): void
    {
        $this->seedCatalog();
        $this->runMigration(self::BASIC);
        $this->runMigration(self::BASIC);

        $set = Product::where('slug', 'set-konference-zaklad')->sole();
        $this->assertSame(
            ['Set Konference základ (2 bedny, 3 bezdrátové mikrofony)', 1590.0, 1, $this->sety->id],
            [$set->name, (float) $set->price_per_day, (int) $set->stock, $set->category_id],
        );
        $this->assertEqualsCanonicalizing([
            'dB Technologies Opera 12' => 2, 'Konig&Meyer 21450 black' => 2, 'Allen&Heath ZEDi-8' => 1,
            'Sennheiser XSW 2-835 B' => 1, 'AKG WMS40 Mini Dual' => 1, self::CABLE => 2, self::POWER => 2,
        ], $this->parts($set));
        $this->assertStringContainsString('základ', $set->description);

        $this->get(route('products.show', $set))->assertOk()->assertSee('ušetříte 300');
    }

    public function test_complete_set_adds_coloured_pars_and_speaker_light_for_3590(): void
    {
        $this->seedCatalog();
        $this->runMigration(self::COMPLETE);
        $this->runMigration(self::COMPLETE);

        $set = Product::where('slug', 'set-konference-komplet')->sole();
        $this->assertSame(
            ['Set Konference komplet (zvuk + světla ve firemních barvách)', 3590.0, 1, $this->sety->id],
            [$set->name, (float) $set->price_per_day, (int) $set->stock, $set->category_id],
        );
        $this->assertEqualsCanonicalizing([
            'dB Technologies Opera 12' => 2, 'Konig&Meyer 21450 black' => 2, 'Allen&Heath ZEDi-8' => 1,
            'Sennheiser XSW 2-835 B' => 1, 'AKG WMS40 Mini Dual' => 1, self::CABLE => 2, self::POWER => 5,
            'Cameo Flat Pro 12 RGBWA' => 8, 'Varytec LED Studio 150 2900K' => 2, 'Gravity LS TBTV 28' => 2,
        ], $this->parts($set));
        $this->assertStringContainsString('firemních barvách', $set->description);

        $this->get(route('products.show', $set))->assertOk()->assertSee('ušetříte 630');
    }

    public function test_sets_are_not_created_without_their_parts(): void
    {
        $this->seedCatalog(except: ['Cameo Flat Pro 12 RGBWA']);
        $this->runMigration(self::BASIC);
        $this->runMigration(self::COMPLETE);

        $this->assertTrue(Product::where('slug', 'set-konference-zaklad')->exists());
        $this->assertFalse(Product::where('slug', 'set-konference-komplet')->exists());

        Product::query()->delete();
        $this->runMigration(self::BASIC);
        $this->assertSame(0, Product::count());
    }

    public function test_landing_page_offers_both_sets_and_the_home_page_links_to_it(): void
    {
        $this->seedCatalog();
        $this->runMigration(self::BASIC);
        $this->runMigration(self::COMPLETE);
        $url = url('ozvuceni-firemnich-akci-a-konferenci');

        $this->get('/ozvuceni-firemnich-akci-a-konferenci')
            ->assertOk()
            ->assertSee(\App\Support\Czech::nbsp('Ozvučení konferencí a firemních akcí v Olomouci'))
            ->assertSeeInOrder(['Set Konference základ', 'Set Konference komplet'])
            ->assertSee('Cameo Flat Pro 12 RGBWA')
            ->assertSee('"@type":"FAQPage"', false)
            ->assertSee('fakturu', false)
            ->assertSee('id="poptavka"', false);

        $this->get('/sitemap.xml')->assertOk()->assertSee($url);

        // The homepage's "Jak vybrat techniku" line-up links to it, by name
        // only. Checked inside that list (the footer links to it too), and
        // without CSS classes, so a restyle doesn't break the test.
        $home = $this->get('/')->assertOk()
            ->assertDontSee('Bezdrátové mikrofony pro řečníky a sál nasvícený ve firemních barvách.')
            ->getContent();
        $lineup = \Illuminate\Support\Str::between($home, 'Jak vybrat techniku</h2>', '</ul>');
        $this->assertStringContainsString('href="'.$url.'"', $lineup);
        $this->assertStringContainsString(\App\Support\Czech::nbsp('Firemní akce a konference').'</a>', $lineup);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/** The homepage and catalogue changes from docs/plan-homepage-a-rezervace.md. */
class HomepagePlanTest extends TestCase
{
    use RefreshDatabase;

    public function test_co_chystate_lists_six_event_pages_and_not_the_speaker_guide(): void
    {
        $home = $this->get('/')->assertOk()->getContent();
        $lineup = Str::betweenFirst($home, 'Co chystáte?</h2>', '</ul>');

        foreach (['ozvuceni-svatby-olomouc', 'ozvuceni-plesu', 'ozvuceni-sportovnich-akci', 'ozvuceni-oslav-a-vecirku', 'ozvuceni-firemnich-akci-a-konferenci', 'ozvuceni-kapely'] as $slug) {
            $this->assertStringContainsString('href="'.url($slug).'"', $lineup);
        }
        $this->assertSame(6, substr_count($lineup, '<li'));
        $this->assertStringNotContainsString('pronajem-reproduktoru-olomouc', $lineup);

        // The speaker guide stays, in the footer.
        $this->assertStringContainsString('href="'.url('pronajem-reproduktoru-olomouc').'"', $home);
        $this->get('/pronajem-reproduktoru-olomouc')->assertOk();
    }

    public function test_the_zvuk_section_and_its_subcategories_link_the_speaker_guide(): void
    {
        $zvuk = Category::factory()->create(['name' => 'Zvuk', 'slug' => 'zvuk']);
        $aktivni = Category::factory()->create(['name' => 'Reproboxy aktivní', 'slug' => 'reproboxy-aktivni', 'parent_id' => $zvuk->id]);
        Product::factory()->create(['name' => 'dB Technologies Opera 12', 'price_per_day' => 500, 'stock' => 6, 'category_id' => $aktivni->id]);

        foreach (['zvuk', 'reproboxy-aktivni'] as $slug) {
            $this->get(route('products.index', ['category' => $slug]))->assertOk()
                ->assertSee('Jak vybrat reproduktor a kolik stojí')
                ->assertSee('href="'.url('/pronajem-reproduktoru-olomouc').'"', false);
        }
    }

    public function test_homepage_sets_show_a_short_name_their_contents_and_a_price(): void
    {
        $sety = Category::factory()->create(['name' => 'Sety', 'slug' => 'sety']);
        $zvuk = Category::factory()->create(['name' => 'Zvuk', 'slug' => 'zvuk']);
        $stativy = Category::factory()->create(['name' => 'Stativy', 'slug' => 'stativy', 'parent_id' => $zvuk->id]);
        $speaker = Product::factory()->create(['name' => 'dB Technologies Opera 15', 'price_per_day' => 500, 'stock' => 2, 'category_id' => $zvuk->id]);
        $stand = Product::factory()->create(['name' => 'Konig&Meyer 21450 black', 'price_per_day' => 50, 'stock' => 2, 'category_id' => $stativy->id]);
        $set = Product::factory()->create(['name' => 'Set DJ párty (2 reproduktory, mixpult, světla)', 'slug' => 'set-dj-party', 'price_per_day' => 1390, 'stock' => 1, 'category_id' => $sety->id]);
        $set->bundleItems()->attach([$speaker->id => ['amount' => 2], $stand->id => ['amount' => 2]]);

        $html = $this->get('/')->assertOk()->getContent();
        $sets = Str::betweenFirst($html, 'Hotové sety na akci', 'Vybrané');

        $this->assertStringContainsString('>DJ párty</a>', $sets);
        $this->assertStringNotContainsString('Set DJ párty', $sets);
        $this->assertStringNotContainsString('>Set<', $sets);
        $this->assertStringContainsString('2×&nbsp;dB Technologies Opera 15', $sets);
        $this->assertStringContainsString('+ stativy', $sets);
        $this->assertStringContainsString('1 390&nbsp;Kč', $sets);
        $this->assertStringContainsString('add-to-cart-form', $sets);
    }

    public function test_stage_and_distro_get_czech_names_and_keep_their_urls(): void
    {
        Category::factory()->create(['name' => 'Stage', 'slug' => 'stage']);
        Category::factory()->create(['name' => 'Distro', 'slug' => 'distro']);
        Category::factory()->create(['name' => 'Moje rozvody', 'slug' => 'distro-2']);

        (require base_path('database/migrations/2026_12_17_000000_rename_stage_and_distro_categories.php'))->up();

        $this->assertSame('Pódiová technika', DB::table('categories')->where('slug', 'stage')->value('name'));
        $this->assertSame('Elektro a rozvody', DB::table('categories')->where('slug', 'distro')->value('name'));
        $this->assertSame('Moje rozvody', DB::table('categories')->where('slug', 'distro-2')->value('name'));
    }

    public function test_the_parties_page_bills_a_saturday_as_one_day_and_prefills_the_enquiry(): void
    {
        $sety = Category::factory()->create(['name' => 'Sety', 'slug' => 'sety']);
        Product::factory()->create(['name' => 'Set Proslovy a hudba', 'slug' => 'set-proslovy-a-hudba', 'price_per_day' => 950, 'stock' => 1, 'category_id' => $sety->id]);

        $this->get('/ozvuceni-oslav-a-vecirku')->assertOk()
            ->assertSee('Ozvučení oslavy a večírku')
            ->assertSee("jeden den akce, tedy 950\u{00A0}Kč", false)
            ->assertSee('value="Oslava / narozeniny" selected', false);
        $this->get('/sitemap.xml')->assertSee(url('/ozvuceni-oslav-a-vecirku'));
    }
}

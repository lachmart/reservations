<?php

namespace Tests\Feature;

use App\Filament\Resources\ProductResource\Pages\EditProduct;
use App\Mcp\Servers\AdminServer;
use App\Mcp\Tools\AttachProductManual;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\MediaLibrary\MediaCollections\Exceptions\FileUnacceptableForCollection;
use Tests\TestCase;

class ProductManualsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function pdf(string $name = 'navod.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");
    }

    public function test_product_page_offers_the_manual_for_download(): void
    {
        $product = Product::factory()->create(['name' => 'Cameo Thunderwash 600 RGBW']);
        $media = $product->addMedia($this->pdf())->toMediaCollection('manuals');

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('Návod k obsluze')
            ->assertSee($media->getUrl(), false);
    }

    public function test_set_page_also_offers_the_manuals_of_its_items(): void
    {
        $mixer = Product::factory()->create(['name' => 'Allen&Heath CQ-20B']);
        $mixer->addMedia($this->pdf('cz.pdf'))->usingName('Návod k obsluze – CQ')->toMediaCollection('manuals');
        $mixer->addMedia($this->pdf('en.pdf'))->usingName('Originální návod výrobce (anglicky)')->toMediaCollection('manuals');
        $speaker = Product::factory()->create(['name' => 'dB Technologies Opera 15']);
        $speakerManual = $speaker->addMedia($this->pdf())->toMediaCollection('manuals');
        $cable = Product::factory()->create(['name' => 'XLR kabel 10 m']);

        $set = Product::factory()->create(['name' => 'Set DJ párty']);
        $set->bundleItems()->attach($mixer->id, ['amount' => 1]);
        $set->bundleItems()->attach($speaker->id, ['amount' => 2]);
        $set->bundleItems()->attach($cable->id, ['amount' => 2]);
        $setManual = $set->addMedia($this->pdf('set.pdf'))->toMediaCollection('manuals');

        $this->get(route('products.show', $set))
            ->assertOk()
            ->assertSee('Návod k obsluze – Set DJ párty')
            ->assertSee($setManual->getUrl())
            ->assertSee('Návody k jednotlivým kusům v setu')
            ->assertSee('Návod k obsluze – dB Technologies Opera 15')
            ->assertSee($speakerManual->getUrl())
            ->assertSee('Allen&amp;Heath CQ-20B: Originální návod výrobce (anglicky)', false)
            ->assertSee('Allen&amp;Heath CQ-20B: Návod k obsluze', false)
            ->assertDontSee('Návod k obsluze – CQ')
            ->assertDontSee('Návod k obsluze – XLR kabel 10 m');
    }

    public function test_product_page_without_a_manual_has_no_manual_section(): void
    {
        $product = Product::factory()->create();

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertDontSee('Návod k obsluze');
    }

    public function test_manual_is_not_used_as_a_product_photo(): void
    {
        $product = Product::factory()->create();
        $product->addMedia($this->pdf())->toMediaCollection('manuals');

        $this->assertSame('', $product->getFirstMediaUrl());
        $this->assertFalse($product->getFirstMedia('manuals')->hasGeneratedConversion('thumb'));
    }

    public function test_manuals_collection_rejects_non_pdf_files(): void
    {
        $product = Product::factory()->create();

        $this->expectException(FileUnacceptableForCollection::class);
        $product->addMedia(UploadedFile::fake()->image('photo.jpg'))->toMediaCollection('manuals');
    }

    public function test_mcp_tool_attaches_a_bundled_manual(): void
    {
        $product = Product::factory()->create(['name' => 'Cameo Thunderwash 600 RGBW']);
        $product->addMedia($this->pdf('stary.pdf'))->toMediaCollection('manuals');

        AdminServer::tool(AttachProductManual::class, [
            'product_id' => $product->id,
            'bundled_file' => 'navod-cameo-thunderwash-600-rgbw.pdf',
        ])->assertOk()->assertSee('navod-cameo-thunderwash-600-rgbw.pdf');

        $manuals = $product->fresh()->getMedia('manuals');
        $this->assertCount(1, $manuals);
        $this->assertSame('Návod k obsluze – Cameo Thunderwash 600 RGBW', $manuals->first()->name);
        $this->assertSame('application/pdf', $manuals->first()->mime_type);
    }

    public function test_mcp_tool_downloads_a_manual_from_a_url(): void
    {
        Http::fake(['example.com/*' => Http::response("%PDF-1.4\n%%EOF\n", 200, ['Content-Type' => 'application/pdf'])]);
        $product = Product::factory()->create();

        AdminServer::tool(AttachProductManual::class, [
            'product_id' => $product->id,
            'pdf_url' => 'https://example.com/navod.pdf',
            'title' => 'Rychlý návod',
        ])->assertOk();

        $this->assertSame('Rychlý návod', $product->fresh()->getFirstMedia('manuals')->name);
    }

    public function test_mcp_tool_keeps_a_second_manual_under_its_own_file_name(): void
    {
        $product = Product::factory()->create(['name' => 'Allen&Heath CQ-20B (rack)']);
        $tool = AttachProductManual::class;

        AdminServer::tool($tool, [
            'product_id' => $product->id,
            'bundled_file' => 'navod-cameo-thunderwash-600-rgbw.pdf',
        ])->assertOk();
        AdminServer::tool($tool, [
            'product_id' => $product->id,
            'bundled_file' => 'navod-varytec-led-studio-150.pdf',
            'title' => 'Originální návod výrobce (anglicky)',
            'file_name' => 'Allen Heath CQ User Guide.pdf',
            'replace' => false,
        ])->assertOk()->assertSee('allen-heath-cq-user-guide.pdf');

        $this->assertSame(
            ['navod-allenheath-cq-20b-rack.pdf', 'allen-heath-cq-user-guide.pdf'],
            $product->fresh()->getMedia('manuals')->pluck('file_name')->all(),
        );
    }

    public function test_mcp_tool_rejects_unknown_files_and_non_pdfs(): void
    {
        Http::fake(['example.com/*' => Http::response('<html></html>')]);
        $product = Product::factory()->create();

        AdminServer::tool(AttachProductManual::class, [
            'product_id' => $product->id,
            'bundled_file' => '../../.env',
        ])->assertHasErrors();

        AdminServer::tool(AttachProductManual::class, [
            'product_id' => $product->id,
            'pdf_url' => 'https://example.com/page',
        ])->assertHasErrors(['The file is not a PDF.']);

        $this->assertCount(0, $product->fresh()->getMedia('manuals'));
    }

    public function test_admin_edit_form_shows_the_manuals(): void
    {
        $this->actingAs(User::factory()->create());
        $product = Product::factory()->create();
        $product->addMedia($this->pdf())->toMediaCollection('manuals');

        $page = Livewire::test(EditProduct::class, ['record' => $product->getKey()])->assertSuccessful();

        $this->assertCount(1, $page->get('data.manuals'));
    }
}

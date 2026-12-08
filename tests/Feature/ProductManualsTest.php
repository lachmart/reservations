<?php

namespace Tests\Feature;

use App\Filament\Resources\ProductResource\Pages\EditProduct;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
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

        $this->expectException(\Spatie\MediaLibrary\MediaCollections\Exceptions\FileUnacceptableForCollection::class);
        $product->addMedia(UploadedFile::fake()->image('photo.jpg'))->toMediaCollection('manuals');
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

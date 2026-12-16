<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductGalleryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function photo(Product $product, string $collection, string $name): string
    {
        return $product->addMedia(UploadedFile::fake()->image($name, 120, 90))
            ->toMediaCollection($collection)
            ->getUrl();
    }

    public function test_main_photo_has_a_thumbnail_next_to_the_gallery_photos(): void
    {
        // Like the trailer: main photo in "avatar", a second one in the gallery.
        $product = Product::factory()->create(['price_per_day' => 500, 'stock' => 1]);
        $main = $this->photo($product, 'avatar', 'main.jpg');
        $second = $this->photo($product, 'product-images', 'second.jpg');

        $html = $this->get(route('products.show', $product))->assertOk()->getContent();

        $this->assertStringContainsString('id="product-main-image" src="'.$main.'"', $html);
        // Both photos can be picked, the main one first, so you can go back to it.
        $this->assertSame([$main, $second], $this->thumbnailUrls($html));
    }

    public function test_a_single_photo_shows_no_thumbnails(): void
    {
        $product = Product::factory()->create(['price_per_day' => 500, 'stock' => 1]);
        $this->photo($product, 'product-images', 'only.jpg');

        $html = $this->get(route('products.show', $product))->assertOk()->getContent();

        $this->assertSame([], $this->thumbnailUrls($html));
    }

    /** @return list<string> */
    private function thumbnailUrls(string $html): array
    {
        preg_match_all('/data-full-url="([^"]+)"/', $html, $m);

        return $m[1];
    }
}

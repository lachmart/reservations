<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_without_photo_has_no_product_markup_but_keeps_breadcrumbs(): void
    {
        $p = Product::factory()->create(['stock' => 2, 'price_per_day' => 100]);

        $this->get(route('products.show', $p))
            ->assertOk()
            ->assertDontSee('"@type":"Product"', false)
            ->assertSee('"@type":"BreadcrumbList"', false);
    }
}

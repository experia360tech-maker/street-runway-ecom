<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StreetRunwayCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_preview_and_repeat_import_preserve_stock_and_galleries(): void
    {
        config(['shop.currency' => 'INR']);
        $this->artisan('catalog:street-runway')->assertSuccessful();
        $this->assertDatabaseCount('categories', 0);
        $vendor = User::factory()->create(['email' => 'vendor@streetrunway.test', 'role' => 'vendor', 'is_active' => true]);
        $vendor->vendorProfile()->create(['business_name' => 'Street Runway', 'status' => 'approved']);
        $this->artisan('catalog:street-runway --apply')->assertSuccessful();
        $this->assertDatabaseHas('products', ['sku' => 'RUNWAY-p1', 'stock' => 64, 'price' => 2499]);
        Product::where('sku', 'RUNWAY-p1')->update(['stock' => 3]);
        $this->artisan('catalog:street-runway --apply')->assertSuccessful();
        $this->assertDatabaseHas('products', ['sku' => 'RUNWAY-p1', 'stock' => 3]);
        $this->assertDatabaseCount('products', 24);
        $this->assertDatabaseMissing('products', ['sku' => 'RUNWAY-p17']);
        $this->getJson('/api/v1/products?per_page=50')->assertOk()->assertJsonCount(24, 'data');
        $this->getJson('/api/v1/products?category=kids')->assertOk()->assertJsonCount(3, 'data')->assertJsonFragment(['name' => 'Tiered Puff-Sleeve Dress'])->assertJsonMissing(['name' => 'Linen Wrap Midi Dress']);
        $this->getJson('/api/v1/products?category=trousers')->assertOk()->assertJsonCount(1, 'data')->assertJsonFragment(['name' => 'Wide-Leg Pleated Trousers']);
        $this->assertDatabaseHas('products', ['sku' => 'RUNWAY-p28', 'name' => 'Neroli Bloom Body Mist', 'stock' => 95]);
        $this->assertDatabaseCount('product_images', 49);
        $this->getJson('/api/v1/categories')->assertOk()->assertJsonCount(5, 'data');
        $this->assertDatabaseCount('categories', 21);
        $this->getJson('/api/v1/products?category=blazers')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/products?category=men')->assertOk()->assertJsonCount(6, 'data');
        $this->getJson('/api/v1/products?category=women')->assertOk()->assertJsonCount(7, 'data');
        $this->getJson('/api/v1/products?category=footwear')->assertOk()->assertJsonCount(0, 'data');
    }
}

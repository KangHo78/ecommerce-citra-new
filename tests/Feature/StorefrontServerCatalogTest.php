<?php

namespace Tests\Feature;

use App\Models\MainCategory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Variant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Katalog toko per halaman dari server (beranda, kategori, cari) supaya ribuan barang ERP tidak dimuat sekaligus. */
class StorefrontServerCatalogTest extends TestCase
{
    use RefreshDatabase;

    private function product(string $name, int $price, int $stock, ?int $mainCategoryId = null): Product
    {
        $product = Product::query()->create([
            'name' => $name,
            'slug' => str($name)->slug()->toString(),
            'description' => 'Barang uji katalog.',
            'status' => 'active',
            'main_category_id' => $mainCategoryId,
        ]);
        $variant = Variant::query()->firstOrCreate(['name' => 'Varian', 'value' => 'Standar']);
        ProductVariant::query()->create(['product_id' => $product->id, 'variant_id' => $variant->id, 'sku' => 'SKU-'.$product->id, 'price' => $price, 'stock' => $stock]);

        return $product;
    }

    public function test_catalog_endpoint_pages_filters_and_sorts_in_the_database(): void
    {
        $fitting = MainCategory::query()->create(['name' => 'Fitting Uji', 'slug' => 'fitting-uji']);
        foreach (range(1, 15) as $i) {
            $this->product("Elbow Uji {$i}", 1000 * $i, $i % 2, $fitting->id);
        }
        $this->product('Valve Uji', 99000, 3);

        $first = $this->getJson(route('frontend.catalog.products', ['per_page' => 12]))
            ->assertOk()->assertJsonPath('total', 16)->assertJsonPath('last_page', 2)->json();
        $this->assertCount(12, $first['data']);
        $this->assertSame('Valve Uji', $first['data'][0]['name'], 'terbaru dulu');

        $this->getJson(route('frontend.catalog.products', ['per_page' => 12, 'page' => 2]))->assertOk()->assertJsonCount(4, 'data');

        $cheap = $this->getJson(route('frontend.catalog.products', ['parents' => ['fitting-uji'], 'sort' => 'cheap', 'per_page' => 3]))
            ->assertOk()->assertJsonPath('total', 15)->json('data');
        $this->assertSame(['Elbow Uji 1', 'Elbow Uji 2', 'Elbow Uji 3'], array_column($cheap, 'name'));

        $this->getJson(route('frontend.catalog.products', ['parents' => ['fitting-uji'], 'stock' => 1]))->assertOk()->assertJsonPath('total', 8);
        $this->getJson(route('frontend.catalog.products', ['q' => 'valve', 'view' => 'search']))
            ->assertOk()->assertJsonPath('total', 1)->assertJsonPath('data.0.name', 'Valve Uji');
    }

    public function test_pages_render_only_the_first_page_of_products(): void
    {
        foreach (range(1, 30) as $i) {
            $this->product("Baut Uji {$i}", 500, 10);
        }

        $html = $this->get(route('frontend.kategori'))->assertOk()->getContent();
        $this->assertSame(12, substr_count($html, '"productVariantId"'), 'kategori: hanya 12 kartu pertama di halaman');
        $this->assertStringContainsString('let productsTotal = 30', $html);

        $search = $this->get(route('frontend.search', ['q' => 'baut']))->assertOk()->getContent();
        $this->assertStringContainsString('let resultsTotal = 30', $search);
    }
}

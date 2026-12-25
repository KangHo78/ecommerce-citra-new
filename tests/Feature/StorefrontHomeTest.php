<?php

namespace Tests\Feature;

use App\Models\MainCategory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\User;
use App\Models\Variant;
use App\Services\StorefrontCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Beranda: produk bergantian antar kategori, kategori tampil di atas, bagian tanpa data tidak tampil. */
class StorefrontHomeTest extends TestCase
{
    use RefreshDatabase;

    private function product(string $name, MainCategory $category): Product
    {
        $product = Product::query()->create(['name' => $name, 'slug' => str($name)->slug()->toString(), 'status' => 'active', 'main_category_id' => $category->id]);
        $variant = Variant::query()->firstOrCreate(['name' => 'Varian', 'value' => 'Standar']);
        ProductVariant::query()->create(['product_id' => $product->id, 'variant_id' => $variant->id, 'sku' => 'SKU-'.$product->id, 'price' => 1000, 'stock' => 5]);

        return $product;
    }

    public function test_home_alternates_categories_and_puts_real_best_sellers_first(): void
    {
        config(['mobile-spa.enabled' => true]);
        $category = fn (string $name) => MainCategory::query()->create(['name' => $name, 'slug' => str($name)->slug()->toString()]);
        [$pipe, $flange, $bolt] = [$category('PIPE'), $category('FLANGE'), $category('BOLT NUT')];
        $this->product('Pipa A', $pipe);
        $best = $this->product('Pipa Laku', $pipe);
        $this->product('Flange A', $flange);
        // Kategori yang paling akhir diimpor tidak boleh memenuhi beranda.
        foreach (range(1, 15) as $i) {
            $this->product('Baut Jenis '.chr(64 + $i), $bolt);
        }
        $transaction = Transaction::query()->create(['user_id' => User::factory()->create()->id, 'invoice_no' => 'T-1', 'order_id' => 'T-1', 'status' => 'selesai', 'grand_total' => 1000]);
        TransactionDetail::query()->create(['transaction_id' => $transaction->id, 'product_id' => $best->id, 'product_name' => $best->name, 'quantity' => 1, 'price' => 1000, 'subtotal' => 1000]);
        StorefrontCatalog::flush();

        $response = $this->get('/')->assertOk()->assertSee('data-testid="home-categories"', false)->assertDontSee('rekomendasiGrid');
        $expected = ['Pipa Laku', 'Pipa A', 'Flange A', 'Baut Jenis O', 'Baut Jenis N'];
        $this->assertSame($expected, array_slice(array_column($response->viewData('productsJson'), 'name'), 0, 5));
        $this->assertSame($expected, array_slice(array_column($this->getJson('/api/mobile/v1/home')->assertOk()->json('data.featured_products'), 'name'), 0, 5));

        $first = $this->getJson(route('frontend.catalog.products', ['view' => 'home', 'sort' => 'featured', 'per_page' => 12, 'stock' => 1]))->assertOk()->assertJsonPath('total', 18)->json('data');
        $second = $this->getJson(route('frontend.catalog.products', ['view' => 'home', 'sort' => 'featured', 'per_page' => 12, 'page' => 2, 'stock' => 1]))->assertOk()->json('data');
        $this->assertCount(18, array_unique([...array_column($first, 'id'), ...array_column($second, 'id')]), 'halaman berikutnya tidak mengulang produk');
    }
}

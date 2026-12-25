<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\User;
use App\Models\Variant;
use App\Services\StorefrontCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Label "Terlaris"/"Baru" harus berasal dari penjualan dan tanggal produk, bukan dari urutan kartu. */
class StorefrontProductBadgeTest extends TestCase
{
    use RefreshDatabase;

    private function product(string $name, int $daysOld = 90): Product
    {
        $product = Product::query()->create(['name' => $name, 'slug' => str($name)->slug()->toString(), 'status' => 'active']);
        Product::query()->whereKey($product->id)->update(['created_at' => now()->subDays($daysOld)]);
        $variant = Variant::query()->firstOrCreate(['name' => 'Varian', 'value' => 'Standar']);
        ProductVariant::query()->create(['product_id' => $product->id, 'variant_id' => $variant->id, 'sku' => 'SKU-'.$product->id, 'price' => 1000, 'stock' => 5]);

        return $product;
    }

    private function sell(Product $product, int $quantity, string $status = 'selesai'): void
    {
        $transaction = Transaction::query()->create([
            'user_id' => User::factory()->create()->id, 'invoice_no' => $code = 'TRX-'.uniqid(), 'order_id' => $code, 'status' => $status, 'grand_total' => 1000 * $quantity,
        ]);
        TransactionDetail::query()->create([
            'transaction_id' => $transaction->id, 'product_id' => $product->id, 'product_variant_id' => $product->productVariants()->value('id'),
            'product_name' => $product->name, 'quantity' => $quantity, 'price' => 1000, 'subtotal' => 1000 * $quantity,
        ]);
    }

    /** @return array<string, ?string> nama => label */
    private function badges(): array
    {
        StorefrontCatalog::flush();

        return collect($this->getJson(route('frontend.catalog.products', ['per_page' => 60]))->assertOk()->json('data'))->pluck('badge', 'name')->all();
    }

    public function test_products_without_sales_get_no_badge_regardless_of_position(): void
    {
        foreach (range(1, 12) as $i) {
            $this->product("Mur {$i}");
        }

        $this->assertSame([null], array_values(array_unique($this->badges())));
    }

    public function test_badges_reflect_real_sales_and_age(): void
    {
        $this->sell($this->product('Laku'), 5);
        $this->sell($this->product('Kurang laku'), 4);
        $this->sell($this->product('Batal'), 50, 'dibatalkan');
        $this->product('Produk baru', 2);

        $badges = $this->badges();
        $this->assertSame('best', $badges['Laku']);
        $this->assertNull($badges['Kurang laku']);
        $this->assertNull($badges['Batal']);
        $this->assertSame('new', $badges['Produk baru']);
    }

    public function test_new_badge_is_skipped_after_a_bulk_import(): void
    {
        config(['storefront.badges.new_max' => 3]);
        foreach (range(1, 4) as $i) {
            $this->product("Impor {$i}", 0);
        }

        $this->assertSame([null], array_values(array_unique($this->badges())));
    }
}

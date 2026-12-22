<?php

namespace Tests\Feature;

use App\Models\AttributeDefinition;
use App\Models\Company;
use App\Models\CompanySetting;
use App\Models\MainCategory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ProductVariantAttribute;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Erp\ErpCatalogSync;
use App\Services\Erp\ErpConnection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Integrasi ERP DK tahap katalog: sinkron barang/varian/harga/foto/stok, webhook bertanda tangan, admin barang terkunci. */
class ErpCatalogSyncTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->withoutVite();
        $this->company = Company::query()->where('slug', 'boq')->firstOrFail();
        ErpConnection::save($this->company->id, ['erp_enabled' => true, 'erp_base_url' => 'https://erp.test/api/v1', 'erp_api_key' => 'erpdk_kunci', 'erp_webhook_secret' => 'rahasia',
            'erp_price_level_id' => 2, 'erp_warehouse_codes' => '']);
        Http::fake([
            'erp.test/api/v1/products*' => Http::response(['data' => [[
                'id' => 12, 'code' => 'BRG-12', 'name' => 'Baut hex M10', 'category' => 'Baut > Baut hex', 'base_unit' => 'PCS', 'active' => true, 'weight' => '0.0120', 'description' => 'Galvanis',
                'images' => [['id' => 7, 'variant_id' => null, 'position' => 0, 'url' => 'https://erp.test/api/v1/product-images/7/large?v=111']],
                'variants' => [['id' => 31, 'sku' => 'BT-M10', 'name' => null, 'options' => [], 'base_price' => '1500.00', 'weight' => null, 'active' => true,
                    'prices' => [['price_level_id' => 2, 'unit' => 'PCS', 'price' => '1400.00']]]],
            ]], 'meta' => ['page' => 1, 'per_page' => 100, 'total' => 1, 'last_page' => 1]]),
            'erp.test/api/v1/stock*' => Http::response(['data' => [
                ['variant_id' => 31, 'sku' => 'BT-M10', 'available' => '120.0000'], ['variant_id' => 31, 'sku' => 'BT-M10', 'available' => '-5.0000'],
            ], 'meta' => ['page' => 1, 'per_page' => 100, 'total' => 2, 'last_page' => 1]]),
            'erp.test/api/v1/product-images/*' => Http::response('WEBPDATA', 200, ['Content-Type' => 'image/webp']),
        ]);
    }

    public function test_catalog_sync_copies_products_variants_prices_images_and_stock(): void
    {
        $stats = app(ErpCatalogSync::class)->run(ErpConnection::for($this->company->id), true);

        $this->assertSame(1, $stats['products']);
        $product = Product::query()->where('company_id', $this->company->id)->where('erp_product_id', 12)->firstOrFail();
        $this->assertSame('Baut hex M10', $product->name);
        $this->assertSame('active', $product->status);
        $this->assertSame('Baut', $product->mainCategory->name);
        $this->assertSame('Baut hex', $product->categoryDetail->name);
        $variant = ProductVariant::query()->where('erp_variant_id', 31)->firstOrFail();
        $this->assertSame('BT-M10', $variant->sku);
        $this->assertEquals(1400, (float) $variant->price);
        $this->assertSame(12, (int) $variant->weight_grams);
        $this->assertSame(115, (int) $variant->stock);
        Storage::disk('public')->assertExists($variant->image);
        Http::assertSent(fn ($r) => $r->hasHeader('Authorization', 'Bearer erpdk_kunci'));

        // Sinkron kedua: foto versi sama tidak diunduh ulang, data tidak berlipat.
        app(ErpCatalogSync::class)->run(ErpConnection::for($this->company->id));
        $this->assertSame(1, Product::query()->where('erp_product_id', 12)->count());
        Http::assertSentCount(5);
    }

    public function test_signed_webhook_updates_stock_and_rejects_bad_signatures(): void
    {
        app(ErpCatalogSync::class)->run(ErpConnection::for($this->company->id), true);
        ProductVariant::query()->where('erp_variant_id', 31)->update(['stock' => 1]);
        $body = json_encode(['id' => 'u1', 'event' => 'stock.changed', 'data' => ['variant_ids' => [31], 'skus' => ['BT-M10']]]);
        $ts = (string) time();
        $send = fn (string $sig) => $this->call('POST', "/api/erp/webhook/{$this->company->slug}", [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_X_ERP_TIMESTAMP' => $ts, 'HTTP_X_ERP_SIGNATURE' => $sig, 'HTTP_ACCEPT' => 'application/json'], $body);

        $send('sha256=salah')->assertStatus(401);
        $send('sha256='.hash_hmac('sha256', "{$ts}.{$body}", 'rahasia'))->assertOk();
        $this->assertSame(115, (int) ProductVariant::query()->where('erp_variant_id', 31)->value('stock'));
    }

    public function test_admin_cannot_edit_erp_managed_products_and_settings_hide_the_key(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get(route('products.create'))->assertRedirect(route('products.index'));
        $this->get(route('products.index'))->assertOk()->assertSee('Barang dikelola di ERP')->assertDontSee('Add New Product')->assertDontSee('Import Excel');
        $this->get(route('pages.settings', ['tab' => 'erp']))->assertOk()->assertSee('Koneksi ERP')->assertDontSee('erpdk_kunci');
        $this->assertNotSame('erpdk_kunci', CompanySetting::values($this->company->id)['erp_api_key']);

        CompanySetting::setMany($this->company->id, ['erp_enabled' => '0']);
        $this->get(route('products.create'))->assertOk();
        $this->get(route('products.index'))->assertOk()->assertSee('Add New Product');
    }

    public function test_catalog_sync_writes_erp_product_and_variant_attributes(): void
    {
        Http::swap(new Factory);
        Http::fake(['erp.test/api/v1/products*' => Http::response(['data' => [[
            'id' => 40, 'code' => 'BRG-40', 'name' => 'Half coupling SS304', 'category' => 'Fitting', 'base_unit' => 'PCS', 'active' => true, 'weight' => null,
            'attributes' => [['id' => 1, 'name' => 'Material', 'unit' => null, 'value' => 'SS304']],
            'variants' => [
                ['id' => 41, 'sku' => 'HC-12', 'options' => ['Ukuran' => '1/2'], 'base_price' => '13000', 'active' => true, 'prices' => [], 'attributes' => [['id' => 2, 'name' => 'Panjang', 'unit' => 'mm', 'value' => '25']]],
                ['id' => 42, 'sku' => 'HC-34', 'options' => ['Ukuran' => '3/4'], 'base_price' => '15000', 'active' => true, 'prices' => [], 'attributes' => [['id' => 2, 'name' => 'Panjang', 'unit' => 'mm', 'value' => '30']]],
            ],
        ]], 'meta' => ['page' => 1, 'per_page' => 100, 'total' => 1, 'last_page' => 1]]), 'erp.test/api/v1/stock*' => Http::response(['data' => [], 'meta' => ['page' => 1, 'last_page' => 1]])]);
        $old = AttributeDefinition::query()->create(['code' => 'lama_uji', 'name' => 'Lama uji', 'data_type' => 'text']);

        app(ErpCatalogSync::class)->run(ErpConnection::for($this->company->id), true);

        $variant = ProductVariant::query()->where('erp_variant_id', 42)->firstOrFail();
        ProductVariantAttribute::query()->create(['product_variant_id' => $variant->id, 'attribute_definition_id' => $old->id, 'value_text' => 'x']);
        app(ErpCatalogSync::class)->run(ErpConnection::for($this->company->id), true);

        $values = $variant->fresh()->attributeValues()->with('definition')->get()->mapWithKeys(fn ($a) => [$a->definition->name => $a->value_text ?? (string) (float) $a->value_number]);
        $this->assertEquals(['Material' => 'SS304', 'Panjang' => '30'], $values->sortKeys()->all());
        $this->assertSame('number', AttributeDefinition::query()->where('name', 'Panjang')->value('data_type'));
    }

    public function test_products_without_erp_price_sync_as_inactive_instead_of_failing(): void
    {
        Http::swap(new Factory);
        Http::fake(['erp.test/api/v1/products*' => Http::response(['data' => [[
            'id' => 40, 'code' => 'BRG-40', 'name' => 'Mur M8', 'category' => null, 'base_unit' => 'PCS', 'active' => true, 'weight' => null, 'description' => null, 'images' => [],
            'variants' => [['id' => 70, 'sku' => 'MR-M8', 'name' => null, 'options' => [], 'base_price' => null, 'weight' => null, 'active' => true,
                'prices' => [['price_level_id' => 2, 'unit' => 'PCS', 'price' => null]]]],
        ]], 'meta' => ['page' => 1, 'per_page' => 100, 'total' => 1, 'last_page' => 1]]),
            'erp.test/api/v1/stock*' => Http::response(['data' => [], 'meta' => ['page' => 1, 'per_page' => 100, 'total' => 0, 'last_page' => 1]])]);

        app(ErpCatalogSync::class)->run(ErpConnection::for($this->company->id), true);

        $product = Product::query()->where('company_id', $this->company->id)->where('erp_product_id', 40)->firstOrFail();
        $this->assertSame('inactive', $product->status);
        $this->assertSame(0.0, (float) ProductVariant::query()->where('erp_variant_id', 70)->value('price'));
    }

    public function test_products_deleted_in_erp_are_deleted_or_hidden_when_already_sold(): void
    {
        $erp = ErpConnection::for($this->company->id);
        app(ErpCatalogSync::class)->run($erp, true);
        $product = Product::query()->where('company_id', $this->company->id)->where('erp_product_id', 12)->firstOrFail();
        $body = json_encode(['id' => 'd1', 'event' => 'product.deleted', 'data' => ['product_ids' => [12], 'codes' => ['BRG-12'], 'skus' => ['BT-M10']]]);
        $ts = (string) time();
        $send = fn () => $this->call('POST', "/api/erp/webhook/{$this->company->slug}", [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_X_ERP_TIMESTAMP' => $ts, 'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_ERP_SIGNATURE' => 'sha256='.hash_hmac('sha256', "{$ts}.{$body}", 'rahasia')], $body);

        // Sudah pernah dibeli: disembunyikan, riwayat tetap.
        $tx = Transaction::withoutEvents(fn () => Transaction::create(['company_id' => $this->company->id, 'source' => 'checkout',
            'invoice_no' => 'INV-DEL-1', 'order_id' => 'ORD-DEL-1', 'status' => 'selesai', 'subtotal_amount' => 1400, 'shipping_cost' => 0, 'discount_amount' => 0, 'grand_total' => 1400]));
        $detail = $tx->details()->create(['product_id' => $product->id, 'product_name' => 'Baut hex M10', 'sku' => 'BT-M10', 'price' => 1400, 'quantity' => 1, 'subtotal' => 1400, 'discount_amount' => 0]);
        $send()->assertOk();
        $this->assertSame('inactive', $product->fresh()->status);
        $this->assertSame(0, (int) ProductVariant::query()->where('erp_variant_id', 31)->value('stock'));

        // Belum pernah dibeli: dihapus.
        $detail->delete();
        $send()->assertOk();
        $this->assertNull(Product::query()->find($product->id));
    }

    public function test_full_sync_removes_products_missing_from_erp(): void
    {
        app(ErpCatalogSync::class)->run(ErpConnection::for($this->company->id), true);
        Http::swap(new Factory);
        Http::fake(['erp.test/api/v1/products*' => Http::response(['data' => [], 'meta' => ['page' => 1, 'per_page' => 100, 'total' => 0, 'last_page' => 1]]),
            'erp.test/api/v1/stock*' => Http::response(['data' => [], 'meta' => ['page' => 1, 'per_page' => 100, 'total' => 0, 'last_page' => 1]])]);

        $stats = app(ErpCatalogSync::class)->run(ErpConnection::for($this->company->id), true);

        $this->assertSame(1, $stats['inactive']);
        $this->assertFalse(Product::query()->where('company_id', $this->company->id)->where('erp_product_id', 12)->exists());
    }

    public function test_only_trading_categories_are_shown_and_other_categories_are_not_created(): void
    {
        ErpConnection::save($this->company->id, ['erp_enabled' => true, 'erp_base_url' => 'https://erp.test/api/v1', 'erp_price_level_id' => 2,
            'erp_warehouse_codes' => '', 'erp_trading_categories' => 'flange, Baut']);
        $row = fn (int $id, string $category) => ['id' => $id, 'code' => "BRG-{$id}", 'name' => "Barang {$id}", 'category' => $category, 'base_unit' => 'PCS',
            'active' => true, 'weight' => null, 'description' => null, 'images' => [],
            'variants' => [['id' => $id + 100, 'sku' => "SKU-{$id}", 'name' => null, 'options' => [], 'base_price' => '1000.00', 'weight' => null, 'active' => true, 'prices' => []]]];
        Http::swap(new Factory);
        Http::fake(['erp.test/api/v1/products*' => Http::response(['data' => [
            $row(51, 'FLANGE'), $row(52, 'Baut > Baut hex'), $row(53, 'Bahan baku > Kawat'),
        ], 'meta' => ['page' => 1, 'per_page' => 100, 'total' => 3, 'last_page' => 1]]),
            'erp.test/api/v1/stock*' => Http::response(['data' => [], 'meta' => ['page' => 1, 'per_page' => 100, 'total' => 0, 'last_page' => 1]])]);

        app(ErpCatalogSync::class)->run(ErpConnection::for($this->company->id), true);

        $status = fn (int $id) => Product::query()->where('company_id', $this->company->id)->where('erp_product_id', $id)->value('status');
        $this->assertSame('active', $status(51));
        $this->assertSame('active', $status(52));
        $this->assertSame('inactive', $status(53));
        $this->assertFalse(MainCategory::query()->where('name', 'Bahan baku')->exists());
        $this->assertTrue(MainCategory::query()->where('name', 'FLANGE')->withStorefrontProducts()->exists());
        $this->assertSame('flange, Baut', ErpConnection::settings($this->company->id)['trading_categories']);
    }
}

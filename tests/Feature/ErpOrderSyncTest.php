<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Transaction;
use App\Models\Variant;
use App\Services\Erp\ErpConnection;
use App\Services\Erp\ErpOrderSync;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Integrasi ERP DK tahap pesanan: checkout → pelanggan + SO dikonfirmasi, lunas → DP, batal → SO dibatalkan, gagal → dicoba ulang. */
class ErpOrderSyncTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    protected function setUp(): void
    {
        parent::setUp();
        $this->company = Company::query()->where('slug', 'boq')->firstOrFail();
        ErpConnection::save($this->company->id, ['erp_enabled' => true, 'erp_base_url' => 'https://erp.test/api/v1', 'erp_api_key' => 'erpdk_kunci', 'erp_webhook_secret' => 'rahasia',
            'erp_price_level_id' => null, 'erp_warehouse_codes' => 'GD-01', 'erp_shipping_account_code' => '4105', 'erp_account_gateway' => '1104', 'erp_account_manual' => '1102']);
    }

    private bool $down = false;

    private array $creates = [];

    private function fakeErp(array $soResponses = []): void
    {
        $so = ['data' => ['id' => 81, 'code' => 'SO-2611-0001', 'status' => 'confirmed']];
        $this->creates = $soResponses ?: [Http::response($so, 201)];
        Http::fake(['erp.test/*' => function (Request $r) {
            $path = parse_url($r->url(), PHP_URL_PATH);
            if ($this->down) {
                return Http::response(['message' => 'down'], 503);
            }

            return match (true) {
                str_ends_with($path, '/customers') => $r->method() === 'GET' ? Http::response(['data' => []]) : Http::response(['data' => ['id' => 5]], 201),
                str_ends_with($path, '/payments') => Http::response(['data' => ['id' => 12, 'status' => 'posted']], 201),
                str_ends_with($path, '/cancel') => Http::response(['data' => ['id' => 81, 'status' => 'cancelled']]),
                str_ends_with($path, '/sales-orders') => array_shift($this->creates) ?? throw new \RuntimeException('SO dikirim lagi'),
            };
        }]);
    }

    private function order(array $overrides = []): Transaction
    {
        return \DB::transaction(function () use ($overrides) {
            $tx = Transaction::create(array_merge([
                'company_id' => $this->company->id, 'source' => Transaction::SOURCE_CHECKOUT,
                'invoice_no' => 'INV-ERP-1', 'order_id' => 'ORD-ERP-1', 'payment_type' => 'bank_transfer', 'payment_method' => 'Midtrans',
                'status' => 'pending', 'payment_status' => 'unpaid', 'subtotal_amount' => 30000, 'shipping_cost' => 10000, 'discount_amount' => 0, 'grand_total' => 40000, 'shipping_label' => 'J&T EXPRESS EZ',
                'shipping_recipient_name' => 'Budi', 'shipping_phone' => '0812', 'shipping_address_line' => 'Jl. Mawar 1', 'shipping_city' => 'Surabaya',
                'manual_customer_name' => 'Budi', 'manual_customer_email' => 'budi@example.test', 'midtrans_transaction_id' => 'MID-1',
            ], $overrides));
            $tx->details()->create(['product_name' => 'Baut', 'sku' => 'BT-M10', 'price' => 1500, 'quantity' => 20, 'subtotal' => 30000, 'discount_amount' => 0]);

            return $tx;
        });
    }

    public function test_checkout_creates_customer_and_confirmed_sales_order_then_payment_and_no_duplicates(): void
    {
        $this->fakeErp();
        $tx = $this->order()->fresh();

        $this->assertSame(81, (int) $tx->erp_sales_order_id);
        $this->assertSame('ordered', $tx->erp_state);
        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && str_ends_with($r->url(), '/customers') && str_starts_with((string) $r['external_ref'], 'guest-'));
        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && str_ends_with($r->url(), '/sales-orders')
            && $r['external_ref'] === 'ORD-ERP-1' && $r['confirm'] === true && $r['warehouse_code'] === 'GD-01'
            && $r['lines'][0]['sku'] === 'BT-M10' && $r['lines'][0]['qty'] === 20 && $r['lines'][0]['price'] === '1500.00'
            && $r['services'][0]['account_code'] === '4105' && $r->header('Idempotency-Key')[0] === 'toko-so-ORD-ERP-1'
            && $r['courier'] === 'J&T Express' && $r['courier_service'] === 'EZ' && $r['services'][0]['description'] === 'Ongkos kirim J&T Express EZ');

        $tx->update(['payment_status' => 'paid', 'status' => 'process', 'payment_paid_at' => now()]);
        $this->assertSame('paid', $tx->fresh()->erp_state);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/sales-orders/81/payments')
            && $r['amount'] === '40000.00' && $r['account_code'] === '1104' && $r['reference'] === 'MID-1');

        // Perubahan status lain tidak mengirim SO/DP lagi.
        $tx->update(['status' => 'kirim']);
        Http::assertSentCount(4);
    }

    public function test_cancelled_before_payment_cancels_the_sales_order(): void
    {
        $this->fakeErp();
        $tx = $this->order();
        $tx->update(['status' => 'dibatalkan', 'payment_status' => 'cancelled', 'cancel_reason' => 'Kedaluwarsa']);

        $this->assertSame('cancelled', $tx->fresh()->erp_state);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/sales-orders/81/cancel') && $r['reason'] === 'Kedaluwarsa');
    }

    public function test_stock_shortage_falls_back_to_backorder_and_errors_are_retried(): void
    {
        $this->fakeErp([
            Http::response(['message' => 'Stok kurang', 'errors' => ['stock' => ['Stok kurang']]], 422),
            Http::response(['data' => ['id' => 81, 'code' => 'SO-2611-0001']], 201),
        ]);
        $this->order();
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/sales-orders') && ($r['backorder'] ?? false) === true);

        // ERP mati: checkout tetap tersimpan, galat dicatat, lalu terkirim saat dicoba ulang.
        $this->down = true;
        $tx = $this->order(['invoice_no' => 'INV-ERP-2', 'order_id' => 'ORD-ERP-2', 'midtrans_transaction_id' => 'MID-2'])->fresh();
        $this->assertSame('pending', $tx->erp_state);
        $this->assertNotNull($tx->erp_error);

        $this->down = false;
        $this->creates[] = Http::response(['data' => ['id' => 82, 'code' => 'SO-2611-0002']], 201);
        Artisan::call('erp:push-orders');
        $tx->refresh();
        $this->assertSame(82, (int) $tx->erp_sales_order_id);
        $this->assertNull($tx->erp_error);
    }

    public function test_company_without_erp_connection_is_untouched(): void
    {
        Http::fake();
        ErpConnection::save($this->company->id, ['erp_enabled' => false]);
        $tx = $this->order()->fresh();

        $this->assertNull($tx->erp_state);
        Http::assertNothingSent();
    }

    public function test_line_without_a_copied_sku_uses_the_variant_sku(): void
    {
        $this->fakeErp();
        $product = Product::query()->create(['company_id' => $this->company->id, 'name' => 'Coupling', 'slug' => 'coupling-uji', 'status' => 'active']);
        $variant = Variant::query()->firstOrCreate(['name' => 'Varian', 'value' => 'Standar']);
        $line = ProductVariant::query()->create(['product_id' => $product->id, 'variant_id' => $variant->id, 'sku' => 'CPL-15', 'price' => 13000, 'stock' => 5]);
        // Checkout menyimpan baris tanpa salinan SKU (sku null).
        \DB::transaction(function () use ($product, $line) {
            $tx = Transaction::create([
                'company_id' => $this->company->id, 'source' => Transaction::SOURCE_CHECKOUT, 'invoice_no' => 'INV-ERP-2', 'order_id' => 'ORD-ERP-2',
                'payment_type' => 'qris', 'payment_method' => 'Midtrans', 'status' => 'pending', 'payment_status' => 'unpaid', 'subtotal_amount' => 65000,
                'shipping_cost' => 0, 'discount_amount' => 0, 'grand_total' => 65000, 'manual_customer_name' => 'Budi', 'manual_customer_email' => 'budi@example.test',
            ]);
            $tx->details()->create(['product_id' => $product->id, 'product_variant_id' => $line->id, 'product_name' => 'Coupling', 'sku' => null,
                'price' => 13000, 'quantity' => 5, 'subtotal' => 65000, 'discount_amount' => 0]);
        });

        Http::assertSent(fn (Request $r) => str_ends_with(parse_url($r->url(), PHP_URL_PATH), '/sales-orders') && $r['lines'][0]['sku'] === 'CPL-15');
    }

    public function test_courier_is_split_from_the_shipping_label(): void
    {
        $tx = fn (array $a) => new Transaction($a);
        $this->assertSame(['J&T Express', 'EZ'], ErpOrderSync::courier($tx(['shipping_label' => 'J&T EXPRESS EZ'])));
        $this->assertSame(['JNE', 'REG'], ErpOrderSync::courier($tx(['shipping_label' => 'JNE REG'])));
        $this->assertSame(['Kurir Toko', null], ErpOrderSync::courier($tx(['shipping_courier_name' => 'Kurir Toko'])));
        $this->assertSame([null, null], ErpOrderSync::courier($tx([])));
    }

    public function test_pickup_order_goes_to_the_chosen_erp_warehouse_without_address(): void
    {
        $this->fakeErp();
        $this->order(['shipping_label' => 'Ambil sendiri', 'shipping_cost' => 0, 'grand_total' => 30000, 'pickup_location_code' => 'GD-T']);

        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && str_ends_with($r->url(), '/sales-orders')
            && $r['fulfillment'] === 'pickup' && $r['warehouse_code'] === 'GD-T'
            && ! isset($r['ship_address']) && ! isset($r['courier']) && $r['recipient_name'] === 'Budi');
        // Tanpa lokasi pilihan: pesanan biasa ke gudang sumber pertama.
        $this->assertFalse(ErpOrderSync::pickup(new Transaction(['shipping_label' => 'Ambil sendiri'])));
        $this->assertTrue(ErpOrderSync::pickup(new Transaction(['shipping_type' => 'ambil_sendiri', 'pickup_location_code' => 'GD-T'])));
        $this->assertFalse(ErpOrderSync::pickup(new Transaction(['shipping_label' => 'JNE REG', 'pickup_location_code' => 'GD-T'])));
    }

    public function test_pickup_locations_come_from_the_erp_and_are_cached(): void
    {
        Http::fake(['erp.test/api/v1/pickup-locations' => Http::response(['data' => [['code' => 'GD-T', 'name' => 'Toko Kenjeran', 'hours' => 'Senin–Sabtu 08.00–16.00']]])]);
        $erp = ErpConnection::for($this->company->id);

        $this->assertSame('GD-T', $erp->pickupLocations()[0]['code']);
        $erp->pickupLocations();
        Http::assertSentCount(1);
    }
}

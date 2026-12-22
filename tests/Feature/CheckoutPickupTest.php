<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Company;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Variant;
use App\Services\CheckoutPricingService;
use App\Services\Erp\ErpConnection;
use App\Services\Erp\ErpOrderSync;
use App\Services\ShippingQuoteService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreatesCheckoutShippingQuotes;
use Tests\TestCase;

/** Checkout "Ambil sendiri": lokasi dari ERP (GET /pickup-locations), ongkir 0, gudang disegel di token quote. */
class CheckoutPickupTest extends TestCase
{
    use CreatesCheckoutShippingQuotes;
    use RefreshDatabase;

    private Company $company;

    private User $member;

    private Address $address;

    private ProductVariant $variant;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->company = Company::query()->where('slug', 'boq')->firstOrFail();
        $this->member = User::factory()->create(['email' => 'pickup-member@example.test']);
        $this->address = Address::create([
            'user_id' => $this->member->id, 'label' => 'Kantor', 'recipient_name' => 'Pembeli Pickup', 'phone_country_code' => '+62',
            'phone_number' => '8123456789', 'province' => 'Jawa Timur', 'city' => 'Surabaya', 'district' => 'Kenjeran',
            'postal_code' => '60129', 'destination_id' => 99, 'address_line' => 'Jl. Pembeli 1', 'is_primary' => true,
        ]);
        $product = Product::create(['company_id' => $this->company->id, 'name' => 'Flange Pickup', 'slug' => 'flange-pickup', 'status' => 'active']);
        $this->variant = ProductVariant::create([
            'product_id' => $product->id, 'variant_id' => Variant::create(['name' => 'Varian', 'value' => 'Standar'])->id,
            'sku' => 'FLG-PICKUP', 'price' => 50000, 'stock' => 10, 'weight_grams' => 1000,
        ]);
    }

    private function connectErp(array $locations): void
    {
        ErpConnection::save($this->company->id, ['erp_enabled' => true, 'erp_base_url' => 'https://erp.test/api/v1', 'erp_api_key' => 'erpdk_kunci',
            'erp_price_level_id' => null, 'erp_warehouse_codes' => '']);
        Http::fake(['erp.test/api/v1/pickup-locations' => Http::response(['data' => $locations])]);
    }

    private function items(): array
    {
        return [[
            'id' => $this->variant->product_id, 'productVariantId' => $this->variant->id, 'companyId' => $this->company->id,
            'name' => 'Flange Pickup', 'variant' => 'Standar', 'price' => 50000, 'qty' => 1,
        ]];
    }

    private function shippingOptions()
    {
        return $this->actingAs($this->member)->getJson(route('frontend.rajaongkir.shipping-options', [
            'destination_id' => 99,
            'company_id' => $this->company->id,
            'items' => json_encode([['productVariantId' => $this->variant->id, 'qty' => 1]]),
        ]));
    }

    public function test_shipping_options_offer_erp_pickup_locations_even_without_courier_rates(): void
    {
        $this->connectErp([['code' => 'GD-001', 'name' => 'Toko Surabaya', 'address' => 'Jl. Kenjeran 12', 'city' => 'Kota Surabaya',
            'phone' => '031-555123', 'hours' => 'Senin–Sabtu 08.00–16.00']]);

        // Toko belum punya lokasi asal ekspedisi: ekspedisi gagal dihitung, ambil sendiri tetap ditawarkan.
        $option = $this->shippingOptions()->assertOk()->assertJsonCount(1, 'data')->json('data.0');

        $this->assertSame('pickup', $option['code']);
        $this->assertSame(0, $option['cost']);
        $this->assertSame('Toko Surabaya', $option['pickup']['name']);
        $this->assertSame('Jl. Kenjeran 12, Kota Surabaya', $option['pickup']['address']);
        $quote = app(ShippingQuoteService::class)->verify($option['quote_token'], $this->company->id, 99,
            app(CheckoutPricingService::class)->resolve($this->items(), $this->company->id)['fingerprint']);
        $this->assertSame('GD-001', $quote['pickup_location_code']);
        $this->assertSame(0, $quote['cost']);
    }

    public function test_no_pickup_option_without_erp_connection_or_locations(): void
    {
        $this->shippingOptions()->assertStatus(422)->assertJsonCount(0, 'data');

        $this->connectErp([]);
        $this->shippingOptions()->assertStatus(422)->assertJsonCount(0, 'data');
    }

    public function test_pickup_checkout_stores_the_erp_warehouse_and_zero_shipping(): void
    {
        $this->connectErp([['code' => 'GD-001', 'name' => 'Toko Surabaya']]);
        $token = collect($this->shippingOptions()->json('data'))->firstWhere('code', 'pickup')['quote_token'];

        $this->postJson(route('frontend.checkout.manual-payment'), [
            'items' => $this->items(), 'company_id' => $this->company->id, 'shipping_quote_token' => $token, 'address_id' => $this->address->id,
        ])->assertOk()->assertJson(['ok' => true]);

        $transaction = Transaction::query()->firstOrFail();
        $this->assertSame('ambil_sendiri', $transaction->shipping_type);
        $this->assertSame('GD-001', $transaction->pickup_location_code);
        $this->assertSame(0, (int) $transaction->shipping_cost);
        $this->assertSame('Ambil sendiri - Toko Surabaya', $transaction->shipping_label);
        $this->assertTrue(ErpOrderSync::pickup($transaction));
    }

    public function test_courier_checkout_has_no_pickup_location(): void
    {
        $items = $this->items();
        $this->actingAs($this->member)->postJson(route('frontend.checkout.manual-payment'), [
            'items' => $items, 'company_id' => $this->company->id, 'address_id' => $this->address->id,
            'shipping_quote_token' => $this->checkoutShippingQuote($items, $this->company->id, 99, 15000, 'JNE REG'),
        ])->assertOk();

        $transaction = Transaction::query()->firstOrFail();
        $this->assertNull($transaction->pickup_location_code);
        $this->assertNotSame('ambil_sendiri', $transaction->shipping_type);
        $this->assertFalse(ErpOrderSync::pickup($transaction));
    }
}

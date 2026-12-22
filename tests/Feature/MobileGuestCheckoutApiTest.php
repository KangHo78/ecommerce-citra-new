<?php

namespace Tests\Feature;

use App\Mail\InvoiceOrder;
use App\Models\Address;
use App\Models\Cart;
use App\Models\Coupon;
use App\Models\ProductVariant;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Concerns\CreatesCheckoutShippingQuotes;
use Tests\TestCase;

class MobileGuestCheckoutApiTest extends TestCase
{
    use CreatesCheckoutShippingQuotes;
    use RefreshDatabase;

    private const API = '/api/mobile/v1';

    protected function setUp(): void
    {
        parent::setUp();
        config(['mobile-spa.enabled' => true]);
        $this->seed();
        // SPA same-origin: Sanctum memakai session web.
        $this->withHeader('Referer', config('app.url'));
    }

    public function test_guest_can_buy_now_pay_manually_and_upload_proof(): void
    {
        Mail::fake();
        Storage::fake('local');
        $variant = $this->variant();
        $group = $this->startBuyNow($variant, 2);
        $this->assertSame(2, $group['items'][0]['qty']);
        $key = (string) Str::uuid();
        $payload = $this->guestPayload($group);

        $orderId = $this->withHeader('Idempotency-Key', $key)
            ->postJson(self::API.'/checkout/orders', $payload)
            ->assertOk()
            ->json('order_id');

        $transaction = Transaction::query()->where('order_id', $orderId)->firstOrFail();
        $this->assertNull($transaction->user_id);
        $this->assertSame('tamu@example.test', $transaction->manual_customer_email);
        $this->assertSame('Jl. Tamu No. 1', $transaction->shipping_address_line);
        $this->assertSame((int) $group['total_before_shipping'] + 15_000, (int) $transaction->grand_total);
        Mail::assertSent(InvoiceOrder::class, fn (InvoiceOrder $mail) => $mail->hasTo('tamu@example.test'));

        $this->withHeader('Idempotency-Key', $key)
            ->postJson(self::API.'/checkout/orders', $payload)
            ->assertOk()
            ->assertJsonPath('order_id', $orderId);
        $this->withHeader('Idempotency-Key', $key)
            ->postJson(self::API.'/checkout/orders', array_merge($payload, ['payment_method' => 'qris']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('idempotency_key');
        $this->assertDatabaseCount('transactions', 1);

        $this->getJson(self::API.'/orders/'.$orderId.'/payment')
            ->assertOk()
            ->assertJsonPath('data.guest.email', 'tamu@example.test');
        $this->post(self::API.'/orders/'.$orderId.'/payment-proof', [
            'payment_proof' => UploadedFile::fake()->image('bukti.jpg', 100, 100),
        ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.proof_uploaded', true);
    }

    public function test_guest_can_pay_with_midtrans(): void
    {
        Mail::fake();
        Http::fake(['*' => Http::response([
            'transaction_id' => 'guest-midtrans',
            'transaction_status' => 'pending',
            'payment_type' => 'qris',
            'actions' => [['name' => 'generate-qr-code', 'url' => 'https://example.test/qr.png']],
        ])]);
        config(['services.midtrans.server_key' => 'test-key', 'services.midtrans.is_production' => false]);
        $group = $this->startBuyNow($this->variant());

        $orderId = $this->withHeader('Idempotency-Key', (string) Str::uuid())
            ->postJson(self::API.'/checkout/orders', $this->guestPayload($group, ['payment_method' => 'qris']))
            ->assertOk()
            ->json('order_id');
        $this->getJson(self::API.'/orders/'.$orderId.'/payment/status')
            ->assertOk()
            ->assertJsonPath('data.qr_url', 'https://example.test/qr.png');
        $this->postJson(self::API.'/orders/'.$orderId.'/cancel')->assertOk();
        $this->assertSame('dibatalkan', Transaction::query()->where('order_id', $orderId)->value('status'));
    }

    public function test_guest_without_buy_now_cannot_checkout_and_member_areas_stay_closed(): void
    {
        foreach (['/checkout', '/cart', '/orders', '/account', '/wishlist'] as $path) {
            $this->getJson(self::API.$path)->assertUnauthorized();
        }
        $this->startBuyNow($this->variant());
        $this->postJson(self::API.'/addresses', [])->assertUnauthorized();
        $this->getJson(self::API.'/cart')->assertUnauthorized();
    }

    public function test_registered_email_is_asked_to_login_and_checkout_survives_login(): void
    {
        $user = User::factory()->create(['email' => 'tamu@example.test', 'password' => 'rahasia123']);
        $group = $this->startBuyNow($this->variant());

        $this->withHeader('Idempotency-Key', (string) Str::uuid())
            ->postJson(self::API.'/checkout/orders', $this->guestPayload($group))
            ->assertConflict()
            ->assertJsonPath('requires_login', true);
        $this->assertDatabaseCount('transactions', 0);

        $this->postJson(self::API.'/auth/login', ['email' => $user->email, 'password' => 'rahasia123'])->assertOk();
        $this->getJson(self::API.'/checkout?source=buy_now')
            ->assertOk()
            ->assertJsonPath('data.is_guest', false)
            ->assertJsonPath('data.groups.0.items.0.productVariantId', $group['items'][0]['productVariantId']);
    }

    public function test_guest_data_is_required_and_member_only_coupon_is_rejected(): void
    {
        $group = $this->startBuyNow($this->variant());
        $payload = $this->guestPayload($group);
        unset($payload['guest_email'], $payload['shipping_address_line']);
        $this->withHeader('Idempotency-Key', (string) Str::uuid())
            ->postJson(self::API.'/checkout/orders', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['guest_email', 'shipping_address_line']);

        Coupon::query()->create([
            'company_id' => $group['company_id'], 'code' => 'MEMBERSAJA', 'name' => 'Member', 'type' => 'fixed',
            'value' => 1000, 'is_active' => true, 'is_member_only' => true,
        ]);
        $this->postJson(self::API.'/checkout/coupon', ['company_id' => $group['company_id'], 'code' => 'MEMBERSAJA'])
            ->assertUnprocessable();
    }

    public function test_other_visitors_and_members_cannot_open_a_guest_order(): void
    {
        $transaction = $this->guestOrder();
        session()->forget('guest_owned_orders');

        $this->getJson(self::API.'/orders/'.$transaction->order_id.'/payment')->assertUnauthorized();
        $this->actingAs(User::factory()->create())
            ->getJson(self::API.'/orders/'.$transaction->order_id.'/payment')
            ->assertNotFound();
    }

    public function test_guest_order_moves_to_new_account(): void
    {
        $transaction = $this->guestOrder();
        $payload = ['name' => 'Tamu', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123', 'checkout_order' => $transaction->order_id];

        $this->postJson(self::API.'/auth/register', $payload + ['email' => 'lain@example.test'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
        $this->postJson(self::API.'/auth/register', $payload + ['email' => 'tamu@example.test'])->assertCreated();

        $this->assertSame('tamu@example.test', $transaction->fresh()->user?->email);
        $this->getJson(self::API.'/orders/'.$transaction->order_id.'/payment')
            ->assertOk()
            ->assertJsonPath('data.guest', null);
    }

    public function test_member_buy_now_keeps_the_cart(): void
    {
        Mail::fake();
        $user = User::factory()->create();
        $address = Address::query()->create([
            'user_id' => $user->id, 'label' => 'Rumah', 'recipient_name' => 'Member', 'phone_country_code' => '+62',
            'phone_number' => '8123456789', 'province' => 'DKI Jakarta', 'city' => 'Jakarta Selatan', 'postal_code' => '12910',
            'destination_id' => 99, 'address_line' => 'Jl. Member', 'is_primary' => true,
        ]);
        $variant = $this->variant();
        $cart = Cart::query()->create(['user_id' => $user->id, 'product_variant_id' => $variant->id, 'quantity' => 2]);
        $this->actingAs($user);
        $group = $this->startBuyNow($variant);

        $this->withHeader('Idempotency-Key', (string) Str::uuid())
            ->postJson(self::API.'/checkout/orders', [
                'source' => 'buy_now',
                'company_id' => $group['company_id'],
                'address_id' => $address->id,
                'shipping_quote_token' => $this->quoteFor($group),
                'checkout_version' => $group['checkout_version'],
                'payment_method' => 'manual',
            ])
            ->assertOk();

        $this->assertSame($user->id, (int) Transaction::query()->firstOrFail()->user_id);
        $this->assertDatabaseHas('carts', ['id' => $cart->id, 'quantity' => 2]);
    }

    private function variant(): ProductVariant
    {
        return ProductVariant::query()
            ->where('stock', '>=', 2)
            ->whereHas('product', fn ($query) => $query->storefrontVisible())
            ->firstOrFail();
    }

    private function startBuyNow(ProductVariant $variant, int $quantity = 1): array
    {
        $this->postJson(self::API.'/checkout/buy-now', ['product_variant_id' => $variant->id, 'quantity' => $quantity])->assertOk();

        return $this->getJson(self::API.'/checkout?source=buy_now')->assertOk()->json('data.groups.0');
    }

    private function quoteFor(array $group): string
    {
        return $this->checkoutShippingQuote($group['request_items'], (int) $group['company_id'], 99, 15_000, 'JNE REG');
    }

    private function guestPayload(array $group, array $overrides = []): array
    {
        return array_merge([
            'source' => 'buy_now',
            'company_id' => $group['company_id'],
            'shipping_quote_token' => $this->quoteFor($group),
            'checkout_version' => $group['checkout_version'],
            'payment_method' => 'manual',
            'guest_name' => 'Tamu',
            'guest_email' => 'Tamu@example.test',
            'guest_phone' => '081234567890',
            'shipping_address_line' => 'Jl. Tamu No. 1',
            'shipping_city' => 'Jakarta Selatan',
            'shipping_district' => 'Setiabudi',
            'shipping_province' => 'DKI Jakarta',
            'shipping_postal_code' => '12910',
            'shipping_destination_id' => 99,
        ], $overrides);
    }

    private function guestOrder(): Transaction
    {
        Mail::fake();
        $orderId = $this->withHeader('Idempotency-Key', (string) Str::uuid())
            ->postJson(self::API.'/checkout/orders', $this->guestPayload($this->startBuyNow($this->variant())))
            ->assertOk()
            ->json('order_id');

        return Transaction::query()->where('order_id', $orderId)->firstOrFail();
    }
}

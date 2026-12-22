<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesGuestCheckout;
use App\Mail\InvoiceOrder;
use App\Models\Cart;
use App\Models\ProductVariant;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\TransactionStatusHistory;
use App\Models\UserNotification;
use App\Services\CheckoutPricingService;
use App\Services\CheckoutTaxCalculator;
use App\Services\CommerceReservationService;
use App\Services\DocumentNumberGenerator;
use App\Services\ImageOptimizer;
use App\Services\LoyaltyPointService;
use App\Services\ShippingQuoteService;
use App\Services\TaxInvoiceRequestService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class ManualPaymentController extends Controller
{
    use HandlesGuestCheckout;

    public function checkout(Request $request, LoyaltyPointService $loyaltyPointService, CheckoutTaxCalculator $taxCalculator, CheckoutPricingService $checkoutPricing, ShippingQuoteService $shippingQuotes, TaxInvoiceRequestService $taxInvoiceService, DocumentNumberGenerator $documentNumberGenerator, CommerceReservationService $reservations)
    {
        $validated = $request->validate(array_merge([
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['nullable', 'integer'],
            'items.*.productVariantId' => ['required', 'integer'],
            'items.*.companyId' => ['nullable', 'integer'],
            'items.*.name' => ['nullable', 'string'],
            'items.*.variant' => ['nullable', 'string'],
            'items.*.image' => ['nullable', 'string'],
            'items.*.note' => ['nullable', 'string', 'max:500'],
            'items.*.price' => ['nullable', 'numeric', 'min:0'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'items.*.redeemPoints' => ['nullable', 'integer', 'min:0'],
            'company_id' => ['required', 'integer', 'exists:companies,id'],
            'shipping_cost' => ['nullable', 'numeric', 'min:0'],
            'shipping_label' => ['nullable', 'string', 'max:100'],
            'shipping_quote_token' => ['required', 'string'],
            'address_id' => ['nullable', 'integer'],
            'tax_invoice' => ['nullable', 'array'],
            'tax_invoice.requested' => ['nullable', 'boolean'],
            'tax_invoice.profile_id' => ['nullable', 'integer'],
            'tax_invoice.taxpayer_name' => ['nullable', 'string', 'max:255'],
            'tax_invoice.taxpayer_number' => ['nullable', 'string', 'max:32'],
            'tax_invoice.taxpayer_address' => ['nullable', 'string', 'max:2000'],
            'tax_invoice.taxpayer_email' => ['nullable', 'string', 'max:255'],
            'tax_invoice.customer_note' => ['nullable', 'string', 'max:1000'],
            'tax_invoice.save_profile' => ['nullable', 'boolean'],
            'tax_invoice.set_default_profile' => ['nullable', 'boolean'],
        ], $this->guestCheckoutRules($request)));

        $guest = $this->guestCheckoutData($request, $validated);

        $orderId = 'MAN-'.now()->format('YmdHis').'-'.Str::upper(Str::random(10));

        $transaction = DB::transaction(function () use ($request, $validated, $guest, $orderId, $loyaltyPointService, $taxCalculator, $checkoutPricing, $shippingQuotes, $taxInvoiceService, $documentNumberGenerator, $reservations) {
            $companyId = (int) $validated['company_id'];
            $pricing = $checkoutPricing->resolve(
                $validated['items'],
                $companyId,
                session('checkout.source') === 'redeem_point',
            );
            $items = collect($pricing['items']);
            $destinationId = $this->checkoutShippingDestinationId($request, $validated, $guest);
            $shippingQuote = $shippingQuotes->verify(
                $validated['shipping_quote_token'],
                $companyId,
                $destinationId,
                $pricing['fingerprint'],
            );

            $subtotal = $pricing['subtotal'];
            $shippingCost = $shippingQuote['cost'];
            $discountAmount = 0;
            $couponsByCompany = (array) session('checkout_coupon', []);
            $couponCode = (string) ($couponsByCompany[$companyId]['code'] ?? '');
            $coupon = null;

            if ($couponCode !== '') {
                $coupon = $reservations->lockUsableCoupon($companyId, $couponCode, $subtotal, (bool) $guest);
                $discountAmount = $coupon->discountFor($subtotal);
            }
            $tax = $taxCalculator->calculate($subtotal, $discountAmount, $shippingCost, companyId: $companyId);

            $snapshot = $this->checkoutAddressSnapshot(
                $request,
                array_merge($validated, ['shipping_label' => $shippingQuote['label']]),
                $guest,
            );

            $transaction = Transaction::create([
                'company_id' => $companyId,
                'user_id' => $request->user()?->id,
                'manual_customer_name' => $guest['name'] ?? null,
                'manual_customer_phone' => $guest['phone'] ?? null,
                'manual_customer_email' => $guest['email'] ?? null,
                'source' => Transaction::SOURCE_CHECKOUT,
                'invoice_no' => $documentNumberGenerator->generate(Transaction::class, 'INV', $companyId),
                'order_id' => $orderId,
                'idempotency_key' => $request->header('Idempotency-Key'),
                'payment_type' => 'manual_transfer',
                'payment_method' => 'Transfer Manual',
                'status' => 'menunggu_verifikasi',
                'subtotal_amount' => $subtotal,
                'shipping_cost' => $shippingCost,
                'coupon_code' => $couponCode,
                'discount_amount' => $discountAmount,
                'tax_name' => $tax['tax_name'],
                'tax_rate' => $tax['tax_rate'],
                'taxable_amount' => $tax['taxable_amount'],
                'tax_amount' => $tax['tax_amount'],
                'grand_total' => $tax['grand_total'],
                'shipping_label' => $shippingQuote['label'],
                // Ambil sendiri: gudang ERP dari token quote (ErpOrderSync mengirim SO fulfillment pickup ke gudang itu).
                ...($shippingQuote['pickup_location_code'] ? ['shipping_type' => 'ambil_sendiri', 'pickup_location_code' => $shippingQuote['pickup_location_code']] : []),
                'shipping_recipient_name' => (string) ($snapshot['shipping_recipient_name'] ?? ''),
                'shipping_phone' => (string) ($snapshot['shipping_phone'] ?? ''),
                'shipping_address_line' => (string) ($snapshot['shipping_address_line'] ?? ''),
                'shipping_city' => (string) ($snapshot['shipping_city'] ?? ''),
                'shipping_district' => (string) ($snapshot['shipping_district'] ?? ''),
                'shipping_province' => (string) ($snapshot['shipping_province'] ?? ''),
                'shipping_postal_code' => (string) ($snapshot['shipping_postal_code'] ?? ''),
                'expires_at' => now()->addDay(),
            ]);

            // Salinan SKU varian di baris pesanan (dipakai integrasi ERP dan dokumen).
            $skus = ProductVariant::query()->whereIn('id', collect($items)->pluck('productVariantId')->filter()->all())->pluck('sku', 'id');
            $detailRows = $items->map(function ($item) use ($transaction, $skus) {
                $qty = max(1, (int) ($item['qty'] ?? 1));
                $price = (int) $item['price'];

                return [
                    'transaction_id' => $transaction->id,
                    'product_id' => (int) $item['id'],
                    'product_variant_id' => (int) $item['productVariantId'],
                    'sku' => $skus[(int) ($item['productVariantId'] ?? 0)] ?? null,
                    'product_name' => (string) $item['name'],
                    'variant_name' => (string) $item['variant'],
                    'image' => (string) $item['image'],
                    'price' => $price,
                    'quantity' => $qty,
                    'subtotal' => $qty * $price,
                    'item_note' => ! empty($item['redeemPoints'])
                        ? LoyaltyPointService::buildRedeemItemNote((int) $item['redeemPoints'], (string) ($item['note'] ?? ''))
                        : (string) ($item['note'] ?? ''),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            })->all();

            TransactionDetail::insert($detailRows);
            $reservations->reserve($transaction, $items->all(), $coupon, $discountAmount);

            TransactionStatusHistory::create([
                'transaction_id' => $transaction->id,
                'user_id' => $request->user()?->id,
                'from_status' => null,
                'to_status' => 'menunggu_verifikasi',
                'type' => 'manual_checkout',
                'note' => 'Checkout dengan pembayaran transfer manual.',
            ]);

            $loyaltyPointService->reserveRedeemPoints($transaction);

            $taxInvoiceService->requestForTransaction($transaction, $request->user(), $validated['tax_invoice'] ?? []);

            return $transaction;
        });

        if ($guest) {
            $ownedOrders = collect(session('guest_owned_orders', []))
                ->push($transaction->order_id)
                ->unique()
                ->values()
                ->all();
            session(['guest_owned_orders' => $ownedOrders]);
        }

        $checkout = session('checkout', []);
        if ($request->user() && ($checkout['source'] ?? '') === 'cart_selected') {
            $ids = collect($checkout['cart_ids'] ?? [])->map(fn ($id) => (int) $id)->filter()->values()->all();
            if (! empty($ids)) {
                Cart::query()->where('user_id', $request->user()?->id)->whereIn('id', $ids)->delete();
            }
        } elseif ($request->user() && ! in_array(($checkout['source'] ?? ''), ['buy_now', 'redeem_point'], true)) {
            Cart::query()->where('user_id', $request->user()?->id)->delete();
        }

        if ($request->user()) {
            session()->forget('checkout');
        }
        session()->forget('checkout_coupon');

        $recipientEmail = $request->user()?->email ?: ($guest['email'] ?? null);
        if ($recipientEmail) {
            // Dikirim sesudah halaman tampil: server SMTP yang lambat tidak boleh menahan checkout.
            $transactionId = $transaction->id;
            dispatch(function () use ($transactionId, $recipientEmail) {
                $transaction = Transaction::query()->with('details', 'user')->find($transactionId);
                if (! $transaction) {
                    return;
                }
                try {
                    Mail::to($recipientEmail)->send(new InvoiceOrder($transaction));
                } catch (\Throwable $e) {
                    Log::warning('Invoice email failed after manual checkout.', [
                        'transaction_id' => $transaction->id,
                        'order_id' => $transaction->order_id,
                        'message' => $e->getMessage(),
                    ]);
                }
            })->afterResponse();
        }

        if ($request->user()) {
            UserNotification::create([
                'user_id' => $request->user()?->id,
                'type' => 'transaction_created',
                'title' => 'Pesanan Berhasil Dibuat',
                'body' => 'Upload bukti transfer untuk pesanan '.$transaction->invoice_no.' agar pembayaran bisa diverifikasi.',
                'url' => route('frontend.checkout.waiting', ['orderId' => $transaction->order_id]),
            ]);
        }

        return response()->json([
            'ok' => true,
            'order_id' => $transaction->order_id,
            'transaction_db_id' => $transaction->id,
            'redirect_url' => route('frontend.checkout.waiting', ['orderId' => $transaction->order_id]),
        ]);
    }

    public function uploadProof(Request $request, Transaction $transaction, ImageOptimizer $imageOptimizer)
    {
        if ($transaction->user_id !== null) {
            abort_unless($request->user() && (int) $transaction->user_id === (int) $request->user()->id, 403);
        } else {
            $accessibleOrders = array_merge(
                session('guest_owned_orders', []),
                session('verified_orders', [])
            );
            abort_unless(in_array((string) $transaction->order_id, $accessibleOrders, true), 403);
        }

        abort_unless((string) $transaction->payment_type === 'manual_transfer', 422);
        abort_unless(in_array(strtolower((string) $transaction->status), ['pending', 'menunggu_verifikasi'], true), 422);

        $validated = $request->validate([
            'payment_proof' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'payment_proof.required' => 'Bukti pembayaran wajib dipilih.',
            'payment_proof.image' => 'Bukti pembayaran harus berupa gambar.',
            'payment_proof.mimes' => 'Format bukti pembayaran harus JPG, PNG, atau WebP.',
            'payment_proof.max' => 'Ukuran bukti pembayaran maksimal 4 MB.',
        ]);

        $oldProof = (string) $transaction->payment_proof_path;
        $path = $imageOptimizer->storeWebp($validated['payment_proof'], 'payment-proofs', 1400, 1400, 82, true, 'local');
        $oldStatus = (string) $transaction->status;
        $transaction->update([
            'payment_proof_path' => $path,
            'payment_proof_uploaded_at' => now(),
            'payment_rejected_at' => null,
            'payment_admin_note' => null,
            'status' => 'menunggu_verifikasi',
        ]);

        $imageOptimizer->deleteStoredFile($oldProof);

        TransactionStatusHistory::create([
            'transaction_id' => $transaction->id,
            'user_id' => $request->user()?->id,
            'from_status' => $oldStatus,
            'to_status' => 'menunggu_verifikasi',
            'type' => 'payment_proof_uploaded',
            'note' => 'Customer mengupload bukti transfer.',
        ]);

        return back()->with('success', 'Bukti transfer berhasil diupload. Admin akan memverifikasi pembayaran.');
    }
}

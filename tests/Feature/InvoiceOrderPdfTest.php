<?php

namespace Tests\Feature;

use App\Mail\InvoiceOrder;
use App\Models\Company;
use App\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Email invoice pesanan membawa lampiran PDF invoice toko. */
class InvoiceOrderPdfTest extends TestCase
{
    use RefreshDatabase;

    public function test_invoice_email_attaches_the_invoice_pdf(): void
    {
        $company = Company::query()->where('slug', 'boq')->firstOrFail();
        $tx = Transaction::create([
            'company_id' => $company->id, 'source' => Transaction::SOURCE_CHECKOUT, 'invoice_no' => 'BOQ-INV-UJI-0001', 'order_id' => 'ORD-UJI-1',
            'payment_type' => 'qris', 'payment_method' => 'QRIS', 'status' => 'settlement', 'payment_status' => 'paid', 'subtotal_amount' => 65000,
            'shipping_cost' => 26000, 'tax_amount' => 7150, 'tax_rate' => 11, 'discount_amount' => 0, 'grand_total' => 98150,
            'manual_customer_name' => 'Dewa', 'manual_customer_email' => 'pembeli@example.test', 'shipping_recipient_name' => 'Riana',
        ]);
        $tx->details()->create(['product_name' => 'HALF COUPLING SS304', 'variant_name' => 'Diameter: 15.0', 'sku' => 'HC-15', 'price' => 13000, 'quantity' => 5, 'subtotal' => 65000, 'discount_amount' => 0]);

        $pdf = InvoiceOrder::pdf($tx);
        $this->assertStringStartsWith('%PDF', $pdf);

        $attachments = (new InvoiceOrder($tx))->attachments();
        $this->assertCount(1, $attachments);
        $this->assertSame('Invoice-BOQ-INV-UJI-0001.pdf', $attachments[0]->as);
        $this->assertSame('application/pdf', $attachments[0]->mime);
    }
}

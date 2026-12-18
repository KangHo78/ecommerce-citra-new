<?php

namespace App\Mail;

use App\Models\StoreSetting;
use App\Models\Transaction;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

class InvoiceOrder extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Transaction $transaction) {}

    public function envelope(): Envelope
    {
        $storeName = (string) (config('app.name'));

        return new Envelope(
            subject: 'Invoice Pesanan #'.$this->transaction->invoice_no.' - '.$storeName,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.invoice-order',
            with: [
                'transaction' => $this->transaction->load('details', 'user'),
            ],
        );
    }

    /** Lampiran PDF invoice (sama isinya dengan halaman Invoice toko); gagal dibuat = email tetap terkirim tanpa lampiran. */
    public function attachments(): array
    {
        try {
            $pdf = self::pdf($this->transaction);
        } catch (Throwable $e) {
            Log::warning('Invoice PDF attachment failed.', ['transaction_id' => $this->transaction->id, 'message' => $e->getMessage()]);

            return [];
        }
        $name = preg_replace('/[^A-Za-z0-9._-]/', '-', 'Invoice-'.$this->transaction->invoice_no).'.pdf';

        return [Attachment::fromData(fn () => $pdf, $name)->withMime('application/pdf')];
    }

    /** PDF invoice toko (dompdf). Logo dari penyimpanan publik sebagai data URI, tanpa unduhan jarak jauh. */
    public static function pdf(Transaction $transaction): string
    {
        $logo = null;
        $path = trim((string) (StoreSetting::values()['store_logo_path'] ?? ''));
        if ($path !== '' && Storage::disk('public')->exists($path)) {
            $mime = Storage::disk('public')->mimeType($path) ?: 'image/png';
            $logo = 'data:'.$mime.';base64,'.base64_encode(Storage::disk('public')->get($path));
        }

        return Pdf::loadView('invoices.pdf', [
            'transaction' => $transaction->loadMissing('details', 'user'),
            'storeName' => (string) config('app.name'),
            'logo' => $logo,
        ])->setPaper('a4')->setOption(['isFontSubsettingEnabled' => true])->output();
    }
}

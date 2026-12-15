<?php

namespace App\Mail;

use App\Models\StockSale;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Sent by the queued SendSaleReceiptEmail job, whose payload is encrypted. */
class SaleReceiptMail extends Mailable
{
    public function __construct(
        public StockSale $sale,
        public string $receiptUrl,
        public string $pdfBytes,
        public string $filename,
        public string $recipientType,
    ) {
    }

    public function envelope(): Envelope
    {
        $subject = $this->recipientType === 'coordinator'
            ? 'Receipt copy: '.$this->sale->sale_number
            : 'Your receipt from Oneyard Outfitters: '.$this->sale->sale_number;

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.receipts.sale-receipt',
            with: [
                'name' => trim(explode(' ', trim((string) ($this->sale->customer_name ?: 'Customer')))[0]),
                'customerName' => $this->sale->customer_name ?: 'Walk-in customer',
                'storeName' => $this->sale->store?->name,
                'saleNumber' => $this->sale->sale_number,
                'receiptUrl' => $this->receiptUrl,
                'isCopy' => $this->recipientType === 'coordinator',
            ],
        );
    }

    /** @return array<int, Attachment> */
    public function attachments(): array
    {
        return [
            Attachment::fromData(fn () => $this->pdfBytes, $this->filename)->withMime('application/pdf'),
        ];
    }
}

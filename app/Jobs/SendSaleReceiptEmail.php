<?php

namespace App\Jobs;

use App\Mail\SaleReceiptMail;
use App\Models\SaleReceiptEvent;
use App\Models\StockSale;
use App\Support\Rewards\SaleReceiptUrl;
use App\Support\Stores\SaleReceipt;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\RateLimited;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/** Encrypted so the address never sits in plain text in the queue tables. */
class SendSaleReceiptEmail implements ShouldQueue, ShouldBeEncrypted
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 5;

    public function __construct(
        public int $saleId,
        public string $recipientType,
        public string $email,
        public ?int $actorId = null,
    ) {
    }

    /** @return array<int, int> */
    public function backoff(): array
    {
        return [10, 30, 60, 120];
    }

    public function middleware(): array
    {
        return [(new RateLimited('mail'))->releaseAfter(2)];
    }

    public function handle(): void
    {
        $sale = StockSale::query()->with('store')->find($this->saleId);

        if ($sale === null || $sale->store === null) {
            return;
        }

        $generated = now(config('stores.timezone', 'Africa/Lagos'));

        $pdf = Pdf::loadView('stores.sales.pdf.receipt', [
            'store' => $sale->store,
            'r' => SaleReceipt::forSale($sale),
            'generatedAt' => $generated->format('d M Y, h:i A'),
        ])->setPaper('a4', 'portrait')->output();

        $filename = 'receipt-'.Str::slug($sale->sale_number).'-'.$generated->format('Ymd-His').'.pdf';

        Mail::to($this->email)->send(new SaleReceiptMail(
            $sale,
            SaleReceiptUrl::for($sale),
            $pdf,
            $filename,
            $this->recipientType,
        ));

        $this->record('sent');
    }

    public function failed(Throwable $exception): void
    {
        Log::error('Receipt email failed.', ['sale_id' => $this->saleId, 'error' => $exception->getMessage()]);

        try {
            $this->record('failed');
        } catch (Throwable $e) {
            Log::warning('Could not record the receipt email failure.', ['sale_id' => $this->saleId]);
        }
    }

    private function record(string $type): void
    {
        SaleReceiptEvent::query()->create([
            'stock_sale_id' => $this->saleId,
            'event_type' => $type,
            'recipient_type' => $this->recipientType,
            'recipient_masked' => SaleReceiptEvent::maskEmail($this->email),
            'actor_id' => $this->actorId,
            'details' => ['channel' => 'email'],
        ]);
    }
}

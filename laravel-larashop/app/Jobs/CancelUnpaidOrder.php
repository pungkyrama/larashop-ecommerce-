<?php

namespace App\Jobs;

use App\Models\Order;
use App\Services\OnlinePaymentService;
use App\Services\OrderService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Support\Facades\Log;

#[DeleteWhenMissingModels]
#[Tries(self::TRIES)]
class CancelUnpaidOrder implements ShouldQueue
{
    use Queueable;

    private const TRIES = 4;

    public function __construct(public Order $order) {}

    /**
     * Dependency (OrderService) otomatis di-inject oleh Laravel.
     */
    public function handle(OrderService $orderService, OnlinePaymentService $onlinePayments): void
    {
        if (! $this->order->isOverdue()) {
            return;
        }

        // Pembayaran online mungkin sudah masuk tanpa sempat tercatat. Jika Midtrans tidak menjawab, tunggu dulu beberapa kali.
        if (! $onlinePayments->close($this->order) && $this->attempts() < self::TRIES) {
            $this->release(300);

            return;
        }

        if ($orderService->cancelIfUnpaid($this->order)) {
            Log::info("Pesanan {$this->order->invoice_number} dibatalkan otomatis.");
        }
    }
}

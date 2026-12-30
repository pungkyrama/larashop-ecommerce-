<?php

namespace App\Jobs;

use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;
use Illuminate\Support\Facades\Log;

#[DeleteWhenMissingModels]
class CancelUnpaidOrder implements ShouldQueue
{
    use Queueable;

    public function __construct(public Order $order) {}

    /**
     * Dependency (OrderService) otomatis di-inject oleh Laravel.
     */
    public function handle(OrderService $orderService): void
    {
        if ($orderService->cancelIfUnpaid($this->order)) {
            Log::info("Pesanan {$this->order->invoice_number} dibatalkan otomatis.");
        }
    }
}

<?php

namespace App\Jobs;

use App\Enums\OrderStatus;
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
        $order = $this->order->fresh('payment');

        if (! $order->isPending() || filled($order->payment?->proof)) {
            return;
        }

        $deadline = $order->created_at->copy()->addMinutes(config('shop.payment_deadline_minutes'));
        if (now()->lt($deadline)) {
            return;
        }

        $orderService->changeStatus($order, OrderStatus::Cancelled, null, 'Dibatalkan otomatis: melewati batas waktu pembayaran');

        Log::info("Pesanan {$order->invoice_number} dibatalkan otomatis.");
    }
}

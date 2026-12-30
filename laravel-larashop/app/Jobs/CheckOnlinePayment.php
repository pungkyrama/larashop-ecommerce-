<?php

namespace App\Jobs;

use App\Enums\PaymentAttemptStatus;
use App\Models\PaymentAttempt;
use App\Services\OnlinePaymentService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;
use Illuminate\Queue\Attributes\Tries;

/**
 * Pemeriksaan terakhir setelah halaman pembayaran habis masa berlakunya, termasuk yang sudah ditutup di toko.
 * Uang yang masuk setelah pesanan dibatalkan jadi tetap ketahuan.
 */
#[DeleteWhenMissingModels]
#[Tries(5)]
#[Backoff([60, 300, 900, 3600])]
class CheckOnlinePayment implements ShouldQueue
{
    use Queueable;

    public function __construct(public PaymentAttempt $attempt) {}

    public function handle(OnlinePaymentService $onlinePayments): void
    {
        if ($this->attempt->status !== PaymentAttemptStatus::Paid) {
            $onlinePayments->syncAttempt($this->attempt);
        }
    }
}

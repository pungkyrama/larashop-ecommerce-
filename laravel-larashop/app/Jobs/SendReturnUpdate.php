<?php

namespace App\Jobs;

use App\Mail\OrderReturnUpdatedMail;
use App\Models\OrderReturn;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Support\Facades\Mail;

#[Tries(3)]
#[Backoff(10)]
class SendReturnUpdate implements ShouldQueue
{
    use Queueable;

    public function __construct(public OrderReturn $return) {}

    public function handle(): void
    {
        $this->return->load('order.user');

        Mail::to($this->return->order->user)->send(new OrderReturnUpdatedMail($this->return));
    }
}

<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Email verifikasi yang dikirim lewat antrean, supaya pendaftaran tidak menunggu server email.
 * Isi emailnya tetap diatur di AppServiceProvider lewat VerifyEmail::toMailUsing().
 */
class QueuedVerifyEmail extends VerifyEmail implements ShouldQueue
{
    use Queueable;
}

<?php

namespace App\Mail;

use App\Models\OrderReturn;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderReturnUpdatedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public OrderReturn $return) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Update Retur {$this->return->number}: {$this->return->status->label()}",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.orders.return-updated',
        );
    }
}

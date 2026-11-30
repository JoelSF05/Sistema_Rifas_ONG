<?php

namespace App\Mail;

use App\Models\Rifa;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RifaRechazadaMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Rifa $rifa)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Actualización sobre tu pago de rifa');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.rechazada');
    }
}

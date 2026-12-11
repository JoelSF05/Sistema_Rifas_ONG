<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RifaIntegridadAprobadaMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public object $rifa)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Tus números de la rifa integridad democrática');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.rifa-integridad-aprobada');
    }
}

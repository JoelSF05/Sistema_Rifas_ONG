<?php

namespace App\Mail;

use App\Models\Donacion;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DonacionAprobadaMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Donacion $donacion)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: '¡Gracias! Tu donación fue validada');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.donacion-aprobada');
    }
}

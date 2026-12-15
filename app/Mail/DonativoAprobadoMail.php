<?php

namespace App\Mail;

use App\Models\Donativo;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Queue\SerializesModels;

class DonativoAprobadoMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Donativo $donativo)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(
                (string) config('mail.donation_from.address'),
                (string) config('mail.donation_from.name')
            ),
            subject: '¡Gracias! Tu donativo fue validado'
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.donativo-aprobado');
    }
}

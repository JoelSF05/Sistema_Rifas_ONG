<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Mail\Mailables\Address;

class AnuncioSorteoMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $fechaSorteo,
        public string $horaSorteo,
        public string $meridianoSorteo,
        public ?string $enlaceFacebook
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(
                (string) config('mail.raffle_announcement_from.address'),
                (string) config('mail.raffle_announcement_from.name')
            ),
            subject: 'Fecha del sorteo solidario'
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.anuncio-sorteo');
    }
}

<?php

namespace App\Mail;

use App\Models\Rifa;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RifaAprobadaMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Rifa $rifa)
    {
        $this->rifa->load('numeros');
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Tu pago de rifa fue validado');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.aprobada');
    }
}

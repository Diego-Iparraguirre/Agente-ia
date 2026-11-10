<?php

namespace App\Mail\Contacto;

use App\Models\SolicitudContacto;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Notifies the sales team about a new contact request from the landing page.
 */
class NuevaSolicitudContacto extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public SolicitudContacto $solicitud) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Nueva solicitud de contacto: '.$this->solicitud->empresa,
            replyTo: [new Address($this->solicitud->correo, $this->solicitud->nombres)],
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.contacto.nueva-solicitud');
    }
}

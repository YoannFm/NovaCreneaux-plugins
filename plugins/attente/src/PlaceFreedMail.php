<?php

namespace NovaPlugin\Attente;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use NovaPlugin\Attente\Models\Entry;

/** Une place s'est liberee sur un creneau ou la personne attend (mode « prevenir »). */
class PlaceFreedMail extends Mailable
{
    public function __construct(public Entry $entry) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Une place s'est libérée - " . setting('app_name', 'NovaCreneaux'));
    }

    public function content(): Content
    {
        return new Content(view: 'attente::mail');
    }
}

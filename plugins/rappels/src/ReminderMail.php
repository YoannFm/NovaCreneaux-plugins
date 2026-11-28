<?php

namespace NovaPlugin\Rappels;

use App\Models\Reservation;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Rappel d'une seance, sur le modele commun des e-mails du site. */
class ReminderMail extends Mailable
{
    public function __construct(public Reservation $reservation) {}

    public function envelope(): Envelope
    {
        $when = $this->reservation->reservation_date->isToday() ? "aujourd'hui" : 'demain';

        return new Envelope(subject: "Rappel : votre réservation {$when} - " . setting('app_name', 'NovaCreneaux'));
    }

    public function content(): Content
    {
        return new Content(view: 'rappels::mail', with: [
            'cancellableUntil' => $this->reservation->cancellableUntil(),
        ]);
    }
}

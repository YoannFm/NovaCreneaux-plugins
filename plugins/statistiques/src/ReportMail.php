<?php

namespace NovaPlugin\Statistiques;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Bilan des statistiques d'une periode, sur le modele commun des e-mails du site. */
class ReportMail extends Mailable
{
    public function __construct(public StatisticsReport $report, public int $previousTotal) {}

    public function envelope(): Envelope
    {
        $period = $this->report->period;

        return new Envelope(subject: "Bilan du {$period->from->format('d/m')} au {$period->to->format('d/m')} - " . setting('app_name', 'NovaCreneaux'));
    }

    public function content(): Content
    {
        return new Content(view: 'statistiques::mail', with: ['trend' => Trend::percent($this->report->total, $this->previousTotal)]);
    }
}

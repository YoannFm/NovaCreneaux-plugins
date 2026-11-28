<?php

namespace NovaPlugin\Statistiques;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Bilan hebdomadaire, sur le modele commun des e-mails du site. */
class WeeklyReportMail extends Mailable
{
    public function __construct(public StatisticsReport $report, public int $previousTotal) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Bilan de la semaine du ' . $this->report->period->from->format('d/m') . ' - ' . setting('app_name', 'NovaCreneaux'));
    }

    public function content(): Content
    {
        return new Content(view: 'statistiques::mail', with: ['trend' => Trend::percent($this->report->total, $this->previousTotal)]);
    }
}

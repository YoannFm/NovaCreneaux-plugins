@extends('emails.layout')
@section('title', "Une place s'est libérée")
@section('content')
    <p>Bonjour <strong>{{ $entry->user->name }}</strong>,</p>
    <p>Une place s'est libérée sur un créneau où vous êtes en liste d'attente :</p>
    @php $cell = 'padding:8px 0;border-bottom:1px solid #eee;'; @endphp
    <table style="width:100%;border-collapse:collapse;margin:8px 0 4px;font-size:15px;">
        <tr><td style="{{ $cell }}color:#6b7280;width:38%;">Ressource</td><td style="{{ $cell }}"><strong>{{ $entry->slot->resource->name }}</strong></td></tr>
        <tr><td style="{{ $cell }}color:#6b7280;">Créneau</td><td style="{{ $cell }}">{{ $entry->slot->name }} ({{ substr($entry->slot->start_time, 0, 5) }} - {{ substr($entry->slot->end_time, 0, 5) }})</td></tr>
        <tr><td style="padding:8px 0;color:#6b7280;">Date</td><td style="padding:8px 0;">{{ $entry->reservation_date->isoFormat('dddd D MMMM YYYY') }}</td></tr>
    </table>
    <p>La première personne qui la réserve l'obtient.</p>
    @include('emails._button', ['url' => route('reservations.index'), 'label' => 'Réserver'])
    <p style="font-size:13px;color:#6b7280;">Vous ne souhaitez plus recevoir ces e-mails ? Désactivez-les dans
        <a href="{{ route('profile.edit') }}" style="color:#6b7280;">Mon profil &gt; E-mails</a>.</p>
@endsection

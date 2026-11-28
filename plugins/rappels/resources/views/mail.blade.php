@extends('emails.layout')
@section('title', 'Rappel de votre réservation')
@section('content')
    <p>Bonjour <strong>{{ $reservation->user->name }}</strong>,</p>
    <p>Vous avez réservé :</p>
    @include('emails._reservation')
    <p style="margin:12px 0 0;">Horaire : <strong>{{ substr($reservation->slot->start_time, 0, 5) }} - {{ substr($reservation->slot->end_time, 0, 5) }}</strong></p>
    @if($cancellableUntil->isFuture())
        <p>Vous ne pourrez pas venir ? Annulez avant le {{ $cancellableUntil->isoFormat('dddd D MMMM [à] HH:mm') }} pour libérer la place.</p>
    @endif
    @include('emails._button', ['url' => route('reservations.my'), 'label' => 'Voir mes réservations'])
    <p style="font-size:13px;color:#6b7280;">Vous ne souhaitez plus recevoir ces rappels ? Désactivez-les dans
        <a href="{{ route('profile.edit') }}" style="color:#6b7280;">Mon profil &gt; E-mails</a>.</p>
@endsection

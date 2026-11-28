@extends('layouts.app')
@php $pageTitle = 'Mon agenda'; @endphp
@section('content')
<div class="mx-auto" style="max-width:820px">
    <h1 class="h3 mb-3"><i class="bi bi-calendar3 me-2"></i>Mon agenda</h1>
    <p>Ajoutez vos réservations à l'agenda de votre téléphone ou de votre messagerie. Les nouvelles réservations et les annulations y apparaissent toutes seules (l'agenda se met à jour de lui-même, en général en quelques heures).</p>

    <div class="card mb-3">
        <div class="card-body">
            <a href="{{ $webcal }}" class="btn btn-primary mb-3"><i class="bi bi-calendar-plus me-1"></i> Ajouter à mon agenda</a>
            <label class="form-label fw-semibold d-block" for="feed-url">Ou copiez cette adresse dans votre agenda :</label>
            <input type="text" id="feed-url" class="form-control mb-2" value="{{ $url }}" readonly onclick="this.select()">
            <ul class="small text-muted mb-0">
                <li><strong>Google Agenda</strong> : Autres agendas, « + », À partir de l'URL.</li>
                <li><strong>iPhone</strong> : Réglages, Calendrier, Comptes, Ajouter un compte, Autre, Ajouter un calendrier avec abonnement.</li>
                <li><strong>Outlook</strong> : Ajouter un calendrier, S'abonner à partir du web.</li>
            </ul>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <p class="mb-2">Cette adresse est personnelle : quiconque la connaît voit vos réservations. Si vous l'avez partagée par erreur, créez-en une nouvelle.</p>
            <form method="POST" action="{{ route('plugin.agenda.renew') }}" onsubmit="return confirm('Créer une nouvelle adresse ? L\'ancienne cessera de fonctionner.')">
                @csrf
                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-arrow-repeat"></i> Nouvelle adresse</button>
            </form>
        </div>
    </div>
</div>
@endsection

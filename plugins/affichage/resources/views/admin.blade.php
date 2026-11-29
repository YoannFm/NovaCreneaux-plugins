@extends('layouts.admin')
@php $pageTitle = "Écran d'affichage"; @endphp
@section('content')
<div class="card">
    <div class="card-body">
        <p>Ouvrez cette adresse en plein écran (touche F11) sur l'ordinateur ou la télévision de l'entrée. Elle montre les places libres de chaque créneau de la journée et se met à jour toute seule. Aucun nom n'y apparaît.</p>
        <label class="form-label fw-semibold" for="screen-url">Adresse de l'écran</label>
        <div class="input-group mb-2">
            <input type="text" id="screen-url" class="form-control" value="{{ $url }}" readonly>
            <a href="{{ $url }}" target="_blank" rel="noopener" class="btn btn-outline-primary"><i class="bi bi-box-arrow-up-right"></i> Ouvrir</a>
        </div>
        <p class="form-text">Cette adresse est secrète : quiconque la connaît voit l'écran. Si elle a été diffusée par erreur, créez-en une nouvelle.</p>
        <form method="POST" action="{{ route('admin.plugin.affichage.renew') }}"
              onsubmit="return confirm('Créer une nouvelle adresse ? L\'ancienne cessera de fonctionner.')">
            @csrf
            <button class="btn btn-outline-danger btn-sm"><i class="bi bi-arrow-repeat"></i> Nouvelle adresse</button>
        </form>
        <p class="form-text mt-3">Fond clair ou sombre et fréquence de mise à jour : Extensions &gt; Écran d'affichage &gt; Réglages.</p>
        @if($editUrl)
            <a href="{{ $editUrl }}" class="btn btn-primary btn-sm"><i class="bi bi-brush"></i> Personnaliser l'écran (blocs, textes, image de fond)</a>
        @endif
    </div>
</div>
@endsection

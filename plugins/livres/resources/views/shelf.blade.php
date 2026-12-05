@extends('layouts.app')
@php $pageTitle = 'Livres'; @endphp
@section('content')
<div class="mx-auto" style="max-width:960px">
    <h1 class="h3 mb-3"><i class="bi bi-book me-2"></i>Livres</h1>

    <div class="card mb-4">
        <div class="card-header fw-semibold">Mes livres <span class="text-muted fw-normal small">({{ $loans->count() }} sur {{ $limit }} possibles)</span></div>
        <ul class="list-group list-group-flush">
            @forelse($loans as $loan)
                <li class="list-group-item d-flex justify-content-between align-items-center gap-2 flex-wrap">
                    <span class="d-flex align-items-center gap-3">
                        @include('livres::_cover', ['book' => $loan->book, 'size' => 30])
                        <span>
                            <strong>{{ $loan->book->title }}</strong>@if($loan->book->author)<span class="text-muted"> - {{ $loan->book->author }}</span>@endif
                            <span class="d-block small text-muted">{{ $loan->book->resource->name }}</span>
                        </span>
                    </span>
                    @if($loan->isReserved())
                        <span class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="badge bg-info text-dark">À venir chercher avant le {{ $loan->pickup_until->isoFormat('dddd D MMMM') }}</span>
                            <form method="POST" action="{{ route('plugin.livres.cancel', $loan) }}" onsubmit="return confirm('Annuler cette réservation ?')">
                                @csrf
                                <button class="btn btn-sm btn-outline-danger">Annuler</button>
                            </form>
                        </span>
                    @elseif($loan->isOverdue())
                        <span class="badge bg-danger">En retard : à rendre depuis le {{ $loan->due_on->isoFormat('dddd D MMMM') }}</span>
                    @else
                        <span class="badge bg-success">À rendre le {{ $loan->due_on->isoFormat('dddd D MMMM') }}</span>
                    @endif
                </li>
            @empty
                <li class="list-group-item text-muted">Vous n'avez aucun livre en ce moment.</li>
            @endforelse
        </ul>
    </div>

    @if($resources->isEmpty())
        <p class="text-muted">Aucun catalogue de livres n'est ouvert pour le moment.</p>
    @else
        <div class="card">
            <div class="card-header">
                @if($resources->count() > 1)
                    <ul class="nav nav-pills card-header-pills mb-2 flex-wrap">
                        @foreach($resources as $item)
                            <li class="nav-item"><a class="nav-link py-1 {{ $item->is($resource) ? 'active' : '' }}" href="{{ route('plugin.livres.index', ['ressource' => $item->id]) }}">{{ $item->name }}</a></li>
                        @endforeach
                    </ul>
                @else
                    <div class="fw-semibold mb-2">Catalogue : {{ $resource->name }}</div>
                @endif
                <form method="GET" action="{{ route('plugin.livres.index') }}" class="d-flex gap-2 align-items-start" role="search">
                    <input type="hidden" name="ressource" value="{{ $resource->id }}">
                    <div class="flex-grow-1">
                        @include('livres::_picker', ['id' => 'shelf-search', 'query' => 'q', 'value' => $search, 'placeholder' => 'Titre, auteur ou ISBN',
                            'url' => route('plugin.livres.search', ['ressource' => $resource->id])])
                    </div>
                    <button class="btn btn-outline-secondary" aria-label="Rechercher"><i class="bi bi-search"></i></button>
                </form>
            </div>
            @if(! $catalog->isOnline())
                <div class="card-body pb-0"><p class="small text-muted mb-0">Pour emprunter un livre, demandez-le sur place : il vous est prêté {{ $catalog->loan_days }} jours.</p></div>
            @elseif($accountRefusal)
                <div class="card-body pb-0"><p class="small text-danger mb-0"><i class="bi bi-exclamation-circle"></i> {{ $accountRefusal }}</p></div>
            @else
                <div class="card-body pb-0"><p class="small text-muted mb-0">Réservez un livre disponible, puis venez le chercher dans les {{ $catalog->pickup_days }} jours : il vous est prêté {{ $catalog->loan_days }} jours.</p></div>
            @endif
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>Livre</th><th>Disponibles</th><th></th></tr></thead>
                    <tbody>
                    @forelse($books as $book)
                        @php $available = $book->available($catalog); @endphp
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    @include('livres::_cover', ['size' => 44])
                                    <div>
                                        <strong>{{ $book->title }}</strong>@if($book->author)<div class="small">{{ $book->author }}</div>@endif
                                        @if($book->publisher || $book->edition)<div class="small text-muted">{{ collect([$book->publisher, $book->edition])->filter()->join(', ') }}</div>@endif
                                    </div>
                                </div>
                            </td>
                            <td><span class="badge {{ $available > 0 ? 'bg-success' : 'bg-secondary' }}">{{ $available > 0 ? $available : 'Aucun' }}</span></td>
                            <td class="text-end">
                                @if(in_array($book->id, $held, true))
                                    <span class="badge bg-info text-dark">Vous l'avez</span>
                                @elseif(in_array($book->id, $reservable, true))
                                    <form method="POST" action="{{ route('plugin.livres.reserve', $book) }}">
                                        @csrf
                                        <button class="btn btn-sm btn-primary text-nowrap"><i class="bi bi-bookmark-plus"></i> Réserver</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-muted">{{ $search === '' ? 'Ce catalogue est vide.' : 'Aucun livre ne correspond.' }}</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @if($books->hasPages())
                <div class="card-footer">{{ $books->links() }}</div>
            @endif
        </div>
    @endif
</div>
@endsection
